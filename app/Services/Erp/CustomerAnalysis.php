<?php

namespace App\Services\Erp;

use App\Models\Customer;
use App\Models\Employee;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Analisa pelanggan (sama seperti ERP lama): rasio repeat per periode, pelanggan baru vs kembali,
 * kelompok Setia/Rutin/Baru/Mulai jarang/Hilang, retensi pelanggan baru 30/60/90 hari, per terapis & layanan pertama.
 * Kunjungan = hari ada nota lunas atas nama pelanggan (nota yang isinya hanya top up / voucher tidak dihitung).
 */
class CustomerAnalysis
{
    public const SEGMENTS = ['setia' => 'Setia (4x+)', 'rutin' => 'Rutin (2–3x)', 'baru' => 'Baru (1x datang)', 'jarang' => 'Mulai jarang', 'hilang' => 'Hilang'];

    /** customer_id → [[date, spent], …] urut tanggal */
    private static function visits(): array
    {
        $rows = DB::table('transactions as t')->where('t.status', 'lunas')->whereNotNull('t.customer_id')
            ->whereExists(fn ($q) => $q->from('transaction_items as i')->whereColumn('i.transaction_id', 't.id')->whereNotIn('i.item_type', ['topup', 'gift']))
            ->groupBy('t.customer_id', 't.trx_date')->orderBy('t.trx_date')
            ->selectRaw('t.customer_id AS c, t.trx_date AS d, SUM(t.total - t.topup_total) AS s')->get();
        $m = [];
        foreach ($rows as $r) {
            $m[$r->c][] = ['date' => substr((string) $r->d, 0, 10), 'spent' => (int) $r->s];
        }

        return $m;
    }

    private static function days(string $a, string $b): int
    {
        return (int) Carbon::parse($a)->diffInDays(Carbon::parse($b), false);
    }

    private static function pct(int $a, int $b): ?float
    {
        return $b ? round($a / $b * 100, 1) : null;
    }

    /** Rasio repeat: pelanggan datang ≥2x dalam satu periode ÷ semua pelanggan yang datang di periode itu. */
    public static function repeat(string $from, string $to, int $unit = 1): array
    {
        $unit = max(1, min(12, $unit));
        if ($from > $to) {
            throw new RuntimeException('Tanggal awal harus sebelum tanggal akhir.');
        }
        $buckets = [];
        for ($s = Carbon::parse($from); $s->toDateString() <= $to;) {
            $e = $s->copy()->addMonthsNoOverflow($unit)->subDay();
            $partial = $e->toDateString() > $to;
            $buckets[] = ['from' => $s->toDateString(), 'to' => $partial ? $to : $e->toDateString(), 'partial' => $partial, 'set' => [], 'baru' => 0];
            $s = $e->copy()->addDay();
            if (count($buckets) > 120) {
                throw new RuntimeException('Rentang terlalu panjang untuk satuan ini — perbesar satuannya.');
            }
        }
        $total = ['active' => 0, 'repeat' => 0, 'visits' => 0];
        $freq = ['1x' => 0, '2x' => 0, '3x' => 0, '4–5x' => 0, '6x+' => 0];
        foreach (self::visits() as $cid => $v) {
            $n = 0;
            foreach ($v as $i => $x) {
                if ($x['date'] < $from || $x['date'] > $to) {
                    continue;
                }
                $n++;
                foreach ($buckets as &$b) {
                    if ($x['date'] >= $b['from'] && $x['date'] <= $b['to']) {
                        $b['set'][$cid] = ($b['set'][$cid] ?? 0) + 1;
                        $b['baru'] += $i === 0 ? 1 : 0;
                        break;
                    }
                }
                unset($b);
            }
            if (! $n) {
                continue;
            }
            $total['active']++;
            $total['visits'] += $n;
            $total['repeat'] += $n >= 2 ? 1 : 0;
            $freq[$n >= 6 ? '6x+' : ($n >= 4 ? '4–5x' : $n.'x')]++;
        }
        $prev = null;
        $rows = [];
        foreach ($buckets as $b) {
            $active = count($b['set']);
            $repeat = count(array_filter($b['set'], fn ($n) => $n >= 2));
            $retained = $prev === null ? 0 : count(array_intersect_key($b['set'], $prev));
            $rows[] = ['from' => $b['from'], 'to' => $b['to'], 'partial' => $b['partial'], 'active' => $active, 'repeat' => $repeat,
                'ratio' => self::pct($repeat, $active), 'visits' => array_sum($b['set']), 'baru' => $b['baru'],
                'retained' => $retained, 'retention' => $prev === null ? null : self::pct($retained, count($prev))];
            $prev = $b['set'];
        }

        return ['total' => $total + ['ratio' => self::pct($total['repeat'], $total['active']), 'avg' => $total['active'] ? round($total['visits'] / $total['active'], 1) : 0],
            'freq' => $freq, 'rows' => $rows];
    }

    /** Analisa lengkap periode. */
    public static function report(string $from, string $to): array
    {
        if ($from > $to) {
            throw new RuntimeException('Tanggal awal harus sebelum tanggal akhir.');
        }
        $today = today()->toDateString();
        $c = Crm::cfg();
        $inactive = $c['inactive'];
        $warn = $c['warn'];
        $vm = self::visits();
        $in = fn ($d) => $d >= $from && $d <= $to;
        $months = collect(range(11, 0))->map(fn ($i) => Carbon::parse($to)->startOfMonth()->subMonthsNoOverflow($i)->format('Y-m'))->all();
        $mon = array_fill_keys($months, ['baru' => [], 'kembali' => []]);
        $cohort = array_fill_keys($months, ['n' => 0, 30 => [0, 0], 60 => [0, 0], 90 => [0, 0]]);
        $sum = ['active' => 0, 'baru' => 0, 'kembali' => 0, 'visits' => 0, 'spent' => 0, 'gap' => 0, 'gap_n' => 0, 'baru_kembali' => 0];
        $seg = array_map(fn ($l) => ['label' => $l, 'count' => 0, 'spent' => 0], self::SEGMENTS);
        foreach ($vm as $cid => $v) {
            $first = $v[0]['date'];
            $active = $ret = false;
            foreach ($v as $i => $x) {
                if ($x['date'] > $to) {
                    break;
                }
                $mk = substr($x['date'], 0, 7);
                if (isset($mon[$mk])) {
                    $mon[$mk][$i === 0 ? 'baru' : 'kembali'][$cid] = true;
                }
                if (! $in($x['date'])) {
                    continue;
                }
                $active = true;
                $sum['visits']++;
                $sum['spent'] += $x['spent'];
                if ($i > 0) {
                    $ret = true;
                    $sum['gap'] += self::days($v[$i - 1]['date'], $x['date']);
                    $sum['gap_n']++;
                }
            }
            $sum['active'] += $active ? 1 : 0;
            $sum['kembali'] += $ret ? 1 : 0;
            if ($in($first)) {
                $sum['baru']++;
                $sum['baru_kembali'] += count($v) > 1 ? 1 : 0;
            }
            $last = end($v)['date'];
            $d = self::days($last, $today);
            $k = $d >= $inactive ? 'hilang' : ($d >= $warn ? 'jarang' : (count($v) >= 4 ? 'setia' : (count($v) >= 2 ? 'rutin' : 'baru')));
            $seg[$k]['count']++;
            $seg[$k]['spent'] += array_sum(array_column($v, 'spent'));
            $fm = substr($first, 0, 7);
            if (isset($cohort[$fm]) && $first <= $to) {
                $cohort[$fm]['n']++;
                foreach ([30, 60, 90] as $n) {
                    $back = isset($v[1]) && self::days($first, $v[1]['date']) <= $n;
                    if ($back || self::days($first, $today) >= $n) {
                        $cohort[$fm][$n][1]++;
                        $cohort[$fm][$n][0] += $back ? 1 : 0;
                    }
                }
            }
        }

        // per terapis & layanan pertama: datang lagi dalam X hari (X = batas "hilang")
        $judge = function ($cid, $date) use ($vm, $inactive, $today) {
            foreach ($vm[$cid] ?? [] as $x) {
                if ($x['date'] > $date) {
                    return self::days($date, $x['date']) <= $inactive ? 'kembali' : 'tidak';
                }
            }

            return self::days($date, $today) < $inactive ? 'menunggu' : 'tidak';
        };
        $svc = DB::table('transaction_items as i')->join('transactions as t', 't.id', '=', 'i.transaction_id')
            ->where('t.status', 'lunas')->where('i.item_type', 'service')->whereNotNull('t.customer_id')
            ->whereDate('t.trx_date', '>=', $from)->whereDate('t.trx_date', '<=', $to)
            ->get(['t.customer_id', 't.trx_date', 'i.therapist_id', 'i.name']);
        $ther = [];
        $firstSvc = [];
        $seen = [];
        foreach ($svc as $r) {
            $date = substr((string) $r->trx_date, 0, 10);
            if ($r->therapist_id && ! isset($seen["t{$r->customer_id}|{$date}|{$r->therapist_id}"])) {
                $seen["t{$r->customer_id}|{$date}|{$r->therapist_id}"] = true;
                $t = &$ther[$r->therapist_id];
                $t ??= ['customers' => [], 'visits' => 0, 'kembali' => 0, 'menunggu' => 0, 'tidak' => 0];
                $t['customers'][$r->customer_id] = true;
                $t['visits']++;
                $t[$judge($r->customer_id, $date)]++;
                unset($t);
            }
            $name = preg_replace('/ \(pakai paket\)$/', '', (string) $r->name);
            if (($vm[$r->customer_id][0]['date'] ?? null) === $date && ! isset($seen["s{$r->customer_id}|{$name}"])) {
                $seen["s{$r->customer_id}|{$name}"] = true;
                $s = &$firstSvc[$name];
                $s ??= ['n' => 0, 'kembali' => 0, 'menunggu' => 0, 'tidak' => 0];
                $s['n']++;
                $s[$judge($r->customer_id, $date)]++;
                unset($s);
            }
        }
        $rate = fn ($o) => self::pct($o['kembali'], $o['kembali'] + $o['tidak']);
        $names = Employee::whereIn('id', array_keys($ther))->get(['id', 'name', 'division'])->keyBy('id');
        $therapists = collect($ther)->map(fn ($t, $id) => ['name' => $names[$id]->name ?? '?', 'division' => $names[$id]->division ?? null,
            'customers' => count($t['customers']), 'visits' => $t['visits'], 'kembali' => $t['kembali'], 'menunggu' => $t['menunggu'], 'tidak' => $t['tidak'], 'rate' => $rate($t)])
            ->sortByDesc('visits')->values()->all();
        $first = collect($firstSvc)->map(fn ($s, $n) => ['name' => $n] + $s + ['rate' => $rate($s)])->sortByDesc('n')->values()->all();

        return [
            'window' => $inactive, 'warn' => $warn,
            'summary' => $sum + ['return_rate' => self::pct($sum['kembali'], $sum['active']) ?? 0, 'avg_gap' => $sum['gap_n'] ? (int) round($sum['gap'] / $sum['gap_n']) : null,
                'avg_visits' => $sum['active'] ? round($sum['visits'] / $sum['active'], 1) : 0, 'never' => max(0, Customer::count() - count($vm))],
            'monthly' => array_map(fn ($m) => ['month' => $m, 'baru' => count($mon[$m]['baru']), 'kembali' => count($mon[$m]['kembali'])], $months),
            'segments' => $seg,
            'cohort' => collect($months)->filter(fn ($m) => $cohort[$m]['n'])->map(fn ($m) => ['month' => $m, 'n' => $cohort[$m]['n']]
                + collect([30, 60, 90])->mapWithKeys(fn ($n) => ["r$n" => ['back' => $cohort[$m][$n][0], 'of' => $cohort[$m][$n][1], 'pct' => self::pct($cohort[$m][$n][0], $cohort[$m][$n][1])]])->all())->values()->all(),
            'therapists' => $therapists,
            'first_services' => $first,
        ];
    }
}

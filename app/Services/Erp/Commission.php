<?php

namespace App\Services\Erp;

use App\Models\Employee;
use App\Models\Setting;
use App\Support\Audit;
use App\Support\Erp;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Komisi terapis. Persen: khusus terapis (bila ada) > persen divisi terapis. Bertanggal ("berlaku mulai"),
 * jadi persen bisa diubah tanpa mengubah periode yang sudah lewat. Dasar = harga setelah diskon, sebelum pajak.
 */
class Commission
{
    private static function latest(string $scope, ?string $division, ?int $employeeId, string $date): ?object
    {
        return DB::table('commission_rates')->where('scope', $scope)
            ->when($division, fn ($q) => $q->where('division', $division))
            ->when($employeeId, fn ($q) => $q->where('employee_id', $employeeId))
            ->whereDate('effective_from', '<=', $date)->orderByDesc('effective_from')->orderByDesc('id')->first();
    }

    public static function divisionRate(string $division, string $date): float
    {
        return (float) (self::latest('division', $division, null, $date)->rate ?? 0);
    }

    /** Persen khusus terapis, null = ikut divisi. */
    public static function employeeRate(int $employeeId, string $date): ?float
    {
        $r = self::latest('employee', null, $employeeId, $date);

        return $r && $r->rate !== null ? (float) $r->rate : null;
    }

    public static function rateAt(?int $employeeId, string $date): float
    {
        if (! $employeeId || ! ($e = Employee::find($employeeId))) {
            return 0;
        }

        return self::employeeRate($e->id, $date) ?? self::divisionRate($e->division ?: 'salon', $date);
    }

    // ---------------- periode cutoff ----------------
    /** 0 = akhir bulan; 1–28 = periode berakhir tanggal itu. */
    public static function cutoffDay(): int
    {
        $n = (int) Setting::get('erp_commission_cutoff', 0);

        return $n >= 1 && $n <= 28 ? $n : 0;
    }

    /** Periode alami yang memuat tanggal. */
    public static function naturalPeriod(Carbon $d, ?int $cut = null): array
    {
        $cut ??= self::cutoffDay();
        $d = $d->copy()->startOfDay();
        if (! $cut) {
            return [$d->copy()->startOfMonth(), $d->copy()->endOfMonth()->startOfDay()];
        }
        if ($d->day <= $cut) {
            return [$d->copy()->subMonthNoOverflow()->setDay($cut + 1), $d->copy()->setDay($cut)];
        }

        return [$d->copy()->setDay($cut + 1), $d->copy()->addMonthNoOverflow()->setDay($cut)];
    }

    public static function closedFor(Carbon|string $date): ?object
    {
        $d = Carbon::parse($date)->toDateString();

        return DB::table('commission_periods')->whereDate('period_from', '<=', $d)->whereDate('period_to', '>=', $d)->first();
    }

    /** Daftar periode (terbaru dulu): yang ditutup apa adanya; yang terbuka mengikuti cutoff sekarang. */
    public static function periods(int $limit = 24): array
    {
        $today = today();
        $closed = DB::table('commission_periods')->orderBy('period_from')->get()
            ->map(fn ($p) => ['id' => $p->id, 'from' => Carbon::parse($p->period_from), 'to' => Carbon::parse($p->period_to)]);
        $first = DB::table('transactions')->min('trx_date');
        $cursor = $first ? Carbon::parse($first)->startOfDay() : $today->copy();
        if ($closed->isNotEmpty() && $closed[0]['from'] < $cursor) {
            $cursor = $closed[0]['from']->copy();
        } elseif ($closed->isEmpty() || $closed[0]['from'] > $cursor) {
            $cursor = self::naturalPeriod($cursor)[0];
        }
        $out = [];
        for ($guard = 0; $cursor <= $today && $guard < 500; $guard++) {
            if ($c = $closed->first(fn ($p) => $p['from'] <= $cursor && $p['to'] >= $cursor)) {
                $out[] = $c + ['status' => 'ditutup'];
                $cursor = $c['to']->copy()->addDay();

                continue;
            }
            [, $to] = self::naturalPeriod($cursor);
            if (($next = $closed->first(fn ($p) => $p['from'] > $cursor)) && $next['from'] <= $to) {
                $to = $next['from']->copy()->subDay();
            }
            $out[] = ['id' => null, 'from' => $cursor->copy(), 'to' => $to, 'status' => $to < $today ? 'selesai' : 'berjalan'];
            $cursor = $to->copy()->addDay();
        }

        return array_slice(array_reverse($out), 0, $limit);
    }

    /** Tanggal paling awal yang boleh diubah persennya (setelah periode terakhir yang ditutup). */
    public static function firstOpenDate(): Carbon
    {
        $last = DB::table('commission_periods')->max('period_to');

        return $last ? Carbon::parse($last)->addDay() : Carbon::parse('2000-01-01');
    }

    public static function close(Carbon $from, Carbon $to, ?string $notes = null): void
    {
        if ($to >= today()) {
            throw new RuntimeException('Periode baru bisa ditutup setelah tanggal cutoff lewat.');
        }
        if (self::closedFor($from) || self::closedFor($to)) {
            throw new RuntimeException('Periode ini sudah ditutup.');
        }
        DB::table('commission_periods')->insert(['period_from' => $from->toDateString(), 'period_to' => $to->toDateString(),
            'closed_by' => auth()->id(), 'notes' => $notes, 'created_at' => now(), 'updated_at' => now()]);
    }

    public static function reopen(int $id): void
    {
        DB::table('commission_periods')->where('id', $id)->delete();
    }

    // ---------------- persen ----------------
    /**
     * Simpan perubahan persen mulai tanggal tertentu. $divisions: [division => rate], $employees: [employee_id => rate|null].
     * Hanya yang berbeda dari persen pada tanggal itu yang disimpan. Nota sejak tanggal itu (belum dibayar, periode terbuka) dihitung ulang.
     *
     * @return array{saved:int, changed:int}
     */
    public static function saveRates(Carbon $eff, array $divisions, array $employees): array
    {
        if ($eff < self::firstOpenDate()) {
            throw new RuntimeException('Tanggal berlaku tidak boleh sebelum '.self::firstOpenDate()->translatedFormat('d M Y').' (periode sebelumnya sudah ditutup).');
        }
        $d = $eff->toDateString();
        $pct = function ($v, $label) {
            if (! is_numeric($v) || $v < 0 || $v > 100) {
                throw new RuntimeException($label.' harus 0–100%.');
            }

            return round((float) $v, 2);
        };
        $changes = [];
        foreach ($divisions as $div => $v) {
            if ($v === null || $v === '') {
                continue;
            }
            $r = $pct($v, 'Persen divisi '.$div);
            if ($r !== self::divisionRate($div, $d)) {
                $changes[] = ['scope' => 'division', 'division' => $div, 'employee_id' => null, 'rate' => $r];
            }
        }
        foreach ($employees as $id => $v) {
            $r = ($v === null || $v === '') ? null : $pct($v, 'Persen khusus');
            if ($r !== self::employeeRate((int) $id, $d)) {
                $changes[] = ['scope' => 'employee', 'division' => null, 'employee_id' => (int) $id, 'rate' => $r];
            }
        }
        if (! $changes) {
            throw new RuntimeException('Tidak ada perubahan persen.');
        }

        return DB::transaction(function () use ($changes, $d, $eff) {
            foreach ($changes as $c) {
                Audit::note('ubah', 'Persen komisi', ($c['scope'] === 'division' ? 'Divisi '.(Erp::DIVISIONS[$c['division']] ?? $c['division']) : (Employee::find($c['employee_id'])?->name ?? 'Karyawan')).' · berlaku '.$d,
                    ['rate' => [$c['scope'] === 'division' ? self::divisionRate($c['division'], $d) : self::employeeRate($c['employee_id'], $d), $c['rate']]]);
                DB::table('commission_rates')->where(['scope' => $c['scope'], 'division' => $c['division'], 'employee_id' => $c['employee_id']])
                    ->whereDate('effective_from', $d)->delete(); // perubahan lain di tanggal yang sama digantikan
                DB::table('commission_rates')->insert($c + ['effective_from' => $d, 'created_by' => auth()->id(), 'created_at' => now(), 'updated_at' => now()]);
            }

            return ['saved' => count($changes), 'changed' => $eff <= today() ? self::recalc($eff) : 0];
        });
    }

    /** Hitung ulang komisi nota sejak tanggal (lewati yang sudah dibayar / periode ditutup). */
    public static function recalc(Carbon $from): int
    {
        $rows = DB::table('transaction_items as i')->join('transactions as t', 't.id', '=', 'i.transaction_id')
            ->where('t.status', 'lunas')->whereDate('t.trx_date', '>=', $from->toDateString())
            ->where('i.item_type', 'service')->whereNotNull('i.therapist_id')->whereNull('i.payout_id')
            ->get(['i.id', 'i.therapist_id', 'i.commission_base', 'i.commission_rate', 't.trx_date']);
        $n = 0;
        foreach ($rows as $i) {
            if (self::closedFor($i->trx_date)) {
                continue;
            }
            $rate = self::rateAt($i->therapist_id, Carbon::parse($i->trx_date)->toDateString());
            if ($i->commission_rate !== null && (float) $i->commission_rate === $rate) {
                continue;
            }
            DB::table('transaction_items')->where('id', $i->id)->update(['commission_rate' => $rate, 'commission_amount' => (int) round($i->commission_base * $rate / 100)]);
            $n++;
        }

        return $n;
    }

    // ---------------- laporan & pembayaran ----------------
    private static function items(Carbon $from, Carbon $to)
    {
        return DB::table('transaction_items as i')->join('transactions as t', 't.id', '=', 'i.transaction_id')
            ->where('t.status', 'lunas')->where('i.item_type', 'service')->whereNotNull('i.therapist_id')
            ->whereDate('t.trx_date', '>=', $from->toDateString())->whereDate('t.trx_date', '<=', $to->toDateString());
    }

    /** Ringkasan per terapis. */
    public static function report(Carbon $from, Carbon $to): array
    {
        $rows = self::items($from, $to)->groupBy('i.therapist_id')
            ->selectRaw('i.therapist_id AS id, COUNT(*) AS items, SUM(i.qty) AS qty, SUM(i.commission_base) AS base, SUM(i.commission_amount) AS amount, SUM(CASE WHEN i.payout_id IS NULL THEN 0 ELSE i.commission_amount END) AS paid')
            ->get()->keyBy('id');
        $emps = Employee::whereIn('id', $rows->keys())->get()->keyBy('id');

        return $rows->map(fn ($r) => [
            'employee' => $emps[$r->id] ?? null, 'items' => (int) $r->items, 'qty' => (int) $r->qty, 'base' => (int) $r->base,
            'amount' => (int) $r->amount, 'paid' => (int) $r->paid, 'unpaid' => (int) $r->amount - (int) $r->paid,
        ])->filter(fn ($r) => $r['employee'])->sortBy([fn ($a, $b) => strcmp($a['employee']->division, $b['employee']->division), fn ($a, $b) => $b['amount'] <=> $a['amount']])->values()->all();
    }

    public static function detail(int $employeeId, Carbon $from, Carbon $to)
    {
        return self::items($from, $to)->where('i.therapist_id', $employeeId)->orderBy('t.id')
            ->get(['t.trx_date', 't.number', 't.customer_name', 'i.name', 'i.qty', 'i.commission_base', 'i.commission_rate', 'i.commission_amount', 'i.payout_id']);
    }

    /** Komisi yang belum dibayar pada periode (dipakai penggajian). */
    public static function unpaid(int $employeeId, Carbon $from, Carbon $to): int
    {
        return (int) self::items($from, $to)->where('i.therapist_id', $employeeId)->whereNull('i.payout_id')->sum('i.commission_amount');
    }

    /** Catat pembayaran komisi yang belum dibayar pada periode. */
    public static function pay(int $employeeId, Carbon $from, Carbon $to, string $account = 'kas', ?string $notes = null): array
    {
        return DB::transaction(function () use ($employeeId, $from, $to, $account, $notes) {
            $items = self::items($from, $to)->where('i.therapist_id', $employeeId)->whereNull('i.payout_id')->where('i.commission_amount', '>', 0)
                ->lockForUpdate()->get(['i.id', 'i.commission_amount']);
            if ($items->isEmpty()) {
                throw new RuntimeException('Tidak ada komisi yang belum dibayar pada periode ini.');
            }
            $amount = (int) $items->sum('commission_amount');
            $id = DB::table('commission_payouts')->insertGetId([
                'employee_id' => $employeeId, 'period_from' => $from->toDateString(), 'period_to' => $to->toDateString(), 'amount' => $amount,
                'items_count' => $items->count(), 'account' => $account === 'bank' ? 'bank' : 'kas', 'paid_by' => auth()->id(), 'notes' => $notes,
                'created_at' => now(), 'updated_at' => now(),
            ]);
            DB::table('transaction_items')->whereIn('id', $items->pluck('id'))->update(['payout_id' => $id]);
            Audit::note('buat', 'Bayar komisi', (Employee::find($employeeId)?->name ?? 'Karyawan').' · '.$from->toDateString().' s/d '.$to->toDateString(), ['amount' => [null, $amount]]);

            return ['id' => $id, 'amount' => $amount, 'items' => $items->count()];
        });
    }

    public static function cancelPayout(int $payoutId, bool $fromPayroll = false): void
    {
        if (! $fromPayroll && DB::table('payroll_slips')->where('commission_payout_id', $payoutId)->exists()) {
            throw new RuntimeException('Komisi ini dibayar bersama gaji. Batalkan lewat menu Penggajian.');
        }
        DB::transaction(function () use ($payoutId) {
            DB::table('transaction_items')->where('payout_id', $payoutId)->update(['payout_id' => null]);
            $p = DB::table('commission_payouts')->where('id', $payoutId)->first();
            DB::table('commission_payouts')->where('id', $payoutId)->delete();
            Audit::note('hapus', 'Bayar komisi', (Employee::find($p->employee_id ?? 0)?->name ?? 'Karyawan').' · '.($p->period_from ?? '').' s/d '.($p->period_to ?? ''), ['amount' => [$p->amount ?? null, null]]);
        });
    }
}

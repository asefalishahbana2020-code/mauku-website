<?php

namespace App\Services\Erp;

use App\Models\Booking;
use App\Models\Customer;
use App\Models\CustomerFollowup;
use App\Models\Setting;
use App\Support\Erp;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Follow-up pelanggan yang lama tidak datang (WhatsApp semi-otomatis: staf klik Kirim lewat wa.me).
 * Kunjungan = hari ada nota lunas atas nama pelanggan (nota yang isinya hanya top up / voucher tidak dihitung).
 */
class Crm
{
    public static function cfg(): array
    {
        $n = fn ($k, $d) => max(1, (int) (Setting::get($k) ?: $d));
        $inactive = $n('erp_crm_inactive_days', 60);

        return ['inactive' => $inactive, 'warn' => max(1, $inactive - 15), 'cooldown' => $n('erp_crm_cooldown_days', 30), 'return' => $n('erp_crm_return_days', 30)];
    }

    /** customer_id → {last, first, visits, spent} */
    public static function visits()
    {
        return DB::table('transactions as t')->where('t.status', 'lunas')->whereNotNull('t.customer_id')
            ->whereExists(fn ($q) => $q->from('transaction_items as i')->whereColumn('i.transaction_id', 't.id')->whereNotIn('i.item_type', ['topup', 'gift']))
            ->groupBy('t.customer_id')
            ->selectRaw('t.customer_id AS id, MAX(t.trx_date) AS last, MIN(t.trx_date) AS first, COUNT(DISTINCT t.trx_date) AS visits, SUM(t.total - t.topup_total) AS spent')
            ->get()->keyBy('id');
    }

    /** Layanan & terapis favorit per pelanggan. */
    public static function favorites(array $ids): array
    {
        if (! $ids) {
            return [];
        }
        $rows = DB::table('transaction_items as i')->join('transactions as t', 't.id', '=', 'i.transaction_id')->leftJoin('employees as e', 'e.id', '=', 'i.therapist_id')
            ->where('t.status', 'lunas')->where('i.item_type', 'service')->whereIn('t.customer_id', $ids)
            ->get(['t.customer_id', 'i.name', 'e.name as therapist']);
        $out = [];
        foreach ($rows->groupBy('customer_id') as $id => $g) {
            $name = preg_replace('/ \(pakai paket\)$/', '', (string) $g->countBy('name')->sortDesc()->keys()->first());
            $out[$id] = ['service' => $name, 'therapist' => $g->whereNotNull('therapist')->countBy('therapist')->sortDesc()->keys()->first()];
        }

        return $out;
    }

    public static function render(string $tpl, array $vars): string
    {
        return preg_replace_callback('/\{(\w+)\}/', fn ($m) => array_key_exists($m[1], $vars) && $vars[$m[1]] !== null ? (string) $vars[$m[1]] : $m[0], $tpl);
    }

    /** Daftar yang perlu dihubungi, paling lama tidak datang dulu. */
    public static function due(): array
    {
        $c = self::cfg();
        $today = today();
        $visits = self::visits()->filter(fn ($v) => Carbon::parse($v->last)->diffInDays($today) >= $c['warn']);
        if ($visits->isEmpty()) {
            return [];
        }
        $last = CustomerFollowup::whereIn('customer_id', $visits->keys())->orderBy('date')->orderBy('id')->get()->keyBy('customer_id');
        $customers = Customer::whereIn('id', $visits->keys())->where('wa_opt_out', false)->whereNotNull('phone')->get()->keyBy('id');
        $rows = [];
        foreach ($visits as $id => $v) {
            $cu = $customers[$id] ?? null;
            $f = $last[$id] ?? null;
            if (! $cu || ($f && $f->result === 'nomor_salah' && (! $f->last_visit || $f->last_visit->toDateString() >= Carbon::parse($v->last)->toDateString()))) {
                continue;
            }
            // sudah dihubungi setelah kunjungan terakhir & masih dalam masa jeda
            if ($f && $f->date->toDateString() >= Carbon::parse($v->last)->toDateString() && $f->date->diffInDays($today) < $c['cooldown']) {
                continue;
            }
            $days = (int) Carbon::parse($v->last)->diffInDays($today);
            $rows[] = ['customer' => $cu, 'last' => Carbon::parse($v->last), 'days' => $days, 'visits' => (int) $v->visits, 'spent' => (int) $v->spent,
                'level' => $days >= $c['inactive'] ? 'hilang' : 'mulai', 'followup' => $f];
        }
        usort($rows, fn ($a, $b) => $b['visits'] <=> $a['visits'] ?: $b['days'] <=> $a['days']);
        $fav = self::favorites(array_map(fn ($r) => $r['customer']->id, $rows));

        return array_map(fn ($r) => $r + ($fav[$r['customer']->id] ?? ['service' => null, 'therapist' => null]), $rows);
    }

    public static function message(array $row): string
    {
        $tpl = (string) (Setting::get('erp_crm_template') ?: config('site.defaults.erp_crm_template'));

        return self::render($tpl, ['nama' => $row['customer']->name, 'hari' => $row['days'], 'layanan' => $row['service'] ?: 'perawatan', 'terapis' => $row['therapist'] ?: 'terapis kami']);
    }

    /** Booking yang perlu diingatkan (bawaan: besok), urut jam mulai. */
    public static function reminders(?string $date = null)
    {
        return Booking::with(['items.therapist', 'customer'])->whereDate('date', $date ?? today()->addDay()->toDateString())
            ->where('status', 'dipesan')->get()->sortBy(fn ($b) => $b->items->min('start_at'))->values();
    }

    public static function reminderPhone(Booking $b): ?string
    {
        return $b->customer_phone ?: $b->customer?->phone;
    }

    public static function reminderMessage(Booking $b): string
    {
        $tpl = (string) (Setting::get('erp_reminder_template') ?: config('site.defaults.erp_reminder_template'));
        $days = (int) today()->diffInDays($b->date, false);
        $therapists = $b->items->map(fn ($i) => $i->therapist?->name)->filter()->unique()->implode(' & ');

        return self::render($tpl, [
            'nama' => $b->customer_name,
            'hari' => $days === 0 ? 'hari ini' : ($days === 1 ? 'besok' : $b->date->translatedFormat('l')),
            'tanggal' => $b->date->translatedFormat('l, d F Y'),
            'jam' => $b->items->isEmpty() ? '-' : $b->items->min('start_at')->format('H.i').' WIB',
            'layanan' => $b->items->map(fn ($i) => '• '.$i->service_name)->implode("\n") ?: '• perawatan',
            'terapis' => $therapists ?: 'terapis kami',
            'tempat' => $b->location === 'home' ? 'Home Care: '.($b->address ?: 'alamat Kakak') : 'Tempat: Mauku Salon & Spa',
        ]);
    }

    /**
     * Retargeting saldo (Owner: "jadi bahan retargeting buat repeat booking dengan wa blast"):
     * pelanggan yang masih punya saldo ≥ Rp 10.000 dan tidak datang ≥ 14 hari, belum dihubungi dalam masa jeda. Saldo terbesar dulu.
     */
    public static function withBalance(int $min = 10000, int $idleDays = 14): array
    {
        $c = self::cfg();
        $today = today();
        $bal = DB::table('balance_ledger')->groupBy('customer_id')->havingRaw('SUM(amount) >= ?', [$min])
            ->selectRaw('customer_id, SUM(amount) AS saldo')->pluck('saldo', 'customer_id');
        if ($bal->isEmpty()) {
            return [];
        }
        $visits = self::visits();
        $last = CustomerFollowup::whereIn('customer_id', $bal->keys())->orderBy('date')->orderBy('id')->get()->keyBy('customer_id');
        $rows = [];
        foreach (Customer::whereIn('id', $bal->keys())->where('wa_opt_out', false)->whereNotNull('phone')->get() as $cu) {
            $v = $visits[$cu->id] ?? null;
            $days = $v ? (int) Carbon::parse($v->last)->diffInDays($today) : null;
            $f = $last[$cu->id] ?? null;
            if (($days !== null && $days < $idleDays) || ($f && $f->date->diffInDays($today) < $c['cooldown'])) {
                continue;
            }
            $rows[] = ['customer' => $cu, 'saldo' => (int) $bal[$cu->id], 'days' => $days, 'last' => $v ? Carbon::parse($v->last) : null, 'followup' => $f];
        }
        usort($rows, fn ($a, $b) => $b['saldo'] <=> $a['saldo']);

        return $rows;
    }

    public static function balanceMessage(array $row): string
    {
        $cu = $row['customer'];
        $msg = 'Halo Kak '.$cu->name.' 🌿 Saldo Kakak di Mauku masih '.Erp::rp($row['saldo']).' dan bisa langsung dipakai untuk perawatan berikutnya. '
            .'Mau kami bantu atur jadwalnya? Cukup balas BOOKING ya Kak.';
        if (Referral::enabled()) {
            $msg .= ' Ajak teman juga bisa: teman baru dapat diskon '.Referral::label('friend').' dengan kode '.Referral::codeFor($cu).', Kakak dapat saldo lagi.';
        }

        return $msg;
    }

    /** Pelanggan berulang tahun dalam 7 hari ke depan. */
    public static function birthdays()
    {
        $today = today();

        return Customer::whereNotNull('birth_date')->where('wa_opt_out', false)->whereNotNull('phone')->get()
            ->map(function ($c) use ($today) {
                $next = Carbon::parse($c->birth_date)->setYear($today->year);
                if ($next->lt($today)) {
                    $next->addYear();
                }
                $c->bday = $next;
                $c->in_days = (int) $today->diffInDays($next);

                return $c;
            })->filter(fn ($c) => $c->in_days <= 7)->sortBy('in_days')->values();
    }

    public static function birthdayMessage(Customer $c): string
    {
        $tpl = (string) (Setting::get('erp_crm_birthday_template') ?: config('site.defaults.erp_crm_birthday_template'));

        return self::render($tpl, ['nama' => $c->name, 'tanggal' => $c->bday->translatedFormat('d F')]);
    }

    public static function record(int $customerId, string $result, string $channel, ?string $notes): CustomerFollowup
    {
        if (! isset(CustomerFollowup::RESULTS[$result]) || ! isset(CustomerFollowup::CHANNELS[$channel])) {
            throw new RuntimeException('Hasil / cara menghubungi tidak valid.');
        }
        $last = self::visits()[$customerId]->last ?? null;

        return CustomerFollowup::create(['customer_id' => $customerId, 'date' => today(), 'last_visit' => $last, 'channel' => $channel,
            'result' => $result, 'notes' => $notes ?: null, 'user_id' => auth()->id()]);
    }

    /** Riwayat follow-up + hasilnya: kembali / menunggu / tidak kembali. */
    public static function history(string $from, string $to): array
    {
        $c = self::cfg();
        $list = CustomerFollowup::with('customer')->whereDate('date', '>=', $from)->whereDate('date', '<=', $to)->orderByDesc('date')->orderByDesc('id')->get();
        if ($list->isEmpty()) {
            return [];
        }
        $trx = DB::table('transactions')->where('status', 'lunas')->whereIn('customer_id', $list->pluck('customer_id')->unique())
            ->whereDate('trx_date', '>=', $from)->get(['customer_id', 'trx_date', 'total', 'topup_total'])->groupBy('customer_id');

        return $list->map(function ($f) use ($trx, $c) {
            $back = collect($trx[$f->customer_id] ?? [])->filter(fn ($t) => ($d = Carbon::parse($t->trx_date)->toDateString()) >= $f->date->toDateString()
                && (! $f->last_visit || $d > $f->last_visit->toDateString()) && $f->date->diffInDays(Carbon::parse($t->trx_date)) <= $c['return'])->sortBy('trx_date');
            $outcome = $back->isNotEmpty() ? 'kembali' : ($f->date->diffInDays(today()) < $c['return'] ? 'menunggu' : 'tidak_kembali');

            return ['f' => $f, 'outcome' => $outcome, 'returned' => $back->first()?->trx_date, 'spent' => (int) $back->sum(fn ($t) => $t->total - $t->topup_total)];
        })->all();
    }
}

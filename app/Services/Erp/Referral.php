<?php

namespace App\Services\Erp;

use App\Models\Customer;
use App\Models\Promo;
use App\Models\Setting;
use App\Models\Transaction;
use App\Models\WaConversation;
use App\Services\CsWa\CsAi;
use App\Services\CsWa\Sendwia;
use App\Support\Erp;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/**
 * Program "Ajak Teman" (Owner: "Gas kode referal, buatkan komisi khusus buat yg ngajak").
 * - Tiap pelanggan punya kode sendiri (tercetak di struk WA).
 * - Teman BARU (belum pernah punya nota lunas) mengisi kode itu di kolom "Kode voucher" kasir → dapat diskon kunjungan pertama.
 * - Pengajak dapat komisi berupa SALDO (cashback) setelah nota teman lunas. Saldo dipakai untuk layanan berikutnya, bukan uang tunai.
 * - Nota teman dibatalkan → saldo pengajak ikut ditarik (ledger memakai transaction_id nota teman).
 */
class Referral
{
    public const DEFAULTS = [
        'erp_ref_on' => false,
        'erp_ref_friend_type' => 'nominal', 'erp_ref_friend_value' => 25000, 'erp_ref_friend_max' => 50000,
        'erp_ref_reward_type' => 'nominal', 'erp_ref_reward_value' => 25000, 'erp_ref_reward_max' => 50000,
        'erp_ref_min_spend' => 100000, 'erp_ref_month_max' => 10, 'erp_ref_notify' => true,
    ];

    public static function cfg(string $key): mixed
    {
        $v = Setting::get($key);

        return $v === null || $v === '' ? self::DEFAULTS[$key] : $v;
    }

    public static function enabled(): bool
    {
        return (bool) self::cfg('erp_ref_on');
    }

    /** Kode ajak teman milik pelanggan (dibuat sekali, mis. RINA-7K3). */
    public static function codeFor(Customer $c): string
    {
        if ($c->ref_code) {
            return $c->ref_code;
        }
        $base = Str::upper(Str::limit(preg_replace('/[^A-Za-z]/', '', Str::ascii(explode(' ', trim((string) $c->name))[0] ?? '')), 5, '')) ?: 'TEMAN';
        $alpha = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        do {
            $code = $base.'-'.collect(str_split(random_bytes(3)))->map(fn ($b) => $alpha[ord($b) % strlen($alpha)])->implode('');
        } while (Customer::withTrashed()->where('ref_code', $code)->exists() || Promo::where('code', $code)->exists());
        $c->forceFill(['ref_code' => $code])->saveQuietly();

        return $code;
    }

    public static function find(?string $code): ?Customer
    {
        $code = strtoupper(trim((string) $code));

        return $code !== '' && str_contains($code, '-') && ! str_starts_with($code, 'GV-') ? Customer::where('ref_code', $code)->first() : null;
    }

    /** Teman baru = belum pernah punya nota lunas (dicek dari id pelanggan dan nomor WA). */
    public static function isNew(?Customer $friend, ?string $phone = null): bool
    {
        $phone = Erp::phone($phone ?: $friend?->phone);
        $ids = Customer::withTrashed()->when($phone, fn ($q) => $q->where('phone', $phone))->pluck('id')
            ->when($friend, fn ($c) => $c->push($friend->id))->unique();

        return $ids->isEmpty() || ! Transaction::whereIn('customer_id', $ids)->where('status', 'lunas')->exists();
    }

    /** Alasan kode tidak bisa dipakai, '' bila boleh. */
    public static function reason(Customer $referrer, ?Customer $friend, ?string $phone = null): string
    {
        if (! self::enabled()) {
            return 'program Ajak Teman sedang tidak aktif (Pengaturan › Saldo, cashback & voucher)';
        }
        $phone = Erp::phone($phone ?: $friend?->phone);
        if (($friend && $friend->id === $referrer->id) || ($phone && $phone === $referrer->phone)) {
            return 'kode milik pelanggan ini sendiri';
        }
        if (! self::isNew($friend, $phone)) {
            return 'hanya untuk pelanggan baru (kunjungan pertama)';
        }

        return '';
    }

    /** Promo sintetis untuk Calc (diskon kunjungan pertama teman). */
    public static function promo(Customer $referrer): array
    {
        $persen = self::cfg('erp_ref_friend_type') === 'persen';

        return ['id' => 'ref', 'name' => 'Ajak teman dari '.self::shortName($referrer->name), 'code' => $referrer->ref_code,
            'discount_type' => $persen ? 'persen' : 'nominal', 'value' => (float) self::cfg('erp_ref_friend_value'),
            'max_discount' => $persen ? (int) self::cfg('erp_ref_friend_max') : null, 'min_spend' => (int) self::cfg('erp_ref_min_spend'),
            'start_date' => null, 'end_date' => null, 'days' => null, 'time_from' => null, 'time_to' => null,
            'scope' => 'semua', 'scope_ids' => [], 'member_only' => false, 'member_tier_ids' => []];
    }

    /** Komisi pengajak (saldo) untuk nota teman ini; 0 bila kuota bulanan pengajak habis. */
    public static function rewardFor(Customer $referrer, int $sales): int
    {
        $max = (int) self::cfg('erp_ref_month_max');
        if ($max > 0 && Transaction::where('referrer_id', $referrer->id)->where('status', 'lunas')->where('referral_reward', '>', 0)
            ->whereBetween('trx_date', [today()->startOfMonth()->toDateString(), today()->toDateString()])->count() >= $max) {
            return 0;
        }
        if (self::cfg('erp_ref_reward_type') === 'persen') {
            $amount = (int) round($sales * (float) self::cfg('erp_ref_reward_value') / 100);

            return min($amount, (int) self::cfg('erp_ref_reward_max') ?: $amount);
        }

        return (int) self::cfg('erp_ref_reward_value');
    }

    /** Dipanggil di dalam transaksi DB checkout: catat pengajak & beri saldo. */
    public static function credit(Transaction $trx, Customer $referrer, int $sales): int
    {
        $reward = self::rewardFor($referrer, $sales);
        $trx->forceFill(['referrer_id' => $referrer->id, 'referral_reward' => $reward])->save();
        if ($reward > 0) {
            DB::table('balance_ledger')->insert(['customer_id' => $referrer->id, 'type' => 'referral', 'amount' => $reward, 'transaction_id' => $trx->id,
                'notes' => 'ajak teman: '.self::shortName($trx->customer_name).' ('.$trx->number.')', 'user_id' => auth()->id(), 'created_at' => now(), 'updated_at' => now()]);
        }

        return $reward;
    }

    /** Kabari pengajak lewat WA (bila diizinkan & jendela chat terbuka / bukan WA resmi). Gagal = diam saja. */
    public static function notify(Transaction $trx): void
    {
        if (! self::cfg('erp_ref_notify') || ! $trx->referral_reward || ! ($r = Customer::find($trx->referrer_id)) || $r->wa_opt_out || ! $r->phone) {
            return;
        }
        try {
            $c = WaConversation::firstOrCreate(['phone' => Sendwia::phone($r->phone)], ['name' => $r->name]);
            $open = $c->last_in_at && $c->last_in_at->gt(now()->subHours(23));
            if (! $open && Setting::get('cs_wa_official') !== false) {
                return; // WA resmi di luar 24 jam butuh template; info saldo tetap muncul di struk berikutnya
            }
            CsAi::send($c, 'Halo Kak '.self::shortName($r->name).' 🌿 Terima kasih sudah mengajak '.self::shortName($trx->customer_name).' ke Mauku. '
                .'Saldo Rp '.number_format($trx->referral_reward, 0, ',', '.').' sudah masuk dan bisa dipakai di kunjungan berikutnya. '
                .'Sisa saldo Kakak: Rp '.number_format(Loyalty::balance($r->id), 0, ',', '.').'.', 'referral');
        } catch (Throwable) {
        }
    }

    /** Baris untuk struk: kode milik pelanggan + manfaatnya. */
    public static function receiptLines(Transaction $t): array
    {
        if (! self::enabled() || ! $t->customer) {
            return [];
        }
        $friend = self::cfg('erp_ref_friend_type') === 'persen' ? rtrim(rtrim(number_format((float) self::cfg('erp_ref_friend_value'), 1, ',', ''), '0'), ',').'%' : 'Rp '.number_format((int) self::cfg('erp_ref_friend_value'), 0, ',', '.');
        $reward = self::cfg('erp_ref_reward_type') === 'persen' ? rtrim(rtrim(number_format((float) self::cfg('erp_ref_reward_value'), 1, ',', ''), '0'), ',').'% nota teman' : 'Rp '.number_format((int) self::cfg('erp_ref_reward_value'), 0, ',', '.');

        return ['Kode Ajak Teman: '.self::codeFor($t->customer), " Teman baru dapat diskon {$friend},", " Kakak dapat saldo {$reward}."];
    }

    /** "Rina S." (nama disingkat untuk pesan & laporan). */
    public static function shortName(?string $name): string
    {
        $p = preg_split('/\s+/', trim((string) $name)) ?: [];

        return trim(($p[0] ?? 'Kak').(isset($p[1]) ? ' '.mb_substr($p[1], 0, 1).'.' : ''));
    }

    /** Ringkasan bulan ini (untuk halaman Ajak Teman & agen). */
    public static function stats(?string $from = null): array
    {
        $from ??= today()->startOfMonth()->toDateString();
        $q = Transaction::where('status', 'lunas')->whereNotNull('referrer_id')->whereDate('trx_date', '>=', $from);

        return [
            'teman_baru' => (clone $q)->count(),
            'omzet_teman' => (int) (clone $q)->sum(DB::raw('total - topup_total')),
            'diskon_teman' => (int) (clone $q)->sum('promo_discount'),
            'saldo_pengajak' => (int) (clone $q)->sum('referral_reward'),
            'pengajak_aktif' => (clone $q)->distinct()->count('referrer_id'),
        ];
    }

    public static function assertUsable(Customer $referrer, ?Customer $friend, ?string $phone): void
    {
        if ($why = self::reason($referrer, $friend, $phone)) {
            throw new RuntimeException('Kode Ajak Teman '.$referrer->ref_code.' tidak berlaku: '.$why.'.');
        }
    }
}

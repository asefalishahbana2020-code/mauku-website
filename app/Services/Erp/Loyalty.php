<?php

namespace App\Services\Erp;

use App\Models\Customer;
use App\Models\CustomerMembership;
use App\Models\CustomerPackage;
use App\Models\GiftVoucher;
use App\Models\Promo;
use App\Models\Setting;
use App\Models\Transaction;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/** Saldo/deposit, member, paket pelanggan, promo, voucher hadiah. */
class Loyalty
{
    public static function balance(int $customerId): int
    {
        return (int) DB::table('balance_ledger')->where('customer_id', $customerId)->sum('amount');
    }

    public static function ledger(int $customerId, string $type, int $amount, ?int $trxId = null, ?string $notes = null): void
    {
        DB::table('balance_ledger')->insert(['customer_id' => $customerId, 'type' => $type, 'amount' => $amount, 'transaction_id' => $trxId,
            'notes' => $notes, 'user_id' => auth()->id(), 'created_at' => now(), 'updated_at' => now()]);
    }

    public static function membership(int $customerId): ?CustomerMembership
    {
        $d = today()->toDateString();

        return CustomerMembership::with('tier')->where('customer_id', $customerId)->where('status', 'aktif')
            ->whereDate('start_date', '<=', $d)->whereDate('end_date', '>=', $d)->orderByDesc('end_date')->first();
    }

    /** Paket aktif yang masih punya sisa sesi & belum kedaluwarsa. */
    public static function packages(int $customerId)
    {
        return CustomerPackage::with('items')->where('customer_id', $customerId)->where('status', 'aktif')
            ->whereDate('expires_on', '>=', today()->toDateString())->orderBy('expires_on')->get()
            ->filter(fn ($p) => $p->items->sum(fn ($i) => $i->remaining()) > 0)->values();
    }

    /** Aturan bonus top up: [{min, rate}] — dipakai yang min-nya terbesar yang terpenuhi. */
    public static function bonusFor(int $amount): array
    {
        $rule = collect(Setting::get('erp_topup_bonus') ?: [])->filter(fn ($r) => $amount >= (int) ($r['min'] ?? 0) && (float) ($r['rate'] ?? 0) > 0)
            ->sortByDesc(fn ($r) => (int) $r['min'])->first();

        return $rule ? ['rate' => (float) $rule['rate'], 'amount' => (int) round($amount * (float) $rule['rate'] / 100)] : ['rate' => 0, 'amount' => 0];
    }

    // ---------------- promo ----------------
    public static function info(?int $tierId): array
    {
        $n = now();

        return ['date' => $n->toDateString(), 'time' => $n->format('H:i'), 'weekday' => $n->dayOfWeek, 'tier_id' => $tierId];
    }

    /** Alasan promo tidak boleh dipakai (kuota / per pelanggan), '' bila boleh. */
    public static function limitReason(Promo $p, ?int $customerId): string
    {
        $uses = fn () => Transaction::where('promo_id', $p->id)->where('status', 'lunas');
        if ($p->quota && $uses()->count() >= $p->quota) {
            return 'kuota sudah habis';
        }
        if ($p->per_customer) {
            if (! $customerId) {
                return 'khusus pelanggan terdaftar — pilih pelanggan dulu';
            }
            if ($uses()->where('customer_id', $customerId)->count() >= $p->per_customer) {
                return 'pelanggan ini sudah memakai '.$p->per_customer.'x';
            }
        }

        return '';
    }

    /**
     * Promo otomatis yang aktif + promo kode (bila diketik). Kode yang tidak berlaku → RuntimeException.
     *
     * @return array{0: array, 1: array<int, Promo>} [daftar untuk Calc, model per id]
     */
    public static function promoCandidates(?string $code, ?int $customerId, array $items, array $info): array
    {
        $models = Promo::where('kind', 'otomatis')->where('active', true)->get()->filter(fn ($p) => ! self::limitReason($p, $customerId));
        $code = strtoupper(trim((string) $code));
        if ($code !== '') {
            $p = Promo::where('kind', 'kode')->where('code', $code)->first();
            if (! $p || ! $p->active) {
                throw new RuntimeException('Kode voucher "'.$code.'" tidak ditemukan / tidak aktif.');
            }
            $why = self::limitReason($p, $customerId) ?: Calc::promoAmount($p->toCalc(), $items, $info)['reason'];
            if ($why) {
                throw new RuntimeException('Voucher '.$code.' tidak berlaku: '.$why.'.');
            }
            $models->push($p);
        }

        return [$models->map->toCalc()->values()->all(), $models->keyBy('id')->all()];
    }

    // ---------------- voucher hadiah ----------------
    public static function newVoucherCode(): string
    {
        $alpha = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789'; // tanpa O/0, I/1
        do {
            $s = '';
            foreach (str_split(random_bytes(8)) as $b) {
                $s .= $alpha[ord($b) % strlen($alpha)];
            }
            $code = 'GV-'.substr($s, 0, 4).'-'.substr($s, 4);
        } while (GiftVoucher::where('code', $code)->exists());

        return $code;
    }

    /** Tukar voucher hadiah → saldo pelanggan. */
    public static function redeem(string $code, int $customerId): GiftVoucher
    {
        $v = GiftVoucher::where('code', strtoupper(trim($code)))->first() ?? throw new RuntimeException('Kode voucher hadiah tidak ditemukan.');
        if ($v->status === 'ditukar') {
            throw new RuntimeException('Voucher ini sudah ditukar'.($v->redeemer ? ' oleh '.$v->redeemer->name : '').' pada '.$v->redeemed_at?->translatedFormat('d M Y').'.');
        }
        if ($v->status !== 'aktif') {
            throw new RuntimeException('Voucher ini sudah dibatalkan.');
        }
        if ($v->expires_on->lt(today())) {
            throw new RuntimeException('Voucher sudah kedaluwarsa ('.$v->expires_on->translatedFormat('d M Y').').');
        }
        Customer::findOrFail($customerId);
        DB::transaction(function () use ($v, $customerId) {
            $v->update(['status' => 'ditukar', 'redeemed_at' => now(), 'redeemed_customer_id' => $customerId, 'redeemed_by' => auth()->id()]);
            self::ledger($customerId, 'voucher', $v->amount, null, 'voucher hadiah '.$v->code);
        });

        return $v;
    }
}

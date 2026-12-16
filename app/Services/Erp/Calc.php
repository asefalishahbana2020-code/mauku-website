<?php

namespace App\Services\Erp;

/**
 * Perhitungan total nota (salinan calc.js ERP lama, angka harus sama).
 * Item: ['type' => service|package|membership|topup|gift, 'price', 'qty', 'discount', 'treatment_id', 'category_id', 'package_item_id'].
 * topup & gift = deposit: tidak kena diskon/pajak, bukan penjualan.
 */
class Calc
{
    public static function lineTotal(array $it): int
    {
        $gross = (int) round((float) ($it['price'] ?? 0)) * max(1, (int) round((float) ($it['qty'] ?? 1)));

        return $gross - min($gross, max(0, (int) round((float) ($it['discount'] ?? 0))));
    }

    public static function type(array $it): string
    {
        return $it['type'] ?? 'service';
    }

    public static function isDeposit(array $it): bool
    {
        return in_array(self::type($it), ['topup', 'gift'], true);
    }

    /**
     * Potongan satu promo. $promo: discount_type persen|nominal, value, max_discount, min_spend, start_date, end_date,
     * days "1,2" (0=Minggu), time_from, time_to, scope semua|kategori|layanan, scope_ids[], member_only, member_tier_ids[].
     * $info: date Y-m-d, time H:i, weekday 0-6, tier_id.
     *
     * @return array{amount:int, lines:int[], reason:string}
     */
    public static function promoAmount(?array $promo, array $items, array $info): array
    {
        $no = fn ($r) => ['amount' => 0, 'lines' => [], 'reason' => $r];
        if (! $promo) {
            return $no('');
        }
        if (! empty($promo['start_date']) && $info['date'] < $promo['start_date']) {
            return $no('berlaku mulai '.$promo['start_date']);
        }
        if (! empty($promo['end_date']) && $info['date'] > $promo['end_date']) {
            return $no('masa berlaku sudah habis');
        }
        if (! empty($promo['days'])) {
            $days = array_map('intval', array_filter(explode(',', (string) $promo['days']), fn ($d) => $d !== ''));
            if ($days && ! in_array((int) $info['weekday'], $days, true)) {
                return $no('tidak berlaku hari ini');
            }
        }
        if (! empty($promo['time_from']) && $info['time'] < $promo['time_from']) {
            return $no('berlaku mulai jam '.$promo['time_from']);
        }
        if (! empty($promo['time_to']) && $info['time'] > $promo['time_to']) {
            return $no('berlaku sampai jam '.$promo['time_to']);
        }
        $tiers = $promo['member_tier_ids'] ?? [];
        if (! empty($promo['member_only']) && empty($info['tier_id'])) {
            return $no('khusus member');
        }
        if (! empty($promo['member_only']) && $tiers && ! in_array($info['tier_id'], $tiers)) {
            return $no('khusus tingkat member tertentu');
        }
        $ids = $promo['scope_ids'] ?? [];
        $lines = [];
        $eligible = 0;
        $sales = 0;
        foreach ($items as $i => $it) {
            if (self::isDeposit($it)) {
                continue;
            }
            $v = ! empty($it['package_item_id']) ? 0 : self::lineTotal($it);
            $sales += $v;
            if (! $v) {
                continue;
            }
            $t = self::type($it);
            $scope = $promo['scope'] ?? 'semua';
            $ok = match ($scope) {
                'layanan' => $t === 'service' && in_array($it['treatment_id'] ?? null, $ids),
                'kategori' => $t === 'service' && in_array($it['category_id'] ?? null, $ids),
                default => true,
            };
            if ($ok) {
                $lines[] = $i;
                $eligible += $v;
            }
        }
        if (! $eligible) {
            return $no('tidak ada layanan yang termasuk promo');
        }
        if (! empty($promo['min_spend']) && $sales < $promo['min_spend']) {
            return $no('minimal belanja Rp '.number_format($promo['min_spend'], 0, ',', '.'));
        }
        $persen = ($promo['discount_type'] ?? '') === 'persen';
        $amount = $persen ? (int) round($eligible * (float) ($promo['value'] ?? 0) / 100) : (int) round((float) ($promo['value'] ?? 0));
        if ($persen && ! empty($promo['max_discount'])) {
            $amount = min($amount, (int) $promo['max_discount']);
        }

        return ['amount' => max(0, min($amount, $eligible)), 'lines' => $lines, 'reason' => ''];
    }

    /** Satu promo dengan potongan terbesar (promo tidak digabung). */
    public static function bestPromo(array $promos, array $items, array $info): ?array
    {
        $best = null;
        foreach ($promos as $p) {
            $r = self::promoAmount($p, $items, $info);
            if ($r['amount'] > 0 && (! $best || $r['amount'] > $best['amount'])) {
                $best = ['promo' => $p] + $r;
            }
        }

        return $best;
    }

    /**
     * @param  array  $taxes  [['name','rate','inclusive']]
     * @param  array|null  $promo  hasil bestPromo
     */
    public static function calculate(array $items, int $discount, array $taxes = [], ?array $promo = null): array
    {
        $items = array_values($items);
        $lines = array_map([self::class, 'lineTotal'], $items);
        $serviceSub = $salesSub = $topup = 0;
        foreach ($items as $i => $it) {
            if (self::isDeposit($it)) {
                $topup += $lines[$i];
            } else {
                $salesSub += $lines[$i];
            }
            if (self::type($it) === 'service') {
                $serviceSub += $lines[$i];
            }
        }
        $promoLines = $promo && $promo['amount'] > 0 ? $promo['lines'] : [];
        $promoSub = array_sum(array_map(fn ($i) => $lines[$i], $promoLines));
        $promoDiscount = $promoLines ? min((int) round($promo['amount']), $promoSub, $salesSub) : 0;
        $disc = min($salesSub - $promoDiscount, max(0, $discount));
        $base = $salesSub - $promoDiscount - $disc;

        $active = array_values(array_filter($taxes, fn ($t) => (float) ($t['rate'] ?? 0) > 0));
        $inclRate = array_sum(array_map(fn ($t) => (float) $t['rate'], array_filter($active, fn ($t) => ! empty($t['inclusive']))));
        $dpp = $inclRate ? (int) round($base * 100 / (100 + $inclRate)) : $base;
        $taxLines = $base > 0 ? array_map(fn ($t) => [
            'name' => $t['name'], 'rate' => (float) $t['rate'], 'inclusive' => ! empty($t['inclusive']),
            'base' => $dpp, 'amount' => (int) round($dpp * (float) $t['rate'] / 100),
        ], $active) : [];
        $added = array_sum(array_map(fn ($l) => $l['inclusive'] ? 0 : $l['amount'], $taxLines));

        // Dasar komisi per layanan: setelah diskon item, promo (baris yang kena) & diskon nota (proporsional), tanpa pajak.
        $afterPromo = $salesSub - $promoDiscount;
        $commissionBase = [];
        foreach ($items as $i => $it) {
            if (self::type($it) !== 'service') {
                $commissionBase[$i] = 0;

                continue;
            }
            $v = $lines[$i];
            if ($promoDiscount && in_array($i, $promoLines, true)) {
                $v -= (int) round($promoDiscount * $lines[$i] / $promoSub);
            }
            if ($afterPromo > 0) {
                $v -= (int) round($disc * $v / $afterPromo);
            }
            if ($inclRate) {
                $v = (int) round($v * 100 / (100 + $inclRate));
            }
            $commissionBase[$i] = max(0, $v);
        }

        return [
            'subtotal' => $salesSub + $topup, 'sales_subtotal' => $salesSub, 'promo_discount' => $promoDiscount, 'discount' => $disc,
            'base' => $base, 'dpp' => $dpp, 'taxes' => $taxLines, 'tax_added' => $added, 'topup' => $topup,
            'sales_total' => $base + $added, 'total' => $base + $added + $topup, 'commission_base' => $commissionBase,
        ];
    }

    /** Cashback ke saldo: persen dari belanja yang dibayar uang (bukan saldo), sebelum pajak. */
    public static function cashbackAmount(array $calc, int $saldoPaid, float $rate): int
    {
        if ($rate <= 0) {
            return 0;
        }

        return (int) floor(max(0, min($calc['base'], $calc['sales_total'] - $saldoPaid)) * $rate / 100);
    }
}

<?php

namespace App\Services\Erp;

use App\Models\Booking;
use App\Models\Customer;
use App\Models\CustomerMembership;
use App\Models\CustomerPackage;
use App\Models\CustomerPackageItem;
use App\Models\Employee;
use App\Models\GiftVoucher;
use App\Models\MembershipTier;
use App\Models\Package;
use App\Models\Promo;
use App\Models\Setting;
use App\Models\Shift;
use App\Models\Transaction;
use App\Models\Treatment;
use App\Models\Visit;
use App\Support\Erp;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/** Kasir: buka/tutup laci, simpan nota, batalkan nota, teks struk WhatsApp. */
class Pos
{
    public static function taxes(): array
    {
        $rate = (float) Setting::get('erp_tax_rate', 0);

        return $rate > 0 ? [['name' => Setting::get('erp_tax_name') ?: 'Pajak', 'rate' => $rate, 'inclusive' => (bool) Setting::get('erp_tax_inclusive')]] : [];
    }

    public static function open(int $openingCash): Shift
    {
        if (Shift::current()) {
            throw new RuntimeException('Kasir sudah dibuka.');
        }

        return Shift::create(['user_id' => auth()->id(), 'opened_at' => now(), 'opening_cash' => max(0, $openingCash)]);
    }

    /** Ringkasan laci: total per metode, tunai seharusnya = modal + tunai masuk. */
    public static function summary(Shift $s): array
    {
        $paid = Transaction::where('shift_id', $s->id)->where('status', 'lunas');
        $byMethod = DB::table('payments')->join('transactions', 'transactions.id', '=', 'payments.transaction_id')
            ->where('transactions.shift_id', $s->id)->where('transactions.status', 'lunas')
            ->groupBy('payments.method')->selectRaw('payments.method AS m, SUM(payments.amount) AS amt')->pluck('amt', 'm')->map(fn ($v) => (int) $v)->all();
        // uang yang diambil / ditambah ke laci kasir (dicatat di Keuangan dengan "dari laci kasir")
        $drawer = DB::table('cash_entries')->where('shift_id', $s->id)->where('account', 'kas')->get(['type', 'amount']);
        $cashOut = (int) $drawer->whereIn('type', ['pengeluaran', 'setor', 'prive'])->sum('amount') - (int) $drawer->whereIn('type', ['pemasukan', 'modal'])->sum('amount');

        return [
            'count' => (clone $paid)->count(), 'total' => (int) (clone $paid)->sum('total'),
            'voided' => Transaction::where('shift_id', $s->id)->where('status', 'batal')->count(),
            'methods' => collect(Transaction::METHODS)->map(fn ($l, $m) => $byMethod[$m] ?? 0)->all(),
            'cash_out' => $cashOut,
            'expected_cash' => $s->opening_cash + ($byMethod['tunai'] ?? 0) - $cashOut,
        ];
    }

    public static function close(int $counted, ?string $notes): array
    {
        $s = Shift::current() ?? throw new RuntimeException('Kasir belum dibuka.');
        $sum = self::summary($s);
        $s->update(['closed_at' => now(), 'closing_cash' => max(0, $counted), 'expected_cash' => $sum['expected_cash'], 'notes' => $notes]);

        return $sum + ['difference' => $counted - $sum['expected_cash']];
    }

    /** Nomor urut per hari: INV-YYMMDD-0001. */
    public static function nextNumber(): string
    {
        $date = today()->toDateString();
        DB::table('erp_sequences')->insertOrIgnore(['key' => 'invoice', 'date' => $date, 'last' => 0]);
        DB::table('erp_sequences')->where(['key' => 'invoice', 'date' => $date])->increment('last');
        $n = DB::table('erp_sequences')->where(['key' => 'invoice', 'date' => $date])->value('last');

        return (Setting::get('erp_invoice_prefix') ?: 'INV').'-'.today()->format('ymd').'-'.str_pad((string) $n, 4, '0', STR_PAD_LEFT);
    }

    public const TYPES = ['service' => 'Layanan', 'package' => 'Beli paket', 'membership' => 'Beli / perpanjang member', 'topup' => 'Top up saldo', 'gift' => 'Voucher hadiah'];

    /**
     * Item keranjang → baris siap hitung.
     * Baris: type, treatment_id, use_package_item_id, package_id, tier_id, therapist_id, qty, price, discount.
     */
    public static function location(array $data): string
    {
        return ($data['location'] ?? 'store') === 'home' ? 'home' : 'store';
    }

    public static function lines(array $rows, ?Customer $customer = null, bool $canOverridePrice = true, string $location = 'store'): array
    {
        $out = [];
        $pkgUse = [];
        foreach (array_values($rows) as $i => $r) {
            $type = $r['type'] ?? 'service';
            $row = 'baris '.($i + 1);
            if (in_array($type, ['package', 'membership', 'topup'], true) && ! $customer) {
                throw new RuntimeException(self::TYPES[$type].' harus untuk pelanggan terdaftar. Pilih pelanggan dulu.');
            }
            $ther = ! empty($r['therapist_id']) ? Employee::find($r['therapist_id']) : null;
            $qty = max(1, min(100, (int) ($r['qty'] ?? 1)));
            if ($type === 'service') {
                $t = Treatment::find($r['treatment_id'] ?? null) ?? throw new RuntimeException('Pilih layanan di '.$row.'.');
                if ($location === 'home' && ! $t->home_care) {
                    throw new RuntimeException($t->name.' tidak tersedia untuk home care.');
                }
                $base = ['type' => 'service', 'treatment_id' => $t->id, 'category_id' => $t->category_id, 'therapist_id' => $ther?->id, 'qty' => $qty];
                if (! empty($r['use_package_item_id'])) {
                    $cpi = CustomerPackageItem::with('customerPackage')->find($r['use_package_item_id']);
                    $cp = $cpi?->customerPackage;
                    if (! $cpi || ! $customer || $cp->customer_id !== $customer->id || $cp->status !== 'aktif') {
                        throw new RuntimeException('Paket untuk '.$t->name.' tidak ditemukan.');
                    }
                    if ($cp->expires_on->lt(today())) {
                        throw new RuntimeException('Paket untuk '.$t->name.' sudah kedaluwarsa ('.$cp->expires_on->translatedFormat('d M Y').').');
                    }
                    if ($cpi->treatment_id !== $t->id) {
                        throw new RuntimeException('Paket tidak berlaku untuk '.$t->name.'.');
                    }
                    $pkgUse[$cpi->id] = ($pkgUse[$cpi->id] ?? 0) + $qty;
                    if ($cpi->remaining() < $pkgUse[$cpi->id]) {
                        throw new RuntimeException('Sisa sesi paket '.$t->name.' tidak cukup.');
                    }
                    $out[] = $base + ['name' => $t->name.' (pakai paket)', 'price' => 0, 'discount' => 0, 'package_item_id' => $cpi->id, 'unit_value' => $cpi->unit_value];

                    continue;
                }
                $price = $t->priceFor($location);
                if (isset($r['price']) && $r['price'] !== '' && $r['price'] !== null && (int) $r['price'] !== $price) {
                    if (! $canOverridePrice) {
                        throw new RuntimeException('Hanya owner/admin yang boleh mengubah harga.');
                    }
                    $price = max(0, (int) $r['price']);
                }
                $out[] = $base + ['name' => $t->name, 'price' => $price, 'discount' => min($price * $qty, max(0, (int) ($r['discount'] ?? 0)))];
            } elseif ($type === 'package') {
                $pkg = Package::with('items.treatment')->where('active', true)->find($r['package_id'] ?? null) ?? throw new RuntimeException('Pilih paket di '.$row.'.');
                if ($pkg->items->isEmpty()) {
                    throw new RuntimeException('Paket '.$pkg->name.' belum berisi layanan.');
                }
                $out[] = ['type' => 'package', 'pkg' => $pkg, 'ref_id' => $pkg->id, 'name' => 'Paket: '.$pkg->name, 'therapist_id' => null, 'qty' => 1, 'price' => $pkg->price, 'discount' => 0];
            } elseif ($type === 'membership') {
                $tier = MembershipTier::where('active', true)->find($r['tier_id'] ?? null) ?? throw new RuntimeException('Pilih tingkat member di '.$row.'.');
                $out[] = ['type' => 'membership', 'tier' => $tier, 'ref_id' => $tier->id, 'name' => 'Member '.$tier->name.' ('.$tier->validity_days.' hari)', 'therapist_id' => null, 'qty' => 1, 'price' => $tier->price, 'discount' => 0];
            } elseif ($type === 'topup') {
                $amount = (int) ($r['price'] ?? 0);
                if ($amount < 10000) {
                    throw new RuntimeException('Nominal top up minimal Rp 10.000.');
                }
                $bonus = Loyalty::bonusFor($amount);
                $out[] = ['type' => 'topup', 'bonus' => $bonus, 'name' => $bonus['amount'] ? 'Top up saldo (+ bonus '.Erp::rp($bonus['amount']).')' : 'Top up saldo', 'therapist_id' => null, 'qty' => 1, 'price' => $amount, 'discount' => 0];
            } elseif ($type === 'gift') {
                $amount = (int) ($r['price'] ?? 0);
                if ($amount < 10000) {
                    throw new RuntimeException('Nilai voucher hadiah minimal Rp 10.000.');
                }
                $out[] = ['type' => 'gift', 'name' => 'Voucher hadiah '.Erp::rp($amount), 'therapist_id' => null, 'qty' => min($qty, 50), 'price' => $amount, 'discount' => 0];
            } else {
                throw new RuntimeException('Jenis item '.$row.' tidak dikenal.');
            }
        }
        if (collect($out)->where('type', 'membership')->count() > 1) {
            throw new RuntimeException('Hanya boleh satu pembelian member per nota.');
        }

        return $out;
    }

    /**
     * Hitung nota lengkap (dipakai layar kasir & saat simpan): promo terbaik, pajak, cashback.
     *
     * @return array{items: array, calc: array, promo: ?array, promoModel: ?Promo, tier: ?MembershipTier, cashbackRate: float}
     */
    public static function quote(array $data, ?Customer $customer, bool $canOverridePrice = true): array
    {
        $items = self::lines($data['items'] ?? [], $customer, $canOverridePrice, self::location($data));
        $newTier = collect($items)->firstWhere('type', 'membership')['tier'] ?? null; // member yang dibeli di nota ini langsung berlaku
        $tier = $newTier ?? ($customer ? Loyalty::membership($customer->id)?->tier : null);
        $info = Loyalty::info($tier?->id);
        $code = $data['promo_code'] ?? null;
        // Kode Ajak Teman (milik pelanggan lain) diisi di kolom yang sama dengan kode voucher
        if ($referrer = Referral::find($code)) {
            Referral::assertUsable($referrer, $customer, $data['customer_phone'] ?? null);
            $code = null;
        }
        [$promos, $models] = Loyalty::promoCandidates($code, $customer?->id, $items, $info);
        if ($referrer) {
            $promos[] = Referral::promo($referrer);
        }
        $promo = Calc::bestPromo($promos, $items, $info);
        $calc = Calc::calculate($items, (int) ($data['discount'] ?? 0), self::taxes(), $promo);
        $rate = $customer ? ($tier ? (float) $tier->cashback_rate : (float) Setting::get('erp_cashback_default', 0)) : 0;

        $isRef = $promo && $promo['promo']['id'] === 'ref';
        $model = $promo && ! $isRef ? ($models[$promo['promo']['id']] ?? null) : null;

        return ['items' => $items, 'calc' => $calc, 'promo' => $promo, 'promoModel' => $model,
            'promoLabel' => $isRef ? $promo['promo']['name'].' ('.$promo['promo']['code'].')' : $model?->label(),
            'referrer' => $referrer, 'tier' => $tier, 'cashbackRate' => $rate];
    }

    /**
     * Simpan nota. $data: customer_id | customer_name, booking_id, items[], discount, promo_code, payments[{method, amount, reference}], notes.
     *
     * @throws RuntimeException
     */
    public static function checkout(array $data, bool $canOverridePrice = true): Transaction
    {
        $shift = Shift::current() ?? throw new RuntimeException('Kasir belum dibuka. Klik "Buka kasir" dulu.');
        if (empty($data['items'])) {
            throw new RuntimeException('Keranjang masih kosong.');
        }
        $customer = ! empty($data['customer_id']) ? Customer::find($data['customer_id']) : null;
        $booking = ! empty($data['booking_id']) ? Booking::find($data['booking_id']) : null;
        if ($booking?->transaction_id) {
            throw new RuntimeException('Booking ini sudah dibayar.');
        }
        $customer ??= $booking?->customer;
        // Wajib nama + nomor WhatsApp (nota, survei kepuasan, pengingat kembali)
        $phone = Erp::phone($customer?->phone ?: ($data['customer_phone'] ?? null) ?: $booking?->customer_phone);
        $name = trim((string) ($customer?->name ?: ($data['customer_name'] ?? null) ?: $booking?->customer_name));
        if (! $phone || strlen($phone) < 10 || $name === '' || mb_strtolower($name) === 'umum') {
            throw new RuntimeException('Isi nama dan nomor WhatsApp pelanggan (wajib untuk nota & survei kepuasan).');
        }
        if (! $customer) {
            $customer = Customer::where('phone', $phone)->first() ?? Customer::create(['name' => $name, 'phone' => $phone, 'source' => $booking ? null : 'datang langsung']);
        } elseif (! $customer->phone) {
            $customer->update(['phone' => $phone]);
        }
        if ($booking && ! $booking->customer_id) {
            $booking->customer_id = $customer->id;
        }
        if ($booking) {
            // Tempat layanan mengikuti booking (home care tidak bisa ditagih harga outlet, dan sebaliknya)
            $data['location'] = $booking->location === 'home' ? 'home' : 'store';
        }
        $q = self::quote($data, $customer, $canOverridePrice);
        ['items' => $items, 'calc' => $calc, 'promoModel' => $promoModel] = $q;

        $pays = collect($data['payments'] ?? [])->map(function ($p) {
            if (! isset(Transaction::METHODS[$p['method'] ?? ''])) {
                throw new RuntimeException('Pilih metode pembayaran.');
            }

            return ['method' => $p['method'], 'amount' => max(0, (int) ($p['amount'] ?? 0)), 'reference' => $p['reference'] ?? null];
        })->filter(fn ($p) => $p['amount'] > 0)->values();
        $paid = $pays->sum('amount');
        $nonCash = $pays->where('method', '!=', 'tunai')->sum('amount');
        $cash = $paid - $nonCash;
        if ($paid < $calc['total']) {
            throw new RuntimeException('Pembayaran kurang '.Erp::rp($calc['total'] - $paid).'.');
        }
        if ($nonCash > $calc['total']) {
            throw new RuntimeException('Pembayaran non-tunai melebihi total. Kembalian hanya bisa dari uang tunai.');
        }
        $change = $paid - $calc['total'];
        if ($change > $cash) {
            throw new RuntimeException('Kembalian melebihi uang tunai.');
        }
        $saldoPaid = $pays->where('method', 'saldo')->sum('amount');
        if ($saldoPaid) {
            if (! $customer) {
                throw new RuntimeException('Bayar pakai saldo harus memilih pelanggan.');
            }
            if ($saldoPaid > ($bal = Loyalty::balance($customer->id))) {
                throw new RuntimeException('Saldo tidak cukup (sisa saldo '.Erp::rp($bal).').');
            }
            if ($saldoPaid > $calc['sales_total']) {
                throw new RuntimeException('Saldo tidak bisa dipakai untuk membayar top up / voucher hadiah.');
            }
        }
        $cashback = $customer ? Calc::cashbackAmount($calc, $saldoPaid, $q['cashbackRate']) : 0;

        $trx = DB::transaction(function () use ($data, $shift, $items, $customer, $booking, $calc, $pays, $paid, $change, $promoModel, $saldoPaid, $cashback, $q) {
            $trx = Transaction::create([
                'number' => self::nextNumber(), 'trx_date' => today(), 'location' => self::location($data), 'customer_id' => $customer?->id,
                'customer_name' => $customer?->name ?: (trim((string) ($data['customer_name'] ?? '')) ?: ($booking?->customer_name ?: 'Umum')),
                'booking_id' => $booking?->id, 'shift_id' => $shift->id, 'cashier_id' => auth()->id(),
                'subtotal' => $calc['subtotal'], 'discount' => $calc['discount'], 'tax_total' => $calc['tax_added'], 'topup_total' => $calc['topup'],
                'total' => $calc['total'], 'paid' => $paid, 'change_amount' => $change, 'status' => 'lunas', 'notes' => $data['notes'] ?? null,
                'promo_id' => $calc['promo_discount'] ? $promoModel?->id : null, 'promo_name' => $calc['promo_discount'] ? $q['promoLabel'] : null,
                'promo_discount' => $calc['promo_discount'], 'cashback' => $cashback,
            ]);
            $today = today()->toDateString();
            foreach ($items as $i => $it) {
                $base = 0;
                $rate = null;
                if ($it['type'] === 'service' && $it['therapist_id']) {
                    $base = ! empty($it['package_item_id']) ? $it['unit_value'] * $it['qty'] : ($calc['commission_base'][$i] ?? 0);
                    $rate = Commission::rateAt($it['therapist_id'], $today);
                }
                $trx->items()->create([
                    'item_type' => $it['type'], 'treatment_id' => $it['treatment_id'] ?? null, 'ref_id' => $it['ref_id'] ?? null,
                    'package_item_id' => $it['package_item_id'] ?? null, 'name' => $it['name'], 'therapist_id' => $it['therapist_id'],
                    'qty' => $it['qty'], 'price' => $it['price'], 'discount' => $it['discount'], 'total' => Calc::lineTotal($it),
                    'commission_base' => $base, 'commission_rate' => $rate, 'commission_amount' => $rate ? (int) round($base * $rate / 100) : 0,
                ]);
                if (! empty($it['package_item_id'])) {
                    CustomerPackageItem::whereKey($it['package_item_id'])->increment('qty_used', $it['qty']);
                }
                if ($it['type'] === 'package') {
                    // nilai per sesi = harga paket dibagi proporsional terhadap harga normal layanan
                    $pkg = $it['pkg'];
                    $cp = CustomerPackage::create(['customer_id' => $customer->id, 'package_id' => $pkg->id, 'name' => $pkg->name, 'price' => $pkg->price,
                        'expires_on' => today()->addDays($pkg->validity_days), 'transaction_id' => $trx->id, 'status' => 'aktif']);
                    $normal = $pkg->items->sum(fn ($p) => ($p->treatment?->price ?? 0) * $p->qty);
                    $sessions = $pkg->items->sum('qty');
                    foreach ($pkg->items as $p) {
                        $cp->items()->create(['treatment_id' => $p->treatment_id, 'service_name' => $p->treatment?->name ?? '-', 'qty_total' => $p->qty,
                            'unit_value' => $normal ? (int) round($pkg->price * ($p->treatment?->price ?? 0) / $normal) : (int) round($pkg->price / max(1, $sessions))]);
                    }
                }
                if ($it['type'] === 'membership') {
                    CustomerMembership::where('customer_id', $customer->id)->where('status', 'aktif')->update(['status' => 'diganti', 'replaced_by' => $trx->id]);
                    CustomerMembership::create(['customer_id' => $customer->id, 'tier_id' => $it['tier']->id, 'tier_name' => $it['tier']->name,
                        'start_date' => today(), 'end_date' => today()->addDays($it['tier']->validity_days), 'transaction_id' => $trx->id, 'status' => 'aktif']);
                }
                if ($it['type'] === 'topup') {
                    Loyalty::ledger($customer->id, 'topup', $it['price'], $trx->id);
                    if ($it['bonus']['amount']) {
                        Loyalty::ledger($customer->id, 'bonus', $it['bonus']['amount'], $trx->id, 'bonus '.$it['bonus']['rate'].'%');
                    }
                }
                if ($it['type'] === 'gift') {
                    for ($k = 0; $k < $it['qty']; $k++) {
                        GiftVoucher::create(['code' => Loyalty::newVoucherCode(), 'amount' => $it['price'], 'sold_transaction_id' => $trx->id,
                            'buyer_customer_id' => $customer?->id, 'expires_on' => today()->addDays((int) Setting::get('erp_gift_voucher_days', 365) ?: 365), 'status' => 'aktif']);
                    }
                }
            }
            Stock::useFor($trx);
            if ($saldoPaid) {
                Loyalty::ledger($customer->id, 'pakai', -$saldoPaid, $trx->id);
            }
            if ($cashback) {
                Loyalty::ledger($customer->id, 'cashback', $cashback, $trx->id, 'cashback '.$q['cashbackRate'].'%');
            }
            if ($q['referrer']) {
                Referral::credit($trx, $q['referrer'], (int) $calc['sales_total']);
            }
            foreach ($calc['taxes'] as $t) {
                $trx->taxes()->create($t);
            }
            // Simpan pembayaran bersih (tunai dikurangi kembalian) agar total per metode = total nota.
            foreach ($pays as $p) {
                $amount = $p['method'] === 'tunai' ? $p['amount'] - $change : $p['amount'];
                if ($amount > 0) {
                    $trx->payments()->create(['method' => $p['method'], 'amount' => $amount, 'reference' => $p['reference']]);
                }
            }
            if ($booking) {
                $booking->update(['status' => 'selesai', 'transaction_id' => $trx->id, 'customer_id' => $booking->customer_id ?? $customer?->id]);
            }

            return $trx;
        });

        self::sendAdConversion($trx);
        if ($trx->referral_reward) {
            Referral::notify($trx);
        }
        try {
            Survey::queue($trx);
        } catch (\Throwable $e) {
            report($e);
        }

        return $trx;
    }

    /** Booking dari iklan (kode web MK-…) → kirim Purchase ke Meta/TikTok & masuk CSV Google Ads, nilai = total nota. */
    public static function sendAdConversion(Transaction $trx): void
    {
        $code = $trx->booking?->lead_code;
        if (! $code || ! ($visit = Visit::where('lead_code', $code)->first())) {
            return;
        }
        try {
            $visit->markBooked($trx->total, 'Nota '.$trx->number, $trx->customer?->phone ?? $trx->booking?->customer_phone);
        } catch (\Throwable $e) {
            Log::warning('Konversi iklan dari nota gagal: '.$e->getMessage());
        }
    }

    /** Batalkan nota: semua efeknya dibalik (sesi paket, paket/member/voucher yang dibeli, saldo, booking). */
    public static function void(Transaction $t, string $reason): void
    {
        if ($t->status === 'batal') {
            throw new RuntimeException('Nota sudah dibatalkan.');
        }
        if (trim($reason) === '') {
            throw new RuntimeException('Isi alasan pembatalan.');
        }
        if ($p = Commission::closedFor($t->trx_date)) {
            throw new RuntimeException('Periode komisi '.Carbon::parse($p->period_from)->translatedFormat('d M').' – '.Carbon::parse($p->period_to)->translatedFormat('d M Y').' sudah ditutup. Buka kembali periode di menu Komisi bila perlu.');
        }
        if ($t->items()->whereNotNull('payout_id')->exists()) {
            throw new RuntimeException('Komisi dari nota ini sudah dibayarkan ke terapis. Nota tidak bisa dibatalkan.');
        }
        $soldPkgs = CustomerPackage::with('items')->where('transaction_id', $t->id)->where('status', 'aktif')->get();
        foreach ($soldPkgs as $p) {
            if ($used = $p->items->sum('qty_used')) {
                throw new RuntimeException('Paket "'.$p->name.'" dari nota ini sudah dipakai '.$used.' sesi. Batalkan dulu nota pemakaiannya.');
            }
        }
        if ($g = GiftVoucher::where('sold_transaction_id', $t->id)->where('status', 'ditukar')->first()) {
            throw new RuntimeException('Voucher hadiah '.$g->code.' dari nota ini sudah ditukar pelanggan. Nota tidak bisa dibatalkan.');
        }
        $entries = DB::table('balance_ledger')->where('transaction_id', $t->id)->where('type', '<>', 'batal')->get();
        // hanya saldo milik pelanggan nota ini; komisi Ajak Teman milik pengajak ikut ditarik (saldo pengajak boleh minus)
        $net = (int) $entries->where('customer_id', $t->customer_id)->sum('amount');
        if ($t->customer_id && $net > 0 && Loyalty::balance($t->customer_id) - $net < 0) {
            throw new RuntimeException('Saldo dari nota ini (top up / cashback) sudah terpakai pelanggan, sehingga nota tidak bisa dibatalkan.');
        }
        DB::transaction(function () use ($t, $reason, $soldPkgs, $entries) {
            $t->update(['status' => 'batal', 'void_reason' => mb_substr($reason, 0, 300), 'voided_by' => auth()->id(), 'voided_at' => now()]);
            foreach ($t->items()->whereNotNull('package_item_id')->get() as $i) {
                $cpi = CustomerPackageItem::find($i->package_item_id);
                $cpi?->update(['qty_used' => max(0, $cpi->qty_used - $i->qty)]);
            }
            CustomerPackage::whereIn('id', $soldPkgs->pluck('id'))->update(['status' => 'batal']);
            CustomerMembership::where('transaction_id', $t->id)->where('status', 'aktif')->update(['status' => 'batal']);
            CustomerMembership::where('replaced_by', $t->id)->where('status', 'diganti')->update(['status' => 'aktif', 'replaced_by' => null]);
            GiftVoucher::where('sold_transaction_id', $t->id)->where('status', 'aktif')->update(['status' => 'batal']);
            foreach ($entries as $e) {
                Loyalty::ledger($e->customer_id, 'batal', -$e->amount, $t->id, 'pembatalan '.$t->number);
            }
            Stock::reverse($t);
            if ($t->booking_id) {
                Booking::whereKey($t->booking_id)->update(['status' => 'datang', 'transaction_id' => null]);
            }
        });
    }

    /** Struk digital (teks) untuk WhatsApp. */
    public static function receiptText(Transaction $t): string
    {
        $t->loadMissing(['items.therapist', 'payments', 'taxes']);
        $w = 30;
        $ln = fn ($a, $b) => $a.str_repeat(' ', max(1, $w - mb_strlen($a) - mb_strlen($b))).$b;
        $n = fn ($v) => number_format((int) $v, 0, ',', '.');
        $out = [(Setting::get('brand_name') ?: 'Mauku').' Salon & Spa', 'No: '.$t->number, 'Tgl: '.$t->created_at->translatedFormat('d M Y H:i'), ...($t->location === 'home' ? ['Layanan: Home Care'] : []), str_repeat('-', $w)];
        foreach ($t->items as $i) {
            $out[] = $i->name.($i->therapist ? ' ('.$i->therapist->name.')' : '');
            $out[] = $ln(' '.$i->qty.' x '.$n($i->price), $n($i->price * $i->qty));
            if ($i->discount) {
                $out[] = $ln('  diskon', '-'.$n($i->discount));
            }
            if ($i->package_item_id && ($cpi = CustomerPackageItem::find($i->package_item_id))) {
                $out[] = '  sisa paket: '.$cpi->remaining().' sesi';
            }
        }
        $out[] = str_repeat('-', $w);
        $out[] = $ln('Subtotal', $n($t->subtotal - $t->topup_total));
        if ($t->promo_discount) {
            $out[] = $ln('Promo', '-'.$n($t->promo_discount));
            $out[] = '  '.$t->promo_name;
        }
        if ($t->discount) {
            $out[] = $ln('Diskon', '-'.$n($t->discount));
        }
        foreach ($t->taxes as $x) {
            $out[] = $ln($x->name.' '.rtrim(rtrim(number_format($x->rate, 2, ',', ''), '0'), ',').'%'.($x->inclusive ? ' (termasuk)' : ''), $n($x->amount));
        }
        if ($t->topup_total) {
            $out[] = $ln('Top up saldo', $n($t->topup_total));
        }
        $out[] = $ln('TOTAL', 'Rp '.$n($t->total));
        foreach ($t->payments as $p) {
            $out[] = $ln($p->label(), $n($p->method === 'tunai' ? $p->amount + $t->change_amount : $p->amount));
        }
        if ($t->change_amount) {
            $out[] = $ln('Kembali', $n($t->change_amount));
        }
        if ($t->cashback) {
            $out[] = $ln('Cashback ke saldo', '+'.$n($t->cashback));
        }
        if ($t->customer_id && ($t->topup_total || $t->cashback || $t->payments->contains('method', 'saldo'))) {
            $out[] = $ln('Sisa saldo', $n(Loyalty::balance($t->customer_id)));
        }
        $gifts = GiftVoucher::where('sold_transaction_id', $t->id)->get();
        if ($gifts->isNotEmpty()) {
            $out[] = str_repeat('-', $w);
            $out[] = 'Kode voucher hadiah:';
            foreach ($gifts as $g) {
                $out[] = ' '.$g->code.'  '.$n($g->amount);
                $out[] = '  berlaku s/d '.$g->expires_on->translatedFormat('d M Y');
            }
        }
        if ($ref = Referral::receiptLines($t)) {
            $out[] = str_repeat('-', $w);
            array_push($out, ...$ref);
        }
        if ($f = Setting::get('erp_receipt_footer')) {
            $out[] = str_repeat('-', $w);
            $out[] = $f;
        }

        return implode("\n", $out);
    }

    public static function receiptWa(Transaction $t): ?string
    {
        $phone = $t->customer?->phone ?? $t->booking?->customer_phone;

        return Erp::wa($phone, 'Terima kasih Kak '.$t->customer_name." atas kunjungannya 🌿\n\n```\n".self::receiptText($t)."\n```");
    }
}

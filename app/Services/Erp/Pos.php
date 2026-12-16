<?php

namespace App\Services\Erp;

use App\Models\Booking;
use App\Models\Customer;
use App\Models\Employee;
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
        $cashOut = 0; // pengeluaran dari laci: tahap Keuangan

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

    /** Item keranjang → baris siap hitung. */
    public static function lines(array $rows, bool $canOverridePrice = true): array
    {
        $out = [];
        foreach (array_values($rows) as $i => $r) {
            $t = Treatment::find($r['treatment_id'] ?? null) ?? throw new RuntimeException('Pilih layanan di baris '.($i + 1).'.');
            $qty = max(1, min(100, (int) ($r['qty'] ?? 1)));
            $price = $t->price;
            if (isset($r['price']) && $r['price'] !== '' && (int) $r['price'] !== (int) $t->price) {
                if (! $canOverridePrice) {
                    throw new RuntimeException('Hanya owner/admin yang boleh mengubah harga.');
                }
                $price = max(0, (int) $r['price']);
            }
            $ther = ! empty($r['therapist_id']) ? Employee::find($r['therapist_id']) : null;
            $out[] = [
                'type' => 'service', 'treatment_id' => $t->id, 'category_id' => $t->category_id, 'name' => $t->name,
                'therapist_id' => $ther?->id, 'qty' => $qty, 'price' => $price,
                'discount' => min($price * $qty, max(0, (int) ($r['discount'] ?? 0))),
            ];
        }

        return $out;
    }

    /**
     * Simpan nota. $data: customer_id | customer_name, booking_id, items[], discount, payments[{method, amount, reference}], notes.
     *
     * @throws RuntimeException
     */
    public static function checkout(array $data, bool $canOverridePrice = true): Transaction
    {
        $shift = Shift::current() ?? throw new RuntimeException('Kasir belum dibuka. Klik "Buka kasir" dulu.');
        $items = self::lines($data['items'] ?? [], $canOverridePrice);
        if (! $items) {
            throw new RuntimeException('Keranjang masih kosong.');
        }
        $customer = ! empty($data['customer_id']) ? Customer::find($data['customer_id']) : null;
        $booking = ! empty($data['booking_id']) ? Booking::find($data['booking_id']) : null;
        if ($booking?->transaction_id) {
            throw new RuntimeException('Booking ini sudah dibayar.');
        }
        $customer ??= $booking?->customer;

        $calc = Calc::calculate($items, (int) ($data['discount'] ?? 0), self::taxes());

        $pays = collect($data['payments'] ?? [])->map(function ($p) {
            if (! isset(Transaction::METHODS[$p['method'] ?? ''])) {
                throw new RuntimeException('Pilih metode pembayaran.');
            }

            return ['method' => $p['method'], 'amount' => max(0, (int) ($p['amount'] ?? 0)), 'reference' => $p['reference'] ?? null];
        })->filter(fn ($p) => $p['amount'] > 0)->values();
        if ($pays->firstWhere('method', 'saldo')) {
            throw new RuntimeException('Bayar pakai saldo belum tersedia.');
        }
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

        $trx = DB::transaction(function () use ($data, $shift, $items, $customer, $booking, $calc, $pays, $paid, $change) {
            $trx = Transaction::create([
                'number' => self::nextNumber(), 'trx_date' => today(), 'customer_id' => $customer?->id,
                'customer_name' => $customer?->name ?: (trim((string) ($data['customer_name'] ?? '')) ?: ($booking?->customer_name ?: 'Umum')),
                'booking_id' => $booking?->id, 'shift_id' => $shift->id, 'cashier_id' => auth()->id(),
                'subtotal' => $calc['subtotal'], 'discount' => $calc['discount'], 'tax_total' => $calc['tax_added'], 'topup_total' => $calc['topup'],
                'total' => $calc['total'], 'paid' => $paid, 'change_amount' => $change, 'status' => 'lunas',
                'notes' => $data['notes'] ?? null, 'promo_discount' => $calc['promo_discount'],
            ]);
            foreach ($items as $i => $it) {
                $trx->items()->create([
                    'item_type' => $it['type'], 'treatment_id' => $it['treatment_id'], 'name' => $it['name'], 'therapist_id' => $it['therapist_id'],
                    'qty' => $it['qty'], 'price' => $it['price'], 'discount' => $it['discount'], 'total' => Calc::lineTotal($it),
                    'commission_base' => $base = $calc['commission_base'][$i] ?? 0,
                    'commission_rate' => $rate = $it['therapist_id'] ? Commission::rateAt($it['therapist_id'], today()->toDateString()) : null,
                    'commission_amount' => $rate ? (int) round($base * $rate / 100) : 0,
                ]);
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

    /** Batalkan nota (ditolak bila periode komisi ditutup / komisi sudah dibayar). */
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
        DB::transaction(function () use ($t, $reason) {
            $t->update(['status' => 'batal', 'void_reason' => mb_substr($reason, 0, 300), 'voided_by' => auth()->id(), 'voided_at' => now()]);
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
        $out = [(Setting::get('brand_name') ?: 'Mauku').' Salon & Spa', 'No: '.$t->number, 'Tgl: '.$t->created_at->translatedFormat('d M Y H:i'), str_repeat('-', $w)];
        foreach ($t->items as $i) {
            $out[] = $i->name.($i->therapist ? ' ('.$i->therapist->name.')' : '');
            $out[] = $ln(' '.$i->qty.' x '.$n($i->price), $n($i->price * $i->qty));
            if ($i->discount) {
                $out[] = $ln('  diskon', '-'.$n($i->discount));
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

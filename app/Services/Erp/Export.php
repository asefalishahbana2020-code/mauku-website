<?php

namespace App\Services\Erp;

use App\Models\CashEntry;
use App\Models\PayrollRun;
use App\Models\StockMove;
use App\Models\Transaction;
use App\Support\Erp;
use App\Support\Xlsx;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Ekspor laporan ke Excel: penjualan, gaji, komisi, stok. Angka uang dalam rupiah tanpa titik agar bisa dijumlah di Excel. */
class Export
{
    private const TYPES = ['service' => 'Layanan', 'package' => 'Paket', 'membership' => 'Member', 'topup' => 'Top up saldo', 'gift' => 'Voucher hadiah'];

    public static function sales(string $from, string $to): StreamedResponse
    {
        $trx = Transaction::with('payments')->whereDate('trx_date', '>=', $from)->whereDate('trx_date', '<=', $to)->orderBy('id')->get();
        $items = DB::table('transaction_items as i')->join('transactions as t', 't.id', '=', 'i.transaction_id')->leftJoin('employees as e', 'e.id', '=', 'i.therapist_id')
            ->where('t.status', 'lunas')->whereDate('t.trx_date', '>=', $from)->whereDate('t.trx_date', '<=', $to)->orderBy('t.id')
            ->get(['t.trx_date', 't.number', 't.customer_name', 'i.item_type', 'i.name', 'e.name as therapist', 'i.qty', 'i.price', 'i.discount', 'i.total', 'i.commission_amount']);
        $cash = CashEntry::with('category')->whereDate('entry_date', '>=', $from)->whereDate('entry_date', '<=', $to)->orderBy('entry_date')->get();
        $pnl = Finance::pnl($from, $to);

        return Xlsx::download("penjualan-$from-sd-$to.xlsx", [
            'Nota' => [['Tanggal', 'No. nota', 'Pelanggan', 'Tempat', 'Status', 'Subtotal', 'Diskon', 'Pajak', 'Total', 'Tunai', 'Transfer', 'QRIS', 'Saldo', 'Promo', 'Alasan batal'],
                $trx->map(fn ($t) => [$t->trx_date, $t->number, $t->customer_name, $t->location === 'home' ? 'Home Care' : 'Di Outlet', ucfirst($t->status),
                    (int) $t->subtotal, (int) $t->discount + (int) $t->promo_discount, (int) $t->tax_total, (int) $t->total,
                    ...collect(['tunai', 'transfer', 'qris', 'saldo'])->map(fn ($m) => (int) $t->payments->where('method', $m)->sum('amount'))->all(),
                    $t->promo_name, $t->void_reason])],
            'Rincian layanan' => [['Tanggal', 'No. nota', 'Pelanggan', 'Jenis', 'Item', 'Terapis', 'Qty', 'Harga', 'Diskon', 'Total', 'Komisi'],
                $items->map(fn ($i) => [$i->trx_date, $i->number, $i->customer_name, self::TYPES[$i->item_type] ?? $i->item_type, $i->name, $i->therapist, (int) $i->qty, (int) $i->price, (int) $i->discount, (int) $i->total, (int) $i->commission_amount])],
            'Uang masuk-keluar' => [['Tanggal', 'Jenis', 'Kategori', 'Akun', 'Nominal', 'Keterangan'],
                $cash->map(fn ($c) => [$c->entry_date, CashEntry::TYPES[$c->type] ?? $c->type, $c->stock_ref ? 'Beli bahan (stok)' : $c->category?->name, $c->account.($c->to_account ? ' → '.$c->to_account : ''), (int) $c->amount, $c->description])],
            'Laba rugi' => [['Pos', 'Nominal'], array_merge([['Penjualan', $pnl['sales']], ['Pemasukan lain', $pnl['other']]],
                collect($pnl['costs'])->map(fn ($v, $k) => ['Biaya: '.$k, -$v])->values()->all(), [['Laba bersih', $pnl['profit']]])],
        ]);
    }

    public static function payroll(PayrollRun $run): StreamedResponse
    {
        $slips = $run->slips()->orderBy('division')->orderBy('employee_name')->get();

        return Xlsx::download('gaji-'.$run->period_from->toDateString().'-sd-'.$run->period_to->toDateString().'.xlsx', [
            'Slip gaji' => [['Nama', 'Divisi', 'Jenis gaji', 'Hari kerja', 'Hadir', 'Tidak hadir', 'Gaji pokok', 'Tunjangan', 'Uang makan', 'Komisi', 'Bonus', 'Ket. bonus',
                'Potongan absen', 'Potongan kasbon', 'Potongan lain', 'Ket. potongan', 'Kotor', 'Bersih'],
                $slips->map(fn ($s) => [$s->employee_name, Erp::DIVISIONS[$s->division] ?? $s->division, ucfirst($s->salary_type), (int) $s->work_days, (int) $s->days_present, (int) $s->absent_days,
                    (int) $s->base_pay, (int) $s->allowance, (int) $s->meal_total, (int) $s->commission, (int) $s->bonus, $s->bonus_note,
                    (int) $s->absence_deduction, (int) $s->loan_deduction, (int) $s->other_deduction, $s->other_note, (int) $s->gross, (int) $s->net])],
        ]);
    }

    public static function commission(Carbon $from, Carbon $to): StreamedResponse
    {
        $rows = Commission::report($from, $to);
        $detail = Commission::items($from, $to)->leftJoin('employees as e', 'e.id', '=', 'i.therapist_id')->orderBy('e.name')->orderBy('t.id')
            ->get(['e.name as therapist', 't.trx_date', 't.number', 't.customer_name', 'i.name', 'i.qty', 'i.commission_base', 'i.commission_rate', 'i.commission_amount', 'i.payout_id']);

        return Xlsx::download('komisi-'.$from->toDateString().'-sd-'.$to->toDateString().'.xlsx', [
            'Ringkasan' => [['Terapis', 'Divisi', 'Layanan', 'Dasar komisi', 'Komisi', 'Sudah dibayar', 'Belum dibayar'],
                collect($rows)->map(fn ($r) => [$r['employee']->name, Erp::DIVISIONS[$r['employee']->division] ?? '', $r['qty'], $r['base'], $r['amount'], $r['paid'], $r['unpaid']])],
            'Rincian' => [['Terapis', 'Tanggal', 'No. nota', 'Pelanggan', 'Layanan', 'Qty', 'Dasar', 'Persen', 'Komisi', 'Status'],
                $detail->map(fn ($d) => [$d->therapist, $d->trx_date, $d->number, $d->customer_name, $d->name, (int) $d->qty, (int) $d->commission_base, (float) $d->commission_rate, (int) $d->commission_amount, $d->payout_id ? 'Dibayar' : 'Belum'])],
        ]);
    }

    public static function stock(string $from, string $to): StreamedResponse
    {
        $moves = StockMove::with('material')->whereDate('date', '>=', $from)->whereDate('date', '<=', $to)->orderBy('date')->orderBy('id')->get();

        return Xlsx::download("stok-bahan-$from-sd-$to.xlsx", [
            'Stok sekarang' => [['Bahan', 'Satuan', 'Stok', 'Minimal', 'Harga rata-rata', 'Nilai stok', 'Status'],
                Stock::levels()->map(fn ($m) => [$m->name, $m->unit, (float) $m->on_hand, (float) $m->min_stock, (float) $m->cost, (int) round($m->on_hand * $m->cost), ! $m->active ? 'Nonaktif' : ($m->low ? 'Menipis' : 'Aman')])],
            'Mutasi' => [['Tanggal', 'Bahan', 'Jenis', 'Jumlah', 'Satuan', 'Harga satuan', 'Total', 'Pemasok', 'Catatan'],
                $moves->map(fn ($m) => [$m->date, $m->material?->name, StockMove::TYPES[$m->type] ?? $m->type, (float) $m->qty, $m->material?->unit, (float) $m->unit_cost, (int) $m->total_cost, $m->supplier, $m->notes])],
        ]);
    }
}

<?php

namespace App\Services\Erp;

use App\Models\CashEntry;
use App\Models\Setting;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Keuangan. Uang masuk/keluar diambil otomatis dari kasir, komisi, gaji, kasbon, dan pembelian bahan;
 * yang lain dicatat manual (Catatan keuangan). Laba rugi: penjualan diakui saat terjadi (top up & voucher = titipan).
 */
class Finance
{
    public const ACCOUNTS = ['kas' => 'Kas (tunai)', 'bank' => 'Bank'];

    public static function openingDate(): string
    {
        $d = Setting::get('erp_fin_open_date');

        return $d ? Carbon::parse($d)->toDateString() : '2000-01-01';
    }

    /** Uang masuk (+) & keluar (−) per dompet dalam rentang tanggal, dikelompokkan per sumber. */
    public static function flows(string $from, string $to): array
    {
        $rows = [];
        $add = function (string $acc, string $label, int $amount) use (&$rows) {
            if ($amount) {
                $rows[$acc][$label] = ($rows[$acc][$label] ?? 0) + $amount;
            }
        };
        // penjualan kasir (saldo pelanggan bukan uang)
        $pay = DB::table('payments as p')->join('transactions as t', 't.id', '=', 'p.transaction_id')->where('t.status', 'lunas')
            ->whereDate('t.trx_date', '>=', $from)->whereDate('t.trx_date', '<=', $to)->groupBy('p.method')
            ->selectRaw('p.method AS m, SUM(p.amount) AS a')->pluck('a', 'm');
        $add('kas', 'Penjualan tunai', (int) ($pay['tunai'] ?? 0));
        $add('bank', 'Penjualan transfer & QRIS', (int) ($pay['transfer'] ?? 0) + (int) ($pay['qris'] ?? 0));
        // catatan manual
        foreach (CashEntry::with('category')->whereDate('entry_date', '>=', $from)->whereDate('entry_date', '<=', $to)->get() as $e) {
            match ($e->type) {
                'pengeluaran' => $add($e->account, $e->stock_ref ? 'Beli bahan (stok)' : ($e->category?->name ?? 'Pengeluaran lain'), -$e->amount),
                'pemasukan' => $add($e->account, $e->category?->name ?? 'Pemasukan lain', $e->amount),
                'prive' => $add($e->account, 'Ambil pribadi (prive)', -$e->amount),
                'modal' => $add($e->account, 'Tambah modal', $e->amount),
                'setor' => [$add($e->account, 'Pindah dana', -$e->amount), $add($e->to_account ?: 'bank', 'Pindah dana', $e->amount)],
                default => null,
            };
        }
        // komisi yang dibayar terpisah (yang lewat gaji ikut di baris gaji)
        foreach (DB::table('commission_payouts as c')->whereNotExists(fn ($q) => $q->from('payroll_slips as s')->whereColumn('s.commission_payout_id', 'c.id'))
            ->whereDate('c.created_at', '>=', $from)->whereDate('c.created_at', '<=', $to)->groupBy('c.account')->selectRaw('c.account AS acc, SUM(c.amount) AS a')->get() as $r) {
            $add($r->acc, 'Komisi terapis', -(int) $r->a);
        }
        // gaji (sudah dikurangi cicilan kasbon)
        foreach (DB::table('payroll_runs as r')->join('payroll_slips as s', 's.run_id', '=', 'r.id')->where('r.status', 'dibayar')
            ->whereDate('r.paid_at', '>=', $from)->whereDate('r.paid_at', '<=', $to)->groupBy('r.account')->selectRaw('r.account AS acc, SUM(s.net) AS a')->get() as $r) {
            $add($r->acc ?: 'kas', 'Gaji karyawan', -(int) $r->a);
        }
        // kasbon diberikan
        foreach (DB::table('employee_loans')->whereDate('date', '>=', $from)->whereDate('date', '<=', $to)->groupBy('account')->selectRaw('account AS acc, SUM(amount) AS a')->get() as $r) {
            $add($r->acc, 'Kasbon karyawan', -(int) $r->a);
        }

        return $rows;
    }

    /** Saldo kas & bank per tanggal (saldo awal di Pengaturan › Toko & kasir › Saldo awal keuangan + semua arus sejak tanggal awal). */
    public static function balances(?string $asOf = null): array
    {
        $asOf ??= today()->toDateString();
        $open = self::openingDate();
        $flows = $asOf >= $open ? self::flows($open, $asOf) : [];

        return collect(self::ACCOUNTS)->map(fn ($l, $acc) => (int) Setting::get('erp_fin_open_'.$acc, 0) + array_sum($flows[$acc] ?? []))->all();
    }

    /** Laba rugi periode. */
    public static function pnl(string $from, string $to): array
    {
        $trx = DB::table('transactions')->where('status', 'lunas')->whereDate('trx_date', '>=', $from)->whereDate('trx_date', '<=', $to);
        // pajak (termasuk / ditambahkan) adalah titipan, bukan pendapatan
        $tax = (int) DB::table('transaction_taxes as x')->join('transactions as t', 't.id', '=', 'x.transaction_id')->where('t.status', 'lunas')
            ->whereDate('t.trx_date', '>=', $from)->whereDate('t.trx_date', '<=', $to)->sum('x.amount');
        $sales = (int) (clone $trx)->sum(DB::raw('total - topup_total')) - $tax;
        $count = (clone $trx)->count();
        $items = DB::table('transaction_items as i')->join('transactions as t', 't.id', '=', 'i.transaction_id')->where('t.status', 'lunas')
            ->whereDate('t.trx_date', '>=', $from)->whereDate('t.trx_date', '<=', $to);
        $commission = (int) (clone $items)->sum('i.commission_amount');
        $hpp = -(int) DB::table('stock_moves')->whereIn('type', ['treatment', 'batal'])->whereDate('date', '>=', $from)->whereDate('date', '<=', $to)->sum('total_cost');
        $stockLoss = -(int) DB::table('stock_moves')->whereIn('type', ['manual', 'opname'])->whereDate('date', '>=', $from)->whereDate('date', '<=', $to)->sum('total_cost');
        $salary = (int) DB::table('payroll_runs as r')->join('payroll_slips as s', 's.run_id', '=', 'r.id')->where('r.status', 'dibayar')
            ->whereDate('r.period_to', '>=', $from)->whereDate('r.period_to', '<=', $to)->sum(DB::raw('s.gross - s.commission - s.absence_deduction - s.other_deduction'));
        $bonus = (int) DB::table('balance_ledger as b')->join('transactions as t', 't.id', '=', 'b.transaction_id')->where('t.status', 'lunas')
            ->whereIn('b.type', ['bonus', 'cashback'])->whereDate('t.trx_date', '>=', $from)->whereDate('t.trx_date', '<=', $to)->sum('b.amount');
        $entries = CashEntry::with('category')->whereNull('stock_ref')->whereIn('type', ['pengeluaran', 'pemasukan'])
            ->whereDate('entry_date', '>=', $from)->whereDate('entry_date', '<=', $to)->get();
        $other = (int) $entries->where('type', 'pemasukan')->sum('amount');
        $opex = $entries->where('type', 'pengeluaran')->groupBy(fn ($e) => $e->category?->name ?? 'Lain-lain')->map->sum('amount')->sortDesc()->all();

        $costs = array_filter(['Bahan terpakai (HPP)' => $hpp, 'Komisi terapis' => $commission, 'Gaji karyawan' => $salary,
            'Bonus top up & cashback saldo' => $bonus, 'Bahan rusak / selisih opname' => $stockLoss] + $opex);
        $profit = $sales + $other - array_sum($costs);

        return ['sales' => $sales, 'count' => $count, 'tax' => $tax, 'other' => $other, 'costs' => $costs, 'cost_total' => array_sum($costs), 'profit' => $profit];
    }

    /** Ringkasan penjualan: per metode bayar & layanan terlaris. */
    public static function salesBreakdown(string $from, string $to): array
    {
        $base = DB::table('transaction_items as i')->join('transactions as t', 't.id', '=', 'i.transaction_id')->where('t.status', 'lunas')
            ->whereDate('t.trx_date', '>=', $from)->whereDate('t.trx_date', '<=', $to);
        $types = (clone $base)->groupBy('i.item_type')->selectRaw('i.item_type AS k, SUM(i.total) AS a')->pluck('a', 'k')->map(fn ($v) => (int) $v)->all();
        $top = (clone $base)->where('i.item_type', 'service')->groupBy('i.name')->selectRaw('i.name, SUM(i.qty) AS q, SUM(i.total) AS a')
            ->orderByDesc('q')->limit(8)->get();

        return ['types' => $types, 'top' => $top];
    }
}

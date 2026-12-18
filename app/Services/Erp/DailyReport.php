<?php

namespace App\Services\Erp;

use App\Models\Booking;
use App\Models\CashEntry;
use App\Models\Customer;
use App\Models\Setting;
use App\Models\Shift;
use App\Models\Transaction;
use App\Support\Erp;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/** Laporan tutup harian untuk Owner: omzet, nota batal, selisih laci, pengeluaran, booking. Dikirim lewat WA (semi-otomatis). */
class DailyReport
{
    public static function make(string $date): array
    {
        $pnl = Finance::pnl($date, $date);
        $lunas = Transaction::where('status', 'lunas')->whereDate('trx_date', $date);
        $void = Transaction::with('voidedBy')->where('status', 'batal')->whereDate('trx_date', $date)->get();
        $methods = DB::table('payments')->join('transactions', 'transactions.id', '=', 'payments.transaction_id')
            ->where('transactions.status', 'lunas')->whereDate('transactions.trx_date', $date)
            ->groupBy('payments.method')->selectRaw('payments.method AS m, SUM(payments.amount) AS amt')->pluck('amt', 'm')->map(fn ($v) => (int) $v)->all();
        $shifts = Shift::with('user')->whereNotNull('closed_at')->whereDate('closed_at', $date)->orderBy('closed_at')->get()
            ->map(fn ($s) => ['user' => $s->user?->name ?? '-', 'at' => $s->closed_at, 'diff' => (int) $s->closing_cash - (int) $s->expected_cash, 'notes' => $s->notes]);
        $open = Shift::whereNull('closed_at')->whereDate('opened_at', '<=', $date)->exists();
        $out = CashEntry::with('category')->whereNull('stock_ref')->where('type', 'pengeluaran')->whereDate('entry_date', $date)->get();
        $bookings = Booking::whereDate('date', $date)->get()->countBy('status');
        $tomorrow = Booking::whereDate('date', Carbon::parse($date)->addDay())->whereIn('status', Booking::ACTIVE)->count();

        return [
            'date' => Carbon::parse($date),
            'sales' => $pnl['sales'],
            'collected' => (int) (clone $lunas)->sum('total'),
            'count' => (clone $lunas)->count(),
            'customers' => (clone $lunas)->distinct()->count(DB::raw('COALESCE(customer_id, customer_name)')),
            'home' => (clone $lunas)->where('location', 'home')->count(),
            'new_customers' => Customer::whereDate('created_at', $date)->count(),
            'methods' => collect(Transaction::METHODS)->map(fn ($l, $m) => $methods[$m] ?? 0)->filter()->all(),
            'void' => $void->map(fn ($t) => ['number' => $t->number, 'total' => (int) $t->total, 'reason' => $t->void_reason, 'by' => $t->voidedBy?->name])->all(),
            'shifts' => $shifts->all(),
            'open_shift' => $open,
            'expenses' => (int) $out->sum('amount'),
            'expense_list' => $out->groupBy(fn ($e) => $e->category?->name ?? 'Lain-lain')->map->sum('amount')->sortDesc()->all(),
            'bookings' => $bookings->all(),
            'tomorrow' => $tomorrow,
            'top' => Finance::salesBreakdown($date, $date)['top']->take(3)->all(),
        ];
    }

    /** Teks WA untuk Owner. */
    public static function text(array $r): string
    {
        $rp = fn ($v) => Erp::rp($v);
        $l = ['*Laporan harian Mauku*', $r['date']->translatedFormat('l, d F Y'), ''];
        $l[] = 'Omzet: *'.$rp($r['sales']).'*';
        $l[] = 'Uang diterima: '.$rp($r['collected']).' ('.$r['count'].' nota, '.$r['customers'].' pelanggan'.($r['home'] ? ', '.$r['home'].' home care' : '').')';
        foreach ($r['methods'] as $m => $v) {
            $l[] = '• '.(Transaction::METHODS[$m] ?? $m).': '.$rp($v);
        }
        if ($r['top']) {
            $l[] = 'Terlaris: '.collect($r['top'])->map(fn ($t) => $t->name.' ('.(int) $t->q.')')->implode(', ');
        }
        $l[] = '';
        $l[] = 'Nota batal: '.($r['void'] ? count($r['void']).' ('.$rp(collect($r['void'])->sum('total')).')' : 'tidak ada');
        foreach ($r['void'] as $v) {
            $l[] = '• '.$v['number'].' '.$rp($v['total']).' — '.($v['reason'] ?: '-').($v['by'] ? ' ('.$v['by'].')' : '');
        }
        if ($r['shifts']) {
            foreach ($r['shifts'] as $s) {
                $l[] = 'Laci kasir ('.$s['user'].', tutup '.$s['at']->format('H.i').'): '.($s['diff'] === 0 ? 'pas ✅' : ($s['diff'] > 0 ? 'lebih ' : 'KURANG ').$rp(abs($s['diff'])).' ⚠️');
            }
        }
        if ($r['open_shift']) {
            $l[] = 'Kasir masih terbuka (belum ditutup).';
        }
        if ($fraud = Fraud::dayLines($r['date']->toDateString())) {
            $l[] = '⚠️ Anti-fraud:';
            array_push($l, ...$fraud);
        }
        $l[] = 'Pengeluaran: '.($r['expenses'] ? $rp($r['expenses']).' ('.collect($r['expense_list'])->map(fn ($v, $k) => $k.' '.$rp($v))->implode(', ').')' : 'tidak ada');
        $l[] = '';
        $b = $r['bookings'];
        $l[] = 'Booking hari ini: '.array_sum($b).($b ? ' (selesai '.(($b['selesai'] ?? 0) + ($b['datang'] ?? 0)).', tidak datang '.($b['tidak_datang'] ?? 0).', batal '.($b['batal'] ?? 0).')' : '');
        $l[] = 'Booking besok: '.$r['tomorrow'];
        $l[] = 'Pelanggan baru: '.$r['new_customers'];

        return implode("\n", $l);
    }

    public static function ownerWa(string $date): ?string
    {
        return Erp::wa(Setting::get('erp_owner_wa'), self::text(self::make($date)));
    }
}

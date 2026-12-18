<?php

namespace App\Services\Erp;

use App\Models\Employee;
use Illuminate\Support\Facades\DB;

/**
 * Rekonsiliasi karyawan (seperti ERP lama): per karyawan dalam rentang tanggal bayar —
 * Gaji + Komisi − Potongan kasbon = Uang diterima; kasbon diambil & sisa kasbon;
 * lalu dicocokkan dengan catatan Keuangan (arus uang) di rentang yang sama.
 */
class Reconcile
{
    public static function report(string $from, string $to): array
    {
        $slips = DB::table('payroll_slips as s')->join('payroll_runs as r', 'r.id', '=', 's.run_id')->where('r.status', 'dibayar')
            ->whereDate('r.paid_at', '>=', $from)->whereDate('r.paid_at', '<=', $to)
            ->get(['s.employee_id', 's.net', 's.commission', 's.loan_deduction']);
        $sepComm = DB::table('commission_payouts as c')->whereNotExists(fn ($q) => $q->from('payroll_slips as s')->whereColumn('s.commission_payout_id', 'c.id'))
            ->whereDate('c.created_at', '>=', $from)->whereDate('c.created_at', '<=', $to)->groupBy('c.employee_id')
            ->selectRaw('c.employee_id AS e, SUM(c.amount) AS a')->pluck('a', 'e');
        $loans = DB::table('employee_loans')->whereDate('date', '>=', $from)->whereDate('date', '<=', $to)->groupBy('employee_id')
            ->selectRaw('employee_id AS e, SUM(amount) AS a')->pluck('a', 'e');
        $given = DB::table('employee_loans')->whereDate('date', '<=', $to)->groupBy('employee_id')->selectRaw('employee_id AS e, SUM(amount) AS a')->pluck('a', 'e');
        $repaid = DB::table('loan_repayments as p')->join('employee_loans as l', 'l.id', '=', 'p.loan_id')->whereDate('p.date', '<=', $to)
            ->groupBy('l.employee_id')->selectRaw('l.employee_id AS e, SUM(p.amount) AS a')->pluck('a', 'e');

        $ids = $slips->pluck('employee_id')->merge($sepComm->keys())->merge($loans->keys())
            ->merge($given->keys()->filter(fn ($id) => (int) $given[$id] > (int) ($repaid[$id] ?? 0)))->unique();
        $rows = Employee::whereIn('id', $ids)->orderBy('sort')->orderBy('name')->get()->map(function (Employee $e) use ($slips, $sepComm, $loans, $given, $repaid) {
            $s = $slips->where('employee_id', $e->id);
            $commission = (int) $s->sum('commission') + (int) ($sepComm[$e->id] ?? 0);
            $cut = (int) $s->sum('loan_deduction');
            $received = (int) $s->sum('net') + (int) ($sepComm[$e->id] ?? 0);
            // gaji = semua komponen selain komisi, setelah potongan tidak hadir / lain-lain
            $salary = $received - $commission + $cut;

            return ['e' => $e, 'salary' => $salary, 'commission' => $commission, 'cut' => $cut, 'received' => $received,
                'loan' => (int) ($loans[$e->id] ?? 0), 'loan_left' => max(0, (int) ($given[$e->id] ?? 0) - (int) ($repaid[$e->id] ?? 0))];
        })->all();

        // pembanding: arus uang di Keuangan
        $flows = Finance::flows($from, $to);
        $line = fn (string $label) => -array_sum(array_map(fn ($acc) => $acc[$label] ?? 0, $flows));
        $tot = fn ($k) => array_sum(array_column($rows, $k));
        $checks = [
            ['label' => 'Uang diterima karyawan (gaji + komisi)', 'here' => $tot('received'), 'finance' => $line('Gaji karyawan') + $line('Komisi terapis')],
            ['label' => 'Kasbon diambil', 'here' => $tot('loan'), 'finance' => $line('Kasbon karyawan')],
        ];

        return ['rows' => $rows, 'checks' => array_map(fn ($c) => $c + ['ok' => $c['here'] === $c['finance']], $checks),
            'total' => ['salary' => $tot('salary'), 'commission' => $tot('commission'), 'cut' => $tot('cut'), 'received' => $tot('received'), 'loan' => $tot('loan'), 'loan_left' => $tot('loan_left')]];
    }
}

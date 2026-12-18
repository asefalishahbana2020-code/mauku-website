<?php

namespace App\Services\Erp;

use App\Models\Employee;
use App\Models\EmployeeLoan;
use App\Models\LoanRepayment;
use App\Models\PayrollRun;
use App\Models\PayrollSlip;
use App\Support\Erp;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Penggajian per periode: gaji pokok (bulanan / harian × hadir), tunjangan, uang makan × hadir, komisi belum dibayar,
 * bonus; potongan tidak hadir (alpha, gaji bulanan saja), cicilan kasbon, potongan lain. Terlambat tidak dipotong.
 */
class Payroll
{
    /** @return Collection<int, EmployeeLoan> kasbon yang masih bersisa */
    public static function activeLoans(int $employeeId)
    {
        return EmployeeLoan::where('employee_id', $employeeId)->orderBy('date')->orderBy('id')->get()
            ->each(fn ($l) => $l->left = $l->remaining())->filter(fn ($l) => $l->left > 0)->values();
    }

    public static function loanDue(int $employeeId): int
    {
        return (int) self::activeLoans($employeeId)->sum(fn ($l) => min($l->installment, $l->left));
    }

    private static function totals(PayrollSlip $s): void
    {
        $s->gross = $s->base_pay + $s->allowance + $s->meal_total + $s->commission + $s->bonus;
        $s->net = $s->gross - $s->absence_deduction - $s->loan_deduction - $s->other_deduction;
    }

    public const PCT_BASES = ['sendiri' => 'omzet layanan yang ia kerjakan', 'outlet' => 'omzet layanan seluruh outlet'];

    /** Omzet layanan (nilai sebelum diskon nota, sama dengan dasar komisi) dari nota lunas di periode. */
    public static function omzet(?int $employeeId, string $from, string $to): int
    {
        $q = DB::table('transaction_items as i')->join('transactions as t', 't.id', '=', 'i.transaction_id')
            ->where('t.status', 'lunas')->where('i.item_type', 'service')
            ->whereDate('t.trx_date', '>=', $from)->whereDate('t.trx_date', '<=', $to);
        if ($employeeId) {
            $q->where('i.therapist_id', $employeeId);
        }

        return (int) $q->sum('i.commission_base');
    }

    /** Hitung ulang bagian otomatis; bonus & potongan lain tetap. */
    private static function compute(PayrollSlip $s, Employee $e, PayrollRun $run): void
    {
        $p = Attendance::summary($e->id, $run->period_from->toDateString(), $run->period_to->toDateString());
        $pct = $e->salary_type === 'persen';
        $omzet = $pct ? self::omzet($e->salary_pct_base === 'outlet' ? null : $e->id, $run->period_from->toDateString(), $run->period_to->toDateString()) : null;
        $s->fill([
            'salary_pct' => $pct ? $e->salary_pct : null, 'salary_pct_base' => $pct ? $e->salary_pct_base : null, 'pct_omzet' => $omzet,
            'employee_name' => $e->name, 'division' => $e->division, 'salary_type' => $e->salary_type, 'base_rate' => $e->base_salary,
            'work_days' => $p['work_days'], 'days_present' => $p['present'], 'absent_days' => $p['absent'],
            'base_pay' => $pct ? (int) round($omzet * (float) $e->salary_pct / 100) : ($e->salary_type === 'harian' ? $e->base_salary * $p['present'] : $e->base_salary),
            'allowance' => $e->allowance, 'meal_rate' => $e->meal_allowance, 'meal_total' => $e->meal_allowance * $p['present'],
            'commission' => Commission::unpaid($e->id, $run->period_from, $run->period_to),
        ]);
        $s->absence_deduction = $e->salary_type === 'bulanan' && $p['work_days']
            ? min($s->base_pay, (int) round($e->base_salary / $p['work_days'] * $p['absent'])) : 0;
        if ($s->loan_auto) {
            $s->loan_deduction = self::loanDue($e->id);
        }
        self::totals($s);
        $s->save();
    }

    public static function refresh(PayrollRun $run): void
    {
        if ($run->status !== 'draft') {
            throw new RuntimeException('Gaji periode ini sudah dibayar.');
        }
        DB::transaction(function () use ($run) {
            foreach (Employee::where('active', true)->get() as $e) {
                $s = PayrollSlip::firstWhere(['run_id' => $run->id, 'employee_id' => $e->id]);
                if (! $s) {
                    $has = $e->base_salary || ($e->salary_type === 'persen' && $e->salary_pct > 0) || $e->allowance || $e->meal_allowance || self::activeLoans($e->id)->isNotEmpty()
                        || Commission::unpaid($e->id, $run->period_from, $run->period_to);
                    if (! $has) {
                        continue;
                    }
                    $s = new PayrollSlip(['run_id' => $run->id, 'employee_id' => $e->id, 'loan_auto' => true]);
                }
                self::compute($s, $e, $run);
            }
        });
    }

    /** Buat (atau buka) draf gaji untuk satu periode. */
    public static function open(string $from, string $to): PayrollRun
    {
        $from = Carbon::parse($from)->toDateString();
        $to = Carbon::parse($to)->toDateString();
        if ($from > $to) {
            throw new RuntimeException('Tanggal awal harus sebelum tanggal akhir.');
        }
        $run = PayrollRun::whereDate('period_from', $from)->whereDate('period_to', $to)->first();
        if (! $run) {
            $overlap = PayrollRun::whereDate('period_from', '<=', $to)->whereDate('period_to', '>=', $from)->first();
            if ($overlap) {
                throw new RuntimeException('Periode bertumpuk dengan gaji '.$overlap->label().'.');
            }
            $run = PayrollRun::create(['period_from' => $from, 'period_to' => $to, 'status' => 'draft']);
        }
        if ($run->status === 'draft') {
            self::refresh($run);
        }

        return $run;
    }

    /** Ubah bagian manual slip. */
    public static function editSlip(PayrollSlip $s, array $d): void
    {
        if ($s->run->status !== 'draft') {
            throw new RuntimeException('Gaji sudah dibayar, slip tidak bisa diubah.');
        }
        $s->bonus = max(0, (int) ($d['bonus'] ?? 0));
        $s->bonus_note = ($d['bonus_note'] ?? '') ?: null;
        $s->other_deduction = max(0, (int) ($d['other_deduction'] ?? 0));
        $s->other_note = ($d['other_note'] ?? '') ?: null;
        $s->loan_auto = (bool) ($d['loan_auto'] ?? true);
        if (! $s->loan_auto) {
            $max = (int) self::activeLoans($s->employee_id)->sum('left');
            $v = max(0, (int) ($d['loan_deduction'] ?? 0));
            if ($v > $max) {
                throw new RuntimeException('Cicilan kasbon melebihi sisa kasbon ('.Erp::rp($max).').');
            }
            $s->loan_deduction = $v;
        }
        self::compute($s, $s->employee, $s->run);
    }

    public static function pay(PayrollRun $run, string $account = 'kas', ?string $notes = null): void
    {
        if ($run->status !== 'draft') {
            throw new RuntimeException('Gaji periode ini sudah dibayar.');
        }
        if ($run->period_to->toDateString() >= today()->toDateString()) {
            throw new RuntimeException('Gaji baru bisa dibayar setelah periode berakhir ('.$run->period_to->translatedFormat('d M Y').').');
        }
        DB::transaction(function () use ($run, $account, $notes) {
            self::refresh($run);
            $slips = $run->slips()->get();
            if ($slips->isEmpty()) {
                throw new RuntimeException('Belum ada slip gaji di periode ini.');
            }
            foreach ($slips as $s) {
                if ($s->net < 0) {
                    throw new RuntimeException('Gaji bersih '.$s->employee_name.' minus — periksa potongan.');
                }
                if ($s->commission > 0) {
                    $p = Commission::pay($s->employee_id, $run->period_from, $run->period_to, $account, 'dibayar bersama gaji');
                    $s->commission_payout_id = $p['id'] ?? null;
                    $s->save();
                }
                $left = $s->loan_deduction;
                foreach (self::activeLoans($s->employee_id) as $l) {
                    if ($left <= 0) {
                        break;
                    }
                    $pay = min($left, $l->left);
                    LoanRepayment::create(['loan_id' => $l->id, 'slip_id' => $s->id, 'amount' => $pay, 'date' => today()]);
                    $left -= $pay;
                }
            }
            $run->update(['status' => 'dibayar', 'account' => $account === 'bank' ? 'bank' : 'kas', 'paid_at' => now(), 'paid_by' => auth()->id(), 'notes' => $notes]);
        });
    }

    /** Batalkan pembayaran gaji: komisi & cicilan kasbon dibalik. */
    public static function unpay(PayrollRun $run): void
    {
        if ($run->status !== 'dibayar') {
            throw new RuntimeException('Gaji periode ini belum dibayar.');
        }
        DB::transaction(function () use ($run) {
            foreach ($run->slips as $s) {
                if ($s->commission_payout_id) {
                    Commission::cancelPayout($s->commission_payout_id, true);
                }
                LoanRepayment::where('slip_id', $s->id)->delete();
                $s->update(['commission_payout_id' => null]);
            }
            $run->update(['status' => 'draft', 'paid_at' => null, 'paid_by' => null]);
        });
    }

    public static function delete(PayrollRun $run): void
    {
        if ($run->status !== 'draft') {
            throw new RuntimeException('Gaji yang sudah dibayar tidak bisa dihapus. Batalkan pembayarannya dulu.');
        }
        $run->delete();
    }

    public static function addLoan(int $employeeId, int $amount, int $installment, string $date, string $account, ?string $notes): EmployeeLoan
    {
        if ($amount < 1000) {
            throw new RuntimeException('Jumlah kasbon minimal Rp 1.000.');
        }
        if ($installment < 1 || $installment > $amount) {
            throw new RuntimeException('Cicilan per gajian harus antara Rp 1 dan jumlah kasbon.');
        }

        return EmployeeLoan::create(['employee_id' => $employeeId, 'amount' => $amount, 'installment' => $installment, 'date' => Carbon::parse($date)->toDateString(),
            'account' => $account === 'bank' ? 'bank' : 'kas', 'notes' => $notes, 'created_by' => auth()->id()]);
    }

    public static function deleteLoan(EmployeeLoan $l): void
    {
        if ($l->repayments()->exists()) {
            throw new RuntimeException('Kasbon sudah dicicil lewat gaji, tidak bisa dihapus.');
        }
        $l->delete();
    }
}

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** ERP tahap 6: peran login, absensi, gaji karyawan, kasbon, penggajian. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            // akun lama = owner (akses penuh)
            $t->string('role', 12)->default('owner');
            $t->foreignId('employee_id')->nullable()->constrained('employees')->nullOnDelete();
            $t->string('phone', 20)->nullable()->unique();
            $t->boolean('active')->default(true);
        });
        Schema::table('employees', function (Blueprint $t) {
            $t->string('salary_type', 8)->default('bulanan'); // bulanan | harian
            $t->unsignedInteger('base_salary')->default(0);
            $t->unsignedInteger('allowance')->default(0);
            $t->unsignedInteger('meal_allowance')->default(0); // per hari hadir
        });
        Schema::create('attendance', function (Blueprint $t) {
            $t->id();
            $t->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $t->date('date');
            $t->dateTime('check_in')->nullable();
            $t->dateTime('check_out')->nullable();
            $t->string('in_method', 8)->nullable(); // hp | koreksi
            $t->string('out_method', 8)->nullable();
            $t->string('notes', 200)->nullable();
            $t->foreignId('corrected_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->unique(['employee_id', 'date']);
        });
        Schema::create('employee_loans', function (Blueprint $t) {
            $t->id();
            $t->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $t->date('date');
            $t->unsignedInteger('amount');
            $t->unsignedInteger('installment'); // cicilan per gajian
            $t->string('account', 6)->default('kas');
            $t->string('notes', 200)->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });
        Schema::create('payroll_runs', function (Blueprint $t) {
            $t->id();
            $t->date('period_from');
            $t->date('period_to');
            $t->string('status', 8)->default('draft'); // draft | dibayar
            $t->string('account', 6)->nullable();
            $t->dateTime('paid_at')->nullable();
            $t->foreignId('paid_by')->nullable()->constrained('users')->nullOnDelete();
            $t->string('notes', 300)->nullable();
            $t->timestamps();
        });
        Schema::create('payroll_slips', function (Blueprint $t) {
            $t->id();
            $t->foreignId('run_id')->constrained('payroll_runs')->cascadeOnDelete();
            $t->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $t->string('employee_name', 80);
            $t->string('division', 12)->nullable();
            $t->string('salary_type', 8)->default('bulanan');
            $t->unsignedInteger('base_rate')->default(0);
            $t->unsignedSmallInteger('work_days')->default(0);
            $t->unsignedSmallInteger('days_present')->default(0);
            $t->unsignedSmallInteger('absent_days')->default(0);
            $t->unsignedInteger('base_pay')->default(0);
            $t->unsignedInteger('allowance')->default(0);
            $t->unsignedInteger('meal_rate')->default(0);
            $t->unsignedInteger('meal_total')->default(0);
            $t->unsignedInteger('commission')->default(0);
            $t->unsignedInteger('bonus')->default(0);
            $t->string('bonus_note', 120)->nullable();
            $t->unsignedInteger('absence_deduction')->default(0);
            $t->unsignedInteger('loan_deduction')->default(0);
            $t->boolean('loan_auto')->default(true);
            $t->unsignedInteger('other_deduction')->default(0);
            $t->string('other_note', 120)->nullable();
            $t->integer('gross')->default(0);
            $t->integer('net')->default(0);
            $t->foreignId('commission_payout_id')->nullable()->constrained('commission_payouts')->nullOnDelete();
            $t->timestamps();
            $t->unique(['run_id', 'employee_id']);
        });
        Schema::create('loan_repayments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('loan_id')->constrained('employee_loans')->cascadeOnDelete();
            $t->foreignId('slip_id')->nullable()->constrained('payroll_slips')->cascadeOnDelete();
            $t->unsignedInteger('amount');
            $t->date('date');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('loan_repayments');
        Schema::dropIfExists('payroll_slips');
        Schema::dropIfExists('payroll_runs');
        Schema::dropIfExists('employee_loans');
        Schema::dropIfExists('attendance');
        Schema::table('employees', fn (Blueprint $t) => $t->dropColumn(['salary_type', 'base_salary', 'allowance', 'meal_allowance']));
        Schema::table('users', function (Blueprint $t) {
            $t->dropConstrainedForeignId('employee_id');
            $t->dropUnique(['phone']);
            $t->dropColumn(['role', 'phone', 'active']);
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $t) {
            $t->decimal('salary_pct', 5, 2)->nullable()->after('base_salary'); // jenis gaji "persen"
            $t->string('salary_pct_base', 8)->default('sendiri')->after('salary_pct'); // sendiri | outlet
        });
        Schema::table('payroll_slips', function (Blueprint $t) {
            $t->decimal('salary_pct', 5, 2)->nullable();
            $t->string('salary_pct_base', 8)->nullable();
            $t->unsignedBigInteger('pct_omzet')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('payroll_slips', fn (Blueprint $t) => $t->dropColumn(['salary_pct', 'salary_pct_base', 'pct_omzet']));
        Schema::table('employees', fn (Blueprint $t) => $t->dropColumn(['salary_pct', 'salary_pct_base']));
    }
};

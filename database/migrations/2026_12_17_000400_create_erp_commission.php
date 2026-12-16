<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** ERP tahap 4: komisi — persen per divisi + khusus per terapis (bertanggal), periode cutoff yang bisa dikunci, pembayaran komisi. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('commission_rates', function (Blueprint $t) {
            $t->id();
            $t->string('scope', 10); // division | employee
            $t->string('division', 12)->nullable();
            $t->foreignId('employee_id')->nullable()->constrained('employees')->cascadeOnDelete();
            $t->decimal('rate', 5, 2)->nullable(); // employee: null = kembali ikut persen divisi
            $t->date('effective_from');
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->index(['scope', 'division', 'employee_id', 'effective_from']);
        });
        Schema::create('commission_periods', function (Blueprint $t) {
            $t->id();
            $t->date('period_from');
            $t->date('period_to');
            $t->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();
            $t->string('notes', 300)->nullable();
            $t->timestamps();
        });
        Schema::create('commission_payouts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $t->date('period_from');
            $t->date('period_to');
            $t->unsignedBigInteger('amount');
            $t->unsignedInteger('items_count')->default(0);
            $t->string('account', 6)->default('kas'); // kas | bank
            $t->foreignId('paid_by')->nullable()->constrained('users')->nullOnDelete();
            $t->string('notes', 300)->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('commission_payouts');
        Schema::dropIfExists('commission_periods');
        Schema::dropIfExists('commission_rates');
    }
};

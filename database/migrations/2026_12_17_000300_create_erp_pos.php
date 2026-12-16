<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** ERP tahap 3: kasir (buka/tutup laci), nota, pembayaran, pajak (default nonaktif). Kolom promo/saldo/komisi dipakai tahap berikutnya. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shifts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->dateTime('opened_at');
            $t->unsignedBigInteger('opening_cash')->default(0);
            $t->dateTime('closed_at')->nullable();
            $t->unsignedBigInteger('closing_cash')->nullable();
            $t->bigInteger('expected_cash')->nullable();
            $t->string('notes', 500)->nullable();
            $t->timestamps();
        });
        Schema::create('transactions', function (Blueprint $t) {
            $t->id();
            $t->string('number', 24)->unique(); // INV-YYMMDD-0001
            $t->date('trx_date')->index();
            $t->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $t->string('customer_name', 120);
            $t->foreignId('booking_id')->nullable()->constrained('bookings')->nullOnDelete();
            $t->foreignId('shift_id')->nullable()->constrained('shifts')->nullOnDelete();
            $t->foreignId('cashier_id')->nullable()->constrained('users')->nullOnDelete();
            $t->unsignedBigInteger('subtotal')->default(0);
            $t->unsignedBigInteger('discount')->default(0); // potongan nota
            $t->unsignedBigInteger('tax_total')->default(0); // pajak yang ditambahkan
            $t->unsignedBigInteger('topup_total')->default(0);
            $t->unsignedBigInteger('total')->default(0);
            $t->unsignedBigInteger('paid')->default(0);
            $t->unsignedBigInteger('change_amount')->default(0);
            $t->string('status', 8)->default('lunas'); // lunas | batal
            $t->string('notes', 500)->nullable();
            $t->unsignedBigInteger('promo_id')->nullable();
            $t->string('promo_name', 150)->nullable();
            $t->unsignedBigInteger('promo_discount')->default(0);
            $t->unsignedBigInteger('cashback')->default(0);
            $t->string('void_reason', 300)->nullable();
            $t->foreignId('voided_by')->nullable()->constrained('users')->nullOnDelete();
            $t->dateTime('voided_at')->nullable();
            $t->timestamps();
        });
        Schema::create('transaction_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('transaction_id')->constrained('transactions')->cascadeOnDelete();
            $t->string('item_type', 12)->default('service'); // service|package|membership|topup|gift
            $t->foreignId('treatment_id')->nullable()->constrained('treatments')->nullOnDelete();
            $t->unsignedBigInteger('ref_id')->nullable();
            $t->unsignedBigInteger('package_item_id')->nullable();
            $t->string('name', 150);
            $t->foreignId('therapist_id')->nullable()->constrained('employees')->nullOnDelete();
            $t->unsignedSmallInteger('qty')->default(1);
            $t->unsignedBigInteger('price')->default(0);
            $t->unsignedBigInteger('discount')->default(0);
            $t->unsignedBigInteger('total')->default(0);
            $t->decimal('commission_rate', 5, 2)->nullable();
            $t->unsignedBigInteger('commission_base')->default(0);
            $t->unsignedBigInteger('commission_amount')->default(0);
            $t->unsignedBigInteger('payout_id')->nullable();
            $t->index(['therapist_id', 'transaction_id']);
        });
        Schema::create('transaction_taxes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('transaction_id')->constrained('transactions')->cascadeOnDelete();
            $t->string('name', 60);
            $t->decimal('rate', 5, 2);
            $t->boolean('inclusive')->default(false);
            $t->unsignedBigInteger('base')->default(0);
            $t->unsignedBigInteger('amount')->default(0);
        });
        Schema::create('payments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('transaction_id')->constrained('transactions')->cascadeOnDelete();
            $t->string('method', 10); // tunai|transfer|qris|saldo
            $t->unsignedBigInteger('amount'); // bersih (tunai sudah dikurangi kembalian)
            $t->string('reference', 100)->nullable();
            $t->index(['method', 'transaction_id']);
        });
        Schema::create('erp_sequences', function (Blueprint $t) {
            $t->id();
            $t->string('key', 40);
            $t->date('date');
            $t->unsignedInteger('last')->default(0);
            $t->unique(['key', 'date']);
        });
    }

    public function down(): void
    {
        foreach (['payments', 'transaction_taxes', 'transaction_items', 'transactions', 'shifts', 'erp_sequences'] as $tb) {
            Schema::dropIfExists($tb);
        }
    }
};

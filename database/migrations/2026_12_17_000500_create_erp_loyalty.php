<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** ERP tahap 5: promo & voucher, paket prepaid, member (cashback), saldo/deposit, voucher hadiah. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('promos', function (Blueprint $t) {
            $t->id();
            $t->string('name', 100);
            $t->string('kind', 8)->default('otomatis'); // otomatis | kode
            $t->string('code', 30)->nullable()->unique();
            $t->string('discount_type', 8)->default('persen'); // persen | nominal
            $t->decimal('value', 12, 2)->default(0);
            $t->unsignedBigInteger('max_discount')->nullable();
            $t->unsignedBigInteger('min_spend')->default(0);
            $t->date('start_date')->nullable();
            $t->date('end_date')->nullable();
            $t->json('days')->nullable(); // [0..6], 0 = Minggu; kosong = setiap hari
            $t->string('time_from', 5)->nullable();
            $t->string('time_to', 5)->nullable();
            $t->string('scope', 10)->default('semua'); // semua | kategori | layanan
            $t->json('scope_ids')->nullable();
            $t->boolean('member_only')->default(false);
            $t->json('member_tier_ids')->nullable();
            $t->unsignedInteger('quota')->nullable();
            $t->unsignedInteger('per_customer')->nullable();
            $t->boolean('active')->default(true);
            $t->string('notes', 300)->nullable();
            $t->timestamps();
        });
        Schema::create('membership_tiers', function (Blueprint $t) {
            $t->id();
            $t->string('name', 50);
            $t->decimal('cashback_rate', 5, 2)->default(0);
            $t->unsignedBigInteger('price')->default(0);
            $t->unsignedSmallInteger('validity_days')->default(365);
            $t->boolean('active')->default(true);
            $t->unsignedSmallInteger('sort')->default(0);
            $t->timestamps();
        });
        Schema::create('packages', function (Blueprint $t) {
            $t->id();
            $t->string('name', 100);
            $t->unsignedBigInteger('price');
            $t->unsignedSmallInteger('validity_days')->default(180);
            $t->string('description', 500)->nullable();
            $t->boolean('active')->default(true);
            $t->timestamps();
        });
        Schema::create('package_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('package_id')->constrained('packages')->cascadeOnDelete();
            $t->foreignId('treatment_id')->constrained('treatments')->cascadeOnDelete();
            $t->unsignedSmallInteger('qty')->default(1);
        });
        Schema::create('customer_packages', function (Blueprint $t) {
            $t->id();
            $t->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $t->foreignId('package_id')->nullable()->constrained('packages')->nullOnDelete();
            $t->string('name', 100);
            $t->unsignedBigInteger('price');
            $t->date('expires_on');
            $t->foreignId('transaction_id')->nullable()->constrained('transactions')->nullOnDelete();
            $t->string('status', 6)->default('aktif'); // aktif | batal
            $t->timestamps();
        });
        Schema::create('customer_package_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('customer_package_id')->constrained('customer_packages')->cascadeOnDelete();
            $t->foreignId('treatment_id')->nullable()->constrained('treatments')->nullOnDelete();
            $t->string('service_name', 120);
            $t->unsignedSmallInteger('qty_total');
            $t->unsignedSmallInteger('qty_used')->default(0);
            $t->unsignedBigInteger('unit_value'); // nilai per sesi (dasar komisi)
        });
        Schema::create('customer_memberships', function (Blueprint $t) {
            $t->id();
            $t->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $t->foreignId('tier_id')->nullable()->constrained('membership_tiers')->nullOnDelete();
            $t->string('tier_name', 50);
            $t->date('start_date');
            $t->date('end_date');
            $t->foreignId('transaction_id')->nullable()->constrained('transactions')->nullOnDelete();
            $t->unsignedBigInteger('replaced_by')->nullable(); // transaksi yang menggantikan
            $t->string('status', 8)->default('aktif'); // aktif | diganti | batal
            $t->timestamps();
        });
        Schema::create('balance_ledger', function (Blueprint $t) {
            $t->id();
            $t->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $t->string('type', 10); // topup | bonus | pakai | cashback | voucher | batal | koreksi
            $t->bigInteger('amount'); // + masuk, - keluar
            $t->foreignId('transaction_id')->nullable()->constrained('transactions')->nullOnDelete();
            $t->string('notes', 200)->nullable();
            $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->index(['customer_id', 'id']);
        });
        Schema::create('gift_vouchers', function (Blueprint $t) {
            $t->id();
            $t->string('code', 16)->unique();
            $t->unsignedBigInteger('amount');
            $t->foreignId('sold_transaction_id')->nullable()->constrained('transactions')->nullOnDelete();
            $t->foreignId('buyer_customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $t->date('expires_on');
            $t->string('status', 8)->default('aktif'); // aktif | ditukar | batal
            $t->dateTime('redeemed_at')->nullable();
            $t->foreignId('redeemed_customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $t->foreignId('redeemed_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['gift_vouchers', 'balance_ledger', 'customer_memberships', 'customer_package_items', 'customer_packages', 'package_items', 'packages', 'membership_tiers', 'promos'] as $tb) {
            Schema::dropIfExists($tb);
        }
    }
};

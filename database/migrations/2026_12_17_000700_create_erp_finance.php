<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** ERP tahap 7: keuangan, stok bahan, penilaian pelanggan (KPI), follow-up pelanggan. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('finance_categories', function (Blueprint $t) {
            $t->id();
            $t->string('name', 60);
            $t->string('kind', 12)->default('pengeluaran'); // pengeluaran | pemasukan
            $t->unsignedInteger('sort')->default(0);
            $t->timestamps();
        });
        $now = now();
        foreach (['Sewa tempat', 'Listrik, air & internet', 'Bahan & produk (di luar stok)', 'Perlengkapan & laundry', 'Iklan & promosi', 'Transport home care', 'Perawatan & perbaikan', 'Lain-lain'] as $i => $n) {
            DB::table('finance_categories')->insert(['name' => $n, 'kind' => 'pengeluaran', 'sort' => $i, 'created_at' => $now, 'updated_at' => $now]);
        }
        DB::table('finance_categories')->insert(['name' => 'Pemasukan lain', 'kind' => 'pemasukan', 'sort' => 50, 'created_at' => $now, 'updated_at' => $now]);

        Schema::create('cash_entries', function (Blueprint $t) {
            $t->id();
            $t->date('entry_date')->index();
            $t->string('type', 12); // pengeluaran | pemasukan | setor (kas→bank / bank→kas) | prive | modal
            $t->foreignId('category_id')->nullable()->constrained('finance_categories')->nullOnDelete();
            $t->string('account', 6)->default('kas'); // kas | bank
            $t->string('to_account', 6)->nullable();
            $t->unsignedInteger('amount');
            $t->string('description', 200)->nullable();
            $t->foreignId('shift_id')->nullable()->constrained('shifts')->nullOnDelete(); // diambil dari laci kasir
            $t->string('stock_ref', 20)->nullable()->index(); // pembelian bahan stok
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });

        Schema::create('materials', function (Blueprint $t) {
            $t->id();
            $t->string('name', 80);
            $t->string('unit', 12)->default('pcs');
            $t->decimal('min_stock', 12, 2)->default(0);
            $t->decimal('cost', 14, 2)->default(0); // harga beli rata-rata per satuan
            $t->boolean('active')->default(true);
            $t->string('notes', 200)->nullable();
            $t->timestamps();
        });
        Schema::create('treatment_materials', function (Blueprint $t) {
            $t->id();
            $t->foreignId('treatment_id')->constrained('treatments')->cascadeOnDelete();
            $t->foreignId('material_id')->constrained('materials')->cascadeOnDelete();
            $t->decimal('qty', 12, 2);
        });
        Schema::create('stock_moves', function (Blueprint $t) {
            $t->id();
            $t->foreignId('material_id')->constrained('materials')->cascadeOnDelete();
            $t->date('date');
            $t->string('type', 10); // masuk | treatment | manual | opname | batal
            $t->decimal('qty', 12, 2); // + masuk, - keluar
            $t->decimal('unit_cost', 14, 2)->default(0);
            $t->integer('total_cost')->default(0);
            $t->string('ref', 20)->nullable()->index();
            $t->foreignId('transaction_id')->nullable()->constrained('transactions')->cascadeOnDelete();
            $t->foreignId('therapist_id')->nullable()->constrained('employees')->nullOnDelete();
            $t->string('supplier', 80)->nullable();
            $t->string('notes', 200)->nullable();
            $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->index(['material_id', 'date']);
        });

        Schema::create('customer_ratings', function (Blueprint $t) {
            $t->id();
            $t->foreignId('transaction_id')->unique()->constrained('transactions')->cascadeOnDelete();
            $t->unsignedTinyInteger('rating'); // 1–5
            $t->string('comment', 255)->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });
        Schema::create('customer_followups', function (Blueprint $t) {
            $t->id();
            $t->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $t->date('date');
            $t->date('last_visit')->nullable(); // kunjungan terakhir saat dihubungi
            $t->string('channel', 10)->default('wa'); // wa | telepon | lainnya
            $t->string('result', 16)->default('dihubungi'); // dihubungi | mau_booking | belum_tertarik | nomor_salah
            $t->string('notes', 255)->nullable();
            $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->index(['customer_id', 'date']);
        });
    }

    public function down(): void
    {
        foreach (['customer_followups', 'customer_ratings', 'stock_moves', 'treatment_materials', 'materials', 'cash_entries', 'finance_categories'] as $tb) {
            Schema::dropIfExists($tb);
        }
    }
};

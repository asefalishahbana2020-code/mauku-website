<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Siklus pelanggan: jarak kembali per layanan + survei kepuasan lewat WhatsApp (nilai per terapis/kapster). */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('treatments', 'return_days')) {
            Schema::table('treatments', fn (Blueprint $t) => $t->unsignedSmallInteger('return_days')->nullable()->after('duration_min'));
        }
        if (! Schema::hasTable('surveys')) {
            Schema::create('surveys', function (Blueprint $t) {
                $t->id();
                $t->foreignId('transaction_id')->unique()->constrained('transactions')->cascadeOnDelete();
                $t->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
                $t->string('phone', 20)->index();
                $t->string('status', 12)->default('antre')->index(); // antre, terkirim, dinilai, selesai, gagal, batal
                $t->timestamp('due_at')->nullable()->index();
                $t->timestamp('sent_at')->nullable();
                $t->timestamp('scored_at')->nullable();
                $t->timestamp('done_at')->nullable();
                $t->unsignedTinyInteger('min_rating')->nullable();
                $t->string('comment', 500)->nullable();
                $t->string('error', 250)->nullable();
                $t->timestamp('handled_at')->nullable(); // kurang puas: sudah ditangani Owner
                $t->timestamps();
            });
        }
        if (! Schema::hasTable('survey_items')) {
            Schema::create('survey_items', function (Blueprint $t) {
                $t->id();
                $t->foreignId('survey_id')->constrained('surveys')->cascadeOnDelete();
                $t->foreignId('transaction_item_id')->nullable()->constrained('transaction_items')->nullOnDelete();
                $t->foreignId('therapist_id')->nullable()->constrained('employees')->nullOnDelete();
                $t->string('service_name', 150);
                $t->unsignedTinyInteger('rating')->nullable();
                $t->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('survey_items');
        Schema::dropIfExists('surveys');
        if (Schema::hasColumn('treatments', 'return_days')) {
            Schema::table('treatments', fn (Blueprint $t) => $t->dropColumn('return_days'));
        }
    }
};

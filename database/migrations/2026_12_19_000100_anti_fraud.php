<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fraud_events', function (Blueprint $t) {
            $t->id();
            $t->date('date')->index();
            $t->string('type', 16)->index(); // batal|diskon|harga|selisih|tanpa_nota|pin_salah|rekening
            $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('transaction_id')->nullable()->constrained('transactions')->nullOnDelete();
            $t->foreignId('booking_id')->nullable()->constrained('bookings')->nullOnDelete();
            $t->foreignId('shift_id')->nullable()->constrained('shifts')->nullOnDelete();
            $t->unsignedBigInteger('conversation_id')->nullable(); // chat WhatsApp (deteksi rekening)
            $t->integer('amount')->default(0);
            $t->string('note', 300)->nullable();
            $t->boolean('approved')->default(false); // disetujui dengan PIN Owner
            $t->timestamp('created_at')->nullable();
        });
        Schema::table('transactions', function (Blueprint $t) {
            $t->string('receipt_status', 12)->nullable(); // antre|terkirim|gagal|lewat
            $t->string('receipt_error', 250)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('transactions', fn (Blueprint $t) => $t->dropColumn(['receipt_status', 'receipt_error']));
        Schema::dropIfExists('fraud_events');
    }
};

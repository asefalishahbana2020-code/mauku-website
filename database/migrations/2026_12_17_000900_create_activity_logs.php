<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Riwayat perubahan: siapa menambah / mengubah / menghapus data penting (tanpa IP).
        Schema::create('activity_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('user_name', 120)->nullable();
            $t->string('action', 8); // buat | ubah | hapus
            $t->string('subject', 40)->index(); // jenis data, mis. "Layanan"
            $t->unsignedBigInteger('subject_id')->nullable();
            $t->string('label', 190)->nullable();
            $t->json('changes')->nullable(); // {kolom: [lama, baru]}
            $t->timestamp('created_at')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // CS WhatsApp (Sendwia Official): chat pelanggan disimpan 90 hari lalu dihapus otomatis
        Schema::create('wa_conversations', function (Blueprint $t) {
            $t->id();
            $t->string('phone', 20)->unique(); // 62…
            $t->string('name', 120)->nullable(); // nama profil WA
            $t->boolean('ai_paused')->default(false); // AI berhenti di chat ini (ditangani CS manusia)
            $t->boolean('needs_human')->default(false);
            $t->string('human_reason', 120)->nullable();
            $t->boolean('notice_sent')->default(false); // pemberitahuan "dijawab asisten otomatis" sudah dikirim
            $t->timestamp('handoff_at')->nullable();
            $t->timestamp('last_in_at')->nullable();
            $t->timestamp('last_msg_at')->nullable()->index();
            $t->timestamps();
        });
        Schema::create('wa_messages', function (Blueprint $t) {
            $t->id();
            $t->foreignId('conversation_id')->constrained('wa_conversations')->cascadeOnDelete();
            $t->string('direction', 3); // in | out
            $t->string('sender', 10); // pelanggan | ai | staf | hp (staf membalas dari HP)
            $t->text('text')->nullable();
            $t->string('type', 12)->default('teks');
            $t->string('wa_id', 120)->nullable()->unique();
            $t->string('status', 10)->nullable(); // terkirim | gagal
            $t->string('error', 300)->nullable();
            $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('created_at')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wa_messages');
        Schema::dropIfExists('wa_conversations');
    }
};

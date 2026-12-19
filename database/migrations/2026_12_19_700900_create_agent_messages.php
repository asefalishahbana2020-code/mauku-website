<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('agent_messages')) {
            return;
        }
        Schema::create('agent_messages', function (Blueprint $t) {
            $t->id();
            $t->string('agent', 20)->nullable()->index(); // null = pesan anggota tim
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('kind', 20)->default('chat'); // chat | report | work | alert
            $t->text('body');
            $t->json('meta')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('agent_messages');
    }
};

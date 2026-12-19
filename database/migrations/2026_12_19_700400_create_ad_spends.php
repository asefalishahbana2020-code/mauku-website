<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Biaya iklan harian per kampanye (Meta lewat API, Google lewat Script). Hanya angka, tanpa data pelanggan.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ad_spends', function (Blueprint $t) {
            $t->id();
            $t->date('date');
            $t->string('platform', 10); // meta | google
            $t->string('campaign_id', 40);
            $t->string('campaign', 190)->nullable();
            $t->decimal('spend', 14, 2)->default(0);
            $t->unsignedInteger('impressions')->default(0);
            $t->unsignedInteger('clicks')->default(0);
            $t->unsignedInteger('chats')->default(0); // Meta: chat WA yang dimulai dari iklan Click-to-WhatsApp
            $t->decimal('conversions', 12, 2)->default(0);
            $t->timestamps();
            $t->unique(['date', 'platform', 'campaign_id']);
            $t->index(['platform', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ad_spends');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('seo_keywords')) {
            return;
        }
        Schema::create('seo_keywords', function (Blueprint $t) {
            $t->id();
            $t->string('keyword', 80)->unique();
            $t->string('branch', 60)->default('Bekasi');
            $t->string('area', 80)->nullable();
            $t->string('intent', 20)->nullable();      // booking | info | banding
            $t->string('priority', 10)->default('sedang'); // tinggi | sedang | rendah
            $t->string('difficulty', 10)->nullable();  // mudah | sedang | sulit
            $t->string('reason', 300)->nullable();
            $t->string('h1_idea', 120)->nullable();
            $t->boolean('ai_found')->default(false);
            $t->unsignedInteger('volume')->nullable();           // pencarian Google per bulan
            $t->boolean('volume_ai')->default(true);             // true = perkiraan AI (≈)
            $t->unsignedSmallInteger('position')->nullable();      // posisi terakhir di Google (0 = tidak ada di 100 besar)
            $t->unsignedSmallInteger('prev_position')->nullable();
            $t->unsignedSmallInteger('best_position')->nullable();
            $t->timestamp('checked_at')->nullable();
            $t->unsignedInteger('gsc_clicks')->nullable();       // 28 hari, dari Search Console
            $t->unsignedInteger('gsc_impressions')->nullable();
            $t->timestamp('gsc_at')->nullable();
            $t->string('index_verdict', 20)->nullable();       // PASS / NEUTRAL / FAIL
            $t->string('index_state', 120)->nullable();         // mis. "Submitted and indexed"
            $t->timestamp('index_checked_at')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seo_keywords');
    }
};

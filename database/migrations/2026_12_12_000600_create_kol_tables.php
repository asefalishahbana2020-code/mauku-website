<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kols', function (Blueprint $t) {
            $t->id();
            $t->string('branch', 60)->default('Bekasi')->index();
            $t->string('name', 120);
            $t->string('handle', 120)->nullable();
            $t->string('platform', 20)->default('instagram');
            $t->string('kind', 20)->default('ibu');
            $t->string('url', 300)->nullable();
            $t->string('slug', 40)->unique();
            $t->string('contact', 120)->nullable();
            $t->string('status', 20)->default('kandidat')->index();
            // Metrik wajib saat seleksi (dari screenshot Insights KOL)
            $t->unsignedInteger('followers')->nullable();
            $t->decimal('engagement_rate', 5, 2)->nullable();
            $t->unsignedTinyInteger('audience_local_pct')->nullable();
            $t->unsignedTinyInteger('audience_female_pct')->nullable();
            $t->unsignedInteger('avg_views')->nullable();
            $t->boolean('ai_found')->default(false);
            $t->text('ai_reason')->nullable();
            $t->string('source_url', 500)->nullable();
            $t->text('outreach_draft')->nullable();
            $t->text('notes')->nullable();
            $t->timestamps();
        });

        Schema::create('kol_posts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('kol_id')->constrained('kols')->cascadeOnDelete();
            $t->dateTime('posted_at')->index();
            $t->string('format', 20)->default('reel');
            $t->string('post_url', 300)->nullable();
            $t->unsignedBigInteger('cost')->default(0);
            $t->unsignedBigInteger('barter_value')->default(0);
            // Metrik wajib setelah posting (Insights H+3 dan H+7)
            $t->unsignedInteger('views_d3')->nullable();
            $t->unsignedInteger('views_d7')->nullable();
            $t->unsignedInteger('reach')->nullable();
            $t->unsignedInteger('likes')->nullable();
            $t->unsignedInteger('comments')->nullable();
            $t->unsignedInteger('shares')->nullable();
            $t->unsignedInteger('saves')->nullable();
            $t->unsignedInteger('link_clicks')->nullable();
            // Pelanggan yang chat langsung dan menyebut nama KOL (tanpa lewat link)
            $t->unsignedInteger('mention_chats')->default(0);
            $t->unsignedInteger('mention_bookings')->default(0);
            $t->unsignedBigInteger('mention_value')->default(0);
            $t->text('notes')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kol_posts');
        Schema::dropIfExists('kols');
    }
};

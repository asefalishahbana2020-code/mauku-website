<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('seo_pages', function (Blueprint $t) {
            $t->id();
            $t->string('slug', 80)->unique();
            $t->string('branch', 60)->default('Bekasi');
            $t->string('area', 80)->nullable();
            $t->string('keyword', 80);
            $t->json('keywords_alt')->nullable();
            $t->string('title', 80);
            $t->string('meta_description', 180)->nullable();
            $t->string('h1', 120);
            $t->text('intro')->nullable();
            $t->json('sections')->nullable();
            $t->json('faqs')->nullable();
            $t->string('status', 12)->default('draft')->index();
            $t->timestamp('published_at')->nullable();
            $t->boolean('ai_generated')->default(false);
            $t->text('notes')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seo_pages');
    }
};

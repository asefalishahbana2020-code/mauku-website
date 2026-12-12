<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gbp_posts', function (Blueprint $table) {
            $table->id();
            $table->string('type', 20)->default('update');
            $table->string('topic', 200)->nullable();
            $table->text('body');
            $table->string('photo_idea', 300)->nullable();
            $table->string('status', 10)->default('draft');
            $table->timestamp('posted_at')->nullable();
            $table->boolean('ai_generated')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gbp_posts');
    }
};

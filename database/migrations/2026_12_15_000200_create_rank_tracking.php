<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rank_keywords', function (Blueprint $table) {
            $table->id();
            $table->string('keyword', 120);
            $table->string('area', 80)->nullable();
            $table->string('coords', 60)->nullable();   // "lat,lng" titik orang mencari (opsional)
            $table->boolean('active')->default(true);
            $table->timestamps();
        });
        Schema::create('rank_checks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rank_keyword_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('position')->nullable(); // null = tidak ada di 20 teratas
            $table->decimal('rating', 2, 1)->nullable();
            $table->unsignedInteger('reviews')->nullable();
            $table->json('top')->nullable();                      // 3 teratas: nama, rating, ulasan
            $table->timestamp('checked_at')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rank_checks');
        Schema::dropIfExists('rank_keywords');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Hanya hitungan klik link ulasan per sumber (tanpa IP / data pribadi)
        Schema::create('review_clicks', function (Blueprint $table) {
            $table->id();
            $table->string('source', 30)->index();
            $table->timestamp('created_at')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('review_clicks');
    }
};

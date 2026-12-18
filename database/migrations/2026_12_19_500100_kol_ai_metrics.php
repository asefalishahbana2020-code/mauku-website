<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kols', function (Blueprint $t) {
            if (! Schema::hasColumn('kols', 'ai_metrics')) {
                $t->text('ai_metrics')->nullable(); // ringkasan tombol "Analisa metrik"
            }
            if (! Schema::hasColumn('kols', 'ai_metrics_at')) {
                $t->timestamp('ai_metrics_at')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('kols', fn (Blueprint $t) => $t->dropColumn(['ai_metrics', 'ai_metrics_at']));
    }
};

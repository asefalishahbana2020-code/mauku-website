<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('kols', 'ai_estimated')) {
            Schema::table('kols', function (Blueprint $t) {
                $t->string('ai_estimated', 200)->nullable(); // kolom yang masih perkiraan AI, dipisah koma
            });
        }
    }

    public function down(): void
    {
        Schema::table('kols', function (Blueprint $t) {
            $t->dropColumn('ai_estimated');
        });
    }
};

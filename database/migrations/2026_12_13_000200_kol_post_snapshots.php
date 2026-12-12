<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kol_posts', function (Blueprint $t) {
            $t->json('snapshots')->nullable()->after('mention_value');
        });
    }

    public function down(): void
    {
        Schema::table('kol_posts', function (Blueprint $t) {
            $t->dropColumn('snapshots');
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Data asli akun KOL & angka posting dari Apify (pengganti perkiraan AI). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kols', function (Blueprint $t) {
            if (! Schema::hasColumn('kols', 'apify_at')) {
                $t->timestamp('apify_at')->nullable();
                $t->json('apify_stats')->nullable();
            }
        });
        Schema::table('kol_posts', function (Blueprint $t) {
            if (! Schema::hasColumn('kol_posts', 'apify_at')) {
                $t->timestamp('apify_at')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('kols', fn (Blueprint $t) => $t->dropColumn(['apify_at', 'apify_stats']));
        Schema::table('kol_posts', fn (Blueprint $t) => $t->dropColumn('apify_at'));
    }
};

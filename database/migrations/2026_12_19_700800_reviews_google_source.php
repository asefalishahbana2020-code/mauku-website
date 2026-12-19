<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Trust Building: ulasan Google asli ditarik otomatis (Apify), dibedakan dari ulasan yang diisi manual. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reviews', function (Blueprint $t) {
            if (! Schema::hasColumn('reviews', 'source')) {
                $t->string('source', 10)->default('manual');
                $t->string('google_id', 191)->nullable()->unique();
                $t->string('review_url', 500)->nullable();
                $t->timestamp('published_at')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('reviews', function (Blueprint $t) {
            $t->dropUnique(['google_id']);
            $t->dropColumn(['source', 'google_id', 'review_url', 'published_at']);
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Postingan Google Maps otomatis: foto buatan AI + terkirim langsung lewat API Google Business Profile.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('gbp_posts', function (Blueprint $t) {
            $t->string('image', 190)->nullable()->after('photo_idea');
            $t->string('google_name', 190)->nullable()->after('posted_at'); // nama postingan di Google (untuk dicek/dihapus)
            $t->string('post_error', 250)->nullable()->after('google_name');
            $t->foreignId('seo_page_id')->nullable()->index(); // postingan dari artikel (tanpa token AI)
            $t->string('url', 190)->nullable(); // tujuan tombol "Pelajari" (kosong = beranda)
        });
    }

    public function down(): void
    {
        Schema::table('gbp_posts', fn (Blueprint $t) => $t->dropColumn(['image', 'google_name', 'post_error', 'seo_page_id', 'url']));
    }
};

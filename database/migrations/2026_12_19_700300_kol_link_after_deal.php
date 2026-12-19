<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Link khusus & kode voucher KOL/Media hanya dibuat setelah status Deal.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kols', fn (Blueprint $t) => $t->string('slug', 40)->nullable()->change());

        // KOL yang belum pernah Deal (tanpa posting & tanpa kunjungan dari linknya): hapus link & kode yang terlanjur dibuat.
        DB::table('kols')->whereIn('status', ['kandidat', 'dihubungi', 'ditolak'])
            ->whereNotExists(fn ($q) => $q->from('kol_posts')->whereColumn('kol_posts.kol_id', 'kols.id'))
            ->whereNotExists(fn ($q) => $q->from('visits')->whereColumn('visits.utm_campaign', 'kols.slug'))
            ->update(['slug' => null, 'keyword' => DB::raw("CASE WHEN voucher_offer IS NULL OR voucher_offer = '' THEN NULL ELSE keyword END")]);
    }

    public function down(): void {}
};

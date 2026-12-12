<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kols', function (Blueprint $t) {
            $t->string('keyword', 30)->nullable()->after('slug');
        });
        Schema::table('kol_posts', function (Blueprint $t) {
            $t->unsignedTinyInteger('local_viewer_pct')->nullable()->after('link_clicks');
        });
        foreach (\App\Models\Kol::query()->whereNull('keyword')->get() as $k) {
            $k->keyword = \App\Models\Kol::uniqueKeyword($k->name ?: $k->slug, $k->id);
            $k->saveQuietly();
        }
    }

    public function down(): void
    {
        Schema::table('kols', fn (Blueprint $t) => $t->dropColumn('keyword'));
        Schema::table('kol_posts', fn (Blueprint $t) => $t->dropColumn('local_viewer_pct'));
    }
};

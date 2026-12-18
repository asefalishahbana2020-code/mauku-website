<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('seo_pages', 'image')) {
            Schema::table('seo_pages', function (Blueprint $t) {
                $t->string('image')->nullable(); // 1 foto utama (disk public), alt = kata kunci
            });
        }
    }

    public function down(): void
    {
        Schema::table('seo_pages', function (Blueprint $t) {
            $t->dropColumn('image');
        });
    }
};

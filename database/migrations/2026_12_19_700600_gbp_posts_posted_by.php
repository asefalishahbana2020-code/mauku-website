<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Jejak: siapa/apa yang menayangkan postingan Google Maps (API otomatis atau nama admin).
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('gbp_posts', fn (Blueprint $t) => $t->string('posted_by', 80)->nullable()->after('posted_at'));
    }

    public function down(): void
    {
        Schema::table('gbp_posts', fn (Blueprint $t) => $t->dropColumn('posted_by'));
    }
};

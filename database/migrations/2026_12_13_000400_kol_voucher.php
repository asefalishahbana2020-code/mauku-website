<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kols', function (Blueprint $t) {
            $t->string('voucher_offer', 120)->nullable()->after('keyword');
            $t->date('voucher_start')->nullable()->after('voucher_offer');
            $t->date('voucher_end')->nullable()->after('voucher_start');
            $t->unsignedInteger('voucher_quota')->nullable()->after('voucher_end');
        });
        Schema::table('kol_posts', function (Blueprint $t) {
            $t->string('goal', 10)->default('tofu')->after('format');
        });
    }

    public function down(): void
    {
        Schema::table('kols', fn (Blueprint $t) => $t->dropColumn(['voucher_offer', 'voucher_start', 'voucher_end', 'voucher_quota']));
        Schema::table('kol_posts', fn (Blueprint $t) => $t->dropColumn('goal'));
    }
};

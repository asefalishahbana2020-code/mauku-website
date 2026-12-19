<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $t) {
            $t->string('ref_code', 16)->nullable()->unique();
        });
        Schema::table('transactions', function (Blueprint $t) {
            $t->foreignId('referrer_id')->nullable()->index()->constrained('customers')->nullOnDelete();
            $t->unsignedInteger('referral_reward')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $t) {
            $t->dropConstrainedForeignId('referrer_id');
            $t->dropColumn('referral_reward');
        });
        Schema::table('customers', function (Blueprint $t) {
            $t->dropUnique(['ref_code']);
            $t->dropColumn('ref_code');
        });
    }
};

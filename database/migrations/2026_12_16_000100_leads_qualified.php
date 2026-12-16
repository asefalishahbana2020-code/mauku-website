<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('visits', function (Blueprint $t) {
            $t->timestamp('qualified_at')->nullable()->index();
            $t->string('qualified_reason', 120)->nullable();
            $t->timestamp('meta_qualified_sent_at')->nullable();
            $t->timestamp('tiktok_qualified_sent_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('visits', function (Blueprint $t) {
            $t->dropIndex(['qualified_at']);
            $t->dropColumn(['qualified_at', 'qualified_reason', 'meta_qualified_sent_at', 'tiktok_qualified_sent_at']);
        });
    }
};

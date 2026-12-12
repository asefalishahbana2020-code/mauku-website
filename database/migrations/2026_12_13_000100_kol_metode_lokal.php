<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kols', function (Blueprint $t) {
            $t->string('area', 80)->nullable()->after('branch');
            $t->unsignedBigInteger('rate')->nullable()->after('contact');
            $t->unsignedBigInteger('transport')->nullable()->after('rate');
            $t->string('rate_note', 160)->nullable()->after('transport');
            $t->timestamp('rate_checked_at')->nullable()->after('rate_note');
            $t->boolean('content_rights')->default(false)->after('rate_checked_at');
            $t->string('found_via', 80)->nullable()->after('content_rights');
        });
        Schema::table('kol_posts', function (Blueprint $t) {
            $t->foreignId('source_kol_id')->nullable()->after('kol_id')->constrained('kols')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('kol_posts', function (Blueprint $t) {
            $t->dropConstrainedForeignId('source_kol_id');
        });
        Schema::table('kols', function (Blueprint $t) {
            $t->dropColumn(['area', 'rate', 'transport', 'rate_note', 'rate_checked_at', 'content_rights', 'found_via']);
        });
    }
};

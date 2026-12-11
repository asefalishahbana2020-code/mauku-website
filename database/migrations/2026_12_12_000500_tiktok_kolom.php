<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('visits', function (Blueprint $t) {
            $t->string('ttclid', 200)->nullable();
            $t->string('ttp', 100)->nullable();
            $t->timestamp('tiktok_booking_sent_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('visits', function (Blueprint $t) {
            $t->dropColumn(['ttclid', 'ttp', 'tiktok_booking_sent_at']);
        });
    }
};

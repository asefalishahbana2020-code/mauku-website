<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('visits', function (Blueprint $t) {
            // Data teknis (IP & browser dihapus otomatis setelah 90 hari)
            $t->string('ip', 45)->nullable()->index();
            $t->string('ua', 400)->nullable();
            $t->string('country', 2)->nullable();
            $t->string('region', 80)->nullable();
            $t->string('city', 80)->nullable();
            // ID klik iklan untuk dikirim balik ke Google / Meta
            $t->string('gclid', 200)->nullable();
            $t->string('gbraid', 200)->nullable();
            $t->string('wbraid', 200)->nullable();
            $t->string('fbc', 300)->nullable();
            $t->string('fbp', 100)->nullable();
            // Lead WhatsApp & booking
            $t->string('lead_code', 12)->nullable()->unique();
            $t->timestamp('wa_at')->nullable()->index();
            $t->timestamp('booked_at')->nullable()->index();
            $t->unsignedBigInteger('booked_value')->nullable();
            $t->string('booking_note', 190)->nullable();
            $t->string('phone_hash', 64)->nullable();
            $t->boolean('meta_qv_sent')->default(false);
            $t->timestamp('meta_booking_sent_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('visits', function (Blueprint $t) {
            $t->dropUnique(['lead_code']);
            $t->dropIndex(['ip']);
            $t->dropIndex(['wa_at']);
            $t->dropIndex(['booked_at']);
            $t->dropColumn(['ip', 'ua', 'country', 'region', 'city', 'gclid', 'gbraid', 'wbraid', 'fbc', 'fbp', 'lead_code', 'wa_at',
                'booked_at', 'booked_value', 'booking_note', 'phone_hash', 'meta_qv_sent', 'meta_booking_sent_at']);
        });
    }
};

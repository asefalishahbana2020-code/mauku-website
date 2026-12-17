<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Pengingat booking H-1: kapan pelanggan sudah diingatkan lewat WA
        Schema::table('bookings', function (Blueprint $t) {
            $t->timestamp('reminded_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $t) {
            $t->dropColumn('reminded_at');
        });
    }
};

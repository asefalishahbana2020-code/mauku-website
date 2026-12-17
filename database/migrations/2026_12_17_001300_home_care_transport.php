<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $t) {
            $t->unsignedSmallInteger('travel_min')->nullable(); // menit perjalanan sekali jalan (home care)
        });
        Schema::create('booking_trips', function (Blueprint $t) {
            $t->id();
            $t->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete();
            $t->string('leg', 6); // pergi | pulang
            $t->string('provider', 12);
            $t->unsignedInteger('cost');
            $t->string('account', 6)->default('kas');
            $t->string('receipt')->nullable();
            $t->foreignId('cash_entry_id')->nullable()->constrained('cash_entries')->nullOnDelete();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->unique(['booking_id', 'leg']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_trips');
        Schema::table('bookings', fn (Blueprint $t) => $t->dropColumn('travel_min'));
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Harga home care terpisah dari harga di salon; lokasi layanan tercatat di nota. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('treatments', function (Blueprint $t) {
            $t->unsignedInteger('home_price')->nullable()->after('price'); // kosong = sama dengan harga di salon
        });
        Schema::table('transactions', function (Blueprint $t) {
            $t->string('location', 10)->default('store'); // store | home
        });
    }

    public function down(): void
    {
        Schema::table('treatments', fn (Blueprint $t) => $t->dropColumn('home_price'));
        Schema::table('transactions', fn (Blueprint $t) => $t->dropColumn('location'));
    }
};

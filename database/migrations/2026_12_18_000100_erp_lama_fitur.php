<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Fitur dari ERP lama: absen dibatasi lokasi salon, pengeluaran rutin bulanan. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $t) {
            $t->boolean('att_anywhere')->default(false)->after('active'); // boleh absen dari luar salon
        });
        Schema::table('attendance', function (Blueprint $t) {
            $t->unsignedSmallInteger('in_distance')->nullable()->after('in_method'); // jarak ke salon (meter) saat absen
            $t->unsignedSmallInteger('out_distance')->nullable()->after('out_method');
        });
        Schema::create('recurring_expenses', function (Blueprint $t) {
            $t->id();
            $t->string('name', 80);
            $t->foreignId('category_id')->nullable()->constrained('finance_categories')->nullOnDelete();
            $t->unsignedInteger('amount');
            $t->string('account', 6)->default('kas');
            $t->unsignedTinyInteger('day')->default(1); // tanggal jatuh tempo tiap bulan (1–28)
            $t->boolean('active')->default(true);
            $t->timestamps();
        });
        Schema::table('cash_entries', function (Blueprint $t) {
            $t->foreignId('recurring_id')->nullable()->after('stock_ref')->constrained('recurring_expenses')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('cash_entries', function (Blueprint $t) {
            $t->dropConstrainedForeignId('recurring_id');
        });
        Schema::dropIfExists('recurring_expenses');
        Schema::table('attendance', fn (Blueprint $t) => $t->dropColumn(['in_distance', 'out_distance']));
        Schema::table('employees', fn (Blueprint $t) => $t->dropColumn('att_anywhere'));
    }
};

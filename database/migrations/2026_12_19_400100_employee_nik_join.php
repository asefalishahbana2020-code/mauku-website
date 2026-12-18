<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $t) {
            if (! Schema::hasColumn('employees', 'nik')) {
                $t->string('nik', 30)->nullable(); // Nomor Induk Karyawan
            }
            if (! Schema::hasColumn('employees', 'joined_at')) {
                $t->date('joined_at')->nullable(); // tanggal masuk kerja
            }
        });
    }

    public function down(): void
    {
        Schema::table('employees', fn (Blueprint $t) => $t->dropColumn(['nik', 'joined_at']));
    }
};

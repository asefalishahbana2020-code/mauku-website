<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sim_records', function (Blueprint $t) {
            $t->id();
            $t->string('tbl', 60);
            $t->unsignedBigInteger('row_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sim_records');
    }
};

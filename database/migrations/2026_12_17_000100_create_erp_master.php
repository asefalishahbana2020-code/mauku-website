<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** ERP tahap 1: layanan (dengan harga, hanya di admin), pelanggan, karyawan. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('treatment_categories', function (Blueprint $t) {
            $t->id();
            $t->string('name', 80);
            $t->unsignedInteger('sort')->default(0);
            $t->timestamps();
        });
        Schema::create('treatments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('category_id')->nullable()->constrained('treatment_categories')->nullOnDelete();
            $t->string('code', 20)->nullable();
            $t->string('name', 120);
            $t->string('division', 10)->default('spa'); // salon | spa
            $t->unsignedInteger('duration_min')->default(60);
            $t->unsignedInteger('price')->default(0);
            $t->boolean('home_care')->default(false);
            $t->text('description')->nullable();
            $t->boolean('active')->default(true);
            $t->timestamps();
        });
        Schema::create('customers', function (Blueprint $t) {
            $t->id();
            $t->string('name', 120);
            $t->string('phone', 20)->nullable()->index();
            $t->string('gender', 1)->nullable(); // P | L
            $t->date('birth_date')->nullable();
            $t->string('address', 255)->nullable();
            $t->string('area', 80)->nullable();
            $t->string('source', 30)->nullable(); // tahu Mauku dari mana
            $t->text('notes')->nullable();
            $t->boolean('wa_opt_out')->default(false);
            $t->timestamps();
            $t->softDeletes();
        });
        Schema::create('employees', function (Blueprint $t) {
            $t->id();
            $t->string('name', 80);
            $t->string('phone', 20)->nullable();
            $t->string('division', 12)->default('spa'); // salon | spa | backoffice
            $t->string('position', 40)->nullable();
            $t->boolean('is_therapist')->default(true);
            $t->string('color', 9)->nullable();
            $t->boolean('active')->default(true);
            $t->unsignedInteger('sort')->default(0);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('treatments');
        Schema::dropIfExists('treatment_categories');
        Schema::dropIfExists('customers');
        Schema::dropIfExists('employees');
    }
};

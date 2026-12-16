<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** ERP tahap 2: booking per terapis + jadwal kerja (dipakai cek jam kerja; diatur di tahap absensi). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $t) {
            $t->id();
            $t->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $t->string('customer_name', 120);
            $t->string('customer_phone', 20)->nullable();
            $t->date('date')->index();
            $t->string('location', 10)->default('store'); // store | home
            $t->string('address', 255)->nullable();
            $t->string('status', 14)->default('dipesan'); // dipesan|datang|selesai|batal|tidak_datang
            $t->string('lead_code', 8)->nullable()->index(); // "Kode web" dari chat WhatsApp
            $t->unsignedBigInteger('transaction_id')->nullable();
            $t->text('notes')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });
        Schema::create('booking_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete();
            $t->foreignId('treatment_id')->nullable()->constrained('treatments')->nullOnDelete();
            $t->string('service_name', 120);
            $t->foreignId('therapist_id')->nullable()->constrained('employees')->nullOnDelete();
            $t->dateTime('start_at');
            $t->dateTime('end_at');
            $t->unsignedInteger('price')->default(0);
            $t->index(['therapist_id', 'start_at']);
        });
        Schema::create('work_schedules', function (Blueprint $t) {
            $t->id();
            $t->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $t->unsignedTinyInteger('weekday'); // 0 = Minggu … 6 = Sabtu
            $t->boolean('is_off')->default(false);
            $t->string('start_time', 5)->nullable();
            $t->string('end_time', 5)->nullable();
            $t->unique(['employee_id', 'weekday']);
        });
        Schema::create('schedule_overrides', function (Blueprint $t) {
            $t->id();
            $t->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $t->date('date');
            $t->string('type', 8); // libur|cuti|izin|sakit|masuk (jam khusus)
            $t->string('start_time', 5)->nullable();
            $t->string('end_time', 5)->nullable();
            $t->string('notes', 255)->nullable();
            $t->timestamps();
            $t->index(['employee_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_items');
        Schema::dropIfExists('bookings');
        Schema::dropIfExists('work_schedules');
        Schema::dropIfExists('schedule_overrides');
    }
};

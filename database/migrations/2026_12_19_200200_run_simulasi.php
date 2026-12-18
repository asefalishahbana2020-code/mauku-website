<?php

use App\Models\Setting;
use App\Services\Erp\Simulation;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Log;

/** Sekali jalan saat deploy: isi data simulasi (SIM) untuk dicoba Owner. Gagal tidak menghentikan deploy. */
return new class extends Migration
{
    public function up(): void
    {
        try {
            Simulation::run();
        } catch (Throwable $e) {
            Log::warning('Data simulasi tidak diisi otomatis: '.$e->getMessage());
            Setting::putMany(['sim_info' => ['at' => null, 'summary' => [], 'error' => $e->getMessage()]]);
        }
    }

    public function down(): void
    {
        Simulation::purge();
    }
};

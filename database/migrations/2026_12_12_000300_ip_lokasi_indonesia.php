<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('ip_ranges');
        Schema::create('ip_ranges', function (Blueprint $t) {
            $t->id();
            $t->char('ip_start', 32)->index();
            $t->char('ip_end', 32);
            $t->string('region', 80);
            $t->string('city', 80);
        });

        // Basis data lokasi IP Indonesia (IP Geolocation by DB-IP, CC BY 4.0)
        $file = database_path('geo/ip-indonesia.csv.gz');
        if (is_file($file) && ($fh = gzopen($file, 'r'))) {
            $batch = [];
            while (($row = fgetcsv($fh, 0, ',', '"', '')) !== false) {
                if (count($row) < 4) {
                    continue;
                }
                $batch[] = ['ip_start' => $row[0], 'ip_end' => $row[1], 'region' => $row[2], 'city' => $row[3]];
                if (count($batch) === 500) {
                    DB::table('ip_ranges')->insert($batch);
                    $batch = [];
                }
            }
            if ($batch) {
                DB::table('ip_ranges')->insert($batch);
            }
            gzclose($fh);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ip_ranges');
    }
};

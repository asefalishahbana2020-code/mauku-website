<?php

use App\Models\Perk;
use Illuminate\Database\Migrations\Migration;

/** Tambah 2 keunggulan (USP) jika belum ada. */
return new class extends Migration
{
    public function up(): void
    {
        $sort = (int) Perk::query()->max('sort');
        foreach ([
            ['title' => 'Tanpa biaya booking', 'subtitle' => 'Bayar setelah treatment', 'icon' => 'wallet'],
            ['title' => 'Gratis reschedule', 'subtitle' => 'Hingga H-1', 'icon' => 'calendar'],
        ] as $p) {
            if (! Perk::query()->where('title', $p['title'])->exists()) {
                Perk::query()->create($p + ['is_active' => true, 'sort' => ++$sort]);
            }
        }
    }

    public function down(): void
    {
        //
    }
};

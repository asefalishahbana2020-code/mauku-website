<?php

use App\Models\Setting;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Storage;

/** Foto awal untuk kolom kiri FAQ (hanya jika masih kosong). */
return new class extends Migration
{
    public function up(): void
    {
        $src = database_path('foto-awal/galeri-terapis.jpg');
        if (filled(Setting::query()->where('key', 'faq_image')->first()?->value) || ! is_file($src)) {
            return;
        }
        Storage::disk('public')->put('awal/faq.jpg', file_get_contents($src));
        Setting::putMany(['faq_image' => 'awal/faq.jpg']);
    }

    public function down(): void
    {
        //
    }
};

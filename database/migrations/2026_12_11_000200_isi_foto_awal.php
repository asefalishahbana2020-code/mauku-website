<?php

use App\Models\GalleryImage;
use App\Models\Service;
use App\Models\Setting;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Storage;

/**
 * Isi foto awal (database/foto-awal) ke tempat foto yang MASIH KOSONG.
 * Foto yang sudah diupload lewat admin tidak pernah ditimpa.
 */
return new class extends Migration
{
    private function put(string $name): ?string
    {
        $src = database_path("foto-awal/{$name}.jpg");
        if (! is_file($src)) {
            return null;
        }
        $path = "awal/{$name}.jpg";
        Storage::disk('public')->put($path, file_get_contents($src));

        return $path;
    }

    public function up(): void
    {
        $settings = [
            'hero_image' => 'header',
            'store_image' => 'store',
            'home_image' => 'home-care',
            'og_image' => 'share-link',
        ];
        foreach ($settings as $key => $file) {
            if (blank(Setting::query()->where('key', $key)->first()?->value) && ($p = $this->put($file))) {
                Setting::putMany([$key => $p]);
            }
        }

        $services = [
            'body massage' => 'body-massage',
            'hot stone' => 'hot-stone',
            'hamil' => 'ibu-hamil',
            'bekam' => 'bekam',
            'kop angin' => 'kop-angin',
            'kids' => 'kids-massage',
            'salon' => 'salon',
        ];
        foreach (Service::query()->get() as $sv) {
            if (filled($sv->image)) {
                continue;
            }
            foreach ($services as $needle => $file) {
                if (str_contains(strtolower($sv->name), $needle) && ($p = $this->put($file))) {
                    $sv->update(['image' => $p]);
                    break;
                }
            }
        }

        if (GalleryImage::query()->count() === 0) {
            $gallery = ['body-massage', 'galeri-produk', 'galeri-terapis', 'galeri-ruang-spa', 'hot-stone'];
            foreach ($gallery as $i => $file) {
                if ($p = $this->put($file)) {
                    GalleryImage::query()->create(['image' => $p, 'is_active' => true, 'sort' => $i + 1]);
                }
            }
        }
    }

    public function down(): void
    {
        //
    }
};

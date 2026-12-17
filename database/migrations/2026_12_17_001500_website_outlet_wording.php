<?php

use App\Models\Setting;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Ejaan website: "store" → "Outlet", "home care" → "Home Care" (permintaan owner).
 * Hanya teks yang tampil di website (pengaturan Isi website, layanan, FAQ, keunggulan,
 * angka, keterangan galeri, halaman SEO). Ulasan pelanggan tidak diubah (kata-kata asli pelanggan).
 */
return new class extends Migration
{
    /** Pengaturan yang bukan teks tampilan (kata kunci deteksi chat, alamat link, dsb.). */
    private const SKIP_KEYS = ['chat_qualify_keywords', 'chat_booking_keywords', 'maps_url', 'maps_embed'];

    public static function fix(?string $t): ?string
    {
        if ($t === null || $t === '' || str_starts_with($t, 'http') || ! str_contains($t, ' ')) {
            return $t;
        }
        $t = preg_replace('/(?<![\/.\w])[Ss]tore(?![\/_\w])/u', 'Outlet', $t);

        return preg_replace('/(?:(?<=\\\\n)|\b)[Hh]ome care\b/u', 'Home Care', $t);
    }

    private static function deep(mixed $v): mixed
    {
        if (is_string($v)) {
            return self::fix($v);
        }
        if (is_array($v)) {
            return array_map(fn ($x) => self::deep($x), $v);
        }

        return $v;
    }

    public function up(): void
    {
        foreach (Setting::all() as $s) {
            if (in_array($s->key, self::SKIP_KEYS, true) || str_ends_with($s->key, '_url') || str_ends_with($s->key, '_image') || str_ends_with($s->key, '_keywords')) {
                continue;
            }
            $new = self::deep($s->value);
            if ($new !== $s->value) {
                $s->value = $new;
                $s->save();
            }
        }

        $tables = [
            'services' => ['name', 'duration', 'description'],
            'faqs' => ['question', 'answer'],
            'perks' => ['title', 'subtitle'],
            'stats' => ['label'],
            'gallery_images' => ['caption'],
        ];
        foreach ($tables as $table => $cols) {
            foreach (DB::table($table)->get() as $row) {
                $upd = [];
                foreach ($cols as $c) {
                    $v = self::fix($row->{$c});
                    if ($v !== $row->{$c}) {
                        $upd[$c] = $v;
                    }
                }
                if ($upd) {
                    DB::table($table)->where('id', $row->id)->update($upd);
                }
            }
        }

        // Halaman SEO: teks biasa + bagian/FAQ (JSON)
        foreach (DB::table('seo_pages')->get() as $row) {
            $upd = [];
            foreach (['title', 'meta_description', 'h1', 'intro'] as $c) {
                $v = self::fix($row->{$c});
                if ($v !== $row->{$c}) {
                    $upd[$c] = $v;
                }
            }
            foreach (['sections', 'faqs'] as $c) {
                $data = json_decode((string) $row->{$c}, true);
                if (is_array($data)) {
                    $new = self::deep($data);
                    if ($new !== $data) {
                        $upd[$c] = json_encode($new, JSON_UNESCAPED_UNICODE);
                    }
                }
            }
            if ($upd) {
                DB::table('seo_pages')->where('id', $row->id)->update($upd);
            }
        }

        Cache::forget(Setting::CACHE_KEY.'.stored');
    }

    public function down(): void
    {
        // Perubahan ejaan tidak dikembalikan.
    }
};

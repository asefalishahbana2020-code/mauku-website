<?php

namespace App\Services;

use App\Models\SeoPage;
use App\Models\Setting;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Foto utama halaman SEO dibuat sendiri oleh Gemini sesuai isi halaman (bukan dari Galeri).
 * Aturan konten Mauku: model Asia, terapis & seragam tidak tampak (hanya tangan), tanpa teks/logo/harga.
 */
class SeoImage
{
    public const MODEL = 'gemini-2.5-flash-image';

    public static function model(): string
    {
        return trim((string) Setting::get('ai_image_model')) ?: self::MODEL;
    }

    public static function prompt(SeoPage $p): string
    {
        $topics = collect($p->sections ?? [])->pluck('h2')->filter()->take(4)->implode('; ');

        return 'Buat 1 foto realistis gaya fotografi komersial premium untuk halaman website salon & spa wanita "Mauku Salon & Spa" di Indonesia. '
            .'Topik halaman: "'.$p->keyword.'". Judul: "'.$p->h1.'". Isi: '.$topics.'. '
            .'Aturan WAJIB: model orang Asia (Indonesia); pelanggan wanita atau anak/bayi sesuai topik, tampak rileks dan nyaman; '
            .'terapis TIDAK tampak wajah/badannya dan tidak ada seragam, cukup tangan yang sedang merawat (close-up); '
            .'tanpa teks, tulisan, logo, harga, atau watermark; sopan, tidak vulgar, pakaian/handuk tertutup. '
            .'Suasana ruangan spa hangat dan bersih: krem, hijau sage, kayu, tanaman, cahaya lembut. Rasio 16:9, horizontal.';
    }

    /** Buat foto, simpan di disk public (folder seo), kembalikan path relatif. */
    public static function generate(SeoPage $p): string
    {
        return self::make(self::prompt($p), 'seo/'.SeoPage::imageFileName($p->keyword, 'jpg'), '16:9');
    }

    /** Buat 1 foto dari prompt bebas (dipakai juga untuk postingan Google Maps), simpan di disk public. */
    public static function make(string $prompt, string $path, string $ratio = '16:9'): string
    {
        $key = KolScout::key();
        if (! $key) {
            throw new RuntimeException('Token Gemini belum diisi.');
        }
        $res = AiAnalyst::http(120)->withHeaders(['x-goog-api-key' => $key])
            ->post('https://generativelanguage.googleapis.com/v1beta/models/'.rawurlencode(self::model()).':generateContent', [
                'contents' => [['parts' => [['text' => $prompt]]]],
                'generationConfig' => ['responseModalities' => ['IMAGE'], 'imageConfig' => ['aspectRatio' => $ratio]],
            ]);
        if (! $res->successful()) {
            throw new RuntimeException('Gemini gagal membuat foto ('.$res->status().'): '.mb_substr((string) $res->json('error.message', $res->body()), 0, 200));
        }
        $data = collect($res->json('candidates.0.content.parts', []))->pluck('inlineData.data')->filter()->first();
        $bin = $data ? base64_decode($data, true) : false;
        if (! $bin) {
            throw new RuntimeException('Gemini tidak mengirim foto. Coba lagi.');
        }
        Storage::disk('public')->put($path, self::toJpeg($bin));

        return $path;
    }

    /** Perkecil ke lebar maks 1600 px, simpan JPG kualitas 82 (ringan untuk HP). */
    private static function toJpeg(string $bin): string
    {
        if (! function_exists('imagecreatefromstring') || ! ($im = @imagecreatefromstring($bin))) {
            return $bin;
        }
        $w = imagesx($im);
        $h = imagesy($im);
        if ($w > 1600) {
            $nh = (int) round($h * 1600 / $w);
            $dst = imagecreatetruecolor(1600, $nh);
            imagecopyresampled($dst, $im, 0, 0, 0, 0, 1600, $nh, $w, $h);
            $im = $dst;
        }
        ob_start();
        imagejpeg($im, null, 82);

        return (string) ob_get_clean();
    }

    /** Buat foto untuk halaman; gagal tidak menghentikan penulisan halaman. */
    public static function attach(SeoPage $p): ?string
    {
        try {
            $old = $p->image;
            $path = self::generate($p);
            $p->update(['image' => $path]);
            if ($old && str_starts_with($old, 'seo/') && $old !== $path) {
                Storage::disk('public')->delete($old);
            }

            return null;
        } catch (\Throwable $e) {
            return $e->getMessage();
        }
    }
}

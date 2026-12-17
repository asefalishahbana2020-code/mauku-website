<?php

namespace App\Services;

use App\Models\GbpPost;
use App\Models\Setting;
use App\Support\MarketTarget;
use Illuminate\Support\Str;
use RuntimeException;

/** AI penulis postingan Google Business Profile (Google Maps). */
class GbpWriter
{
    /** Kata yang tidak boleh muncul: harga, diskon, nomor telepon (ditolak Google), klaim berlebihan. */
    private const BANNED = '/(\bRp\.?\s?\d|\d+\s?(rb|ribu|k)\b|harga|diskon|promo|potongan|murah|gratis\s+treatment|terbaik|nomor\s*1|no\.?\s*1\b|#1|\+?62\s?8\d|08\d{6,}|https?:\/\/|www\.)/iu';

    public static function write(string $type, string $service = '', string $area = '', string $topic = '', string $persona = ''): GbpPost
    {
        $city = (string) Setting::get('city', 'Bekasi');
        $area = trim($area) ?: $city;
        $recent = GbpPost::query()->latest()->limit(6)->pluck('body')
            ->map(fn ($b) => '- '.Str::limit(str_replace("\n", ' ', $b), 110))->implode("\n");

        $prompt = "Tulis 1 postingan Google Business Profile (postingan \"Pembaruan\" di Google Maps) dalam bahasa Indonesia untuk bisnis berikut.\n\n"
            .SeoWriter::facts()."\n\n"
            .'Jenis postingan: '.(GbpPost::TYPES[$type] ?? $type)."\n"
            .($service !== '' ? "Layanan yang diangkat: {$service}\n" : '')
            ."Area sasaran: {$area}\n"
            .($topic !== '' ? "Arahan admin: {$topic}\n" : '')
            .(($pp = MarketTarget::persona($persona)) ? 'Tulis khusus untuk persona '.$pp['name'].' ('.($pp['age'] ?? '').'): '.($pp['profile'] ?? '').' Kebutuhan: '.($pp['needs'] ?? '').' Kekhawatiran: '.($pp['worries'] ?? '')."; jawab kekhawatiran itu secara halus.\n" : '')
            .($recent !== '' ? "\nPostingan sebelumnya (jangan mengulang sudut pandang yang sama):\n{$recent}\n" : '')
            ."\nATURAN WAJIB:\n"
            ."- 60–150 kata, maksimal 900 karakter. Kalimat pendek, hangat, tenang, kesan premium. Boleh 1–2 emoji yang lembut, tanpa hashtag.\n"
            ."- Kalimat pertama langsung menarik dan menyebut layanan + {$area} secara alami (penting untuk pencarian lokal).\n"
            ."- DILARANG: harga, angka rupiah, diskon, promo, kata murah, nomor telepon, link/URL, klaim 'terbaik'/'nomor 1', testimoni atau jumlah pelanggan karangan.\n"
            ."- Ikuti aturan layanan: salon hanya di Outlet; Home Care khusus wanita & anak; free transport hanya untuk area yang disebut.\n"
            ."- Akhiri dengan ajakan: klik tombol di bawah untuk chat WhatsApp dan tanya jadwal/harga.\n"
            ."- photo_idea: saran 1 foto (model Asia/Indonesia; terapis dan seragam tidak terlihat; fokus suasana, tangan, produk, atau ruangan).\n\n"
            ."Jawab HANYA JSON dalam blok ```json:\n"
            .'{"body":"...","photo_idea":"..."}';

        $d = SeoWriter::object(SeoWriter::askPublic($prompt, 0.7));
        $body = self::clean((string) ($d['body'] ?? ''));
        if (mb_strlen($body) < 80) {
            throw new RuntimeException('AI tidak menulis postingan yang bisa dipakai. Coba lagi.');
        }

        return GbpPost::create([
            'type' => array_key_exists($type, GbpPost::TYPES) ? $type : 'update',
            'topic' => Str::limit(trim(($persona !== '' ? 'Untuk '.$persona.' · ' : '').($service !== '' ? $service.' · ' : '').($topic !== '' ? $topic.' · ' : '').$area, ' ·'), 195, ''),
            'body' => $body,
            'photo_idea' => Str::limit(strip_tags((string) ($d['photo_idea'] ?? '')), 295, '') ?: null,
            'ai_generated' => true,
        ]);
    }

    /** Buang tag, hashtag dan kalimat yang melanggar aturan; batasi 1.500 karakter (batas Google). */
    public static function clean(string $text): string
    {
        $text = trim(strip_tags(str_replace(['\\n', "\r"], ["\n", ''], $text)));
        $text = preg_replace('/(^|\s)#[\p{L}\d_]+/u', '$1', $text);
        $out = [];
        foreach (preg_split('/\n/', $text) as $line) {
            $parts = preg_split('/(?<=[.!?…])\s+/u', $line);
            $keep = array_filter($parts, fn ($s) => ! preg_match(self::BANNED, $s));
            $out[] = trim(implode(' ', $keep));
        }
        $text = trim(preg_replace("/\n{3,}/", "\n\n", implode("\n", $out)));

        return Str::limit($text, 1490, '');
    }
}

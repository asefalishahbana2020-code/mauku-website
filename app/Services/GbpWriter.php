<?php

namespace App\Services;

use App\Models\GbpPost;
use App\Models\SeoPage;
use App\Models\Service;
use App\Models\Setting;
use App\Support\Funnel;
use App\Support\MarketTarget;
use Illuminate\Support\Facades\Storage;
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
            .'- '.rescue(fn () => Funnel::aiGoal(true), '', false)."\n"
            .'- '.Funnel::aiRule('mofu')." Postingan Maps dibaca orang yang sedang menimbang tempat di {$area}: bangun rasa yakin.\n"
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

    /**
     * Tanpa isian: AI memilih sendiri jenis (bergiliran), layanan (yang paling lama tidak diangkat),
     * persona (Target Pasar) dan area, lalu menulis teks + membuat foto. Hasil = draft siap direview.
     */
    public static function auto(): GbpPost
    {
        $used = GbpPost::query()->latest()->limit(count(GbpPost::TYPES) - 1)->pluck('type')->all();
        $type = collect(array_keys(GbpPost::TYPES))->reject(fn ($t) => $t === 'artikel')->first(fn ($t) => ! in_array($t, $used, true)) ?? 'layanan';
        $service = '';
        if (in_array($type, ['layanan', 'homecare', 'tips'], true)) {
            $recent = GbpPost::query()->latest()->limit(20)->pluck('topic')->implode(' ');
            $names = Service::visible()->pluck('name')->all();
            $fresh = array_values(array_filter($names, fn ($n) => ! str_contains($recent, $n)));
            $service = (string) (collect($fresh ?: $names)->shuffle()->first() ?? '');
        }
        $personas = MarketTarget::personaNames();
        $persona = $personas ? $personas[array_rand($personas)] : '';
        $areas = preg_split('/\s*,\s*/', KolHashtags::DEFAULT_AREAS['Bekasi']);
        $area = random_int(0, 2) === 0 ? '' : $areas[array_rand($areas)]; // kadang kota saja
        $post = self::write($type, $service, $area, '', $persona);
        self::$imageError = self::image($post);

        return $post;
    }

    /**
     * Artikel baru terbit → postingan Google Maps yang merangkum artikel itu, TANPA token AI:
     * teks dari judul + ringkasan + poin H2 artikel (sudah ditulis AI), foto artikel dipakai ulang,
     * tombol "Pelajari lebih lanjut" menuju artikel. Satu artikel = satu postingan.
     */
    public static function fromArticle(SeoPage $a): ?GbpPost
    {
        if ($a->status !== 'published' || GbpPost::query()->where('seo_page_id', $a->id)->exists()) {
            return null;
        }
        $sentences = fn (?string $t, int $n) => implode(' ', array_slice(preg_split('/(?<=[.!?])\s+/u', trim(strip_tags((string) $t))) ?: [], 0, $n));
        $summary = trim((string) $a->meta_description) ?: $sentences($a->intro, 2);
        if (mb_strlen($summary) < 120) {
            $summary = trim($summary.' '.$sentences($a->intro, 2));
        }
        $points = collect($a->sections ?? [])->pluck('h2')->filter()->take(3)->map(fn ($h) => '• '.trim(strip_tags($h)))->implode("\n");
        $body = self::clean($a->h1."\n\n".$summary.($points ? "\n\nDi artikel ini:\n".$points : '')
            ."\n\nBaca selengkapnya lewat tombol di bawah, atau chat WhatsApp kami untuk tanya jadwal.");
        if (mb_strlen($body) < 80) {
            return null;
        }

        return GbpPost::create([
            'type' => 'artikel', 'seo_page_id' => $a->id, 'url' => $a->url(),
            'topic' => Str::limit('Artikel: '.$a->keyword, 195, ''), 'body' => $body,
            'image' => $a->image ?: null, 'ai_generated' => true,
        ]);
    }

    /** Pesan galat foto terakhir (null = foto berhasil). */
    public static ?string $imageError = null;

    /** Foto 4:3 buatan Gemini sesuai isi postingan (aturan: model Asia, terapis tidak tampak, tanpa teks). */
    public static function image(GbpPost $p): ?string
    {
        try {
            $prompt = 'Buat 1 foto realistis gaya fotografi komersial premium untuk postingan Google Maps "Mauku Salon & Spa" di Indonesia. '
                .'Jenis postingan: '.(GbpPost::TYPES[$p->type] ?? $p->type).'. Isi postingan: "'.Str::limit($p->body, 400).'". '
                .($p->photo_idea ? 'Ide foto: '.$p->photo_idea.'. ' : '')
                .'Aturan WAJIB: model orang Asia (Indonesia); pelanggan wanita atau anak/bayi sesuai isi, tampak rileks; '
                .'terapis TIDAK tampak wajah/badannya dan tidak ada seragam, cukup tangan (close-up); '
                .'tanpa teks, tulisan, logo, harga, atau watermark; sopan, pakaian/handuk tertutup. '
                .'Suasana spa hangat dan bersih: krem, hijau sage, kayu, tanaman, cahaya lembut. Rasio 4:3, horizontal.';
            $old = $p->image;
            $path = SeoImage::make($prompt, 'gbp/'.(Str::slug(Str::limit($p->topic ?: $p->type, 40, '')) ?: 'mauku').'-'.Str::lower(Str::random(5)).'.jpg', '4:3');
            $p->update(['image' => $path]);
            if ($old && str_starts_with($old, 'gbp/') && $old !== $path) {
                Storage::disk('public')->delete($old);
            }

            return null;
        } catch (\Throwable $e) {
            return $e->getMessage();
        }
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

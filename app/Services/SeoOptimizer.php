<?php

namespace App\Services;

use App\Filament\Resources\Kols\KolResource;
use App\Models\Faq;
use App\Models\GalleryImage;
use App\Models\Perk;
use App\Models\Review;
use App\Models\SeoPage;
use App\Models\Service;
use App\Models\Setting;
use App\Models\Stat;
use App\Support\SeoAnalyzer;
use App\Support\Site;
use Illuminate\Support\Str;
use RuntimeException;

/** Agen AI optimasi SEO: membaca hasil analisis, menulis ulang teks, lalu menghitung ulang nilai sebelum disimpan. */
class SeoOptimizer
{
    /** Teks beranda yang boleh diubah AI (key pengaturan => keterangan). */
    public const HOME_FIELDS = [
        'seo_title' => 'Judul di Google', 'seo_description' => 'Deskripsi di Google', 'hero_title' => 'Judul besar (H1)', 'hero_text' => 'Paragraf pembuka',
        'care_title' => 'Subjudul home care (H2)', 'care_text' => 'Teks home care', 'services_title' => 'Subjudul layanan (H2)',
        'gallery_title' => 'Subjudul galeri (H2)', 'gallery_text' => 'Teks galeri', 'booking_title' => 'Subjudul ajakan booking (H2)', 'booking_text' => 'Teks ajakan booking',
        'faq_title' => 'Subjudul FAQ (H2)', 'faq_text' => 'Teks FAQ', 'reviews_title' => 'Subjudul ulasan (H2)', 'location_title' => 'Subjudul lokasi (H2)',
    ];

    public const AREA_FIELDS = ['title' => 'Judul di Google', 'meta_description' => 'Deskripsi di Google', 'h1' => 'Judul besar (H1)', 'intro' => 'Pembuka', 'sections' => 'Bagian isi', 'faqs' => 'Tanya jawab'];

    public const TARGET = 85;

    /** Analisis beranda dengan teks pengganti (tanpa menyimpan). */
    public static function analyzeHome(array $over = [], ?string $keyword = null): array
    {
        $s = array_replace(Setting::all_(), $over);
        $html = view('site.home', ['s' => $s, 'site' => new Site($s), 'services' => Service::visible()->get(), 'perks' => Perk::visible()->get(),
            'gallery' => GalleryImage::visible()->get(), 'reviews' => Review::visible()->get(), 'faqs' => Faq::visible()->get(), 'stats' => Stat::visible()->get()])->render();
        $keyword ??= ((array) ($s['seo_pages'] ?? []))['/']['keyword'] ?? null;

        return SeoAnalyzer::analyze($html, $keyword, (string) ($s['seo_title'] ?? ''), (string) ($s['seo_description'] ?? ''), '/', KolResource::branches());
    }

    public static function analyzeArea(SeoPage $page, array $over = []): array
    {
        $p = (clone $page)->fill($over);
        $s = Setting::all_();
        $html = view('site.area', ['page' => $p, 's' => $s, 'site' => new Site($s), 'services' => Service::visible()->get(),
            'others' => SeoPage::query()->published()->whereKeyNot($page->id)->limit(8)->get()])->render();

        return SeoAnalyzer::analyze($html, $p->keyword, (string) $p->title, (string) $p->meta_description, $p->path(), KolResource::branches());
    }

    /** @return array{before:int, after:int, changes:array, notes:string, rounds:int} */
    public static function propose(string $path): array
    {
        $area = $path === '/' ? null : SeoPage::query()->where('slug', ltrim($path, '/'))->first();
        if ($path !== '/' && ! $area) {
            throw new RuntimeException('Halaman ini tidak bisa dioptimasi otomatis.');
        }
        $keyword = $area ? $area->keyword : (((array) Setting::get('seo_pages', []))['/']['keyword'] ?? null);
        if (blank($keyword)) {
            throw new RuntimeException('Isi kata kunci utama dulu (tombol "Atur SEO"), lalu jalankan optimasi.');
        }
        $analyze = fn (array $c) => $area ? self::analyzeArea($area, $c) : self::analyzeHome($c, $keyword);
        $current = $area ? collect(self::AREA_FIELDS)->mapWithKeys(fn ($l, $k) => [$k => $area->{$k}])->all()
            : collect(self::HOME_FIELDS)->mapWithKeys(fn ($l, $k) => [$k => Setting::get($k)])->all();

        $before = $analyze([]);
        $best = ['score' => $before['score'], 'changes' => [], 'notes' => ''];
        $changes = [];
        $res = $before;
        for ($round = 1; $round <= 2 && $res['score'] < self::TARGET; $round++) {
            $out = self::ask($keyword, $area, array_replace($current, $changes), $res, $round);
            $changes = array_replace($changes, self::clean($out['changes'] ?? [], $area !== null));
            $res = $analyze($changes);
            if ($res['score'] >= $best['score']) {
                $best = ['score' => $res['score'], 'changes' => $changes, 'notes' => Str::limit(strip_tags((string) ($out['notes'] ?? '')), 400)];
            }
        }
        // Buang yang tidak berubah
        $final = collect($best['changes'])->reject(fn ($v, $k) => json_encode($v) === json_encode($current[$k] ?? null))->all();

        return ['before' => $before['score'], 'after' => $best['score'], 'changes' => $final, 'notes' => $best['notes'], 'rounds' => $round - 1, 'current' => $current];
    }

    private static function ask(string $keyword, ?SeoPage $area, array $values, array $analysis, int $round): array
    {
        $fields = $area ? self::AREA_FIELDS : self::HOME_FIELDS;
        $problems = collect($analysis['checks'])->filter(fn ($c) => $c[0] !== 'good')->map(fn ($c) => '- '.$c[1].($c[2] ? ' ('.$c[2].')' : ''))->implode("\n");
        $kwWords = max(1, count(explode(' ', trim($keyword))));
        $target = max(3, min(10, (int) round($analysis['words'] * 0.015 / $kwWords)));
        $prompt = 'Kamu ahli SEO lokal Indonesia (seperti Yoast SEO). Optimalkan halaman '.($area ? "area {$area->area} ({$area->branch})" : 'beranda')." untuk kata kunci utama \"{$keyword}\".\n"
            ."Fakta bisnis (hanya boleh pakai ini):\n".SeoWriter::facts()."\n\n"
            ."Nilai SEO sekarang {$analysis['score']}/100. Masalah yang harus diperbaiki:\n{$problems}\n\n"
            ."Teks yang boleh diubah (key: keterangan):\n".collect($fields)->map(fn ($l, $k) => "- {$k}: {$l}")->implode("\n")."\n\n"
            ."Nilai sekarang (JSON):\n".json_encode($values, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)."\n\n"
            ."ATURAN:\n"
            ."- Ubah seperlunya saja untuk memperbaiki masalah di atas; pertahankan gaya bahasa yang hangat dan sopan.\n"
            ."- Kata kunci \"{$keyword}\" (persis, boleh beda huruf besar/kecil) wajib di AWAL judul Google, di deskripsi, di judul besar H1, di minimal 1 subjudul H2, dan di kalimat pertama paragraf pembuka.\n"
            ."- Total kemunculan kata kunci di seluruh teks sekitar {$target} kali, alami, jangan dijejalkan.\n"
            .'- Judul Google 40–60 huruf dan sebut nama kota. Deskripsi 120–155 huruf. H1 maks 70 huruf.'.($area ? '' : ' Di hero_title boleh menandai 1–3 kata dengan *bintang* untuk huruf miring.')."\n"
            ."- Kalimat pendek (maks 20 kata).\n"
            ."- DILARANG: harga/tarif/diskon/promo/murah, testimoni karangan, klaim menyembuhkan, angka/sertifikat/penghargaan yang tidak ada di fakta.\n"
            .($area ? "- sections: array {\"h2\",\"body\",\"subs\": [{\"h3\",\"body\"}]} (paragraf dipisah baris kosong; pertahankan/lengkapi H3 di bawah H2); faqs: array {\"q\",\"a\"}. Kirim array lengkap jika mengubahnya.\n" : '')
            .'Jawab HANYA blok ```json {"changes": {"key": "nilai baru", ...}, "notes": "ringkasan perubahan 1-2 kalimat"}. Hanya key yang diubah.';

        return SeoWriter::object(SeoWriter::askPublic($prompt, 0.4));
    }

    /** Bersihkan saran AI: hanya key yang diizinkan, tanpa HTML, tanpa harga/promo. */
    public static function clean(array $changes, bool $area): array
    {
        $allowed = $area ? self::AREA_FIELDS : self::HOME_FIELDS;
        $bad = fn ($t) => (bool) preg_match('/\bRp\b|harga\s+(mulai|hanya|cuma)|diskon|promo|murah|\d+\s?(rb|ribu|k)\b/iu', (string) $t);
        $txt = fn ($t, $n) => Str::limit(trim(preg_replace('/\n{3,}/', "\n\n", strip_tags((string) $t))), $n, '');
        $out = [];
        foreach ($changes as $k => $v) {
            if (! array_key_exists($k, $allowed)) {
                continue;
            }
            if ($k === 'sections' || $k === 'faqs') {
                $rows = collect(is_array($v) ? $v : [])->filter(fn ($r) => is_array($r))->map(fn ($r) => $k === 'sections'
                    ? ['h2' => $txt($r['h2'] ?? '', 120), 'body' => $txt($r['body'] ?? '', 3000), 'subs' => collect(is_array($r['subs'] ?? null) ? $r['subs'] : [])
                        ->filter(fn ($h) => is_array($h) && trim((string) ($h['h3'] ?? '')) !== '')->map(fn ($h) => ['h3' => $txt($h['h3'], 120), 'body' => $txt($h['body'] ?? '', 1500)])->take(4)->values()->all()]
                    : ['q' => $txt($r['q'] ?? '', 200), 'a' => $txt($r['a'] ?? '', 1200)])
                    ->filter(fn ($r) => reset($r) !== '' && ! $bad(implode(' ', $r)))->values()->all();
                if ($rows) {
                    $out[$k] = $rows;
                }

                continue;
            }
            $max = ['seo_title' => 70, 'title' => 80, 'seo_description' => 170, 'meta_description' => 180, 'hero_title' => 90, 'h1' => 120][$k] ?? 1500;
            $t = $txt($v, $max);
            if ($t !== '' && ! $bad($t)) {
                $out[$k] = $t;
            }
        }

        return $out;
    }
}

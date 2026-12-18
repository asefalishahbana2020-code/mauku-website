<?php

namespace App\Support;

use DOMDocument;
use DOMXPath;
use Illuminate\Support\Str;

/** Analisis SEO sederhana ala Yoast: kata kunci utama, judul, deskripsi, isi, gambar, link, keterbacaan. */
class SeoAnalyzer
{
    /** @return array{score:int, label:string, color:string, checks:array<int,array{0:string,1:string,2:string}>, words:int} */
    public static function analyze(string $html, ?string $keyword, string $title, string $desc, string $path, array $cities = []): array
    {
        $doc = new DOMDocument;
        libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="utf-8"?>'.$html);
        libxml_clear_errors();
        $x = new DOMXPath($doc);
        foreach (iterator_to_array($x->query('//script|//style|//noscript|//svg|//template')) as $n) {
            $n->parentNode?->removeChild($n);
        }
        $txt = fn ($nodes) => collect(iterator_to_array($nodes))->map(fn ($n) => self::clean($n->textContent))->filter()->values();
        $h1 = $txt($x->query('//h1'));
        $h2 = $txt($x->query('//h2|//h3'));
        $nH2 = $x->query('//h2')->length;
        $nH3 = $x->query('//h3')->length;
        $order = collect(iterator_to_array($x->query('//h1|//h2|//h3')))->map(fn ($n) => $n->nodeName)->values();
        $h3First = ($i3 = $order->search('h3')) !== false && ($order->search('h2') === false || $i3 < $order->search('h2'));
        $body = self::clean($x->query('//body')->item(0)?->textContent ?? '');
        $words = $body === '' ? [] : preg_split('/\s+/u', $body);
        $wc = count($words);
        $imgs = iterator_to_array($x->query('//img'));
        $noAlt = collect($imgs)->filter(fn ($i) => trim((string) $i->getAttribute('alt')) === '')->count();
        $host = parse_url(url('/'), PHP_URL_HOST);
        $links = collect(iterator_to_array($x->query('//a[@href]')))->map(fn ($a) => $a->getAttribute('href'));
        $internal = $links->filter(fn ($h) => str_starts_with($h, '/') || str_starts_with($h, '#') || parse_url($h, PHP_URL_HOST) === $host)->count();
        $external = $links->filter(fn ($h) => preg_match('#^https?://#', $h) && parse_url($h, PHP_URL_HOST) !== $host && ! str_contains($h, 'wa.me') && ! str_contains($h, 'whatsapp'))->count();

        $c = [];
        $add = function (string $status, string $label, string $tip = '') use (&$c) {
            $c[] = [$status, $label, $tip];
        };
        $kw = self::clean(mb_strtolower((string) $keyword));
        $has = fn (string $s) => $kw !== '' && str_contains(self::clean(mb_strtolower($s)), $kw);

        // Kata kunci utama
        if ($kw === '') {
            $add('bad', 'Kata kunci utama belum diisi', 'Isi kata yang ingin dimenangkan di Google, mis. "spa bekasi".');
        } else {
            $t = self::clean(mb_strtolower($title));
            $add(str_starts_with($t, $kw) ? 'good' : ($has($title) ? 'ok' : 'bad'),
                str_starts_with($t, $kw) ? 'Kata kunci ada di awal judul' : ($has($title) ? 'Kata kunci ada di judul (lebih baik di awal)' : 'Kata kunci tidak ada di judul'));
            $add($has($desc) ? 'good' : 'bad', $has($desc) ? 'Kata kunci ada di deskripsi' : 'Kata kunci tidak ada di deskripsi');
            $add($h1->contains(fn ($h) => $has($h)) ? 'good' : 'bad', $h1->contains(fn ($h) => $has($h)) ? 'Kata kunci ada di judul halaman (H1)' : 'Kata kunci tidak ada di judul halaman (H1)', 'H1 = judul besar di bagian atas halaman.');
            $sub = $h2->filter(fn ($h) => $has($h))->count();
            $add($sub ? 'good' : 'ok', $sub ? 'Kata kunci ada di '.$sub.' subjudul' : 'Kata kunci belum ada di subjudul (H2)');
            $first = self::clean(mb_strtolower(implode(' ', array_slice($words, 0, 120))));
            $add(str_contains($first, $kw) ? 'good' : 'ok', str_contains($first, $kw) ? 'Kata kunci muncul di awal isi' : 'Kata kunci belum muncul di awal isi');
            $n = $wc ? substr_count(self::clean(mb_strtolower($body)), $kw) : 0;
            $dens = $wc ? round($n * max(1, count(explode(' ', $kw))) / $wc * 100, 1) : 0;
            $add($dens >= 0.8 && $dens <= 2.5 ? 'good' : ($dens >= 0.4 && $dens <= 3.5 ? 'ok' : 'bad'),
                'Densitas kata kunci '.str_replace('.', ',', (string) $dens).'% ('.$n.'×)'.($dens > 2.5 ? ': terlalu sering' : ($dens < 0.8 ? ': kurang sering' : '')), 'Ideal 1–2% dari seluruh kata (batas aman 0,8–2,5%).');
            if ($path !== '/') {
                $slug = Str::slug($kw);
                $add(str_contains($path, $slug) ? 'good' : 'ok', str_contains($path, $slug) ? 'Kata kunci ada di alamat URL' : 'Kata kunci belum ada di alamat URL');
            }
            $alt = collect($imgs)->contains(fn ($i) => $has((string) $i->getAttribute('alt')));
            $add($alt ? 'good' : 'ok', $alt ? 'Kata kunci ada di teks gambar (alt)' : 'Kata kunci belum ada di teks gambar (alt)');
        }

        // Lokal
        $hay = mb_strtolower($title.' '.$desc.' '.$h1->implode(' '));
        $city = collect($cities)->first(fn ($ct) => $ct !== '' && str_contains($hay, mb_strtolower($ct)));
        $add($city ? 'good' : 'bad', $city ? 'Menyebut kota ('.$city.') di judul/deskripsi' : 'Belum menyebut nama kota di judul/deskripsi', 'Penting untuk pencarian lokal.');

        // Judul & deskripsi
        $tl = mb_strlen($title);
        $add($tl >= 30 && $tl <= 60 ? 'good' : ($tl > 0 && $tl <= 70 ? 'ok' : 'bad'), 'Panjang judul '.$tl.' huruf'.($tl > 60 ? ' (terpotong di Google)' : ($tl < 30 ? ' (terlalu pendek)' : '')), 'Ideal 30–60.');
        $dl = mb_strlen($desc);
        $add($dl >= 70 && $dl <= 160 ? 'good' : ($dl > 0 ? 'ok' : 'bad'), 'Panjang deskripsi '.$dl.' huruf'.($dl === 0 ? ' (kosong)' : ($dl > 160 ? ' (terpotong)' : ($dl < 70 ? ' (terlalu pendek)' : ''))), 'Ideal 70–160.');

        // Isi
        $add($wc >= 300 ? 'good' : ($wc >= 150 ? 'ok' : 'bad'), 'Isi halaman '.$wc.' kata', 'Minimal 300 kata.');
        $add($h1->count() === 1 ? 'good' : 'bad', $h1->count() === 1 ? 'Ada 1 judul H1' : ($h1->count() ? 'Ada '.$h1->count().' judul H1 (sebaiknya 1)' : 'Tidak ada judul H1'));
        $add($nH2 >= 3 ? 'good' : ($nH2 >= 1 ? 'ok' : 'bad'), $nH2 ? 'Ada '.$nH2.' subjudul H2' : 'Tidak ada subjudul H2', 'Pecah isi jadi beberapa bagian H2 (ideal 3 atau lebih).');
        $add($nH3 && ! $h3First ? 'good' : 'ok', $h3First ? 'H3 muncul sebelum H2 (urutan judul salah)' : ($nH3 ? 'Ada '.$nH3.' sub-subjudul H3' : 'Belum ada sub-subjudul H3'), 'H3 merinci isi H2 di atasnya: H1 → H2 → H3.');
        if ($imgs) {
            $add($noAlt ? 'ok' : 'good', $noAlt ? $noAlt.' dari '.count($imgs).' gambar belum punya teks alt' : 'Semua gambar punya teks alt');
        }
        $add($internal >= 3 ? 'good' : 'ok', $internal.' link internal');
        $add($external >= 1 ? 'good' : 'ok', $external ? $external.' link ke situs lain' : 'Belum ada link ke situs lain (mis. Google Maps)');

        // Keterbacaan
        $sent = collect(preg_split('/(?<=[.!?])\s+/u', $body))->map(fn ($s) => count(preg_split('/\s+/u', trim($s))))->filter(fn ($n) => $n > 3);
        $long = $sent->count() ? round($sent->filter(fn ($n) => $n > 20)->count() / $sent->count() * 100) : 0;
        $add($long <= 25 ? 'good' : 'ok', $long <= 25 ? 'Kalimat pendek dan mudah dibaca' : $long.'% kalimat terlalu panjang (>20 kata)');

        $pts = collect($c)->sum(fn ($r) => ['good' => 2, 'ok' => 1, 'bad' => 0][$r[0]]);
        $score = count($c) ? (int) round($pts / (count($c) * 2) * 100) : 0;
        usort($c, fn ($a, $b) => ['bad' => 0, 'ok' => 1, 'good' => 2][$a[0]] <=> ['bad' => 0, 'ok' => 1, 'good' => 2][$b[0]]);

        return ['score' => $score, 'label' => $score >= 75 ? 'Bagus' : ($score >= 50 ? 'Cukup' : 'Perlu perbaikan'),
            'color' => $score >= 75 ? '#2f7d52' : ($score >= 50 ? '#C98A1E' : '#b4472e'), 'checks' => $c, 'words' => $wc];
    }

    private static function clean(string $s): string
    {
        return trim(preg_replace('/\s+/u', ' ', preg_replace('/[^\p{L}\p{N}\s.!?]/u', ' ', $s)));
    }
}

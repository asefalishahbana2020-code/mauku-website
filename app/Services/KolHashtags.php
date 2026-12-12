<?php

namespace App\Services;

use Illuminate\Support\Str;

/**
 * Riset KOL & media lokal lewat hashtag daerah (metode lokal akuisisi):
 * cari #kategori+daerah di Instagram/TikTok, lihat postingan terpopuler, catat akunnya.
 */
class KolHashtags
{
    public const DEFAULT_AREAS = ['Bekasi' => 'Bekasi Timur, Bekasi Barat, Bekasi Utara, Bekasi Selatan, Harapan Indah, Summarecon, Galaxy, Jatiasih, Tambun, Cikarang'];

    public const GROUPS = [
        'review' => ['label' => 'Reviewer spa, pijat & beauty', 'words' => ['spa', 'pijat', 'massage', 'salon', 'beauty', 'review']],
        'ibu' => ['label' => 'Ibu muda & keluarga', 'words' => ['ibu', 'mom', 'mamah', 'parenting']],
        'lifestyle' => ['label' => 'Kreator lokal umum (lifestyle, kuliner, hits)', 'words' => ['kuliner', '#hits', 'explore', 'lifestyle']],
        'media' => ['label' => 'Media & akun info lokal (untuk paid promote)', 'words' => ['berita', 'info', '#hariini', '#keren', '#update']],
    ];

    public static function places(string $branch, string $areas = ''): array
    {
        $list = array_merge([$branch], preg_split('/\s*,\s*/', trim($areas ?: (self::DEFAULT_AREAS[$branch] ?? '')), -1, PREG_SPLIT_NO_EMPTY));

        return array_values(array_unique(array_filter(array_map(fn ($p) => Str::of($p)->lower()->ascii()->replaceMatches('/[^a-z0-9]/', '')->value(), $list))));
    }

    /** @return array<string, array{label:string, tags:array<string>}> */
    public static function build(string $branch, string $areas = ''): array
    {
        $places = self::places($branch, $areas);
        $out = [];
        foreach (self::GROUPS as $key => $g) {
            $tags = [];
            foreach ($places as $i => $place) {
                foreach ($g['words'] as $w) {
                    // Kota utama: semua kata. Sub-area: hanya kata paling penting agar daftar tidak kepanjangan.
                    if ($i > 0 && ! in_array($w, array_slice($g['words'], 0, 2), true)) {
                        continue;
                    }
                    $tags[] = str_starts_with($w, '#') ? $place.substr($w, 1) : $w.$place;
                }
            }
            $out[$key] = ['label' => $g['label'], 'tags' => array_values(array_unique($tags))];
        }

        return $out;
    }

    public static function flat(string $branch, string $areas = '', int $limit = 30): array
    {
        return array_slice(array_merge(...array_column(self::build($branch, $areas), 'tags')), 0, $limit);
    }
}

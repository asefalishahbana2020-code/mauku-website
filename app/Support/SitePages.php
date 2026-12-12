<?php

namespace App\Support;

use App\Models\Setting;

/** Daftar halaman publik website. Halaman SEO baru (mis. per area) cukup ditambahkan di sini. */
class SitePages
{
    /** Link pendek (redirect ke beranda + penanda sumber). path => [utm_source, utm_medium, keterangan, alias]. */
    public const SHORT = [
        'ig' => ['instagram', 'bio', 'Link bio Instagram', ['instagram']],
        'tiktok' => ['tiktok', 'bio', 'Link bio TikTok', ['tt']],
        'fb' => ['facebook', 'bio', 'Link Facebook', []],
        'maps' => ['google-maps', 'maps', 'Tombol "Situs web" di Google Maps / Google Bisnis', []],
    ];

    public static function all(): array
    {
        $s = new Site(Setting::all_());
        $brand = $s->get('brand_name', 'Mauku');

        $kw = (array) $s->get('seo_pages', []);

        return [
            '/' => ['name' => 'Beranda', 'title' => (string) $s->get('seo_title', $brand), 'desc' => (string) $s->get('seo_description', ''), 'index' => true,
                'keyword' => $kw['/']['keyword'] ?? null, 'editable' => true,
                'render' => fn () => (new \App\Http\Controllers\HomeController)()->render()],
            '/kebijakan-privasi' => ['name' => 'Kebijakan privasi', 'title' => 'Kebijakan Privasi · '.$brand, 'desc' => '', 'index' => false, 'keyword' => null,
                'render' => fn () => view('site.privacy', ['site' => $s])->render()],
        ] + self::areaPages($s);
    }

    /** Halaman SEO per area yang sudah terbit. */
    private static function areaPages(Site $s): array
    {
        try {
            $pages = \App\Models\SeoPage::query()->orderByRaw("status = 'published' desc")->orderBy('created_at')->get();
        } catch (\Throwable) {
            return [];
        }

        return $pages->mapWithKeys(fn ($p) => [$p->path() => [
            'name' => $p->h1, 'title' => $p->title, 'desc' => (string) $p->meta_description, 'index' => true, 'keyword' => $p->keyword,
            'area_id' => $p->id, 'draft' => $p->status !== 'published', 'area' => trim($p->area.' · '.$p->branch, ' ·'),
            'edit_url' => \App\Filament\Resources\SeoPages\SeoPageResource::getUrl('edit', ['record' => $p]),
            'render' => fn () => view('site.area', ['page' => $p, 's' => Setting::all_(), 'site' => $s, 'services' => \App\Models\Service::visible()->get(),
                'others' => \App\Models\SeoPage::query()->published()->whereKeyNot($p->id)->limit(8)->get()])->render(),
        ]])->all();
    }

    /** Halaman yang boleh tampil di Google (untuk sitemap.xml). */
    public static function indexed(): array
    {
        return array_keys(array_filter(self::all(), fn ($p) => $p['index'] && empty($p['draft'])));
    }

    /** Cek SEO dasar untuk satu halaman: [label, lolos?]. */
    public static function checks(array $p, array $cities): array
    {
        if (! $p['index']) {
            return [['Tidak ditampilkan di Google (sengaja)', null]];
        }
        $t = mb_strlen($p['title']);
        $d = mb_strlen($p['desc']);
        $hay = mb_strtolower($p['title'].' '.$p['desc']);
        $city = collect($cities)->first(fn ($c) => $c !== '' && str_contains($hay, mb_strtolower($c)));

        return [
            ['Judul '.$t.' huruf'.($t < 30 ? ' (terlalu pendek)' : ($t > 60 ? ' (terlalu panjang, terpotong di Google)' : '')), $t >= 30 && $t <= 60],
            ['Deskripsi '.$d.' huruf'.($d === 0 ? ' (kosong)' : ($d < 70 ? ' (terlalu pendek)' : ($d > 160 ? ' (terlalu panjang)' : ''))), $d >= 70 && $d <= 160],
            [$city ? 'Menyebut kota: '.$city : 'Belum menyebut nama kota di judul/deskripsi', (bool) $city],
        ];
    }
}

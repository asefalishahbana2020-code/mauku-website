<?php

namespace App\Services;

use App\Models\Review;
use App\Models\Setting;
use App\Support\Site;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Trust Building (bukti sosial asli, lewat Apify):
 * - rating & jumlah ulasan Google Mauku selalu terbaru di website;
 * - ulasan Google asli bintang 5 tampil otomatis (nama disingkat, link ke Google);
 * - pertumbuhan followers Instagram & TikTok Mauku dicatat mingguan.
 * Seminggu sekali saja, jadi hemat kredit. Tidak ada ulasan karangan.
 */
class TrustBuild
{
    public const REVIEWS_ACTOR = 'compass~google-maps-reviews-scraper';

    /** Jumlah ulasan Google yang tampil otomatis di website. */
    public const SHOW = 6;

    public const MIN_CHARS = 40;

    public static function enabled(): bool
    {
        return Apify::enabled() && (bool) (Setting::get('trust_auto') ?? true);
    }

    public static function mapsUrl(): ?string
    {
        $u = trim((string) Setting::get('maps_url'));

        return preg_match('#^https?://#i', $u) ? $u : null;
    }

    /** Jalan otomatis seminggu sekali (dari middleware). */
    public static function maybeRun(): void
    {
        if (! self::enabled() || time() - (int) Setting::get('trust_sync_at', 0) < 7 * 86400) {
            return;
        }
        if (! Cache::add('trust_sync_lock', 1, 900)) {
            return;
        }
        Setting::putMany(['trust_sync_at' => time()]);
        @set_time_limit(300);
        self::run();
    }

    /** @return array{reviews: ?array, social: ?array, errors: array<string>} */
    public static function run(): array
    {
        $out = ['reviews' => null, 'social' => null, 'errors' => []];
        try {
            Apify::guard();
        } catch (Throwable $e) {
            $out['errors'][] = $e->getMessage();
            self::log($out);

            return $out;
        }
        try {
            $out['reviews'] = self::syncReviews();
        } catch (Throwable $e) {
            $out['errors'][] = 'Ulasan Google: '.$e->getMessage();
        }
        try {
            $out['social'] = self::syncSocial();
        } catch (Throwable $e) {
            $out['errors'][] = 'Akun Mauku: '.$e->getMessage();
        }
        self::log($out);

        return $out;
    }

    private static function log(array $out): void
    {
        $r = $out['reviews'];
        $msg = now('Asia/Jakarta')->format('d M H.i').' · '.collect([
            $r ? 'rating '.$r['rating'].' dari '.$r['count'].' ulasan, '.$r['new'].' ulasan baru' : null,
            $out['social'] ? 'followers akun Mauku dicatat' : null,
            $out['errors'] ? 'gagal: '.implode('; ', $out['errors']) : null,
        ])->filter()->implode(' · ');
        Setting::putMany(['trust_log' => Str::limit($msg, 300), 'trust_error' => $out['errors'] ? Str::limit(implode('; ', $out['errors']), 250) : null]);
        if ($out['errors']) {
            Log::info('Trust Building: '.implode('; ', $out['errors']));
        }
    }

    /** @return array{rating: string, count: int, new: int} */
    public static function syncReviews(): array
    {
        $url = self::mapsUrl() ?? throw new \RuntimeException('Isi link Google Maps dulu (Pengaturan › Merek & kontak).');
        $items = Apify::run(self::REVIEWS_ACTOR, [
            'startUrls' => [['url' => $url]],
            'maxReviews' => 30,
            'reviewsSort' => 'newest',
            'language' => 'id',
            'personalData' => true, // nama pengulas (publik di Google); disimpan disingkat saja
        ], 30);
        if (! $items) {
            throw new \RuntimeException('Tempat tidak ditemukan dari link Google Maps. Pakai link "Bagikan" dari profil Mauku di Google Maps.');
        }
        $place = collect($items)->first(fn ($i) => isset($i['totalScore']));
        $score = $place ? (float) $place['totalScore'] : null;
        $count = $place ? (int) ($place['reviewsCount'] ?? 0) : 0;
        if ($score > 0) {
            Setting::putMany(['rating' => number_format($score, 1, ',', ''), 'review_count' => (string) $count, 'trust_rating_at' => now()->toDateTimeString()]);
            self::history('rating', round($score, 1), $count);
        }

        $new = 0;
        foreach ($items as $it) {
            $id = (string) ($it['reviewId'] ?? '');
            $text = trim((string) ($it['text'] ?? ''));
            $stars = (int) ($it['stars'] ?? 0);
            if ($id === '' || $stars < 1 || Review::query()->where('google_id', $id)->exists()) {
                continue;
            }
            try {
                $at = isset($it['publishedAtDate']) ? Carbon::parse($it['publishedAtDate']) : null;
            } catch (Throwable) {
                $at = null;
            }
            Review::query()->create([
                'source' => 'google',
                'google_id' => Str::limit($id, 190, ''),
                'name' => Review::shortName((string) ($it['name'] ?? 'Pelanggan')),
                'body' => Str::limit($text !== '' ? $text : '(tanpa komentar)', 600),
                'rating' => max(1, min(5, $stars)),
                'time_label' => $at?->translatedFormat('M Y'),
                'published_at' => $at,
                'review_url' => is_string($it['reviewUrl'] ?? null) ? Str::limit($it['reviewUrl'], 495, '') : null,
                // ulasan Google terbaru tampil paling atas (di atas ulasan manual)
                'sort' => $at ? -(int) floor($at->timestamp / 86400) : 0,
                'is_active' => false,
            ]);
            $new++;
        }
        self::pickShown();

        return ['rating' => $score > 0 ? number_format($score, 1, ',', '') : '-', 'count' => $count, 'new' => $new];
    }

    /** Tampilkan otomatis 6 ulasan Google bintang 5 terbaru yang ada isinya; sisanya disembunyikan (bisa diubah manual). */
    public static function pickShown(): void
    {
        $google = Review::query()->where('source', 'google');
        $best = (clone $google)->where('rating', 5)->whereRaw('LENGTH(body) >= ?', [self::MIN_CHARS])
            ->orderByDesc('published_at')->limit(self::SHOW)->pluck('id');
        if ($best->isEmpty()) {
            return;
        }
        (clone $google)->whereNotIn('id', $best)->where('is_active', true)->update(['is_active' => false]);
        Review::query()->whereIn('id', $best)->update(['is_active' => true]);
    }

    /** Followers akun Instagram & TikTok Mauku (1 hasil per platform = sangat hemat). */
    public static function syncSocial(): ?array
    {
        $site = new Site(Setting::all_());
        $ig = $site->handle('instagram');
        $tt = $site->handle('tiktok');
        $row = [];
        $posts = []; // unggahan Mauku sendiri (untuk funnel: aksi & hasil konten organik)
        if ($ig !== '') {
            $p = Apify::run(Apify::ACTORS['ig_profile'], ['usernames' => [$ig]], 1)[0] ?? null;
            if (isset($p['followersCount'])) {
                $row['ig'] = (int) $p['followersCount'];
            }
            foreach ((array) ($p['latestPosts'] ?? []) as $x) {
                if (is_array($x) && ! empty($x['timestamp'])) {
                    $posts[] = ['p' => 'ig', 't' => (string) $x['timestamp'], 'v' => (int) ($x['videoPlayCount'] ?? $x['videoViewCount'] ?? $x['likesCount'] ?? 0)];
                }
            }
        }
        if ($tt !== '') {
            $vids = Apify::run(Apify::ACTORS['tt_profile'], ['profiles' => [$tt], 'resultsPerPage' => 30, 'shouldDownloadVideos' => false, 'shouldDownloadCovers' => false], 30);
            $v = $vids[0] ?? null;
            if (isset($v['authorMeta']['fans'])) {
                $row['tt'] = (int) $v['authorMeta']['fans'];
            }
            foreach ($vids as $x) {
                if (is_array($x) && ! empty($x['createTimeISO'])) {
                    $posts[] = ['p' => 'tt', 't' => (string) $x['createTimeISO'], 'v' => (int) ($x['playCount'] ?? 0)];
                }
            }
        }
        if ($ig !== '' || $tt !== '') {
            Setting::putMany(['trust_posts' => json_encode(array_slice($posts, 0, 60))]);
        }
        if (! $row) {
            return null;
        }
        self::history('social', $row['ig'] ?? null, $row['tt'] ?? null);

        return $row;
    }

    /** Riwayat mingguan (maks 26 titik) untuk grafik & laporan AI. */
    private static function history(string $kind, $a, $b): void
    {
        $key = 'trust_hist_'.$kind;
        $h = collect(json_decode((string) Setting::get($key), true) ?: [])->reject(fn ($r) => ($r['d'] ?? '') === now()->toDateString());
        $h->push(['d' => now()->toDateString(), 'a' => $a, 'b' => $b]);
        Setting::putMany([$key => json_encode($h->sortBy('d')->values()->take(-26)->values()->all())]);
    }

    /** Target bukti sosial dari Owner: rating, reviews, ig, tt, until (tanggal). */
    public static function targets(): array
    {
        $t = json_decode((string) Setting::get('trust_targets'), true);

        return is_array($t) ? $t : [];
    }

    /** Ringkasan untuk halaman admin & laporan AI. */
    public static function summary(): array
    {
        $soc = collect(json_decode((string) Setting::get('trust_hist_social'), true) ?: []);
        $rat = collect(json_decode((string) Setting::get('trust_hist_rating'), true) ?: []);
        $growth = fn ($k) => ($l = $soc->whereNotNull($k)->last()) && ($f = $soc->whereNotNull($k)->first()) && $l !== $f ? $l[$k] - $f[$k] : null;

        return [
            'rating' => Setting::get('rating'),
            'reviews' => Setting::get('review_count'),
            'reviews_growth' => ($rat->count() > 1) ? (int) $rat->last()['b'] - (int) $rat->first()['b'] : null,
            'ig' => $soc->whereNotNull('a')->last()['a'] ?? null,
            'ig_growth' => $growth('a'),
            'tt' => $soc->whereNotNull('b')->last()['b'] ?? null,
            'tt_growth' => $growth('b'),
            'since' => $soc->first()['d'] ?? $rat->first()['d'] ?? null,
            'google_shown' => Review::query()->where('source', 'google')->where('is_active', true)->count(),
            'google_total' => Review::query()->where('source', 'google')->count(),
            'target' => self::targets() ?: 'belum diatur',
        ];
    }
}

<?php

namespace App\Services;

use App\Models\Kol;
use App\Models\KolPost;
use App\Models\Setting;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/**
 * Apify: ambil data PUBLIK akun KOL (Instagram / TikTok) dan angka postingan,
 * supaya followers, engagement & views adalah angka asli, bukan perkiraan AI.
 * Satu akun Apify gratis (kredit ±$5/bulan). Ada rem otomatis sebelum kredit habis,
 * dan akun yang sudah diambil tidak diambil ulang dalam 30 hari.
 */
class Apify
{
    private const BASE = 'https://api.apify.com/v2/';

    /** Robot resmi Apify. Instagram: 1 hasil = profil + ±12 postingan terakhir (paling hemat). */
    public const ACTORS = [
        'ig_profile' => 'apify~instagram-profile-scraper',
        'ig_post' => 'apify~instagram-scraper',
        'tt_profile' => 'clockworks~tiktok-profile-scraper',
        'tt_post' => 'clockworks~tiktok-scraper',
    ];

    public const TT_VIDEOS = 10;

    public const FRESH_DAYS = 30;

    public static function token(): ?string
    {
        $t = trim((string) Setting::get('apify_token'));

        return $t !== '' ? $t : null;
    }

    public static function enabled(): bool
    {
        return self::token() !== null;
    }

    /** Batas pemakaian per bulan (USD); berhenti sebelum kredit gratis $5 habis. */
    public static function cap(): float
    {
        $c = (float) (Setting::get('apify_cap') ?: 4.5);

        return $c > 0 ? $c : 4.5;
    }

    public static function autoOn(): bool
    {
        return (bool) (Setting::get('apify_auto') ?? true);
    }

    private static function http(int $timeout = 30)
    {
        $t = self::token() ?? throw new RuntimeException('Isi API token Apify dulu (menu KOL › Apify).');

        return Http::withToken($t)->acceptJson()->timeout($timeout)->connectTimeout(15);
    }

    /** Pemakaian bulan ini: ['used' => USD, 'limit' => USD, 'user' => nama]. */
    public static function usage(): array
    {
        $me = self::http()->get(self::BASE.'users/me');
        if (! $me->successful()) {
            throw new RuntimeException(self::error($me->status(), (string) $me->json('error.message')));
        }
        $lim = self::http()->get(self::BASE.'users/me/limits');
        $u = [
            'user' => (string) $me->json('data.username'),
            'used' => round((float) $lim->json('data.current.monthlyUsageUsd', 0), 2),
            'limit' => round((float) ($lim->json('data.limits.maxMonthlyUsageUsd') ?: 5), 2),
            'reset' => $lim->json('data.monthlyUsageCycle.endAt'),
        ];
        Setting::putMany(['apify_usage' => $u['used'].'/'.$u['limit'], 'apify_user' => $u['user'], 'apify_error' => null]);

        return $u;
    }

    /** Rem: jangan jalan bila pemakaian bulan ini sudah mendekati batas. */
    public static function guard(): void
    {
        $u = self::usage();
        $cap = min(self::cap(), $u['limit']);
        if ($u['used'] >= $cap) {
            throw new RuntimeException('Rem otomatis: pemakaian Apify bulan ini $'.$u['used'].' sudah mencapai batas $'.$cap.'. Lanjut otomatis setelah kredit diperbarui bulan depan.');
        }
    }

    /** Jalankan robot lalu ambil hasilnya (maxItems membatasi biaya). */
    public static function run(string $actor, array $input, int $maxItems): array
    {
        $res = self::http(240)->post(self::BASE.'acts/'.$actor.'/run-sync-get-dataset-items?'.http_build_query(['timeout' => 220, 'maxItems' => max(1, $maxItems)]), $input);
        if (! $res->successful()) {
            throw new RuntimeException(self::error($res->status(), (string) $res->json('error.message')));
        }
        $items = $res->json();

        return is_array($items) ? array_values(array_filter($items, 'is_array')) : [];
    }

    public static function error(int $status, string $msg = ''): string
    {
        return match (true) {
            $status === 401 => 'API token Apify salah atau sudah dihapus. Salin ulang token dari Apify › Settings › API & Integrations.',
            $status === 402 || str_contains(strtolower($msg), 'usage') || str_contains(strtolower($msg), 'credit') => 'Kredit Apify bulan ini habis. Lanjut otomatis setelah kredit diperbarui.',
            $status === 404 => 'Robot Apify tidak ditemukan (mungkin diganti namanya).',
            $status === 408 => 'Apify terlalu lama menjawab. Akan dicoba lagi otomatis.',
            default => 'Apify menolak ('.$status.')'.($msg ? ': '.Str::limit($msg, 200) : ''),
        };
    }

    public static function username(Kol $k): ?string
    {
        $h = ltrim(trim((string) $k->handle), '@');
        if ($h === '' && filled($k->url) && preg_match('#(?:instagram\.com|tiktok\.com)/@?([A-Za-z0-9._]+)#i', (string) $k->url, $m)) {
            $h = $m[1];
        }

        return $h !== '' && preg_match('/^[A-Za-z0-9._]{1,40}$/', $h) ? $h : null;
    }

    public static function supports(Kol $k): bool
    {
        return in_array($k->platform, ['instagram', 'tiktok'], true) && self::username($k) !== null;
    }

    /**
     * Ambil data asli beberapa KOL sekaligus (1 kali jalan per platform = hemat).
     *
     * @param  iterable<Kol>  $kols
     * @return array{done:int, missing:int, rejected:int}
     */
    public static function enrichMany(iterable $kols): array
    {
        $out = ['done' => 0, 'missing' => 0, 'rejected' => 0];
        $by = collect($kols)->filter(fn (Kol $k) => self::supports($k))->groupBy('platform');
        if ($by->isEmpty()) {
            return $out;
        }
        self::guard();
        foreach ($by as $platform => $group) {
            $names = $group->mapWithKeys(fn (Kol $k) => [strtolower(self::username($k)) => $k]);
            $found = $platform === 'instagram' ? self::igProfiles($names->keys()) : self::ttProfiles($names->keys());
            foreach ($names as $u => $k) {
                $s = $found[$u] ?? null;
                if (! $s) {
                    $k->forceFill(['apify_at' => now(), 'apify_stats' => ['missing' => true]])->saveQuietly();
                    $out['missing']++;

                    continue;
                }
                $out['rejected'] += self::apply($k, $s) ? 1 : 0;
                $out['done']++;
            }
        }
        Setting::putMany(['apify_log' => now('Asia/Jakarta')->format('d M H.i').' · '.$out['done'].' akun diperbarui'.($out['missing'] ? ', '.$out['missing'].' tidak ditemukan' : '').($out['rejected'] ? ', '.$out['rejected'].' akun usaha dipindah ke Tidak lanjut' : '')]);

        return $out;
    }

    /** @return array<string, array> statistik per username (huruf kecil) */
    public static function igProfiles(Collection $names): array
    {
        $items = self::run(self::ACTORS['ig_profile'], ['usernames' => $names->values()->all()], $names->count());
        $out = [];
        foreach ($items as $it) {
            $u = strtolower((string) ($it['username'] ?? ''));
            if ($u === '' || ! isset($it['followersCount'])) {
                continue;
            }
            $posts = collect($it['latestPosts'] ?? [])->filter(fn ($p) => is_array($p))->map(fn ($p) => [
                'likes' => max(0, (int) ($p['likesCount'] ?? 0)),
                'comments' => max(0, (int) ($p['commentsCount'] ?? 0)),
                'views' => ($v = $p['videoViewCount'] ?? $p['videoPlayCount'] ?? null) !== null ? (int) $v : null,
                'at' => $p['timestamp'] ?? null,
                'url' => $p['url'] ?? null,
                'caption' => Str::limit((string) ($p['caption'] ?? ''), 300, ''),
                'mentions' => array_map('strtolower', (array) ($p['mentions'] ?? [])),
            ]);
            $out[$u] = self::stats((int) $it['followersCount'], $posts) + [
                'bio' => Str::limit(trim((string) ($it['biography'] ?? '')), 300, ''),
                'name' => (string) ($it['fullName'] ?? ''),
                'verified' => (bool) ($it['verified'] ?? false),
                'business' => (bool) ($it['isBusinessAccount'] ?? false),
                'category' => (string) ($it['businessCategoryName'] ?? ''),
                'phone' => (string) ($it['businessPhoneNumber'] ?? $it['publicPhoneNumber'] ?? ''),
                'link' => (string) ($it['externalUrl'] ?? ''),
            ];
        }

        return $out;
    }

    /** TikTok: hasil = video; data akun ada di authorMeta. */
    public static function ttProfiles(Collection $names): array
    {
        $items = self::run(self::ACTORS['tt_profile'], [
            'profiles' => $names->values()->all(), 'resultsPerPage' => self::TT_VIDEOS,
            'shouldDownloadVideos' => false, 'shouldDownloadCovers' => false, 'shouldDownloadSubtitles' => false,
        ], $names->count() * self::TT_VIDEOS);
        $out = [];
        foreach (collect($items)->groupBy(fn ($v) => strtolower((string) ($v['authorMeta']['name'] ?? ''))) as $u => $videos) {
            $a = (array) ($videos->first()['authorMeta'] ?? []);
            if ($u === '' || ! isset($a['fans'])) {
                continue;
            }
            $posts = $videos->map(fn ($v) => [
                'likes' => max(0, (int) ($v['diggCount'] ?? 0)),
                'comments' => max(0, (int) ($v['commentCount'] ?? 0)) + max(0, (int) ($v['shareCount'] ?? 0)),
                'views' => isset($v['playCount']) ? (int) $v['playCount'] : null,
                'at' => $v['createTimeISO'] ?? null,
                'url' => $v['webVideoUrl'] ?? null,
                'caption' => Str::limit((string) ($v['text'] ?? ''), 300, ''),
                'mentions' => array_map(fn ($m) => strtolower(ltrim((string) $m, '@')), (array) ($v['mentions'] ?? [])),
            ]);
            $out[$u] = self::stats((int) $a['fans'], $posts) + [
                'bio' => Str::limit(trim((string) ($a['signature'] ?? '')), 300, ''),
                'name' => (string) ($a['nickName'] ?? ''),
                'verified' => (bool) ($a['verified'] ?? false),
                'business' => (bool) ($a['commerceUserInfo']['commerceUser'] ?? false),
                'category' => (string) ($a['commerceUserInfo']['category'] ?? ''),
                'phone' => '',
                'link' => (string) ($a['bioLink']['link'] ?? ''),
            ];
        }

        return $out;
    }

    /** Hitung engagement, views, keaktifan & tanda bahaya dari postingan terakhir. */
    public static function stats(int $followers, Collection $posts): array
    {
        $n = $posts->count();
        $eng = $n ? $posts->avg(fn ($p) => $p['likes'] + $p['comments']) : null;
        $views = $posts->pluck('views')->filter(fn ($v) => $v !== null && $v > 0);
        $dates = $posts->pluck('at')->filter()->map(function ($d) {
            try {
                return Carbon::parse($d);
            } catch (Throwable) {
                return null;
            }
        })->filter()->sortDesc()->values();
        $perWeek = null;
        if ($dates->count() >= 2) {
            $days = max(1, abs($dates->first()->diffInDays($dates->last())));
            $perWeek = round(($dates->count() - 1) / $days * 7, 1);
        }
        $er = $followers > 0 && $eng !== null ? round($eng / $followers * 100, 2) : null;
        $flags = [];
        if ($er !== null && $followers >= 5000 && $er < 0.5) {
            $flags[] = 'Engagement sangat rendah untuk jumlah followers (indikasi followers palsu)';
        }
        if ($views->isNotEmpty() && $followers >= 5000 && $views->avg() < $followers * 0.03) {
            $flags[] = 'Views jauh di bawah jumlah followers';
        }
        if ($dates->isNotEmpty() && $dates->first()->lt(now()->subDays(45))) {
            $flags[] = 'Tidak aktif: posting terakhir '.$dates->first()->translatedFormat('d M Y');
        }

        return [
            'followers' => $followers,
            'er' => $er,
            'avg_views' => $views->isNotEmpty() ? (int) round($views->avg()) : null,
            'avg_likes' => $n ? (int) round($posts->avg('likes')) : null,
            'avg_comments' => $n ? (int) round($posts->avg('comments')) : null,
            'posts' => $n,
            'per_week' => $perWeek,
            'last_post' => $dates->first()?->toDateString(),
            'flags' => $flags,
            'recent' => $posts->take(12)->map(fn ($p) => ['url' => $p['url'] ?? null, 'caption' => Str::limit((string) ($p['caption'] ?? ''), 120, ''), 'mentions' => $p['mentions'] ?? []])->values()->all(),
        ];
    }

    /** Simpan angka asli ke KOL. Return true bila akun ternyata usaha sejenis (pesaing) → Tidak lanjut. */
    public static function apply(Kol $k, array $s): bool
    {
        $est = array_diff($k->estimated(), ['followers', 'engagement_rate', 'avg_views']);
        $fill = ['followers' => $s['followers'], 'apify_at' => now(), 'apify_stats' => collect($s)->except('recent')->all() + ['recent' => $s['recent'] ?? []]];
        if ($s['er'] !== null) {
            $fill['engagement_rate'] = min(100, $s['er']);
        }
        if ($s['avg_views'] !== null) {
            $fill['avg_views'] = $s['avg_views'];
        } elseif ($k->isEstimated('avg_views')) {
            $est[] = 'avg_views';
        }
        $fill['ai_estimated'] = $est ? implode(',', array_values(array_unique($est))) : null;
        if (blank($k->contact) && ($wa = Kol::normalizeWa($s['phone'] ?: self::waFromText($s['bio'])))) {
            $fill['contact'] = $wa;
        }
        $competitor = ! in_array($k->kind, Kol::MEDIA_KINDS, true)
            && ($s['business'] || $s['category'] !== '')
            && preg_match('/salon|\bspa\b|massage|pijat|refleksi|klinik|clinic|barber/i', $s['category'].' '.$s['name']);
        if ($competitor && $k->status === 'kandidat') {
            $fill['status'] = 'ditolak';
            $fill['notes'] = trim(($k->notes ? $k->notes."\n" : '').'Otomatis (Apify): akun usaha sejenis'.($s['category'] ? ' – '.$s['category'] : '').', bukan KOL.');
        }
        Kol::$aiWriting = true;
        try {
            $k->update($fill);
        } finally {
            Kol::$aiWriting = false;
        }

        return (bool) $competitor && ($fill['status'] ?? null) === 'ditolak';
    }

    public static function waFromText(string $t): ?string
    {
        if (preg_match('/(?:\+?62|0)\s?8[\d\s\-.]{7,14}\d/', $t, $m)) {
            return Kol::normalizeWa($m[0]);
        }

        return preg_match('#wa\.me/(\d{9,15})#i', $t, $m) ? Kol::normalizeWa($m[1]) : null;
    }

    /** Ringkasan singkat untuk prompt Gemini & tooltip. */
    public static function summary(Kol $k): ?string
    {
        $s = $k->apify_stats;
        if (! $s || ($s['missing'] ?? false)) {
            return null;
        }

        return collect([
            'followers '.number_format((int) $s['followers'], 0, ',', '.'),
            $s['er'] !== null ? 'engagement '.str_replace('.', ',', (string) $s['er']).'%' : null,
            $s['avg_views'] ? 'rata-rata views '.number_format($s['avg_views'], 0, ',', '.') : null,
            $s['avg_likes'] !== null ? 'rata-rata like '.number_format($s['avg_likes'], 0, ',', '.') : null,
            $s['avg_comments'] !== null ? 'komentar '.number_format($s['avg_comments'], 0, ',', '.') : null,
            $s['per_week'] !== null ? str_replace('.', ',', (string) $s['per_week']).' posting/minggu' : null,
            $s['last_post'] ?? null ? 'posting terakhir '.Carbon::parse($s['last_post'])->translatedFormat('d M Y') : null,
            ($s['verified'] ?? false) ? 'centang biru' : null,
            ($s['business'] ?? false) ? 'akun bisnis'.(($s['category'] ?? '') ? ' ('.$s['category'].')' : '') : null,
        ])->filter()->implode(' · ').(($s['flags'] ?? []) ? ' · ⚠ '.implode('; ', $s['flags']) : '');
    }

    /** Angka postingan KOL (views, like, komentar) dari link posting. */
    public static function refreshPosts(iterable $posts): int
    {
        $list = collect($posts)->filter(fn (KolPost $p) => self::postPlatform($p) !== null);
        if ($list->isEmpty()) {
            return 0;
        }
        self::guard();
        $done = 0;
        foreach ($list->groupBy(fn (KolPost $p) => self::postPlatform($p)) as $platform => $group) {
            $urls = $group->pluck('post_url')->values()->all();
            $items = $platform === 'instagram'
                ? self::run(self::ACTORS['ig_post'], ['directUrls' => $urls, 'resultsType' => 'posts', 'resultsLimit' => 1, 'addParentData' => false], count($urls))
                : self::run(self::ACTORS['tt_post'], ['postURLs' => $urls, 'shouldDownloadVideos' => false, 'shouldDownloadCovers' => false], count($urls));
            foreach ($group as $p) {
                $it = collect($items)->first(fn ($i) => self::sameUrl($p->post_url, (string) ($i['url'] ?? $i['webVideoUrl'] ?? $i['inputUrl'] ?? '')));
                if (! $it) {
                    $p->forceFill(['apify_at' => now()])->saveQuietly();

                    continue;
                }
                $v = $platform === 'instagram'
                    ? ['views' => $it['videoViewCount'] ?? $it['videoPlayCount'] ?? null, 'likes' => $it['likesCount'] ?? null, 'comments' => $it['commentsCount'] ?? null]
                    : ['views' => $it['playCount'] ?? null, 'likes' => $it['diggCount'] ?? null, 'comments' => $it['commentCount'] ?? null, 'shares' => $it['shareCount'] ?? null, 'saves' => $it['collectCount'] ?? null];
                $v = array_map(fn ($x) => max(0, (int) $x), array_filter($v, fn ($x) => is_numeric($x) && $x >= 0));
                $day = $p->posted_at ? (int) $p->posted_at->diffInDays(now()) : 0;
                $fill = array_intersect_key($v, array_flip(['likes', 'comments', 'shares', 'saves'])) + ['apify_at' => now()];
                if (isset($v['views'])) {
                    if ($day >= 7 && ($p->views_d7 === null || $day <= 10)) {
                        $fill['views_d7'] = $v['views'];
                    } elseif ($day >= 3 && $day < 7) {
                        $fill['views_d3'] = $v['views'];
                    }
                }
                $p->forceFill($fill)->save();
                $p->addSnapshot($v);
                $done++;
            }
        }

        return $done;
    }

    public static function postPlatform(KolPost $p): ?string
    {
        $u = (string) $p->post_url;

        return match (true) {
            (bool) preg_match('#instagram\.com/(p|reel|reels|tv)/#i', $u) => 'instagram',
            (bool) preg_match('#tiktok\.com/@[^/]+/video/\d+#i', $u) => 'tiktok',
            default => null,
        };
    }

    private static function sameUrl(string $a, string $b): bool
    {
        $n = fn ($u) => strtolower(rtrim(preg_replace('#^https?://(www\.|m\.)?|\?.*$#i', '', $u), '/'));

        return $b !== '' && ($n($a) === $n($b) || (preg_match('#/(?:p|reel|reels|tv|video)/([A-Za-z0-9_-]+)#', $a, $x) && str_contains($b, $x[1])));
    }

    /**
     * Jalan otomatis di belakang (dari middleware): KOL baru (belum pernah diambil) diproses ±tiap 15 menit,
     * data lama disegarkan 30 hari sekali, angka posting KOL 3 hari sekali selama 30 hari pertama.
     * Maks 10 akun + 5 posting per putaran supaya hemat.
     */
    public static function maybeSync(): void
    {
        if (! self::enabled() || ! self::autoOn()) {
            return;
        }
        $base = Kol::query()->whereIn('platform', ['instagram', 'tiktok'])->where('status', '!=', 'ditolak')
            ->where(fn ($q) => $q->whereNotNull('handle')->orWhereNotNull('url'));
        $fresh = (clone $base)->whereNull('apify_at')->limit(50)->get()->filter(fn (Kol $k) => self::supports($k))->take(10);
        $last = (int) Setting::get('apify_sync_at', 0);
        $due = time() - $last >= ($fresh->isNotEmpty() ? 900 : 6 * 3600);
        if (! $due || ! Cache::add('apify_sync_lock', 1, 600)) {
            return;
        }
        Setting::putMany(['apify_sync_at' => time()]);
        @set_time_limit(300);
        try {
            $kols = $fresh->isNotEmpty() ? $fresh : (clone $base)->where('apify_at', '<', now()->subDays(self::FRESH_DAYS))->orderBy('apify_at')->limit(30)->get()->filter(fn (Kol $k) => self::supports($k))->take(10);
            if ($kols->isNotEmpty()) {
                self::enrichMany($kols);
                AgentTeam::post('kol', 'Data asli '.$kols->count().' KOL diperbarui dari Apify (followers, rata-rata views, engagement): '.$kols->pluck('name')->take(10)->implode(', ').'.', 'work');
            }
            $posts = KolPost::query()->whereNotNull('post_url')->where('posted_at', '>=', now()->subDays(30))
                ->where(fn ($q) => $q->whereNull('apify_at')->orWhere('apify_at', '<', now()->subDays(3)))->limit(5)->get();
            if ($posts->isNotEmpty() && ($n = self::refreshPosts($posts))) {
                Setting::putMany(['apify_log' => now('Asia/Jakarta')->format('d M H.i').' · angka '.$n.' posting KOL diperbarui']);
                AgentTeam::post('kol', 'Angka views '.$n.' posting KOL diperbarui otomatis.', 'work');
            }
        } catch (Throwable $e) {
            Setting::putMany(['apify_error' => Str::limit($e->getMessage(), 250), 'apify_log' => now('Asia/Jakarta')->format('d M H.i').' · gagal: '.Str::limit($e->getMessage(), 150)]);
            Log::info('Apify sync: '.$e->getMessage());
        }
    }
}

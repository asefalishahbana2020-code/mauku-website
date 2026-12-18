<?php

namespace App\Services;

use App\Models\SeoKeyword;
use App\Models\Setting;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

/**
 * Google Search Console API (hanya-baca) lewat akun layanan (service account).
 * Tidak login ke akun Google pemilik; kunci JSON diisi Owner di admin dan tidak pernah ditulis ke log / pesan.
 * Menarik posisi rata-rata, klik & tayangan per kata kunci (Search Analytics) dan status index halaman (URL Inspection).
 */
class GscApi
{
    private const SCOPE = 'https://www.googleapis.com/auth/webmasters.readonly';

    private static function account(): ?array
    {
        $j = json_decode(trim((string) Setting::get('gsc_service_json')), true);

        return is_array($j) && ! empty($j['client_email']) && ! empty($j['private_key']) ? $j : null;
    }

    public static function enabled(): bool
    {
        return self::account() !== null;
    }

    public static function email(): ?string
    {
        return self::account()['client_email'] ?? null;
    }

    /** Properti Search Console: "sc-domain:maukusalonspa.id" atau "https://maukusalonspa.id/". */
    public static function property(): string
    {
        $p = trim((string) Setting::get('gsc_property'));

        return $p !== '' ? $p : rtrim(url('/'), '/').'/';
    }

    private static function token(): string
    {
        $acc = self::account() ?? throw new RuntimeException('Kunci akun layanan Search Console belum diisi.');

        return Cache::remember('gsc_token_'.md5($acc['client_email']), 3000, function () use ($acc) {
            $b64 = fn ($s) => rtrim(strtr(base64_encode($s), '+/', '-_'), '=');
            $now = time();
            $head = $b64(json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
            $claim = $b64(json_encode(['iss' => $acc['client_email'], 'scope' => self::SCOPE, 'aud' => 'https://oauth2.googleapis.com/token', 'iat' => $now, 'exp' => $now + 3600]));
            $key = openssl_pkey_get_private($acc['private_key']);
            if (! $key || ! openssl_sign($head.'.'.$claim, $sig, $key, OPENSSL_ALGO_SHA256)) {
                throw new RuntimeException('Kunci akun layanan tidak valid. Tempel ulang isi file JSON-nya.');
            }
            $res = Http::asForm()->timeout(20)->post('https://oauth2.googleapis.com/token', [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer', 'assertion' => $head.'.'.$claim.'.'.$b64($sig),
            ]);
            if (! $res->successful() || ! $res->json('access_token')) {
                throw new RuntimeException('Google menolak kunci akun layanan ('.$res->status().'). Pastikan kunci masih aktif.');
            }

            return (string) $res->json('access_token');
        });
    }

    private static function call(string $url, array $body): array
    {
        $res = Http::withToken(self::token())->acceptJson()->timeout(30)->post($url, $body);
        if ($res->status() === 403) {
            throw new RuntimeException('Akses ditolak. Tambahkan '.self::email().' sebagai pengguna (Terbatas) di Search Console › Setelan › Pengguna dan izin.');
        }
        if (! $res->successful()) {
            throw new RuntimeException('Search Console: '.mb_substr((string) $res->json('error.message', 'HTTP '.$res->status()), 0, 200));
        }

        return $res->json() ?? [];
    }

    /** Uji koneksi: kembalikan jumlah baris data 28 hari terakhir. */
    public static function test(): int
    {
        return count(self::queries(28));
    }

    /** Baris Search Analytics per (query, page) N hari terakhir. */
    public static function queries(int $days = 28): array
    {
        $data = self::call('https://searchconsole.googleapis.com/webmasters/v3/sites/'.rawurlencode(self::property()).'/searchAnalytics/query', [
            'startDate' => now()->subDays($days + 2)->toDateString(), 'endDate' => now()->subDays(2)->toDateString(), // data GSC tertunda ±2 hari
            'dimensions' => ['query', 'page'], 'rowLimit' => 5000, 'dataState' => 'all',
        ]);

        return $data['rows'] ?? [];
    }

    /** Status index 1 URL: [verdict, keterangan]. */
    public static function inspect(string $url): array
    {
        $r = self::call('https://searchconsole.googleapis.com/v1/urlInspection/index:inspect', ['inspectionUrl' => $url, 'siteUrl' => self::property(), 'languageCode' => 'id']);
        $s = $r['inspectionResult']['indexStatusResult'] ?? [];

        return [(string) ($s['verdict'] ?? ''), (string) ($s['coverageState'] ?? '')];
    }

    /** Tarik posisi + status index untuk semua target kata kunci. Return ringkasan. */
    public static function sync(): array
    {
        $rows = self::queries(28);
        $by = [];
        foreach ($rows as $r) {
            $q = mb_strtolower(trim((string) ($r['keys'][0] ?? '')));
            $by[$q][] = $r;
        }
        $n = $idx = 0;
        foreach (SeoKeyword::query()->get() as $k) {
            $page = $k->page();
            $hits = $by[$k->keyword] ?? [];
            if ($page) { // utamakan baris untuk halaman kata kunci ini
                $own = array_values(array_filter($hits, fn ($r) => rtrim((string) ($r['keys'][1] ?? ''), '/') === rtrim($page->url(), '/')));
                $hits = $own ?: $hits;
            }
            $impr = array_sum(array_map(fn ($r) => (int) ($r['impressions'] ?? 0), $hits));
            $clicks = array_sum(array_map(fn ($r) => (int) ($r['clicks'] ?? 0), $hits));
            $pos = $impr ? array_sum(array_map(fn ($r) => (float) ($r['position'] ?? 0) * (int) ($r['impressions'] ?? 0), $hits)) / $impr : null;
            $k->gsc_clicks = $clicks;
            $k->gsc_impressions = $impr;
            $k->gsc_at = now();
            if ($pos !== null) {
                $k->record((int) max(1, round($pos)));
                $n++;
            } else {
                $k->save();
            }
            if ($page && $page->status === 'published' && (! $k->index_checked_at || $k->index_checked_at->lt(now()->subDays(3)))) {
                try {
                    [$v, $state] = self::inspect($page->url());
                    $k->forceFill(['index_verdict' => $v ?: null, 'index_state' => $state ?: null, 'index_checked_at' => now()])->save();
                    $idx++;
                } catch (Throwable) {
                    // kuota / sementara: coba lagi di sinkron berikutnya
                }
            }
        }
        Setting::putMany(['gsc_synced_at' => now()->toDateTimeString()]);

        return ['ranked' => $n, 'inspected' => $idx, 'rows' => count($rows)];
    }

    /** Dipanggil saat ada kunjungan: sinkron otomatis 1x sehari. */
    public static function maybeSync(): void
    {
        if (! self::enabled() || ! SeoKeyword::query()->exists()) {
            return;
        }
        $last = Setting::get('gsc_synced_at');
        if ($last && now()->diffInHours(Carbon::parse($last)) < 23) {
            return;
        }
        if (! Cache::add('gsc_sync_lock', 1, 600)) {
            return;
        }
        @set_time_limit(120);
        self::sync();
    }
}

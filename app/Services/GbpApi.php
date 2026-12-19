<?php

namespace App\Services;

use App\Models\GbpPost;
use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Kirim postingan ke Google Maps lewat API Google Business Profile (izin OAuth sekali dari akun pemilik bisnis).
 * Yang disimpan hanya refresh token OAuth (bukan sandi Google). Bisa dicabut kapan saja dari akun Google.
 */
class GbpApi
{
    public const SCOPE = 'https://www.googleapis.com/auth/business.manage';

    public static function redirectUri(): string
    {
        return route('gbp.oauth');
    }

    public static function hasClient(): bool
    {
        return filled(Setting::get('gbp_client_id')) && filled(Setting::get('gbp_client_secret'));
    }

    public static function connected(): bool
    {
        return self::hasClient() && filled(Setting::get('gbp_refresh_token')) && filled(Setting::get('gbp_location'));
    }

    /** Link "Sambungkan akun Google" (layar izin Google). */
    public static function authUrl(string $state): string
    {
        return 'https://accounts.google.com/o/oauth2/v2/auth?'.http_build_query([
            'client_id' => Setting::get('gbp_client_id'), 'redirect_uri' => self::redirectUri(), 'response_type' => 'code',
            'scope' => self::SCOPE, 'access_type' => 'offline', 'prompt' => 'consent', 'include_granted_scopes' => 'true', 'state' => $state,
        ]);
    }

    /** Tukar kode izin → refresh token, lalu cari akun & lokasi bisnis sendiri. Return nama lokasi. */
    public static function finish(string $code): string
    {
        $res = Http::asForm()->timeout(20)->post('https://oauth2.googleapis.com/token', [
            'code' => $code, 'client_id' => Setting::get('gbp_client_id'), 'client_secret' => Setting::get('gbp_client_secret'),
            'redirect_uri' => self::redirectUri(), 'grant_type' => 'authorization_code',
        ]);
        if ($res->failed() || ! $res->json('refresh_token')) {
            throw new RuntimeException('Google tidak memberi izin ('.$res->status().'): '.Str::limit((string) ($res->json('error_description') ?? $res->json('error') ?? 'tanpa refresh token'), 150));
        }
        Setting::putMany(['gbp_refresh_token' => $res->json('refresh_token')]);
        Cache::put('gbp_access_token', $res->json('access_token'), now()->addSeconds(max(60, (int) $res->json('expires_in', 3600) - 120)));

        return self::discover();
    }

    /** Pilih akun & lokasi pertama (atau yang namanya cocok dengan nama bisnis). */
    public static function discover(): string
    {
        $accounts = self::get('https://mybusinessaccountmanagement.googleapis.com/v1/accounts')['accounts'] ?? [];
        $brand = mb_strtolower((string) Setting::get('brand_name', 'Mauku'));
        $best = null;
        foreach ($accounts as $a) {
            $locs = self::get('https://mybusinessbusinessinformation.googleapis.com/v1/'.$a['name'].'/locations', ['readMask' => 'name,title', 'pageSize' => 100])['locations'] ?? [];
            foreach ($locs as $l) {
                $hit = str_contains(mb_strtolower((string) ($l['title'] ?? '')), $brand);
                if (! $best || ($hit && ! $best['hit'])) {
                    $best = ['account' => $a['name'], 'location' => $l['name'], 'title' => (string) ($l['title'] ?? ''), 'hit' => $hit];
                }
            }
        }
        if (! $best) {
            throw new RuntimeException('Akun Google ini tidak mengelola profil bisnis apa pun. Sambungkan dengan akun pemilik profil Mauku di Google Maps.');
        }
        Setting::putMany(['gbp_account' => $best['account'], 'gbp_location' => $best['location'], 'gbp_location_title' => $best['title'], 'gbp_error' => null]);

        return $best['title'];
    }

    /** Kirim 1 postingan (teks + foto + tombol "Pelajari"). Menyimpan nama postingan di Google. */
    public static function publish(GbpPost $p): void
    {
        $body = [
            'languageCode' => 'id', 'topicType' => 'STANDARD', 'summary' => GbpWriter::clean($p->body),
            'callToAction' => ['actionType' => 'LEARN_MORE', 'url' => $p->link()],
        ];
        if ($p->image) {
            $body['media'] = [['mediaFormat' => 'PHOTO', 'sourceUrl' => $p->imageUrl()]];
        }
        $path = Setting::get('gbp_account').'/'.Setting::get('gbp_location');
        $res = self::send('post', 'https://mybusiness.googleapis.com/v4/'.$path.'/localPosts', $body);
        $p->update(['status' => 'posted', 'posted_at' => now(), 'google_name' => $res['name'] ?? null, 'post_error' => null, 'posted_by' => 'Otomatis (API Google)']);
    }

    public static function test(): string
    {
        return self::discover();
    }

    private static function token(): string
    {
        return Cache::remember('gbp_access_token', now()->addMinutes(50), function () {
            $res = Http::asForm()->timeout(20)->post('https://oauth2.googleapis.com/token', [
                'client_id' => Setting::get('gbp_client_id'), 'client_secret' => Setting::get('gbp_client_secret'),
                'refresh_token' => Setting::get('gbp_refresh_token'), 'grant_type' => 'refresh_token',
            ]);
            if ($res->failed() || ! $res->json('access_token')) {
                throw new RuntimeException($res->json('error') === 'invalid_grant'
                    ? 'Izin Google sudah tidak berlaku. Klik "Sambungkan akun Google" lagi.'
                    : 'Gagal minta akses Google ('.$res->status().').');
            }

            return (string) $res->json('access_token');
        });
    }

    private static function get(string $url, array $q = []): array
    {
        return self::send('get', $url, $q);
    }

    private static function send(string $method, string $url, array $data = []): array
    {
        $res = Http::withToken(self::token())->timeout(30)->acceptJson()->{$method}($url, $data);
        if ($res->failed()) {
            $msg = (string) $res->json('error.message', $res->body());
            throw new RuntimeException(match (true) {
                $res->status() === 429 || str_contains($msg, 'Quota') || str_contains($msg, 'quota') => 'Akses API Google Business Profile belum disetujui Google (kuota 0), atau batas harian tercapai. Ajukan akses di langkah 1.',
                str_contains($msg, 'has not been used') || str_contains($msg, 'is disabled') => 'API belum diaktifkan di Google Cloud. Ikuti langkah 2.',
                $res->status() === 401 => 'Izin Google sudah tidak berlaku. Klik "Sambungkan akun Google" lagi.',
                $res->status() === 403 => 'Akun Google ini tidak punya akses ke profil bisnis Mauku.',
                default => 'Google menolak ('.$res->status().'): '.Str::limit($msg, 160),
            });
        }

        return $res->json() ?? [];
    }
}

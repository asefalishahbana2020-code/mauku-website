<?php

namespace App\Services;

use App\Models\Setting;
use App\Models\Visit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Meta Conversions API (server-side). Event memakai event_id yang sama dengan Pixel di browser
 * sehingga Meta menghapus duplikat, dan membawa data pencocokan (IP, browser, fbc/fbp, ID pengunjung ter-hash).
 */
class MetaConversions
{
    public static function enabled(): bool
    {
        return (bool) (Setting::get('meta_pixel_id') && Setting::get('meta_capi_token'));
    }

    /** Kirim satu event. Mengembalikan true bila diterima Meta. */
    public static function send(string $event, string $eventId, array $userData, array $customData = [], ?int $time = null, ?string $url = null): bool
    {
        $pixel = Setting::get('meta_pixel_id');
        $token = Setting::get('meta_capi_token');
        if (! $pixel || ! $token) {
            return false;
        }

        $payload = ['data' => [array_filter([
            'event_name' => $event,
            'event_time' => $time ?? time(),
            'event_id' => $eventId,
            'action_source' => 'website',
            'event_source_url' => $url ? substr($url, 0, 500) : url('/'),
            'user_data' => array_filter($userData),
            'custom_data' => $customData ?: null,
        ])]];
        if ($code = Setting::get('meta_test_event_code')) {
            $payload['test_event_code'] = $code;
        }

        try {
            $res = Http::timeout(5)->post("https://graph.facebook.com/v21.0/{$pixel}/events?access_token=".urlencode($token), $payload);
            if (! $res->successful()) {
                Log::warning('Meta CAPI ditolak ('.$event.'): '.substr($res->body(), 0, 300));
            }

            return $res->successful();
        } catch (Throwable $e) {
            Log::warning('Meta CAPI gagal: '.$e->getMessage());

            return false;
        }
    }

    /** Data pencocokan dari satu kunjungan (+ request saat ini bila ada). */
    public static function userData(?Visit $visit, ?Request $request = null): array
    {
        $h = fn ($v) => $v ? hash('sha256', strtolower(trim((string) $v))) : null;

        return [
            'client_ip_address' => $request?->ip() ?? $visit?->ip,
            'client_user_agent' => $request ? substr((string) $request->userAgent(), 0, 400) : $visit?->ua,
            'fbp' => $request?->cookie('_fbp') ?: $request?->input('fbp') ?: $visit?->fbp,
            'fbc' => $request?->cookie('_fbc') ?: $request?->input('fbc') ?: $visit?->fbc,
            'external_id' => $visit?->vid ? [$h($visit->vid)] : null,
            'ph' => $visit?->phone_hash ? [$visit->phone_hash] : null,
            'country' => $visit?->country ? [$h($visit->country)] : null,
        ];
    }

    /** Klik tombol WhatsApp: event standar Contact. */
    public static function sendContact(Request $request, string $eventId, string $source, ?Visit $visit = null): void
    {
        self::send('Contact', $eventId, self::userData($visit, $request),
            ['content_name' => 'WhatsApp', 'content_category' => $source], null, (string) $request->input('page', url('/')));
    }
}

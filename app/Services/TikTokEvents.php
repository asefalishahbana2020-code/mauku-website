<?php

namespace App\Services;

use App\Models\Setting;
use App\Models\Visit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * TikTok Events API (server-side), v1.3 /event/track/.
 * event_id sama dengan TikTok Pixel di browser agar TikTok menghapus duplikat.
 */
class TikTokEvents
{
    public static function enabled(): bool
    {
        return (bool) (Setting::get('tiktok_pixel_id') && Setting::get('tiktok_events_token'));
    }

    public static function send(string $event, string $eventId, ?Visit $visit, ?Request $request = null, array $properties = [], ?string $url = null): bool
    {
        if (! self::enabled()) {
            return false;
        }
        $h = fn ($v) => $v ? hash('sha256', strtolower(trim((string) $v))) : null;

        $body = array_filter([
            'event_source' => 'web',
            'event_source_id' => Setting::get('tiktok_pixel_id'),
            'test_event_code' => Setting::get('tiktok_test_event_code') ?: null,
            'data' => [array_filter([
                'event' => $event,
                'event_time' => time(),
                'event_id' => $eventId,
                'user' => array_filter([
                    'ttclid' => $visit?->ttclid,
                    'ttp' => $request?->cookie('_ttp') ?: $visit?->ttp,
                    'external_id' => $visit?->vid ? $h($visit->vid) : null,
                    'ip' => $request?->ip() ?? $visit?->ip,
                    'user_agent' => $request ? substr((string) $request->userAgent(), 0, 400) : $visit?->ua,
                ]),
                'page' => ['url' => $url ?: url('/')],
                'properties' => $properties ?: null,
            ])],
        ]);

        try {
            $res = Http::timeout(5)->withHeaders(['Access-Token' => (string) Setting::get('tiktok_events_token')])
                ->post('https://business-api.tiktok.com/open_api/v1.3/event/track/', $body);
            $ok = $res->successful() && (int) $res->json('code', -1) === 0;
            if (! $ok) {
                Log::warning('TikTok Events API ditolak ('.$event.'): '.substr($res->body(), 0, 300));
            }

            return $ok;
        } catch (Throwable $e) {
            Log::warning('TikTok Events API gagal: '.$e->getMessage());

            return false;
        }
    }
}

<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Mengirim event "Contact" ke Meta Conversions API (server-side).
 * Memakai event_id yang sama dengan Pixel di browser agar Meta menghapus duplikat.
 */
class MetaConversions
{
    public static function sendContact(Request $request, string $eventId, string $source): void
    {
        $pixel = Setting::get('meta_pixel_id');
        $token = Setting::get('meta_capi_token');
        if (! $pixel || ! $token) {
            return;
        }

        $payload = [
            'data' => [[
                'event_name' => 'Contact',
                'event_time' => time(),
                'event_id' => $eventId,
                'action_source' => 'website',
                'event_source_url' => substr((string) $request->input('page', url('/')), 0, 500),
                'user_data' => array_filter([
                    'client_ip_address' => $request->ip(),
                    'client_user_agent' => substr((string) $request->userAgent(), 0, 400),
                    'fbp' => $request->cookie('_fbp') ?: $request->input('fbp'),
                    'fbc' => $request->cookie('_fbc') ?: $request->input('fbc'),
                ]),
                'custom_data' => ['content_name' => 'WhatsApp', 'content_category' => $source],
            ]],
        ];
        if ($code = Setting::get('meta_test_event_code')) {
            $payload['test_event_code'] = $code;
        }

        try {
            Http::timeout(4)->post("https://graph.facebook.com/v21.0/{$pixel}/events?access_token=".urlencode($token), $payload);
        } catch (Throwable $e) {
            Log::warning('Meta CAPI gagal: '.$e->getMessage());
        }
    }
}

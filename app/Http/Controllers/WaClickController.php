<?php

namespace App\Http\Controllers;

use App\Models\Visit;
use App\Models\WaClick;
use App\Services\MetaConversions;
use App\Services\TikTokEvents;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

class WaClickController extends Controller
{
    /** Dipanggil lewat navigator.sendBeacon saat tombol WhatsApp diklik. */
    public function store(Request $request): Response
    {
        $source = (string) $request->input('source', 'lainnya');
        if (! array_key_exists($source, WaClick::SOURCES)) {
            $source = 'lainnya';
        }

        $ua = (string) $request->userAgent();
        if (preg_match('/bot|crawl|spider|preview|facebookexternalhit/i', $ua)) {
            return response()->noContent();
        }

        $clip = fn ($v, $n) => $v === null ? null : Str::limit(strip_tags((string) $v), $n, '');

        WaClick::create([
            'source' => $source,
            'page' => $clip(parse_url((string) $request->input('page'), PHP_URL_PATH) ?: '/', 190),
            'referrer' => $clip(parse_url((string) $request->input('ref'), PHP_URL_HOST), 190),
            'utm_source' => $clip($request->input('utm_source'), 100),
            'utm_campaign' => $clip($request->input('utm_campaign'), 150),
            'is_mobile' => (bool) preg_match('/Mobile|Android|iPhone/i', $ua),
        ]);

        $eventId = preg_replace('/[^A-Za-z0-9_-]/', '', (string) $request->input('event_id')) ?: (string) Str::uuid();
        $pv = preg_replace('/[^A-Za-z0-9_-]/', '', (string) $request->input('pv'));
        $visit = strlen($pv) >= 8 ? Visit::query()->where('pv', $pv)->first() : null;
        app()->terminating(function () use ($request, $eventId, $source, $visit) {
            MetaConversions::sendContact($request, $eventId, $source, $visit);
            TikTokEvents::send('Contact', $eventId, $visit, $request, ['description' => 'WhatsApp '.$source], (string) $request->input('page', url('/')));
        });

        return response()->noContent();
    }
}

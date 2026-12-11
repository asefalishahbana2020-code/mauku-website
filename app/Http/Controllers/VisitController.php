<?php

namespace App\Http\Controllers;

use App\Models\Visit;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

class VisitController extends Controller
{
    /** Dipanggil lewat navigator.sendBeacon: membuat / memperbarui satu kunjungan. Nilai hanya bisa naik. */
    public function store(Request $request): Response
    {
        $ua = (string) $request->userAgent();
        if ($ua === '' || preg_match('/bot|crawl|spider|preview|facebookexternalhit|lighthouse|headless/i', $ua)) {
            return response()->noContent();
        }

        $id = fn ($k) => substr(preg_replace('/[^A-Za-z0-9_-]/', '', (string) $request->input($k)), 0, 40);
        $pv = $id('pv');
        $vid = $id('vid');
        if (strlen($pv) < 8 || strlen($vid) < 8) {
            return response()->noContent();
        }
        $clip = fn ($v, $n) => ($v === null || $v === '') ? null : Str::limit(strip_tags((string) $v), $n, '');
        $int = fn ($k, $max) => max(0, min($max, (int) $request->input($k)));

        $visit = Visit::query()->where('pv', $pv)->first();
        if (! $visit) {
            $refHost = parse_url((string) $request->input('ref'), PHP_URL_HOST) ?: null;
            if ($refHost && $refHost === $request->getHost()) {
                $refHost = null;
            }
            $p = $request->only(['utm_source', 'utm_medium', 'gclid', 'fbclid', 'ttclid']);
            $visit = new Visit([
                'pv' => $pv,
                'vid' => $vid,
                'is_returning' => $request->boolean('ret'),
                'channel' => Visit::channelFor($p, $refHost),
                'referrer' => $clip($refHost, 150),
                'utm_source' => $clip($request->input('utm_source'), 100),
                'utm_medium' => $clip($request->input('utm_medium'), 100),
                'utm_campaign' => $clip($request->input('utm_campaign'), 150),
                'utm_content' => $clip($request->input('utm_content'), 150),
                'utm_term' => $clip($request->input('utm_term'), 150),
                'landing' => $clip(parse_url((string) $request->input('page'), PHP_URL_PATH) ?: '/', 190),
                'is_mobile' => (bool) preg_match('/Mobile|Android|iPhone/i', $ua),
            ]);
            // Bersihkan data lama sesekali (lebih dari 400 hari)
            if (random_int(1, 200) === 1) {
                Visit::query()->where('created_at', '<', now()->subDays(400))->delete();
            }
        }

        $visit->scroll = max((int) $visit->scroll, $int('scroll', 100));
        $visit->engaged_sec = max((int) $visit->engaged_sec, $int('sec', 3600));
        foreach (['faq_opens' => 'faq', 'menu_opens' => 'menu', 'phone_clicks' => 'phone', 'direction_clicks' => 'dir', 'social_clicks' => 'social'] as $col => $k) {
            $visit->{$col} = max((int) $visit->{$col}, $int($k, 500));
        }
        foreach (['greeting_shown' => 'hi', 'greeting_closed' => 'hix', 'wa_click' => 'wa'] as $col => $k) {
            $visit->{$col} = (bool) $visit->{$col} || $request->boolean($k);
        }
        $seen = array_filter(explode(',', (string) $visit->sections));
        $new = array_intersect(explode(',', (string) $request->input('sec_seen')), Visit::SECTIONS);
        $visit->sections = implode(',', array_values(array_unique(array_merge($seen, $new)))) ?: null;

        $visit->save();

        return response()->noContent();
    }
}

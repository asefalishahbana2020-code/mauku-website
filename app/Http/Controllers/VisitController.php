<?php

namespace App\Http\Controllers;

use App\Models\Visit;
use App\Services\GeoIp;
use App\Services\MetaConversions;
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
        $isNew = ! $visit;
        if (! $visit) {
            $refHost = parse_url((string) $request->input('ref'), PHP_URL_HOST) ?: null;
            if ($refHost && $refHost === $request->getHost()) {
                $refHost = null;
            }
            $p = $request->only(['utm_source', 'utm_medium', 'gclid', 'gbraid', 'wbraid', 'fbclid', 'ttclid']);
            $clickId = fn ($k) => ($v = preg_replace('/[^A-Za-z0-9_.\-]/', '', (string) $request->input($k))) !== '' ? substr($v, 0, 200) : null;
            $fbclid = $clickId('fbclid');
            $ip = $request->ip();
            $visit = new Visit(GeoIp::lookup($ip) + [
                'ip' => $ip,
                'ua' => $clip($ua, 400),
                'gclid' => $clickId('gclid'),
                'gbraid' => $clickId('gbraid'),
                'wbraid' => $clickId('wbraid'),
                'ttclid' => $clickId('ttclid'),
                'fbc' => $fbclid ? 'fb.1.'.round(microtime(true) * 1000).'.'.$fbclid : null,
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
            // Sesekali: hapus IP lebih dari 90 hari & kunjungan lebih dari ±2 tahun
            if (random_int(1, 200) === 1) {
                Visit::purgeOld();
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
        if ($visit->wa_click && ! $visit->wa_at) {
            $visit->wa_at = now();
        }
        // Kode lead yang ikut di pesan WhatsApp
        $code = strtoupper((string) $request->input('code'));
        if (! $visit->lead_code && preg_match(Visit::LEAD_RE, $code) && ! Visit::query()->where('lead_code', $code)->exists()) {
            $visit->lead_code = $code;
        }
        // Cookie Meta (diisi Pixel setelah halaman dimuat)
        foreach (['fbp' => 100, 'fbc' => 300] as $k => $n) {
            $v = preg_replace('/[^A-Za-z0-9_.\-]/', '', (string) $request->input($k));
            if (! $visit->{$k} && preg_match('/^fb\.\d\.\d+\./', $v)) {
                $visit->{$k} = substr($v, 0, $n);
            }
        }
        // Cookie TikTok (_ttp, diisi TikTok Pixel)
        $ttp = preg_replace('/[^A-Za-z0-9_.\-]/', '', (string) $request->input('ttp'));
        if (! $visit->ttp && strlen($ttp) >= 10) {
            $visit->ttp = substr($ttp, 0, 100);
        }
        $seen = array_filter(explode(',', (string) $visit->sections));
        $new = array_intersect(explode(',', (string) $request->input('sec_seen')), Visit::SECTIONS);
        $visit->sections = implode(',', array_values(array_unique(array_merge($seen, $new)))) ?: null;

        // Kunjungan berkualitas (gulir ≥50% & aktif ≥30 detik) → Meta Conversions API, sekali per kunjungan
        $sendQv = ! $visit->meta_qv_sent && $visit->scroll >= 50 && $visit->engaged_sec >= 30 && MetaConversions::enabled();
        if ($sendQv) {
            $visit->meta_qv_sent = true;
        }

        $visit->save();

        // Kunjungan halaman (PageView) → Meta Conversions API, event_id sama dengan Pixel agar tidak dobel
        if ($isNew && MetaConversions::enabled()) {
            $page = (string) $request->input('page') ?: url('/');
            app()->terminating(fn () => MetaConversions::send('PageView', 'pv-'.$pv, MetaConversions::userData($visit, $request), [], null, $page));
        }

        if ($sendQv) {
            $page = (string) $request->input('page') ?: url('/');
            app()->terminating(fn () => MetaConversions::send('QualityVisit', 'qv-'.$pv, MetaConversions::userData($visit, $request),
                ['scroll_percent' => $visit->scroll, 'engaged_seconds' => $visit->engaged_sec], null, $page));
        }

        return response()->noContent();
    }
}

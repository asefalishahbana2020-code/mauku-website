<?php

namespace App\Filament\Pages;

use App\Models\Visit;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class AdAnalytics extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPresentationChartLine;

    protected static ?string $navigationLabel = 'Analitik iklan';

    protected static ?string $title = 'Analitik iklan';

    protected static ?int $navigationSort = -1;

    protected static ?string $slug = 'analitik';

    protected string $view = 'filament.pages.ad-analytics';

    public string $range = '7';

    public const RANGES = ['1' => 'Hari ini', '7' => '7 hari', '30' => '30 hari', '90' => '90 hari'];

    private function base(): Builder
    {
        $days = (int) (array_key_exists($this->range, self::RANGES) ? $this->range : 7);

        return Visit::query()->where('created_at', '>=', now()->subDays($days - 1)->startOfDay());
    }

    /** Agregat standar untuk satu kelompok kunjungan. */
    private const AGG = 'COUNT(*) AS visits, COUNT(DISTINCT vid) AS visitors,
        SUM(CASE WHEN scroll >= 25 THEN 1 ELSE 0 END) AS s25,
        SUM(CASE WHEN scroll >= 50 THEN 1 ELSE 0 END) AS s50,
        SUM(CASE WHEN scroll >= 75 THEN 1 ELSE 0 END) AS s75,
        SUM(CASE WHEN scroll >= 100 THEN 1 ELSE 0 END) AS s100,
        SUM(CASE WHEN scroll >= 50 AND engaged_sec >= 30 THEN 1 ELSE 0 END) AS quality,
        SUM(CASE WHEN scroll < 25 AND engaged_sec < 10 THEN 1 ELSE 0 END) AS bounce,
        SUM(CASE WHEN wa_click = 1 THEN 1 ELSE 0 END) AS wa,
        AVG(scroll) AS avg_scroll, AVG(engaged_sec) AS avg_sec';

    protected function getViewData(): array
    {
        $t = $this->base()->selectRaw(self::AGG.',
            SUM(CASE WHEN is_returning = 1 THEN 1 ELSE 0 END) AS ret_n,
            SUM(phone_clicks) AS phone, SUM(direction_clicks) AS dir, SUM(social_clicks) AS social,
            SUM(faq_opens) AS faq, SUM(menu_opens) AS menu,
            SUM(CASE WHEN greeting_shown = 1 THEN 1 ELSE 0 END) AS hi,
            SUM(CASE WHEN greeting_closed = 1 THEN 1 ELSE 0 END) AS hix,
            SUM(CASE WHEN greeting_shown = 1 AND wa_click = 1 THEN 1 ELSE 0 END) AS hi_wa')->first();

        $group = fn (string $col) => $this->base()->selectRaw($col.' AS k, '.self::AGG)->groupBy($col)->orderByDesc('visits')->limit(15)->get();

        $channels = $group('channel')->map(function ($r) { $r->label = Visit::CHANNELS[$r->k] ?? $r->k; return $r; });

        // Per kampanye / materi / ad set: selalu bersama sumbernya (Meta Ads → kampanye A, Google Ads → kampanye B)
        $ads = ['google-ads', 'meta-ads', 'tiktok-ads', 'campaign'];
        $byPair = function (string $col) use ($ads) {
            return $this->base()
                ->where(fn ($q) => $q->whereIn('channel', $ads)->orWhereNotNull($col))
                ->selectRaw('channel, '.$col.' AS k, '.self::AGG)
                ->groupBy('channel', $col)->orderByDesc('wa')->orderByDesc('visits')->limit(30)->get()
                ->map(function ($r) { $r->src = Visit::CHANNELS[$r->channel] ?? $r->channel; $r->label = $r->k ?: '(tanpa nama)'; return $r; });
        };
        $campaigns = $byPair('utm_campaign');
        $contents = $byPair('utm_content');
        $terms = $byPair('utm_term');

        // Asal chat WhatsApp: iklan vs organik vs langsung
        $kind = fn ($c) => in_array($c, ['google-ads', 'meta-ads', 'tiktok-ads', 'campaign'], true) ? 'Iklan' : ($c === 'direct' ? 'Langsung / tidak diketahui' : 'Organik');
        $chat = ['Iklan' => 0, 'Organik' => 0, 'Langsung / tidak diketahui' => 0];
        $chatVisits = $chat;
        foreach ($channels as $r) { $chat[$kind($r->k)] += (int) $r->wa; $chatVisits[$kind($r->k)] += (int) $r->visits; }

        $devices = $group('is_mobile')->map(function ($r) { $r->label = $r->k ? 'HP' : 'Desktop / laptop'; return $r; });

        $sections = [];
        $labels = ['care' => 'Home care & store', 'services' => 'Layanan', 'gallery' => 'Galeri', 'stats' => 'Angka', 'booking' => 'Ajakan booking', 'faq' => 'FAQ', 'reviews' => 'Ulasan', 'location' => 'Lokasi'];
        foreach ($labels as $k => $l) {
            $sections[$l] = (clone $this->base())->where('sections', 'like', '%'.$k.'%')->count();
        }

        $dateExpr = DB::getDriverName() === 'sqlite' ? 'date(created_at)' : 'DATE(created_at)';
        $daily = $this->base()->selectRaw($dateExpr.' AS k, '.self::AGG)->groupBy(DB::raw($dateExpr))->orderByDesc('k')->limit(31)->get();

        $hours = $this->base()->where('wa_click', true)->get(['created_at'])
            ->countBy(fn ($v) => (int) $v->created_at->timezone(config('app.timezone'))->format('G'))->sortKeys();

        return compact('t', 'channels', 'campaigns', 'contents', 'terms', 'chat', 'chatVisits', 'devices', 'sections', 'daily', 'hours') + ['ranges' => self::RANGES];
    }
}

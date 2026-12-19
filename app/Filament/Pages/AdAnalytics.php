<?php

namespace App\Filament\Pages;

use App\Models\Visit;
use App\Services\AdSpendSync;
use App\Support\RoleGate;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class AdAnalytics extends Page
{
    use RoleGate;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPresentationChartLine;

    protected static ?string $navigationLabel = 'Analitik iklan';

    protected static string|\UnitEnum|null $navigationGroup = 'Iklan';

    protected static ?string $title = 'Analitik iklan';

    protected static ?int $navigationSort = 1;

    protected static ?string $slug = 'analitik';

    protected string $view = 'filament.pages.ad-analytics';

    public string $range = '7';

    /** Tahun untuk tabel "Per bulan (Januari–Desember)". */
    public ?int $year = null;

    public const RANGES = ['1' => 'Hari ini', '7' => '7 hari', '30' => '30 hari', '90' => '90 hari', '365' => '1 tahun', '730' => '2 tahun'];

    private function days(): int
    {
        return (int) (array_key_exists($this->range, self::RANGES) ? $this->range : 7);
    }

    private function base(): Builder
    {
        return Visit::query()->where('created_at', '>=', now()->subDays($this->days() - 1)->startOfDay());
    }

    /** Periode yang sama tahun lalu (untuk perbandingan tahun ke tahun). */
    private function lastYear(): Builder
    {
        $from = now()->subDays($this->days() - 1)->startOfDay()->subYear();

        return Visit::query()->where('created_at', '>=', $from)->where('created_at', '<=', now()->subYear());
    }

    /** Agregat standar untuk satu kelompok kunjungan. */
    public const AGG = 'COUNT(*) AS visits, COUNT(DISTINCT vid) AS visitors,
        SUM(CASE WHEN scroll >= 25 THEN 1 ELSE 0 END) AS s25,
        SUM(CASE WHEN scroll >= 50 THEN 1 ELSE 0 END) AS s50,
        SUM(CASE WHEN scroll >= 75 THEN 1 ELSE 0 END) AS s75,
        SUM(CASE WHEN scroll >= 100 THEN 1 ELSE 0 END) AS s100,
        SUM(CASE WHEN scroll >= 50 AND engaged_sec >= 30 THEN 1 ELSE 0 END) AS quality,
        SUM(CASE WHEN scroll < 25 AND engaged_sec < 10 THEN 1 ELSE 0 END) AS bounce,
        SUM(CASE WHEN wa_click = 1 THEN 1 ELSE 0 END) AS wa,
        SUM(CASE WHEN booked_at IS NOT NULL THEN 1 ELSE 0 END) AS bk,
        SUM(COALESCE(booked_value, 0)) AS bk_val,
        AVG(scroll) AS avg_scroll, AVG(engaged_sec) AS avg_sec';

    protected function getViewData(): array
    {
        Visit::purgeOld();

        $t = $this->base()->selectRaw(self::AGG.',
            SUM(CASE WHEN is_returning = 1 THEN 1 ELSE 0 END) AS ret_n,
            SUM(phone_clicks) AS phone, SUM(direction_clicks) AS dir, SUM(social_clicks) AS social,
            SUM(faq_opens) AS faq, SUM(menu_opens) AS menu,
            SUM(CASE WHEN greeting_shown = 1 THEN 1 ELSE 0 END) AS hi,
            SUM(CASE WHEN greeting_closed = 1 THEN 1 ELSE 0 END) AS hix,
            SUM(CASE WHEN greeting_shown = 1 AND wa_click = 1 THEN 1 ELSE 0 END) AS hi_wa')->first();

        $ly = $this->lastYear()->selectRaw(self::AGG)->first();

        // Per bulan, 12 bulan terakhir vs bulan yang sama tahun lalu
        $monthExpr = DB::getDriverName() === 'sqlite' ? "strftime('%Y-%m', created_at)" : "DATE_FORMAT(created_at, '%Y-%m')";
        $byMonth = Visit::query()->where('created_at', '>=', now()->startOfMonth()->subMonths(23))
            ->selectRaw($monthExpr.' AS m, COUNT(*) AS visits, SUM(CASE WHEN wa_click = 1 THEN 1 ELSE 0 END) AS wa,
                SUM(CASE WHEN booked_at IS NOT NULL THEN 1 ELSE 0 END) AS bk, SUM(COALESCE(booked_value, 0)) AS bk_val')
            ->groupBy(DB::raw($monthExpr))->get()->keyBy('m');
        $months = collect(range(0, 11))->map(function ($i) use ($byMonth) {
            $d = now()->startOfMonth()->subMonths($i);

            return (object) ['date' => $d, 'now' => $byMonth[$d->format('Y-m')] ?? null, 'prev' => $byMonth[$d->copy()->subYear()->format('Y-m')] ?? null];
        });

        // Grafik tren: harian (≤90 hari, minimal 14 hari) atau bulanan (1–2 tahun)
        if ($this->days() <= 90) {
            $span = max(14, $this->days());
            $dExpr = DB::getDriverName() === 'sqlite' ? 'date(created_at)' : 'DATE(created_at)';
            $rows = Visit::query()->where('created_at', '>=', now()->subDays($span - 1)->startOfDay())
                ->selectRaw($dExpr.' AS k, COUNT(*) AS visits, SUM(CASE WHEN wa_click = 1 THEN 1 ELSE 0 END) AS wa')
                ->groupBy(DB::raw($dExpr))->get()->keyBy('k');
            $trend = collect(range($span - 1, 0))->map(function ($i) use ($rows) {
                $d = now()->subDays($i);
                $r = $rows[$d->toDateString()] ?? null;

                return ['label' => $d->translatedFormat('d M'), 'visits' => (int) ($r->visits ?? 0), 'wa' => (int) ($r->wa ?? 0)];
            })->values();
        } else {
            $trend = collect(range($this->days() > 365 ? 23 : 11, 0))->map(function ($i) use ($byMonth) {
                $d = now()->startOfMonth()->subMonths($i);
                $r = $byMonth[$d->format('Y-m')] ?? null;

                return ['label' => $d->translatedFormat('M y'), 'visits' => (int) ($r->visits ?? 0), 'wa' => (int) ($r->wa ?? 0)];
            })->values();
        }

        $group = fn (string $col) => $this->base()->selectRaw($col.' AS k, '.self::AGG)->groupBy($col)->orderByDesc('visits')->limit(15)->get();

        $channels = $group('channel')->map(function ($r) {
            $r->label = Visit::CHANNELS[$r->k] ?? $r->k;

            return $r;
        });

        // Per kampanye / materi / ad set: selalu bersama sumbernya (Meta Ads → kampanye A, Google Ads → kampanye B)
        $ads = ['google-ads', 'meta-ads', 'tiktok-ads', 'campaign'];
        $byPair = function (string $col) use ($ads) {
            return $this->base()
                ->where(fn ($q) => $q->whereIn('channel', $ads)->orWhereNotNull($col))
                ->selectRaw('channel, '.$col.' AS k, '.self::AGG)
                ->groupBy('channel', $col)->orderByDesc('wa')->orderByDesc('visits')->limit(30)->get()
                ->map(function ($r) {
                    $r->src = Visit::CHANNELS[$r->channel] ?? $r->channel;
                    $r->label = $r->k ?: '(tanpa nama)';

                    return $r;
                });
        };
        $campaigns = $byPair('utm_campaign');
        $contents = $byPair('utm_content');
        $terms = $byPair('utm_term');

        // Asal chat WhatsApp: iklan vs organik vs langsung
        $kind = fn ($c) => in_array($c, ['google-ads', 'meta-ads', 'tiktok-ads', 'campaign'], true) ? 'Iklan' : ($c === 'direct' ? 'Langsung / tidak diketahui' : 'Organik');
        $chat = ['Iklan' => 0, 'Organik' => 0, 'Langsung / tidak diketahui' => 0];
        $chatVisits = $chat;
        foreach ($channels as $r) {
            $chat[$kind($r->k)] += (int) $r->wa;
            $chatVisits[$kind($r->k)] += (int) $r->visits;
        }

        $devices = $group('is_mobile')->map(function ($r) {
            $r->label = $r->k ? 'HP' : 'Desktop / laptop';

            return $r;
        });

        $sections = [];
        $labels = ['care' => 'Home care & store', 'services' => 'Layanan', 'gallery' => 'Galeri', 'stats' => 'Angka', 'booking' => 'Ajakan booking', 'faq' => 'FAQ', 'reviews' => 'Ulasan', 'location' => 'Lokasi'];
        foreach ($labels as $k => $l) {
            $sections[$l] = (clone $this->base())->where('sections', 'like', '%'.$k.'%')->count();
        }

        $dateExpr = DB::getDriverName() === 'sqlite' ? 'date(created_at)' : 'DATE(created_at)';
        $daily = $this->base()->selectRaw($dateExpr.' AS k, '.self::AGG)->groupBy(DB::raw($dateExpr))->orderByDesc('k')->limit(31)->get();

        // Per bulan Januari–Desember untuk tahun yang dipilih (tidak terikat filter periode)
        $years = range((int) now()->format('Y'), (int) (Visit::query()->min('created_at') ? Carbon::parse(Visit::query()->min('created_at'))->format('Y') : now()->format('Y')));
        $this->year = $year = in_array((int) $this->year, $years, true) ? (int) $this->year : $years[0];
        $ym = Visit::query()->whereBetween('created_at', [Carbon::create($year, 1, 1)->startOfDay(), Carbon::create($year, 12, 31)->endOfDay()])
            ->selectRaw($monthExpr.' AS m, '.self::AGG)->groupBy(DB::raw($monthExpr))->get()->keyBy('m');
        $yearMonths = collect(range(1, 12))->map(function ($i) use ($ym, $year) {
            $d = Carbon::create($year, $i, 1);

            return (object) ['date' => $d, 'future' => $d->gt(now()), 'r' => $ym[$d->format('Y-m')] ?? null];
        });
        $yearTotal = Visit::query()->whereBetween('created_at', [Carbon::create($year, 1, 1)->startOfDay(), Carbon::create($year, 12, 31)->endOfDay()])->selectRaw(self::AGG)->first();

        $hours = $this->base()->where('wa_click', true)->get(['created_at'])
            ->countBy(fn ($v) => (int) $v->created_at->timezone(config('app.timezone'))->format('G'))->sortKeys();

        // Perkiraan lokasi (dari IP)
        $locations = $this->base()->selectRaw("COALESCE(region, '') AS region, COALESCE(city, '') AS city, ".self::AGG)
            ->groupBy('region', 'city')->orderByDesc('visits')->limit(20)->get()
            ->map(function ($r) {
                $r->label = $r->city ? $r->city.($r->region ? ', '.$r->region : '') : ($r->region ?: 'Tidak diketahui / luar Indonesia');

                return $r;
            });

        // IP mencurigakan: berkali-kali datang dari klik iklan tapi tidak pernah chat
        $suspicious = $this->base()->whereIn('channel', ['google-ads', 'meta-ads', 'tiktok-ads'])->whereNotNull('ip')
            ->selectRaw('ip, COUNT(*) AS n, SUM(CASE WHEN wa_click = 1 THEN 1 ELSE 0 END) AS wa, MAX(created_at) AS last_at, MAX(city) AS city, MAX(channel) AS channel, AVG(engaged_sec) AS avg_sec')
            ->groupBy('ip')->havingRaw('COUNT(*) >= 3 AND SUM(CASE WHEN wa_click = 1 THEN 1 ELSE 0 END) = 0')
            ->orderByDesc('n')->limit(50)->get();

        $spend = AdSpendSync::summary(now()->subDays($this->days() - 1), now());

        return compact('spend', 't', 'ly', 'months', 'trend', 'locations', 'suspicious', 'channels', 'campaigns', 'contents', 'terms', 'chat', 'chatVisits', 'devices', 'sections', 'daily', 'hours', 'years', 'year', 'yearMonths', 'yearTotal') + ['ranges' => self::RANGES];
    }
}

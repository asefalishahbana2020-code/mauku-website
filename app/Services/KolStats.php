<?php

namespace App\Services;

use App\Models\Kol;
use App\Models\KolPost;
use App\Models\Visit;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Hitung dampak KOL: dari link khusus (/nama, /k/nama), pelanggan yang menyebut nama KOL,
 * dan kenaikan chat WA keseluruhan sebelum vs sesudah posting.
 */
class KolStats
{
    /** Lama jendela pengaruh satu posting (hari). */
    public const WINDOW = 7;

    private static function linkAgg(?string $slug, ?Carbon $from = null, ?Carbon $to = null, ?array $mediums = null): array
    {
        if (blank($slug)) {
            return ['visits' => 0, 'chats' => 0, 'bookings' => 0, 'value' => 0]; // belum Deal = belum punya link khusus
        }
        $q = Visit::query()->where('channel', 'kol')->where('utm_campaign', $slug)
            ->when($mediums, fn ($q) => $q->whereIn('utm_medium', $mediums));
        if ($from) {
            $q->where('created_at', '>=', $from);
        }
        if ($to) {
            $q->where('created_at', '<', $to);
        }
        $r = $q->selectRaw('COUNT(*) AS v, SUM(CASE WHEN wa_click = 1 THEN 1 ELSE 0 END) AS c,
            SUM(CASE WHEN booked_at IS NOT NULL THEN 1 ELSE 0 END) AS b, SUM(COALESCE(booked_value, 0)) AS rp')->first();

        return ['visits' => (int) $r->v, 'chats' => (int) $r->c, 'bookings' => (int) $r->b, 'value' => (int) $r->rp];
    }

    private static function chatsBetween(Carbon $from, Carbon $to): int
    {
        return Visit::query()->where('wa_click', true)->where('created_at', '>=', $from)->where('created_at', '<', $to)->count();
    }

    /** Semua metrik satu posting. */
    public static function post(KolPost $p): array
    {
        $from = $p->posted_at->copy();
        $to = $from->copy()->addDays(self::WINDOW);
        // Posting berikutnya dari KOL yang sama di platform yang sama memotong jendela (agar tidak dihitung dua kali)
        $plat = $p->platform();
        $next = KolPost::query()->where('kol_id', $p->kol_id)->whereKeyNot($p->id)->where('posted_at', '>', $from)->where('posted_at', '<', $to)
            ->orderBy('posted_at')->get()->first(fn (KolPost $o) => $o->setRelation('kol', $p->kol)->platform() === $plat);
        if ($next) {
            $to = $next->posted_at->copy();
        }
        $mediums = in_array($plat, ['instagram', 'tiktok', 'facebook', 'youtube'], true) ? [$plat] : null;
        $link = self::linkAgg($p->kol->slug, $from->copy()->subHours(1), $to, $mediums);

        $chats = $link['chats'] + (int) $p->mention_chats;
        $bookings = $link['bookings'] + (int) $p->mention_bookings;
        $value = $link['value'] + (int) $p->mention_value;
        $cost = $p->totalCost();
        $views = $p->views();
        $inter = ($p->likes ?? 0) + ($p->comments ?? 0) + ($p->shares ?? 0) + ($p->saves ?? 0);
        $base = $p->reach ?: $views;

        // Efek tidak langsung: chat WA web 7 hari sesudah vs 7 hari sebelum posting
        $now = now();
        $after = self::chatsBetween($from, $to->lt($now) ? $to : $now);
        $daysAfter = max(1, min(self::WINDOW, (int) ceil($from->diffInHours($now->lt($to) ? $now : $to) / 24)));
        $before = self::chatsBetween($from->copy()->subDays(self::WINDOW), $from);
        $beforeScaled = $before / self::WINDOW * $daysAfter;

        return [
            'views' => $views,
            'reach' => $p->reach,
            'local_views' => $p->localViews(),
            'local_pct' => $p->local_viewer_pct,
            'interactions' => $inter,
            'er' => $base && ($p->likes !== null) ? round($inter / $base * 100, 2) : null,
            'link_visits' => $link['visits'],
            'link_chats' => $link['chats'],
            'chats' => $chats,
            'bookings' => $bookings,
            'value' => $value,
            'cost' => $cost,
            'cpm' => $views ? (int) round($cost / $views * 1000) : null,
            'cost_per_visit' => $link['visits'] ? (int) round($cost / $link['visits']) : null,
            'cost_per_chat' => $chats ? (int) round($cost / $chats) : null,
            'cost_per_booking' => $bookings ? (int) round($cost / $bookings) : null,
            'roas' => $cost ? round($value / $cost, 2) : null,
            'ctr' => $views ? round($link['visits'] / $views * 100, 2) : null,
            'chats_before' => $before,
            'chats_after' => $after,
            'lift' => $beforeScaled > 0 ? (int) round(($after - $beforeScaled) / $beforeScaled * 100) : null,
            'days_after' => $daysAfter,
            'goal' => $p->goal ?? 'tofu',
            'verdict' => self::verdict($cost, $value, $bookings, $views, $p->goal ?? 'tofu', $p->kol?->avg_views),
            'missing' => $p->missingMetrics(),
        ];
    }

    public static function verdict(int $cost, int $value, int $bookings, ?int $views, string $goal = 'bofu', ?int $avgViews = null): array
    {
        if ($cost > 0 && $value >= 3 * $cost) {
            return ['Sangat untung', 'up'];
        }
        if ($cost > 0 && $value >= $cost) {
            return ['Balik modal', 'up'];
        }
        if ($bookings > 0) {
            return ['Ada booking, belum balik modal', ''];
        }
        if ($views && in_array($goal, ['tofu', 'mofu'], true)) {
            if ($avgViews) {
                return $views >= 0.8 * $avgViews ? ['Kenalan: views sesuai target', 'up'] : ['Kenalan: views di bawah rata-rata', 'down'];
            }

            return ['Kenalan: views tercatat', ''];
        }
        if ($views) {
            return ['Kode belum dipakai', 'down'];
        }

        return ['Menunggu data', ''];
    }

    /** Progres harian sejak posting: kunjungan & chat dari link (otomatis) + views dari screenshot. */
    public static function progress(KolPost $p, int $days = 14): array
    {
        $from = $p->posted_at->copy()->startOfDay();
        $plat = $p->platform();
        $rows = Visit::query()->where('channel', 'kol')->where('utm_campaign', (string) $p->kol->slug)
            ->when(in_array($plat, ['instagram', 'tiktok', 'facebook', 'youtube'], true), fn ($q) => $q->where('utm_medium', $plat))
            ->where('created_at', '>=', $from)->where('created_at', '<', $from->copy()->addDays($days + 1))
            ->get(['created_at', 'wa_click', 'booked_at']);
        $snaps = collect($p->snapshots ?? [])->keyBy('day');
        $today = max(0, (int) $from->diffInDays(now()->startOfDay()));
        $out = [];
        $cum = ['v' => 0, 'c' => 0, 'b' => 0];
        for ($d = 0; $d <= $days; $d++) {
            $day = $rows->filter(fn ($r) => (int) $from->diffInDays($r->created_at->copy()->startOfDay()) === $d);
            $cum['v'] += $day->count();
            $cum['c'] += $day->where('wa_click', true)->count();
            $cum['b'] += $day->whereNotNull('booked_at')->count();
            $out[] = ['day' => $d, 'date' => $from->copy()->addDays($d), 'future' => $d > $today,
                'visits' => $day->count(), 'chats' => $day->where('wa_click', true)->count(),
                'cum_visits' => $cum['v'], 'cum_chats' => $cum['c'], 'cum_bookings' => $cum['b'],
                'views' => $snaps[$d]['views'] ?? null];
        }

        return $out;
    }

    /** Ringkasan per KOL (semua posting dalam periode) untuk peringkat. */
    public static function ranking(?string $branch = null, ?Carbon $since = null): Collection
    {
        $kols = Kol::query()->with(['posts' => fn ($q) => $since ? $q->where('posted_at', '>=', $since) : $q])
            ->when($branch, fn ($q) => $q->where('branch', $branch))
            ->where(fn ($q) => $q->whereIn('status', ['deal', 'visit', 'posting', 'selesai'])->orWhereHas('posts'))->get();

        return $kols->map(function (Kol $k) {
            $rows = $k->posts->map(fn (KolPost $p) => self::post($p->setRelation('kol', $k)));
            $sum = fn ($key) => $rows->sum(fn ($r) => $r[$key] ?? 0);
            $cost = $sum('cost');
            $value = $sum('value');
            $bookings = $sum('bookings');
            $views = $sum('views');

            return [
                'kol' => $k,
                'posts' => $k->posts->count(),
                'views' => $views,
                'local_views' => $rows->contains(fn ($r) => $r['local_views'] !== null) ? $sum('local_views') : null,
                'link_visits' => $sum('link_visits'),
                'chats' => $sum('chats'),
                'bookings' => $bookings,
                'value' => $value,
                'cost' => $cost,
                'cpm' => $views ? (int) round($cost / $views * 1000) : null,
                'cost_per_chat' => $sum('chats') ? (int) round($cost / $sum('chats')) : null,
                'cost_per_booking' => $bookings ? (int) round($cost / $bookings) : null,
                'roas' => $cost ? round($value / $cost, 2) : null,
                'voucher' => $k->voucherSummary(),
                'verdict' => self::verdict($cost, $value, $bookings, $views, $k->posts->contains('goal', 'bofu') ? 'bofu' : 'tofu', $k->avg_views ? $k->avg_views * max(1, $k->posts->count()) : null),
            ];
        })->sortByDesc(fn ($r) => [$r['roas'] ?? -1, $r['bookings'], $r['chats']])->values();
    }

    /** Ringkasan singkat untuk analis AI mingguan (tanpa data pribadi). */
    public static function summary(Carbon $from, Carbon $to): array
    {
        return KolPost::query()->with('kol')->whereBetween('posted_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])->get()
            ->map(function (KolPost $p) {
                $m = self::post($p);

                return ['kol' => $p->kol->name, 'cabang' => $p->kol->branch, 'format' => $p->format, 'tujuan' => match ($p->goal) {
                    'bofu' => 'BOFU ajakan booking (kode voucher)', 'mofu' => 'MOFU review jujur', default => 'TOFU kenalan'
                }, 'views' => $m['views'], 'views_kota_cabang' => $m['local_views'], 'chat' => $m['chats'],
                    'booking' => $m['bookings'], 'nilai_rp' => $m['value'], 'biaya_rp' => $m['cost'], 'roas' => $m['roas'], 'kenaikan_chat_persen' => $m['lift']];
            })->values()->all();
    }
}

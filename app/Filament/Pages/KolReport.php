<?php

namespace App\Filament\Pages;

use App\Filament\Resources\Kols\KolResource;
use App\Models\Kol;
use App\Models\KolPost;
use App\Services\KolStats;
use App\Support\RoleGate;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

class KolReport extends Page
{
    use RoleGate;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTrophy;

    protected static ?string $navigationLabel = 'Laporan KOL & media';

    protected static string|\UnitEnum|null $navigationGroup = 'Akuisisi Pelanggan Lokal';

    protected static ?string $title = 'Laporan KOL & media';

    protected static ?int $navigationSort = 7;

    protected static ?string $slug = 'laporan-kol';

    protected string $view = 'filament.pages.kol-report';

    public const RANGES = [30 => '30 hari', 90 => '90 hari', 365 => '1 tahun', 0 => 'Semua'];

    public int $days = 90;

    public string $branch = '';

    public function getSubheading(): ?string
    {
        return 'Peringkat KOL dari yang paling menghasilkan booking. Dihitung dari link khusus, pelanggan yang menyebut nama KOL, dan kenaikan chat setelah posting.';
    }

    public function setDays(int $d): void
    {
        $this->days = array_key_exists($d, self::RANGES) ? $d : 90;
    }

    protected function getViewData(): array
    {
        $since = $this->days ? now()->subDays($this->days) : null;
        $branch = $this->branch !== '' ? $this->branch : null;
        $rank = KolStats::ranking($branch, $since);
        $posts = KolPost::query()->with(['kol', 'sourceKol'])
            ->when($since, fn ($q) => $q->where('posted_at', '>=', $since))
            ->when($branch, fn ($q) => $q->whereHas('kol', fn ($k) => $k->where('branch', $branch)))
            ->orderByDesc('posted_at')->limit(30)->get()
            ->map(fn (KolPost $p) => ['p' => $p, 'm' => KolStats::post($p)]);

        $tot = ['cost' => $rank->sum('cost'), 'views' => $rank->sum('views'), 'local_views' => $rank->sum('local_views'), 'chats' => $rank->sum('chats'), 'bookings' => $rank->sum('bookings'), 'value' => $rank->sum('value'), 'visits' => $rank->sum('link_visits')];
        $tot['roas'] = $tot['cost'] ? round($tot['value'] / $tot['cost'], 2) : null;
        $tot['cpb'] = $tot['bookings'] ? (int) round($tot['cost'] / $tot['bookings']) : null;
        $missing = $posts->filter(fn ($r) => $r['m']['missing'])->count();

        $all = KolPost::query()->with('kol')
            ->when($since, fn ($q) => $q->where('posted_at', '>=', $since))
            ->when($branch, fn ($q) => $q->whereHas('kol', fn ($k) => $k->where('branch', $branch)))->get();
        $byPlatform = $all->groupBy(fn (KolPost $p) => $p->platform())->map(function ($g, $plat) {
            $m = $g->map(fn (KolPost $p) => KolStats::post($p));
            $cost = $m->sum('cost');
            $views = $m->sum('views');
            $base = $g->sum(fn ($p) => $p->reach ?: $p->views());
            $inter = $g->sum(fn ($p) => ($p->likes ?? 0) + ($p->comments ?? 0) + ($p->shares ?? 0) + ($p->saves ?? 0));

            return ['label' => Kol::PLATFORMS[$plat] ?? ucfirst($plat), 'posts' => $g->count(), 'views' => $views, 'local_views' => $m->contains(fn ($r) => $r['local_views'] !== null) ? $m->sum('local_views') : null, 'er' => $base && $inter ? round($inter / $base * 100, 2) : null,
                'chats' => $m->sum('chats'), 'bookings' => $m->sum('bookings'), 'value' => $m->sum('value'), 'cost' => $cost,
                'cpm' => $views ? (int) round($cost / $views * 1000) : null, 'roas' => $cost ? round($m->sum('value') / $cost, 2) : null];
        })->sortByDesc('views');

        return ['byPlatform' => $byPlatform, 'rank' => $rank, 'posts' => $posts, 'tot' => $tot, 'branches' => KolResource::branches(), 'missing' => $missing];
    }
}

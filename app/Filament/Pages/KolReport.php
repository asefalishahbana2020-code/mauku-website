<?php

namespace App\Filament\Pages;

use App\Filament\Resources\Kols\KolResource;
use App\Models\KolPost;
use App\Services\KolStats;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

class KolReport extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTrophy;

    protected static ?string $navigationLabel = 'Laporan KOL';

    protected static string|\UnitEnum|null $navigationGroup = 'KOL & Media';

    protected static ?string $title = 'Laporan KOL & media';

    protected static ?int $navigationSort = 3;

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

        $tot = ['cost' => $rank->sum('cost'), 'views' => $rank->sum('views'), 'chats' => $rank->sum('chats'), 'bookings' => $rank->sum('bookings'), 'value' => $rank->sum('value'), 'visits' => $rank->sum('link_visits')];
        $tot['roas'] = $tot['cost'] ? round($tot['value'] / $tot['cost'], 2) : null;
        $tot['cpb'] = $tot['bookings'] ? (int) round($tot['cost'] / $tot['bookings']) : null;
        $missing = $posts->filter(fn ($r) => $r['m']['missing'])->count();

        return ['rank' => $rank, 'posts' => $posts, 'tot' => $tot, 'branches' => KolResource::branches(), 'missing' => $missing];
    }
}

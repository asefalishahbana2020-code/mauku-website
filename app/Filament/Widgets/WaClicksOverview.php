<?php

namespace App\Filament\Widgets;

use App\Models\WaClick;
use App\Support\Access;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class WaClicksOverview extends StatsOverviewWidget
{
    public static function canView(): bool
    {
        return Access::full();
    }

    protected static ?int $sort = 1;

    protected ?string $heading = 'Klik tombol WhatsApp';

    protected ?string $description = 'Setiap klik = calon pelanggan yang membuka chat WhatsApp.';

    protected function getStats(): array
    {
        $today = WaClick::where('created_at', '>=', now()->startOfDay())->count();
        $week = WaClick::where('created_at', '>=', now()->subDays(6)->startOfDay())->count();
        $prevWeek = WaClick::whereBetween('created_at', [now()->subDays(13)->startOfDay(), now()->subDays(7)->endOfDay()])->count();
        $month = WaClick::where('created_at', '>=', now()->subDays(29)->startOfDay())->count();

        $trend = collect(range(13, 0))->map(fn ($d) => WaClick::whereDate('created_at', now()->subDays($d)->toDateString())->count())->all();

        $diff = $prevWeek > 0 ? round(($week - $prevWeek) / $prevWeek * 100) : null;

        return [
            Stat::make('Hari ini', $today),
            Stat::make('7 hari terakhir', $week)
                ->description($diff === null ? 'Belum ada data minggu lalu' : (($diff >= 0 ? 'Naik ' : 'Turun ').abs($diff).'% dari minggu lalu'))
                ->descriptionIcon($diff !== null && $diff < 0 ? 'heroicon-m-arrow-trending-down' : 'heroicon-m-arrow-trending-up')
                ->color($diff !== null && $diff < 0 ? 'danger' : 'success')
                ->chart($trend),
            Stat::make('30 hari terakhir', $month),
        ];
    }
}

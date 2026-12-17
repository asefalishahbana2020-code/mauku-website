<?php

namespace App\Filament\Widgets;

use App\Models\WaClick;
use App\Support\Access;
use Filament\Widgets\ChartWidget;

class WaClicksChart extends ChartWidget
{
    public static function canView(): bool
    {
        return Access::full();
    }

    protected static ?int $sort = 2;

    protected ?string $heading = 'Klik WhatsApp per hari (30 hari)';

    protected int|string|array $columnSpan = 'full';

    protected ?string $maxHeight = '260px';

    protected function getData(): array
    {
        $days = collect(range(29, 0))->map(fn ($d) => now()->subDays($d));
        $counts = WaClick::where('created_at', '>=', now()->subDays(29)->startOfDay())
            ->get(['created_at'])
            ->countBy(fn ($c) => $c->created_at->toDateString());

        return [
            'datasets' => [[
                'label' => 'Klik',
                'data' => $days->map(fn ($d) => $counts[$d->toDateString()] ?? 0)->all(),
                'borderColor' => '#535E33',
                'backgroundColor' => 'rgba(83,94,51,0.15)',
                'fill' => true,
                'tension' => 0.3,
            ]],
            'labels' => $days->map(fn ($d) => $d->format('d/m'))->all(),
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }
}

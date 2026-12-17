<?php

namespace App\Filament\Widgets;

use App\Models\WaClick;
use App\Support\Access;
use Filament\Widgets\ChartWidget;

class WaClicksBySource extends ChartWidget
{
    public static function canView(): bool
    {
        return Access::full();
    }

    protected static ?int $sort = 3;

    protected ?string $heading = 'Asal klik (30 hari)';

    protected ?string $maxHeight = '240px';

    protected function getData(): array
    {
        $rows = WaClick::where('created_at', '>=', now()->subDays(29)->startOfDay())
            ->get(['utm_source', 'referrer'])
            ->countBy(fn ($c) => $c->utm_source ?: ($c->referrer ?: 'Langsung / tidak diketahui'))
            ->sortDesc()->take(6);

        return [
            'datasets' => [[
                'label' => 'Klik',
                'data' => $rows->values()->all(),
                'backgroundColor' => ['#535E33', '#A8823F', '#8E9A6B', '#C9B07A', '#3E4626', '#D8CDB4'],
            ]],
            'labels' => $rows->keys()->all(),
        ];
    }

    protected function getType(): string
    {
        return 'doughnut';
    }
}

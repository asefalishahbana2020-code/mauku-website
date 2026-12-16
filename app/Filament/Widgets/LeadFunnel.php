<?php

namespace App\Filament\Widgets;

use App\Models\Visit;
use Filament\Widgets\Widget;

/** Corong 30 hari di halaman Leads WhatsApp: Klik WA → Qualified → Booking, total dan per sumber. */
class LeadFunnel extends Widget
{
    protected static bool $isDiscovered = false;

    protected string $view = 'filament.widgets.lead-funnel';

    protected int|string|array $columnSpan = 'full';

    protected function getViewData(): array
    {
        $rows = Visit::query()->where('wa_click', true)->where('created_at', '>=', now()->subDays(29)->startOfDay())
            ->selectRaw('channel, count(*) as chats, sum(case when qualified_at is not null or booked_at is not null then 1 else 0 end) as qualified, sum(case when booked_at is not null then 1 else 0 end) as booked')
            ->groupBy('channel')->orderByDesc('chats')->get();

        $total = ['chats' => (int) $rows->sum('chats'), 'qualified' => (int) $rows->sum('qualified'), 'booked' => (int) $rows->sum('booked')];
        $pct = fn ($a, $b) => $b > 0 ? round($a / $b * 100) : 0;

        return [
            'total' => $total,
            'qPct' => $pct($total['qualified'], $total['chats']),
            'bPct' => $pct($total['booked'], $total['qualified']),
            'allPct' => $pct($total['booked'], $total['chats']),
            'rows' => $rows->map(fn ($r) => [
                'label' => Visit::CHANNELS[$r->channel] ?? ($r->channel ?: 'Tak diketahui'),
                'chats' => (int) $r->chats, 'qualified' => (int) $r->qualified, 'booked' => (int) $r->booked,
                'rate' => $pct((int) $r->booked, (int) $r->chats),
            ])->take(8),
        ];
    }
}

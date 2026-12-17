<?php

namespace App\Filament\Widgets;

use App\Models\Visit;
use App\Support\Access;
use Filament\Widgets\Widget;

/** Corong 30 hari di halaman Asal Pelanggan: Kunjungan → Klik WA → Qualified → Booking, total dan per sumber. */
class LeadFunnel extends Widget
{
    public static function canView(): bool
    {
        return Access::full();
    }

    protected static bool $isDiscovered = false;

    protected string $view = 'filament.widgets.lead-funnel';

    protected int|string|array $columnSpan = 'full';

    protected $listeners = ['leads-updated' => '$refresh'];

    protected function getViewData(): array
    {
        $rows = Visit::query()->where('created_at', '>=', now()->subDays(29)->startOfDay())
            ->selectRaw('channel, count(*) as visits, sum(case when wa_click = 1 then 1 else 0 end) as chats, sum(case when wa_click = 1 and (qualified_at is not null or booked_at is not null) then 1 else 0 end) as qualified, sum(case when wa_click = 1 and booked_at is not null then 1 else 0 end) as booked')
            ->groupBy('channel')->orderByDesc('chats')->orderByDesc('visits')->get();

        $total = ['visits' => (int) $rows->sum('visits'), 'chats' => (int) $rows->sum('chats'), 'qualified' => (int) $rows->sum('qualified'), 'booked' => (int) $rows->sum('booked')];
        $pct = fn ($a, $b) => $b > 0 ? round($a / $b * 100) : 0;

        return [
            'total' => $total,
            'cPct' => $pct($total['chats'], $total['visits']),
            'qPct' => $pct($total['qualified'], $total['chats']),
            'bPct' => $pct($total['booked'], $total['qualified']),
            'allPct' => $pct($total['booked'], $total['chats']),
            'rows' => $rows->map(fn ($r) => [
                'label' => Visit::CHANNELS[$r->channel] ?? ($r->channel ?: 'Tak diketahui'),
                'visits' => (int) $r->visits, 'chats' => (int) $r->chats, 'qualified' => (int) $r->qualified, 'booked' => (int) $r->booked,
                'rate' => $pct((int) $r->chats, (int) $r->visits),
            ])->take(8),
        ];
    }
}

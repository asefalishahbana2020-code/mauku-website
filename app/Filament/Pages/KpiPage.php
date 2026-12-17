<?php

namespace App\Filament\Pages;

use App\Services\Erp\Kpi;
use App\Support\Erp;
use App\Support\RoleGate;
use BackedEnum;
use Carbon\Carbon;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Livewire\Attributes\Url;

/** KPI terapis: nilai bintang pelanggan + layanan, komisi, kehadiran. */
class KpiPage extends Page
{
    use RoleGate;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTrophy;

    protected static ?string $navigationLabel = 'Kinerja terapis';

    protected static ?string $title = 'Kinerja terapis (KPI)';

    protected static string|\UnitEnum|null $navigationGroup = Erp::G_STAFF;

    protected static ?int $navigationSort = 5;

    protected static ?string $slug = 'erp/kinerja';

    protected string $view = 'filament.pages.kpi';

    #[Url]
    public ?string $m = null;

    public function months(): array
    {
        return collect(range(0, 11))->mapWithKeys(fn ($i) => [($d = today()->startOfMonth()->subMonthsNoOverflow($i))->format('Y-m') => $d->translatedFormat('F Y')])->all();
    }

    public function range(): array
    {
        $d = $this->m && preg_match('/^\d{4}-\d{2}$/', $this->m) ? Carbon::parse($this->m.'-01') : today()->startOfMonth();

        return [$d->toDateString(), $d->copy()->endOfMonth()->toDateString()];
    }

    public function rows(): array
    {
        [$f, $t] = $this->range();

        return Kpi::report($f, $t);
    }
}

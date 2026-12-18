<?php

namespace App\Filament\Pages;

use App\Services\Erp\CustomerAnalysis;
use App\Support\Erp;
use App\Support\RoleGate;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Livewire\Attributes\Url;
use RuntimeException;

/** Analisa pelanggan: rasio repeat, baru vs kembali, kelompok, retensi pelanggan baru (Owner/Admin). */
class CustomerAnalysisPage extends Page
{
    use RoleGate;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartPie;

    protected static ?string $navigationLabel = 'Analisa pelanggan';

    protected static ?string $title = 'Analisa pelanggan';

    protected static string|\UnitEnum|null $navigationGroup = Erp::G_CUSTOMER;

    protected static ?int $navigationSort = 3;

    protected static ?string $slug = 'erp/analisa-pelanggan';

    protected string $view = 'filament.pages.customer-analysis';

    #[Url]
    public string $tab = 'lengkap';

    #[Url]
    public ?string $from = null;

    #[Url]
    public ?string $to = null;

    #[Url]
    public int $unit = 1;

    public function mount(): void
    {
        $this->to ??= today()->toDateString();
        $this->from ??= $this->tab === 'repeat' ? today()->subYear()->addDay()->toDateString() : today()->subDays(29)->toDateString();
    }

    public function updatedTab(): void
    {
        $this->to = today()->toDateString();
        $this->from = $this->tab === 'repeat' ? today()->subYear()->addDay()->toDateString() : today()->subDays(29)->toDateString();
    }

    public function data(): array
    {
        $ok = fn ($d) => is_string($d) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $d);
        $from = $ok($this->from) ? $this->from : today()->subDays(29)->toDateString();
        $to = $ok($this->to) ? $this->to : today()->toDateString();
        try {
            return $this->tab === 'repeat' ? ['repeat' => CustomerAnalysis::repeat($from, $to, $this->unit)] : ['report' => CustomerAnalysis::report($from, $to)];
        } catch (RuntimeException $e) {
            return ['error' => $e->getMessage()];
        }
    }
}

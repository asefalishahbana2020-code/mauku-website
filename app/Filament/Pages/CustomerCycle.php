<?php

namespace App\Filament\Pages;

use App\Models\Survey;
use App\Services\Erp\Crm;
use App\Services\Erp\Cycle;
use App\Support\Erp;
use App\Support\RoleGate;
use BackedEnum;
use Carbon\Carbon;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Livewire\Attributes\Url;

/** Papan siklus pelanggan (kanban repeat booking) + angka uang per sumber & per lokasi. */
class CustomerCycle extends Page
{
    use RoleGate;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowPath;

    protected static ?string $navigationLabel = 'Siklus pelanggan';

    protected static ?string $title = 'Siklus pelanggan';

    protected static string|\UnitEnum|null $navigationGroup = Erp::G_CUSTOMER;

    protected static ?int $navigationSort = 0;

    protected static ?string $slug = 'erp/siklus-pelanggan';

    protected string $view = 'filament.pages.customer-cycle';

    #[Url]
    public ?string $m = null;

    #[Url]
    public string $loc = 'all';

    public function getSubheading(): ?string
    {
        return 'Chat → booking → datang → lunas → survei → waktunya kembali → booking ulang. Kartu pindah sendiri dari data kasir, booking & WhatsApp.';
    }

    public function months(): array
    {
        return collect(range(0, 11))->mapWithKeys(fn ($i) => [($d = today()->startOfMonth()->subMonthsNoOverflow($i))->format('Y-m') => $d->translatedFormat('F Y')])->all();
    }

    public function range(): array
    {
        $d = $this->m && preg_match('/^\d{4}-\d{2}$/', $this->m) ? Carbon::parse($this->m.'-01') : today()->startOfMonth();

        return [$d->toDateString(), $d->copy()->endOfMonth()->toDateString()];
    }

    private function location(): string
    {
        return isset(Cycle::LOCATIONS[$this->loc]) ? $this->loc : 'all';
    }

    public function board(): array
    {
        return Cycle::board($this->location());
    }

    public function stats(): array
    {
        [$f, $t] = $this->range();

        return Cycle::stats($f, $t, $this->location());
    }

    public function handled(int $id): void
    {
        Survey::whereKey($id)->whereNull('handled_at')->update(['handled_at' => now()]);
        Notification::make()->title('Ditandai sudah ditangani')->success()->send();
    }

    public function contacted(int $customerId): void
    {
        Crm::record($customerId, 'dihubungi', 'wa', 'Dari papan siklus pelanggan');
        Notification::make()->title('Dicatat: sudah dihubungi')->success()->send();
    }
}

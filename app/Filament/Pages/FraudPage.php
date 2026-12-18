<?php

namespace App\Filament\Pages;

use App\Filament\Pages\Settings\FraudSettings;
use App\Models\FraudEvent;
use App\Services\Erp\Fraud;
use App\Support\Erp;
use App\Support\RoleGate;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Livewire\Attributes\Url;
use Throwable;

/** Anti-fraud: skor risiko per akun, pelanggan datang tanpa nota, daftar kejadian berisiko (Owner/Admin). */
class FraudPage extends Page
{
    use RoleGate;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldExclamation;

    protected static ?string $navigationLabel = 'Anti-fraud';

    protected static ?string $title = 'Anti-fraud';

    protected static string|\UnitEnum|null $navigationGroup = Erp::G_MONEY;

    protected static ?int $navigationSort = 0;

    protected static ?string $slug = 'erp/anti-fraud';

    protected string $view = 'filament.pages.fraud';

    #[Url]
    public ?string $from = null;

    #[Url]
    public ?string $to = null;

    #[Url]
    public ?string $type = null;

    public static function getNavigationBadge(): ?string
    {
        try {
            $n = FraudEvent::whereDate('date', '>=', today()->subDays(6))->whereIn('type', ['rekening', 'tanpa_nota', 'selisih', 'kurang_layanan'])->count();

            return $n ? (string) $n : null;
        } catch (Throwable) {
            return null;
        }
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }

    public function getSubheading(): ?string
    {
        return 'Kejadian berisiko dicatat otomatis: selisih laci, pelanggan datang tanpa nota, layanan booking yang tidak dinotakan, dan rekening lain di chat WhatsApp. Batal nota, turunkan harga, dan diskon besar hanya bisa dari akun Owner.';
    }

    public function mount(): void
    {
        $this->from ??= today()->startOfMonth()->toDateString();
        $this->to ??= today()->toDateString();
    }

    protected function getHeaderActions(): array
    {
        return [Action::make('settings')->label('Pengaturan anti-fraud')->icon(Heroicon::OutlinedCog6Tooth)->color('gray')->url(fn () => FraudSettings::getUrl())];
    }

    public function data(): array
    {
        $ok = fn ($d) => is_string($d) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $d);
        $from = $ok($this->from) ? $this->from : today()->startOfMonth()->toDateString();
        $to = $ok($this->to) ? $this->to : today()->toDateString();
        if ($from > $to) {
            return ['error' => 'Tanggal awal harus sebelum tanggal akhir.'];
        }
        $r = Fraud::report($from, $to);
        if ($this->type && isset(Fraud::TYPES[$this->type])) {
            $r['events'] = $r['events']->where('type', $this->type)->values();
        }

        return $r + ['open' => Fraud::noNota(today()->toDateString())];
    }
}

<?php

namespace App\Filament\Pages;

use App\Filament\Pages\Settings\LoyaltySettings;
use App\Models\Customer;
use App\Models\Transaction;
use App\Services\Erp\Referral;
use App\Support\Erp;
use App\Support\RoleGate;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\DB;

/** Laporan program Ajak Teman: teman baru, omzet, saldo komisi pengajak, pengajak teratas. */
class ReferralPage extends Page
{
    use RoleGate;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserPlus;

    protected static ?string $navigationLabel = 'Ajak Teman';

    protected static ?string $title = 'Ajak Teman (referral)';

    protected static string|\UnitEnum|null $navigationGroup = Erp::G_CUSTOMER;

    protected static ?int $navigationSort = 3;

    protected static ?string $slug = 'erp/ajak-teman';

    protected string $view = 'filament.pages.referral';

    public function getSubheading(): ?string
    {
        return 'Pelanggan mengajak teman baru dengan kodenya sendiri. Teman dapat diskon, pengajak dapat saldo.';
    }

    protected function getHeaderActions(): array
    {
        return [Action::make('page')->label('Halaman pelanggan (/referal)')->icon(Heroicon::OutlinedGlobeAlt)->color('gray')->url(url('/referal'), true),
            Action::make('settings')->label('Atur hadiah & komisi')->icon(Heroicon::OutlinedCog6Tooth)->color('gray')->url(LoyaltySettings::getUrl())];
    }

    protected function getViewData(): array
    {
        $from = today()->startOfMonth()->toDateString();
        $top = Transaction::query()->where('status', 'lunas')->whereNotNull('referrer_id')->whereDate('trx_date', '>=', $from)
            ->select('referrer_id', DB::raw('count(*) as n'), DB::raw('sum(referral_reward) as saldo'), DB::raw('sum(total - topup_total) as omzet'))
            ->groupBy('referrer_id')->orderByDesc('n')->limit(10)->get();
        $names = Customer::withTrashed()->whereIn('id', $top->pluck('referrer_id'))->pluck('name', 'id');

        return [
            'on' => Referral::enabled(),
            'stats' => Referral::stats($from),
            'all' => Referral::stats('2000-01-01'),
            'top' => $top->map(fn ($r) => ['name' => $names[$r->referrer_id] ?? '-', 'n' => (int) $r->n, 'saldo' => (int) $r->saldo, 'omzet' => (int) $r->omzet]),
            'recent' => Transaction::query()->with('referrer')->whereNotNull('referrer_id')->latest('id')->limit(20)->get(),
            'cfg' => fn ($k) => Referral::cfg($k),
        ];
    }
}

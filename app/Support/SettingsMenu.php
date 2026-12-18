<?php

namespace App\Support;

use App\Filament\Pages\BackupPage;
use App\Filament\Pages\CsSettings;
use App\Filament\Pages\Settings\CashierSettings;
use App\Filament\Pages\Settings\FinanceSettings;
use App\Filament\Pages\Settings\FraudSettings;
use App\Filament\Pages\Settings\HoursSettings;
use App\Filament\Pages\Settings\LoyaltySettings;
use App\Filament\Pages\Settings\MessageSettings;
use App\Filament\Pages\SimulationPage;
use App\Filament\Pages\TechSettings;
use App\Filament\Pages\ThemeSettings;
use App\Filament\Pages\WebThemeSettings;
use App\Filament\Resources\ActivityLogs\ActivityLogResource;
use App\Filament\Resources\Users\UserResource;
use Filament\Navigation\NavigationItem;
use Filament\Resources\Resource;

/**
 * Menu Pengaturan bertingkat: sidebar hanya menampilkan 3 sub menu,
 * isi tiap sub menu (sub-sub menu) tampil sebagai tab di atas halaman.
 */
class SettingsMenu
{
    /** @return array<string, array{label: string, icon: string, tabs: array<int, array{0: string, 1: class-string, 2: string}>}> */
    public static function groups(): array
    {
        return [
            'toko' => ['label' => 'Toko & kasir', 'icon' => 'heroicon-o-building-storefront', 'tabs' => [
                ['Jam buka & home care', HoursSettings::class, 'heroicon-o-clock'],
                ['Kasir, nota & pajak', CashierSettings::class, 'heroicon-o-receipt-percent'],
                ['Saldo, cashback & voucher', LoyaltySettings::class, 'heroicon-o-gift'],
                ['Saldo awal keuangan', FinanceSettings::class, 'heroicon-o-building-library'],
                ['Anti-fraud', FraudSettings::class, 'heroicon-o-shield-check'],
            ]],
            'wa' => ['label' => 'WhatsApp & AI', 'icon' => 'heroicon-o-chat-bubble-oval-left-ellipsis', 'tabs' => [
                ['CS WhatsApp AI', CsSettings::class, 'heroicon-o-chat-bubble-left-ellipsis'],
                ['Pesan otomatis', MessageSettings::class, 'heroicon-o-chat-bubble-bottom-center-text'],
                ['Token AI', TechSettings::class, 'heroicon-o-key'],
            ]],
            'sistem' => ['label' => 'Sistem', 'icon' => 'heroicon-o-wrench-screwdriver', 'tabs' => [
                ['Tema admin', ThemeSettings::class, 'heroicon-o-computer-desktop'],
                ['Tema website', WebThemeSettings::class, 'heroicon-o-globe-alt'],
                ['Akun login & peran', UserResource::class, 'heroicon-o-user-circle'],
                ['Riwayat perubahan', ActivityLogResource::class, 'heroicon-o-clock'],
                ['Backup', BackupPage::class, 'heroicon-o-circle-stack'],
                ['Data simulasi', SimulationPage::class, 'heroicon-o-beaker'],
            ]],
        ];
    }

    /** Semua halaman/resource yang masuk menu ini (disembunyikan dari sidebar). */
    public static function members(): array
    {
        return collect(static::groups())->flatMap(fn ($g) => array_column($g['tabs'], 1))->all();
    }

    /** Tab yang boleh dibuka akun ini: [label, url, icon, class]. */
    public static function tabs(string $key): array
    {
        $out = [];
        foreach (static::groups()[$key]['tabs'] as [$label, $class, $icon]) {
            if ($class::canAccess()) {
                $out[] = [$label, is_subclass_of($class, Resource::class) ? $class::getUrl('index') : $class::getUrl(), $icon, $class];
            }
        }

        return $out;
    }

    /** Sub menu tempat sebuah halaman/resource berada. */
    public static function groupOf(string $class): ?string
    {
        foreach (static::groups() as $key => $g) {
            if (in_array($class, array_column($g['tabs'], 1), true)) {
                return $key;
            }
        }

        return null;
    }

    /** @return array<string> nama route untuk menandai sub menu aktif */
    public static function routes(string $key): array
    {
        return array_map(fn ($t) => is_subclass_of($t[1], Resource::class) ? $t[1]::getRouteBaseName().'.*' : $t[1]::getRouteName(), static::groups()[$key]['tabs']);
    }

    /** 3 sub menu di sidebar grup Pengaturan. */
    public static function navigationItems(): array
    {
        $items = [];
        $sort = 1;
        foreach (static::groups() as $key => $g) {
            $items[] = NavigationItem::make($g['label'])
                ->group('Pengaturan')
                ->icon($g['icon'])
                ->sort($sort++)
                ->url(fn () => static::tabs($key)[0][1] ?? '#')
                ->visible(fn () => static::tabs($key) !== [])
                ->isActiveWhen(fn () => request()->routeIs(...static::routes($key)));
        }

        return $items;
    }
}

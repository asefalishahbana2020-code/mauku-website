<?php

namespace App\Filament\Pages;

use App\Models\Setting;
use App\Support\Access;
use App\Support\AdminTheme;
use App\Support\RoleGate;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

/** Pilihan tema tampilan admin: tiap akun memilih sendiri; Owner/Admin juga mengatur tema bawaan. Website utama tidak berubah. */
class ThemeSettings extends Page
{
    use RoleGate;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSwatch;

    protected static ?string $navigationLabel = 'Tema tampilan';

    protected static string|\UnitEnum|null $navigationGroup = 'Pengaturan';

    protected static ?string $title = 'Tema tampilan';

    protected static ?int $navigationSort = 20;

    protected static ?string $slug = 'tema-tampilan';

    protected string $view = 'filament.pages.theme-settings';

    public function getSubheading(): ?string
    {
        return 'Tema admin: tampilan halaman admin untuk akun Anda. Website maukusalonspa.id diatur di tab Tema website.';
    }

    /** Menu "Tema tampilan" tetap aktif saat membuka tab Tema website. */
    public static function getNavigationItemActiveRoutePattern(): string|array
    {
        return [static::getRouteName(), WebThemeSettings::getRouteName()];
    }

    public function mine(): string
    {
        return AdminTheme::current();
    }

    public function chosen(): ?string
    {
        return auth()->user()->admin_theme;
    }

    public function defaultTheme(): string
    {
        return AdminTheme::default();
    }

    public function canSetDefault(): bool
    {
        return Access::full();
    }

    public function choose(string $key): void
    {
        if (! AdminTheme::valid($key)) {
            return;
        }
        auth()->user()->update(['admin_theme' => $key]);
        Notification::make()->success()->title('Tema "'.AdminTheme::THEMES[$key][0].'" dipakai')->body('Tampilan admin Anda sudah berganti.')->send();
        $this->redirect(static::getUrl());
    }

    public function followDefault(): void
    {
        auth()->user()->update(['admin_theme' => null]);
        Notification::make()->success()->title('Mengikuti tema bawaan')->send();
        $this->redirect(static::getUrl());
    }

    public function setDefault(string $key): void
    {
        if (! $this->canSetDefault() || ! AdminTheme::valid($key)) {
            return;
        }
        Setting::putMany(['admin_theme_default' => $key]);
        Notification::make()->success()->title('Tema bawaan: '.AdminTheme::THEMES[$key][0])->body('Dipakai akun yang belum memilih tema sendiri dan halaman login.')->send();
        $this->redirect(static::getUrl());
    }
}

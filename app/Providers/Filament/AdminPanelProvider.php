<?php

namespace App\Providers\Filament;

use App\Filament\Pages\Auth\Login;
use App\Http\Middleware\RequireMfaForManagers;
use App\Support\Access;
use App\Support\AdminTheme;
use App\Support\Erp;
use App\Support\SettingsMenu;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Navigation\NavigationItem;
use Filament\Pages\Dashboard;
use Filament\Pages\Enums\SubNavigationPosition;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Enums\Width;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\HtmlString;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login(Login::class)
            ->profile(isSimple: false)
            // Login 2 langkah: wajib untuk Owner & Admin, karyawan lain tidak (diatur RequireMfaForManagers)
            ->multiFactorAuthentication(
                [AppAuthentication::make()->recoverable()->brandName('Mauku Admin')],
                isRequired: true,
            )
            ->multiFactorAuthenticationRequiredMiddlewareName(RequireMfaForManagers::class)
            ->brandName('Mauku Admin')
            ->brandLogo(fn () => view('filament.brand'))
            ->brandLogoHeight('2rem')
            // Tema tampilan admin (Pengaturan › Sistem › Tema); website utama tidak terpengaruh
            ->renderHook(PanelsRenderHook::HEAD_END, fn () => new HtmlString(AdminTheme::head()))
            // Tampilan HP: logo di bar atas + menu cepat di bawah (Dasbor/Booking/Kasir/Inbox)
            ->renderHook(PanelsRenderHook::TOPBAR_START, fn () => view('filament.hooks.mobile-logo'))
            ->renderHook(PanelsRenderHook::BODY_END, fn () => auth()->check() ? view('filament.hooks.mobile-tabs') : '')
            // Pengaturan bertingkat: sub-sub menu tampil sebagai tab di atas halaman
            ->renderHook(PanelsRenderHook::PAGE_START, function (array $scopes) {
                foreach ($scopes as $class) {
                    if ($group = SettingsMenu::groupOf($class)) {
                        return view('filament.partials.settings-tabs', ['group' => $group, 'active' => $class]);
                    }
                }

                return '';
            }, scopes: SettingsMenu::members())
            ->colors([
                // Palet hijau zaitun Mauku (#535E33 = shade 600, dipakai tombol)
                'primary' => [
                    50 => 'oklch(0.975 0.012 120.76)',
                    100 => 'oklch(0.95 0.022 120.76)',
                    200 => 'oklch(0.9 0.035 120.76)',
                    300 => 'oklch(0.82 0.05 120.76)',
                    400 => 'oklch(0.68 0.062 120.76)',
                    500 => 'oklch(0.56 0.066 120.76)',
                    600 => 'oklch(0.461 0.065 120.76)',
                    700 => 'oklch(0.4 0.058 120.76)',
                    800 => 'oklch(0.34 0.05 120.76)',
                    900 => 'oklch(0.29 0.042 120.76)',
                    950 => 'oklch(0.21 0.03 120.76)',
                ],
                'gray' => Color::Stone,
            ])
            ->font('Inter')
            ->sidebarCollapsibleOnDesktop()
            ->maxContentWidth(Width::SevenExtraLarge)
            ->navigationItems([
                NavigationItem::make('Lihat website')
                    ->url('/', shouldOpenInNewTab: true)
                    ->icon('heroicon-o-arrow-top-right-on-square')
                    ->group('Isi Website')
                    ->visible(fn () => Access::full())
                    ->sort(99),
                ...SettingsMenu::navigationItems(),
            ])
            ->navigationGroups([
                NavigationGroup::make('Leads')->collapsible(),
                NavigationGroup::make(Erp::G_DAY)->collapsible(),
                NavigationGroup::make(Erp::G_CUSTOMER)->collapsible(),
                NavigationGroup::make(Erp::G_SALES)->collapsible(),
                NavigationGroup::make(Erp::G_STAFF)->collapsible(),
                NavigationGroup::make(Erp::G_MONEY)->collapsible(),
                NavigationGroup::make('Funnel Marketing')->collapsible(),
                NavigationGroup::make('Iklan')->collapsible(),
                NavigationGroup::make('Isi Website')->collapsible(),
                NavigationGroup::make('SEO & Pengunjung')->collapsible(),
                NavigationGroup::make('Social Proof & Branding')->collapsible(),
                NavigationGroup::make('Pengaturan')->collapsible(),
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->discoverClusters(in: app_path('Filament/Clusters'), for: 'App\Filament\Clusters')
            ->subNavigationPosition(SubNavigationPosition::Top)
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([])
            ->middleware([
                DisableBladeIconComponents::class,
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                AuthenticateSession::class,
                SubstituteBindings::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}

<?php

namespace App\Filament\Pages\Settings;

use App\Filament\Pages\SiteSettings;

/** Dasar halaman pengaturan ERP (dipecah per topik di grup Pengaturan). Hanya Owner & Admin. */
abstract class ErpSettingsPage extends SiteSettings
{
    // Tampil lewat sub menu Pengaturan (App\Support\SettingsMenu)
    protected static bool $shouldRegisterNavigation = false;

    protected static string|\UnitEnum|null $navigationGroup = 'Pengaturan';

    protected function isWebsitePage(): bool
    {
        return false;
    }
}

<?php

namespace App\Filament\Pages;

use BackedEnum;
use Filament\Support\Icons\Heroicon;

/** Pengaturan › Sistem › Tema website: pilihan tema, warna & huruf website (pindahan dari Isi website › Tampilan). */
class WebThemeSettings extends SiteSettings
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSwatch;

    protected static ?string $navigationLabel = 'Tema website';

    protected static string|\UnitEnum|null $navigationGroup = 'Pengaturan';

    protected static ?string $title = 'Tema tampilan';

    protected static bool $shouldRegisterNavigation = false;

    protected static ?int $navigationSort = 12;

    protected static ?string $slug = 'tema-website';

    public function getSubheading(): ?string
    {
        return 'Tampilan website maukusalonspa.id.';
    }

    protected function plain(): ?array
    {
        return [
            ...self::appearanceSchema(),
        ];
    }
}

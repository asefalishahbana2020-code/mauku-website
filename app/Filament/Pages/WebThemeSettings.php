<?php

namespace App\Filament\Pages;

use BackedEnum;
use Filament\Schemas\Components\View;
use Filament\Support\Icons\Heroicon;

/** Pengaturan › Tema website: pilihan tema, warna & huruf website (pindahan dari Isi website › Tampilan). */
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
        return 'Tema website: tampilan maukusalonspa.id untuk pengunjung. Isi, urutan bagian dan tombol WhatsApp tetap sama.';
    }

    protected function plain(): ?array
    {
        return [
            View::make('filament.partials.theme-tabs')->viewData(['active' => 'web']),
            ...self::appearanceSchema(),
        ];
    }
}

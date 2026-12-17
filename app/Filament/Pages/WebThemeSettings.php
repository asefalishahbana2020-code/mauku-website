<?php

namespace App\Filament\Pages;

use BackedEnum;
use Filament\Support\Icons\Heroicon;

/** Pengaturan › Tema website: pilihan tema, warna & huruf website (pindahan dari Isi website › Tampilan). */
class WebThemeSettings extends SiteSettings
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSwatch;

    protected static ?string $navigationLabel = 'Tema website';

    protected static string|\UnitEnum|null $navigationGroup = 'Pengaturan';

    protected static ?string $title = 'Tema website';

    protected static ?int $navigationSort = 12;

    protected static ?string $slug = 'tema-website';

    public function getSubheading(): ?string
    {
        return 'Pilih tampilan website maukusalonspa.id. Isi, urutan bagian dan tombol WhatsApp tetap sama.';
    }

    protected function plain(): ?array
    {
        return self::appearanceSchema();
    }
}

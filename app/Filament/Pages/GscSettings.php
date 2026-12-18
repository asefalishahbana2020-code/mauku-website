<?php

namespace App\Filament\Pages;

use App\Support\RoleGate;
use BackedEnum;
use Filament\Support\Icons\Heroicon;

/** Verifikasi Google Search Console. */
class GscSettings extends SiteSettings
{
    use RoleGate;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMagnifyingGlassCircle;

    protected static ?string $navigationLabel = 'Google Search Console';

    protected static string|\UnitEnum|null $navigationGroup = 'SEO & Pengunjung';

    protected static ?string $title = 'Google Search Console';

    protected static ?int $navigationSort = 2;

    protected static ?string $slug = 'google-search-console';

    public function getSubheading(): ?string
    {
        return 'Wajib diisi sekali: verifikasi website + sambungan ranking otomatis untuk menu Target kata kunci.';
    }

    protected function plain(): ?array
    {
        return static::gscSchema();
    }
}

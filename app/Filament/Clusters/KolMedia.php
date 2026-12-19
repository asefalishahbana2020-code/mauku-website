<?php

namespace App\Filament\Clusters;

use App\Support\Access;
use BackedEnum;
use Filament\Clusters\Cluster;
use Filament\Support\Icons\Heroicon;

/** Satu menu untuk KOL Lokal, Media Lokal, Posting, dan Laporan (tab di atas halaman). */
class KolMedia extends Cluster
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMegaphone;

    protected static ?string $navigationLabel = 'KOL & Media';

    protected static ?string $title = 'KOL & Media';

    protected static string|\UnitEnum|null $navigationGroup = 'Social Proof & Branding';

    protected static ?int $navigationSort = 5;

    protected static ?string $slug = 'kol-media';

    public static function canAccess(): bool
    {
        return Access::full();
    }
}

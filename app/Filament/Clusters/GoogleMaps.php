<?php

namespace App\Filament\Clusters;

use App\Support\Access;
use BackedEnum;
use Filament\Clusters\Cluster;
use Filament\Support\Icons\Heroicon;

/** Satu menu Google Maps (tab): Postingan, Posisi, Minta ulasan. Bagian dari Social Proof & Branding. */
class GoogleMaps extends Cluster
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMapPin;

    protected static ?string $navigationLabel = 'Google Maps';

    protected static ?string $title = 'Google Maps';

    protected static string|\UnitEnum|null $navigationGroup = 'Social Proof & Branding';

    protected static ?int $navigationSort = 3;

    protected static ?string $slug = 'google-maps';

    public static function canAccess(): bool
    {
        return Access::full();
    }
}

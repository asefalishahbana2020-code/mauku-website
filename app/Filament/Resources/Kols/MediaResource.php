<?php

namespace App\Filament\Resources\Kols;

use App\Filament\Clusters\KolMedia;
use App\Support\RoleGate;
use BackedEnum;
use Filament\Support\Icons\Heroicon;

/** Media Lokal: akun info kota, media berita, grup komunitas. Data sama dengan KOL, dipisah per tipe. */
class MediaResource extends KolResource
{
    protected static ?string $cluster = KolMedia::class;

    use RoleGate;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedNewspaper;

    protected static ?string $modelLabel = 'media lokal';

    protected static ?string $pluralModelLabel = 'Media lokal';

    protected static ?string $navigationLabel = 'Media Lokal';

    protected static ?string $slug = 'media-lokal';

    protected static ?int $navigationSort = 2;

    protected static bool $media = true;
}

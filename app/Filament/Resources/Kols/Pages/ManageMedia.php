<?php

namespace App\Filament\Resources\Kols\Pages;

use App\Filament\Resources\Kols\MediaResource;

class ManageMedia extends ManageKols
{
    protected static string $resource = MediaResource::class;

    public function getSubheading(): ?string
    {
        return 'Akun info kota, media berita & grup komunitas. Klik "Aksi" di tiap baris untuk catat posting & isi data.';
    }
}

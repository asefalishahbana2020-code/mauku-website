<?php

namespace App\Filament\Resources\Kols\Pages;

use App\Filament\Resources\Kols\MediaResource;

class ManageMedia extends ManageKols
{
    protected static string $resource = MediaResource::class;

    public function getSubheading(): ?string
    {
        return 'Akun info kota, media berita lokal, dan grup komunitas perumahan. Setiap media punya link khusus (mis. maukusalonspa.id/infobekasi) sehingga kunjungan, chat WA, dan booking dari promosi itu tercatat otomatis.';
    }
}

<?php

namespace App\Filament\Resources\KolPosts\Pages;

use App\Filament\Resources\KolPosts\KolPostResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageKolPosts extends ManageRecords
{
    protected static string $resource = KolPostResource::class;

    public function getSubheading(): ?string
    {
        return 'Setiap posting KOL dan hasilnya (7 hari setelah posting).';
    }

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Tambah posting')];
    }
}

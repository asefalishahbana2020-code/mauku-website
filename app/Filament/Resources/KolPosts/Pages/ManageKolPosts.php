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
        return 'Setiap posting KOL dan hasilnya. Chat, booking, dan kenaikan chat dihitung 7 hari setelah posting. Isi views & interaksi dari Insights KOL (H+3 dan H+7).';
    }

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Tambah posting')];
    }
}

<?php

namespace App\Filament\Resources\SeoPages\Pages;

use App\Filament\Actions\CreateSeoPageAction;
use App\Filament\Pages\WebPages;
use App\Filament\Resources\SeoPages\SeoPageResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;

class ListSeoPages extends ListRecords
{
    protected static string $resource = SeoPageResource::class;

    public function getSubheading(): ?string
    {
        return 'Halaman khusus per area untuk merebut kata kunci lokal di Google. Ringkasan semua halaman & datanya ada di menu Website → Halaman & SEO.';
    }

    protected function getHeaderActions(): array
    {
        return [Action::make('back')->label('Ke Halaman & SEO')->color('gray')->url(WebPages::getUrl()), CreateSeoPageAction::make()];
    }
}

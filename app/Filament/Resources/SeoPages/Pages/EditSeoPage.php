<?php

namespace App\Filament\Resources\SeoPages\Pages;

use App\Filament\Resources\SeoPages\SeoPageResource;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditSeoPage extends EditRecord
{
    protected static string $resource = SeoPageResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('view')->label('Lihat halaman')->color('gray')->url(fn () => $this->record->url(), true),
            DeleteAction::make()->successRedirectUrl(fn () => \App\Filament\Pages\WebPages::getUrl()),
        ];
    }

    protected function getRedirectUrl(): ?string
    {
        return \App\Filament\Pages\WebPages::getUrl();
    }
}

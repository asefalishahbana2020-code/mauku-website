<?php

namespace App\Filament\Resources\Leads\Pages;

use App\Filament\Resources\Leads\LeadResource;
use App\Services\GoogleAdsOffline;
use Filament\Actions\Action;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\HtmlString;

class ManageLeads extends ManageRecords
{
    protected static string $resource = LeadResource::class;

    public function getSubheading(): ?string
    {
        return 'Pelanggan yang chat lewat tombol WhatsApp. Cocokkan "Kode web" di pesan pelanggan. Klik "Qualified" saat chat sudah serius, lalu "Jadi booking" setelah dia booking.';
    }

    protected function getHeaderWidgets(): array
    {
        return [\App\Filament\Widgets\LeadFunnel::class];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('gads')->label('Google Ads otomatis')->icon(Heroicon::OutlinedArrowPath)->color('gray')
                ->modalHeading('Kirim booking ke Google Ads otomatis')
                ->modalSubmitAction(false)->modalCancelActionLabel('Tutup')
                ->modalContent(fn () => new HtmlString(view('filament.leads-gads', [
                    'url' => GoogleAdsOffline::feedUrl(),
                    'name' => GoogleAdsOffline::conversionName(),
                    'count' => GoogleAdsOffline::rows()->count(),
                    'qname' => GoogleAdsOffline::qualifiedName(),
                    'qcount' => GoogleAdsOffline::qualifiedRows()->count(),
                ])->render())),
            Action::make('csv')->label('Unduh CSV')->icon(Heroicon::OutlinedArrowDownTray)->color('gray')
                ->action(fn () => response()->streamDownload(fn () => print(GoogleAdsOffline::csv()), 'konversi-google-ads-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv'])),
        ];
    }
}

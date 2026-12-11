<?php

namespace App\Filament\Pages;

use App\Models\Setting;
use App\Services\GoogleAdsOffline;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

class AdGuide extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookOpen;

    protected static ?string $navigationLabel = 'Panduan iklan';

    protected static ?string $title = 'Panduan pasang iklan';

    protected static ?int $navigationSort = 1;

    protected static ?string $slug = 'panduan-iklan';

    protected string $view = 'filament.pages.ad-guide';

    public function getSubheading(): ?string
    {
        return 'Langkah memasang Meta Pixel dan tag Google Ads untuk tombol WhatsApp. Cukup sekali, sekitar 20 menit.';
    }

    protected function getViewData(): array
    {
        $g = fn ($k) => filled(Setting::get($k));

        return [
            'host' => request()->getHost(),
            'status' => [
                'Meta Pixel ID' => $g('meta_pixel_id'),
                'Meta Conversions API token' => $g('meta_capi_token'),
                'Google Ads Conversion ID' => $g('gads_id'),
                'Google Ads Conversion label' => $g('gads_label'),
                'Google Analytics 4 (opsional)' => $g('ga4_id'),
            ],
            'testCode' => $g('meta_test_event_code'),
            'feed' => GoogleAdsOffline::feedUrl(),
            'offlineName' => GoogleAdsOffline::conversionName(),
            'settingsUrl' => SiteSettings::getUrl(),
            'leadsUrl' => \App\Filament\Resources\Leads\LeadResource::getUrl(),
        ];
    }
}

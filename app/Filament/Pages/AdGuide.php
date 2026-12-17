<?php

namespace App\Filament\Pages;

use App\Filament\Resources\Leads\LeadResource;
use App\Models\Setting;
use App\Services\GoogleAdsOffline;
use App\Support\RoleGate;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

class AdGuide extends Page
{
    use RoleGate;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookOpen;

    protected static ?string $navigationLabel = 'Panduan iklan';

    protected static string|\UnitEnum|null $navigationGroup = 'Iklan';

    protected static ?string $title = 'Panduan pasang iklan';

    protected static ?int $navigationSort = 4;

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
                'TikTok Pixel ID' => $g('tiktok_pixel_id'),
                'TikTok Events API token' => $g('tiktok_events_token'),
                'Google Analytics 4 (opsional)' => $g('ga4_id'),
            ],
            'testCode' => $g('meta_test_event_code') || $g('tiktok_test_event_code'),
            'bio' => [
                'Bio Instagram' => url('/ig'),
                'Bio TikTok' => url('/tiktok'),
                'Halaman Facebook' => url('/fb'),
                'Website di Google Maps (Profil Bisnis)' => url('/maps'),
            ],
            'feed' => GoogleAdsOffline::feedUrl(),
            'offlineName' => GoogleAdsOffline::conversionName(),
            'settingsUrl' => AdSettings::getUrl(),
            'leadsUrl' => LeadResource::getUrl(),
        ];
    }
}

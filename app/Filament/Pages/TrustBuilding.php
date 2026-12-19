<?php

namespace App\Filament\Pages;

use App\Filament\Resources\Kols\KolResource;
use App\Filament\Resources\Reviews\ReviewResource;
use App\Models\Setting;
use App\Services\Apify;
use App\Services\TrustBuild;
use App\Support\RoleGate;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

/** Social Proof & Branding: bukti nyata bahwa orang percaya Mauku (rating, ulasan asli, followers), ditarik otomatis. */
class TrustBuilding extends Page
{
    use RoleGate;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldCheck;

    protected static ?string $navigationLabel = 'Trust Building';

    protected static string|\UnitEnum|null $navigationGroup = 'Social Proof & Branding';

    protected static ?string $title = 'Trust Building';

    protected static ?int $navigationSort = 1;

    protected static ?string $slug = 'trust-building';

    protected string $view = 'filament.pages.trust-building';

    public function getSubheading(): ?string
    {
        return 'Bukti nyata bahwa banyak orang percaya Mauku. Diperbarui otomatis seminggu sekali.';
    }

    public static function getNavigationBadge(): ?string
    {
        return Apify::enabled() && blank(Setting::get('trust_error')) ? null : '!';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return Apify::enabled() ? 'Ada kendala saat menarik data' : 'Apify belum disambungkan';
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('now')->label('Perbarui sekarang')->icon(Heroicon::OutlinedArrowPath)
                ->disabled(! Apify::enabled())
                ->tooltip(Apify::enabled() ? 'Tarik rating, ulasan Google & followers terbaru (±30–90 detik)' : 'Sambungkan Apify dulu di halaman KOL Lokal › Data asli (Apify)')
                ->requiresConfirmation()->modalHeading('Perbarui bukti sosial sekarang?')
                ->modalDescription('Menarik rating & ulasan Google terbaru serta followers Instagram/TikTok Mauku. Memakai sedikit kredit Apify.')
                ->action(function () {
                    @set_time_limit(300);
                    $r = TrustBuild::run();
                    Setting::putMany(['trust_sync_at' => time()]);
                    $n = Notification::make()->title($r['errors'] ? 'Sebagian gagal' : 'Sudah diperbarui')
                        ->body(trim(($r['reviews'] ? 'Rating '.$r['reviews']['rating'].' dari '.$r['reviews']['count'].' ulasan · '.$r['reviews']['new'].' ulasan baru. ' : '').implode(' ', $r['errors'])) ?: null);
                    ($r['errors'] ? $n->warning()->persistent() : $n->success())->send();
                }),
            Action::make('settings')->label('Pengaturan')->icon(Heroicon::OutlinedCog6Tooth)->color('gray')
                ->fillForm(fn () => ['trust_auto' => (bool) (Setting::get('trust_auto') ?? true)])
                ->schema([
                    Toggle::make('trust_auto')->label('Perbarui otomatis seminggu sekali')
                        ->helperText('Memakai Apify yang sama dengan data KOL (rem pemakaian tetap berlaku).'),
                ])
                ->action(fn (array $data) => Setting::putMany(['trust_auto' => (bool) $data['trust_auto']])),
        ];
    }

    protected function getViewData(): array
    {
        return [
            's' => TrustBuild::summary(),
            'connected' => Apify::enabled(),
            'hasMaps' => TrustBuild::mapsUrl() !== null,
            'log' => Setting::get('trust_log'),
            'error' => Setting::get('trust_error'),
            'links' => [
                ['icon' => 'heroicon-o-star', 'title' => 'Minta ulasan Google', 'text' => 'Link, QR kasir & pesan WA', 'url' => GoogleReviews::getUrl()],
                ['icon' => 'heroicon-o-chat-bubble-left-ellipsis', 'title' => 'Ulasan di website', 'text' => 'Pilih ulasan yang tampil', 'url' => ReviewResource::getUrl('index')],
                ['icon' => 'heroicon-o-user-group', 'title' => 'KOL lokal', 'text' => 'Orang lain bercerita tentang Mauku', 'url' => KolResource::getUrl('index')],
            ],
            'apifyUrl' => KolResource::getUrl('index'),
        ];
    }
}

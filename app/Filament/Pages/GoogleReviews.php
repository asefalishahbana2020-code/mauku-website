<?php

namespace App\Filament\Pages;

use App\Filament\Clusters\GoogleMaps;
use App\Models\Setting;
use App\Support\ReviewLink;
use App\Support\RoleGate;
use App\Support\SetupGuide;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\DB;

/** Tambah ulasan Google: link pendek, QR cetak, pesan WA, dan hitungan klik. */
class GoogleReviews extends Page
{
    protected static ?string $cluster = GoogleMaps::class;

    use RoleGate;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedStar;

    protected static ?string $navigationLabel = 'Minta ulasan Google';

    protected static ?string $title = 'Tambah ulasan Google';

    protected static ?int $navigationSort = 3;

    protected static ?string $slug = 'ulasan-google';

    protected string $view = 'filament.pages.google-reviews';

    public function getSubheading(): ?string
    {
        return 'Minta ulasan Google dari setiap pelanggan setelah treatment.';
    }

    public static function getNavigationBadge(): ?string
    {
        return filled(Setting::get('google_review_write_url')) ? null : '!';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Link ulasan belum diisi';
    }

    public function linkAction(): Action
    {
        return Action::make('link')->label(fn () => ReviewLink::target() ? 'Ubah link & pesan' : 'Isi link ulasan Google')
            ->icon(Heroicon::OutlinedPencilSquare)
            ->modalHeading('Link ulasan & pesan WhatsApp')
            ->fillForm(fn () => ['url' => Setting::get('google_review_write_url'), 'msg' => Setting::get('review_message') ?: ReviewLink::DEFAULT_MESSAGE])
            ->schema([
                TextInput::make('url')->label('Link tulis ulasan Google')->url()->maxLength(300)->required()
                    ->placeholder('https://g.page/r/xxxxxxxx/review')
                    ->helperText(SetupGuide::help('Login akun pemilik › profil Mauku › <b>Minta ulasan</b> › Salin link.', ['Buka profil bisnis' => 'https://business.google.com/locations'])),
                Textarea::make('msg')->label('Pesan WhatsApp')->rows(7)->maxLength(700)
                    ->helperText('{brand} = nama usaha, {link} = link ulasan. Jangan menjanjikan hadiah atau diskon untuk ulasan (dilarang Google).'),
            ])
            ->action(function (array $data) {
                Setting::putMany(['google_review_write_url' => $data['url'], 'review_message' => trim((string) $data['msg']) ?: null]);
                Notification::make()->success()->title('Disimpan')->send();
            });
    }

    protected function getHeaderActions(): array
    {
        return [$this->linkAction()];
    }

    protected function getViewData(): array
    {
        $since = now()->subDays(29)->startOfDay();
        $rows = DB::table('review_clicks')->where('created_at', '>=', $since)->selectRaw('source, COUNT(*) AS n')->groupBy('source')->pluck('n', 'source');

        return [
            'target' => ReviewLink::target(),
            'short' => ReviewLink::url(),
            'qrs' => collect(['kasir', 'homecare'])->mapWithKeys(fn ($s) => [$s => [
                'label' => ReviewLink::SOURCES[$s],
                'svg' => ReviewLink::qrSvg($s),
                'print' => route('review.print', $s),
                'download' => route('review.print', [$s, 'unduh' => 1]),
            ]])->all(),
            'message' => ReviewLink::message(),
            'waShare' => ReviewLink::waShare(),
            'clicks' => collect(ReviewLink::SOURCES)->map(fn ($l, $k) => ['label' => $l, 'n' => (int) ($rows[$k] ?? 0)])->all(),
            'total' => (int) $rows->sum(),
        ];
    }
}

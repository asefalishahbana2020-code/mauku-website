<?php

namespace App\Filament\Pages;

use App\Filament\Resources\Kols\KolResource;
use App\Filament\Resources\Reviews\ReviewResource;
use App\Models\Setting;
use App\Services\Apify;
use App\Services\TrustBuild;
use App\Support\RoleGate;
use App\Support\Site;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Text;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Carbon;
use Illuminate\Support\HtmlString;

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
            Action::make('target')->label('Atur target')->icon(Heroicon::OutlinedFlag)->color('gray')
                ->badge(fn () => TrustBuild::targets() ? null : '!')->badgeColor('warning')
                ->modalHeading('Target bukti sosial')
                ->modalDescription('Isi angka yang ingin dicapai. Angka aktual ditarik otomatis tiap minggu, lalu dibandingkan dengan target.')
                ->fillForm(fn () => TrustBuild::targets() + ['trust_auto' => (bool) (Setting::get('trust_auto') ?? true)])
                ->schema([
                    Grid::make(2)->schema([
                        TextInput::make('rating')->label('Rating Google')->numeric()->minValue(1)->maxValue(5)->step(0.1)->placeholder('mis. 4.9'),
                        TextInput::make('reviews')->label('Jumlah ulasan Google')->numeric()->minValue(1)->placeholder('mis. 700'),
                        TextInput::make('ig')->label('Followers Instagram')->numeric()->minValue(1)->placeholder('mis. 10000'),
                        TextInput::make('tt')->label('Followers TikTok')->numeric()->minValue(1)->placeholder('mis. 5000'),
                    ]),
                    DatePicker::make('until')->label('Target tercapai pada')->native(false)->displayFormat('d M Y'),
                    Toggle::make('trust_auto')->label('Tarik data aktual otomatis seminggu sekali'),
                    Text::make(new HtmlString('<span style="font-size:12px;opacity:.7">Kosongkan target yang tidak dipakai.</span>')),
                ])
                ->modalSubmitActionLabel('Simpan')
                ->action(function (array $data) {
                    Setting::putMany(['trust_auto' => (bool) $data['trust_auto'], 'trust_targets' => json_encode(array_filter(
                        array_intersect_key($data, array_flip(['rating', 'reviews', 'ig', 'tt', 'until'])), fn ($v) => filled($v)
                    ))]);
                    Notification::make()->success()->title('Target disimpan')->send();
                }),
        ];
    }

    protected function getViewData(): array
    {
        $site = new Site(Setting::all_());
        $setup = SiteSettings::getUrl(['tab' => 'merek-kontak::data::tab']);

        $sum = TrustBuild::summary();
        $t = TrustBuild::targets();
        $num = fn ($v) => $v === null || $v === '' ? null : (float) str_replace(',', '.', preg_replace('/[^\d,.]/', '', (string) $v));
        $fmt = fn ($v, $dec = 0) => $v === null ? '–' : number_format($v, $dec, ',', '.');
        $card = function (string $label, $actual, $target, int $dec, ?int $growth, string $source) use ($fmt) {
            $pct = $actual !== null && $target ? min(100, round($actual / $target * 100)) : null;

            return ['label' => $label, 'value' => $fmt($actual, $dec), 'target' => $target ? $fmt((float) $target, $dec) : null,
                'pct' => $pct, 'left' => $actual !== null && $target && $actual < $target ? $fmt($target - $actual, $dec) : null,
                'growth' => $growth, 'source' => $source];
        };
        $actual = filled(Setting::get('trust_rating_at'));
        $gSrc = $actual ? 'Asli dari Google · '.Carbon::parse(Setting::get('trust_rating_at'))->translatedFormat('d M') : 'Angka manual (belum otomatis)';
        $sSrc = $sum['since'] ? 'Asli · dicatat mingguan' : 'Belum ditarik';

        return [
            'cards' => [
                $card('Rating Google', $num($sum['rating']), $num($t['rating'] ?? null), 1, null, $gSrc),
                $card('Ulasan Google', $num($sum['reviews']), $num($t['reviews'] ?? null), 0, $sum['reviews_growth'], $gSrc),
                $card('Followers Instagram', $sum['ig'], $num($t['ig'] ?? null), 0, $sum['ig_growth'], $sSrc),
                $card('Followers TikTok', $sum['tt'], $num($t['tt'] ?? null), 0, $sum['tt_growth'], $sSrc),
            ],
            'until' => ($t['until'] ?? null) ? Carbon::parse($t['until'])->translatedFormat('d M Y') : null,
            's' => $sum,
            't' => TrustBuild::targets(),
            'actual' => filled(Setting::get('trust_rating_at')),
            'setup' => [
                ['ok' => Apify::enabled(), 'label' => 'Apify tersambung', 'hint' => 'KOL & Media › tombol Data asli (Apify)', 'url' => KolResource::getUrl('index')],
                ['ok' => TrustBuild::mapsUrl() !== null, 'label' => 'Link Google Maps Mauku', 'hint' => 'Pengaturan › Merek & kontak', 'url' => $setup],
                ['ok' => $site->handle('instagram') !== '', 'label' => 'Akun Instagram Mauku', 'hint' => 'Pengaturan › Merek & kontak', 'url' => $setup],
                ['ok' => $site->handle('tiktok') !== '', 'label' => 'Akun TikTok Mauku', 'hint' => 'Pengaturan › Merek & kontak', 'url' => $setup],
            ],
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

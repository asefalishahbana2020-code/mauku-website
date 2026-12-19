<?php

namespace App\Filament\Pages;

use App\Filament\Resources\Bookings\BookingResource;
use App\Filament\Resources\GbpPosts\GbpPostResource;
use App\Filament\Resources\KolPosts\KolPostResource;
use App\Filament\Resources\Kols\KolResource;
use App\Filament\Resources\Leads\LeadResource;
use App\Filament\Resources\SeoKeywords\SeoKeywordResource;
use App\Models\Setting;
use App\Support\Funnel;
use App\Support\RoleGate;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Cache;

/** Funnel marketing akuisisi pelanggan lokal: semua kanal dipetakan ke TOFU/MOFU/BOFU/LOYAL, aktual vs target otomatis. */
class FunnelPage extends Page
{
    use RoleGate;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedFunnel;

    protected static ?string $navigationLabel = 'Funnel Lokal';

    protected static string|\UnitEnum|null $navigationGroup = 'Funnel Marketing';

    protected static ?string $title = 'Funnel Akuisisi Lokal';

    protected static ?int $navigationSort = 0;

    protected static ?string $slug = 'funnel-lokal';

    protected string $view = 'filament.pages.funnel';

    public function getSubheading(): ?string
    {
        $p = Funnel::period();

        return 'Target utama: pelanggan baru dari '.Funnel::city().'. Satuan target per bulan: '.$p['label'].' (hari ke-'.$p['day'].' dari '.$p['days'].'). Angka terisi otomatis dari sistem.';
    }

    public static function getNavigationBadge(): ?string
    {
        $n = Cache::remember('funnel_alerts_n', 600, fn () => rescue(fn () => count(Funnel::alerts()), 0, false));

        return $n ? (string) $n : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Aktivitas marketing yang tertinggal / belum mulai bulan ini';
    }

    /** Label isian target. */
    public const FIELDS = [
        'tofu' => ['local_visitors' => 'Pengunjung web dari kota cabang', 'kol_views' => 'Tayangan KOL & media lokal', 'gsc_clicks' => 'Klik dari Google'],
        'mofu' => ['reviews_new' => 'Ulasan Google baru', 'rating' => 'Rating Google minimal', 'followers_new' => 'Pengikut baru IG + TikTok'],
        'bofu' => ['chats' => 'Chat WhatsApp', 'bookings' => 'Booking', 'conversion' => 'Chat → booking (%)', 'home' => 'Booking Home Care'],
        'loyal' => ['repeat' => 'Datang lagi ≤60 hari (%)'],
    ];

    protected function getHeaderActions(): array
    {
        return [
            Action::make('budget')->label('Atur rencana & anggaran')->icon(Heroicon::OutlinedBanknotes)->color('gray')
                ->modalHeading('Rencana & anggaran per bulan')
                ->modalDescription('Sudah terisi perkiraan ideal untuk 1 Outlet. Anggaran: isi 0 bila gratis, kosongkan bila belum tahu. Rencana artikel, ulasan & chat diambil otomatis dari jadwal dan target.')
                ->fillForm(fn () => collect(Funnel::budget())->flatMap(fn ($b) => collect($b['items'])->flatMap(fn ($i, $k) => [$k => $i['amount'], $k.'_qty' => $i['qty']]))->all())
                ->schema(collect(Funnel::BUDGET)->map(fn ($items, $s) => Section::make(Funnel::STAGES[$s]['label'])->compact()->schema([
                    Grid::make(2)->schema(collect($items)->flatMap(fn ($i, $k) => array_filter([
                        $i[3] !== null ? TextInput::make($k.'_qty')->label($i[0].': rencana')->numeric()->minValue(0)->suffix($i[4].'/bulan')->required() : null,
                        TextInput::make($k)->label($i[0].': anggaran')->numeric()->minValue(0)->prefix('Rp')->step(50000)->helperText($i[2]),
                    ]))->values()->all()),
                ]))->values()->all())
                ->modalSubmitActionLabel('Simpan')
                ->action(function (array $data) {
                    $keys = collect(Funnel::BUDGET)->flatMap(fn ($i) => collect($i)->flatMap(fn ($x, $k) => [$k, $k.'_qty']))->all();
                    Setting::putMany(['funnel_budget' => json_encode(collect($data)->only($keys)->map(fn ($v) => $v === null || $v === '' ? null : (int) $v)->all())]);
                    Notification::make()->success()->title('Anggaran disimpan')->send();
                }),
            Action::make('target')->label('Atur target')->icon(Heroicon::OutlinedFlag)->color('gray')
                ->modalHeading('Target funnel per bulan')
                ->modalDescription('Sudah terisi target awal untuk 1 Outlet. Ubah bila perlu; angka aktual tetap ditarik otomatis.')
                ->fillForm(fn () => Funnel::targets())
                ->schema(collect(self::FIELDS)->map(fn ($fields, $s) => Section::make(Funnel::STAGES[$s]['label'])->compact()->schema([
                    Grid::make(2)->schema(collect($fields)->map(fn ($l, $k) => TextInput::make($k)->label($l)->numeric()->minValue(0)
                        ->step($k === 'rating' ? 0.1 : 1)->required())->values()->all()),
                ]))->values()->all())
                ->modalSubmitActionLabel('Simpan')
                ->action(function (array $data) {
                    Setting::putMany(['funnel_targets' => json_encode(array_intersect_key($data, Funnel::DEFAULT_TARGETS))]);
                    Notification::make()->success()->title('Target funnel disimpan')->send();
                }),
        ];
    }

    protected function getViewData(): array
    {
        $a = Funnel::actual();
        $t = Funnel::targets();
        $m = Funnel::mix();
        $city = Funnel::city();
        $fmt = fn ($v, $dec = 0) => $v === null ? '–' : number_format((float) $v, $dec, ',', '.');
        $metric = function (string $k, string $label, string $unit = '', int $dec = 0, ?string $note = null) use ($a, $t, $fmt) {
            $v = $a[$k] ?? null;
            $tg = (float) ($t[$k] ?? 0);
            $pct = $v !== null && $tg > 0 ? (int) min(100, round($v / $tg * 100)) : null;

            $flow = ! in_array($k, ['rating', 'conversion', 'repeat'], true); // angka yang bertambah sepanjang bulan
            $st = $v === null || ! $tg ? null : ($flow ? Funnel::pace((float) $v, $tg) : ($v >= $tg ? 'done' : 'kurang'));

            return ['label' => $label, 'value' => $v === null ? '–' : $fmt($v, $dec).$unit, 'target' => $tg ? $fmt($tg, $dec).$unit : null,
                'pct' => $pct, 'done' => $pct === 100, 'status' => $st,
                'proj' => $flow && $v !== null && $st !== 'done' ? $fmt(Funnel::projection((float) $v)).$unit : null,
                'note' => $v === null ? ($note ?? 'Belum ada data') : null];
        };
        $res = fn (string $label, string $class) => ['label' => $label, 'url' => rescue(fn () => $class::getUrl('index'), null, false)];
        $pg = fn (string $label, string $class) => ['label' => $label, 'url' => rescue(fn () => $class::getUrl(), null, false)];

        $stages = [
            'tofu' => [
                'channels' => [$res('Artikel SEO edukasi', SeoKeywordResource::class), $res('KOL & media lokal', KolResource::class), $pg('Iklan tayangan', AdAnalytics::class), ['label' => 'Reels & TikTok', 'url' => null]],
                'metrics' => [$metric('local_visitors', 'Pengunjung web dari '.$city), $metric('kol_views', 'Tayangan KOL & media', '', 0, 'Belum ada posting KOL'), $metric('gsc_clicks', 'Klik dari Google', '', 0, 'Sambungkan Search Console')],
            ],
            'mofu' => [
                'channels' => [$pg('Ulasan Google', TrustBuilding::class), $res('Postingan Maps', GbpPostResource::class), $res('Review KOL', KolPostResource::class), $pg('Iklan retargeting', AdAnalytics::class)],
                'metrics' => [$metric('reviews_new', 'Ulasan Google baru', '', 0, 'Sambungkan Apify'), $metric('rating', 'Rating Google', '', 1), $metric('followers_new', 'Pengikut baru IG + TikTok', '', 0, 'Tercatat setelah 2 minggu')],
            ],
            'bofu' => [
                'channels' => [$pg('Iklan klik-ke-WA', AdAnalytics::class), $res('Artikel SEO lokal', SeoKeywordResource::class), $pg('Chat AI WhatsApp', WaInbox::class), $res('Asal pelanggan', LeadResource::class)],
                'metrics' => [$metric('chats', 'Chat WhatsApp'), $metric('bookings', 'Booking'), $metric('conversion', 'Chat → booking', '%'), $metric('home', 'Booking Home Care')],
            ],
            'loyal' => [
                'channels' => [$pg('Minta ulasan', GoogleReviews::class), $pg('Follow-up', FollowupPage::class), $res('Booking', BookingResource::class)],
                'metrics' => [$metric('repeat', 'Datang lagi ≤60 hari', '%', 0, 'Butuh data kasir ≥1 bulan')],
            ],
        ];
        foreach ($stages as $s => &$x) {
            $x += Funnel::STAGES[$s];
            $x['content'] = $m['content'][$s] ?? null;
        }
        unset($x);

        return [
            'city' => $city,
            'stages' => $stages,
            'localPct' => $a['local_pct'],
            'visitors' => $a['visitors'],
            'contentPct' => Funnel::pct($m['content']),
            'contentN' => $m['content'],
            'detail' => $m['detail'],
            'adPct' => Funnel::pct($m['ads']),
            'adTotal' => array_sum($m['ads']),
            'adNone' => $m['ads']['none'],
            'unlabeled' => $m['unlabeled'],
            'idealContent' => Funnel::CONTENT_MIX,
            'idealAds' => Funnel::adMix(),
            'custom' => Funnel::customTargets(),
            'period' => Funnel::period(),
            'activities' => Funnel::activities(),
            'alerts' => $alerts = Funnel::alerts(),
            'budget' => $budget = Funnel::budget(),
            'budgetTotal' => $bt = (int) collect($budget)->sum('total'),
            'budgetActual' => (int) collect($budget)->sum('actual'),
            'perBooking' => ($t['bookings'] ?? 0) > 0 ? (int) round($bt / $t['bookings']) : null,
            'perChat' => ($t['chats'] ?? 0) > 0 ? (int) round($bt / $t['chats']) : null,
            'articleUrl' => SeoKeywordResource::getUrl('index'),
            'adUrl' => rescue(fn () => AdAnalytics::getUrl(), null, false),
        ];
    }
}

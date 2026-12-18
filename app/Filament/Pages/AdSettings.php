<?php

namespace App\Filament\Pages;

use App\Models\Setting;
use App\Services\GoogleAdsOffline;
use App\Support\RoleGate;
use App\Support\SetupGuide;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\HtmlString;

/** Sambungan Meta / Google / TikTok dan daftar event yang dikirim, satu tab per platform. */
class AdSettings extends SiteSettings
{
    use RoleGate;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAdjustmentsHorizontal;

    protected static ?string $navigationLabel = 'Setup Iklan';

    protected static string|\UnitEnum|null $navigationGroup = 'Iklan';

    protected static ?string $title = 'Setup Iklan';

    protected static ?int $navigationSort = 5;

    protected static ?string $slug = 'setup-iklan';

    public function getSubheading(): ?string
    {
        return 'Pilih platform, isi ID-nya, lalu Simpan.';
    }

    public static function tabUrl(string $tab): string
    {
        return static::getUrl().'?tab='.$tab.'::data::tab';
    }

    private static function on(string $key): bool
    {
        return filled(Setting::get($key));
    }

    /** Status sambungan untuk badge tab. */
    private static function badge(bool $ok, bool $half = false): array
    {
        return $ok ? ['Tersambung', 'success'] : ($half ? ['Sebagian', 'warning'] : ['Belum diatur', 'gray']);
    }

    /** Tabel event: [tahap, nama event, cara kirim, aktif?, syarat bila belum aktif]. */
    private static function events(array $rows): Text
    {
        $tr = '';
        foreach ($rows as [$stage, $event, $how, $ok, $need]) {
            $st = $ok ? '<span style="color:#15803d;font-weight:600">● Aktif</span>' : '<span style="opacity:.6">○ '.e($need).'</span>';
            $tr .= '<tr><td style="padding:8px 6px;border-top:1px solid rgba(127,127,127,.18)"><b>'.e($stage).'</b></td>'
                .'<td style="padding:8px 6px;border-top:1px solid rgba(127,127,127,.18)"><code style="font-size:.82rem">'.e($event).'</code></td>'
                .'<td style="padding:8px 6px;border-top:1px solid rgba(127,127,127,.18);opacity:.75">'.e($how).'</td>'
                .'<td style="padding:8px 6px;border-top:1px solid rgba(127,127,127,.18);white-space:nowrap">'.$st.'</td></tr>';
        }
        $th = 'style="text-align:left;padding:6px;font-size:.72rem;text-transform:uppercase;letter-spacing:.06em;opacity:.55"';

        return Text::make(new HtmlString('<div style="overflow-x:auto"><table style="width:100%;font-size:.88rem;border-collapse:collapse;min-width:520px">'
            ."<thead><tr><th $th>Tahap</th><th $th>Nama event</th><th $th>Dikirim dari</th><th $th>Status</th></tr></thead><tbody>$tr</tbody></table></div>"));
    }

    private static function where(string $html): Text
    {
        return Text::make(new HtmlString('<span style="font-size:.85rem;opacity:.75">'.$html.'</span>'));
    }

    protected function tabs(): array
    {
        $guide = AdGuide::getUrl();

        $mPixel = self::on('meta_pixel_id');
        $mCapi = $mPixel && self::on('meta_capi_token');
        [$mb, $mc] = self::badge($mCapi, $mPixel);

        $ga4 = self::on('ga4_id');
        $gads = self::on('gads_id') && self::on('gads_label');
        [$gb, $gc] = self::badge($ga4 && $gads, $ga4 || self::on('gads_id'));

        $tPixel = self::on('tiktok_pixel_id');
        $tApi = $tPixel && self::on('tiktok_events_token');
        [$tb, $tc] = self::badge($tApi, $tPixel);

        return [
            Tab::make('Meta Ads')->icon(Heroicon::OutlinedMegaphone)->badge($mb)->badgeColor($mc)->schema([
                Section::make('1. Sambungkan Meta (Facebook & Instagram)')->columns(2)->schema([
                    TextInput::make('meta_pixel_id')->label('Pixel ID')->placeholder('123456789012345')->regex('/^\d{10,20}$/')
                        ->helperText(SetupGuide::help('Sumber data › pilih Pixel › salin angka 15–16 digit.', ['Buka Events Manager' => 'https://business.facebook.com/events_manager2'])),
                    TextInput::make('meta_capi_token')->label('Token Conversions API')->password()->revealable()
                        ->helperText(SetupGuide::help('Pixel › Pengaturan › Buat token akses. Wajib untuk Qualified & Booking.', ['Buka Events Manager' => 'https://business.facebook.com/events_manager2'])),
                ]),
                Section::make('2. Event yang dikirim otomatis')->schema([self::events([
                    ['Kunjungan', 'PageView', 'Browser + server', $mPixel, 'Isi Pixel ID'],
                    ['Kunjungan berkualitas', 'QualityVisit', 'Browser + server', $mPixel, 'Isi Pixel ID'],
                    ['Klik WhatsApp', 'Contact', 'Browser + server', $mPixel, 'Isi Pixel ID'],
                    ['Chat Qualified', 'Lead', 'Server (Asal Pelanggan)', $mCapi, 'Isi token'],
                    ['Booking', 'Purchase + nilai Rp', 'Server (Asal Pelanggan)', $mCapi, 'Isi token'],
                ])]),
                Section::make('3. Uji (opsional)')->collapsed()->schema([
                    TextInput::make('meta_test_event_code')->label('Test event code')->placeholder('TEST12345')->maxLength(20)
                        ->helperText(SetupGuide::help('Uji event › salin kode. Isi hanya saat menguji, lalu kosongkan lagi.', ['Buka Events Manager' => 'https://business.facebook.com/events_manager2'])),
                ]),
            ]),
            Tab::make('Google Ads')->icon(Heroicon::OutlinedMagnifyingGlassCircle)->badge($gb)->badgeColor($gc)->schema([
                Section::make('1. Sambungkan Google')->columns(2)->schema([
                    TextInput::make('ga4_id')->label('Google Analytics 4 – Measurement ID')->placeholder('G-XXXXXXXXXX')->regex('/^G-[A-Z0-9]+$/')
                        ->helperText(SetupGuide::help('Admin › Aliran data › Web › salin ID G-…. Langkah lengkap: menu SEO & Pengunjung › Google Analytics.', ['Buka Google Analytics' => 'https://analytics.google.com/'])),
                    TextInput::make('gads_id')->label('Google Ads – Conversion ID')->placeholder('AW-123456789')->regex('/^AW-\d+$/')
                        ->helperText(SetupGuide::help('Tindakan konversi "Klik WhatsApp" › Penyiapan tag › salin AW-….', ['Buka Konversi Google Ads' => 'https://ads.google.com/aw/conversions'])),
                    TextInput::make('gads_label')->label('Google Ads – Conversion label (klik WA)')->placeholder('AbCdEfGhIjKlMnOp')->maxLength(60)
                        ->helperText('Di halaman yang sama, bagian setelah garis miring: AW-…/label.'),
                    TextInput::make('gtm_id')->label('Google Tag Manager (opsional)')->placeholder('GTM-XXXXXXX')->regex('/^GTM-[A-Z0-9]+$/')
                        ->helperText('Kosongkan jika tidak memakai Tag Manager.'),
                ]),
                Section::make('2. Event yang dikirim otomatis')->schema([self::events([
                    ['Kunjungan', 'page_view', 'Browser (GA4)', $ga4, 'Isi GA4 ID'],
                    ['Kunjungan berkualitas', 'quality_visit', 'Browser (GA4)', $ga4, 'Isi GA4 ID'],
                    ['Klik WhatsApp', 'whatsapp_click + konversi Ads', 'Browser', $gads, 'Isi Conversion ID + label'],
                    ['Chat Qualified', GoogleAdsOffline::qualifiedName(), 'Link impor harian', self::on('gads_id'), 'Pasang link impor'],
                    ['Booking', GoogleAdsOffline::conversionName().' + nilai Rp', 'Link impor harian', self::on('gads_id'), 'Pasang link impor'],
                ])]),
                Section::make('3. Qualified & Booking ke Google Ads')->description('Google mengambil data ini sendiri setiap hari lewat satu link. Nama di bawah harus sama persis dengan nama tindakan konversi di Google Ads.')->columns(2)->schema([
                    TextInput::make('gads_qualified_name')->label('Nama konversi chat Qualified')->placeholder('Chat Qualified Mauku')->maxLength(100),
                    TextInput::make('gads_offline_name')->label('Nama konversi booking')->placeholder('Booking Mauku')->maxLength(100),
                    Text::make(fn () => new HtmlString(view('filament.leads-gads', [
                        'url' => GoogleAdsOffline::feedUrl(), 'name' => GoogleAdsOffline::conversionName(), 'count' => GoogleAdsOffline::rows()->count(),
                        'qname' => GoogleAdsOffline::qualifiedName(), 'qcount' => GoogleAdsOffline::qualifiedRows()->count(),
                    ])->render()))->columnSpanFull(),
                    Actions::make([
                        Action::make('csv')->label('Unduh CSV (manual)')->icon(Heroicon::OutlinedArrowDownTray)->color('gray')->size('sm')
                            ->action(fn () => response()->streamDownload(fn () => print (GoogleAdsOffline::csv()), 'konversi-google-ads-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv'])),
                    ])->columnSpanFull(),
                ]),
            ]),
            Tab::make('TikTok Ads')->icon(Heroicon::OutlinedMusicalNote)->badge($tb)->badgeColor($tc)->schema([
                Section::make('1. Sambungkan TikTok')->columns(2)->schema([
                    TextInput::make('tiktok_pixel_id')->label('Pixel ID')->placeholder('C1ABCDEF2GHIJKLMN3OP')->regex('/^[A-Z0-9]{10,30}$/')
                        ->helperText(SetupGuide::help('Event web › pilih Pixel › salin ID.', ['Buka TikTok Events' => 'https://ads.tiktok.com/i18n/events_manager'])),
                    TextInput::make('tiktok_events_token')->label('Token Events API')->password()->revealable()
                        ->helperText(SetupGuide::help('Pixel › Pengaturan › Buat token akses. Wajib untuk Qualified & Booking.', ['Buka TikTok Events' => 'https://ads.tiktok.com/i18n/events_manager'])),
                ]),
                Section::make('2. Event yang dikirim otomatis')->schema([self::events([
                    ['Kunjungan', 'Pageview', 'Browser', $tPixel, 'Isi Pixel ID'],
                    ['Lihat layanan / lokasi', 'ViewContent, FindLocation', 'Browser', $tPixel, 'Isi Pixel ID'],
                    ['Klik WhatsApp', 'Contact', 'Browser', $tPixel, 'Isi Pixel ID'],
                    ['Chat Qualified', 'Lead', 'Server (Asal Pelanggan)', $tApi, 'Isi token'],
                    ['Booking', 'Purchase + nilai Rp', 'Server (Asal Pelanggan)', $tApi, 'Isi token'],
                ])]),
                Section::make('3. Uji (opsional)')->collapsed()->schema([
                    TextInput::make('tiktok_test_event_code')->label('Test event code')->placeholder('TEST12345')->maxLength(20)
                        ->helperText(SetupGuide::help('Uji event › salin kode. Isi hanya saat menguji, lalu kosongkan lagi.', ['Buka TikTok Events' => 'https://ads.tiktok.com/i18n/events_manager'])),
                ]),
            ]),
            Tab::make('Aturan chat WA')->icon(Heroicon::OutlinedChatBubbleLeftRight)->schema([
                Section::make('Kapan chat dianggap Qualified dan Booking')
                    ->description('Dipakai tombol "Tempel chat WA" di menu Asal Pelanggan. Isi chat tidak disimpan.')->schema([
                        TextInput::make('chat_min_msgs')->label('Qualified jika pelanggan mengirim lebih dari … chat')->numeric()->minValue(1)->maxValue(30)->required()->maxWidth('xs'),
                        Textarea::make('chat_qualify_keywords')->label('Atau jika pelanggan menulis salah satu kata ini (satu per baris)')->rows(6),
                        Textarea::make('chat_booking_lines')->label('Booking jika CS menulis kalimat ini (satu per baris)')->rows(4)
                            ->helperText('%VALUE% = nilai rupiah, mis. "Total : Rp %VALUE%". Spasi, titik dua, dan huruf tebal/miring WA diabaikan. Kalimat tanpa %VALUE% = booking tanpa nilai.'),
                    ]),
            ]),
            Tab::make('Kode lain')->icon(Heroicon::OutlinedCodeBracket)->schema([
                Section::make('Kode tambahan di <head>')->description('Untuk verifikasi domain Meta atau tag resmi lain. Hanya tempel kode dari sumber resmi.')->schema([
                    Textarea::make('custom_head')->hiddenLabel()->rows(5),
                ]),
                self::where('Belum tahu cara membuat akun dan mengambil ID? Buka <a href="'.e($guide).'" style="text-decoration:underline;font-weight:600">Panduan iklan</a>.'),
            ]),
        ];
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('save')
                ->footer([
                    Actions::make([
                        Action::make('save')->label('Simpan')->submit('save')->keyBindings(['mod+s']),
                    ])->sticky(),
                ]),
        ]);
    }
}

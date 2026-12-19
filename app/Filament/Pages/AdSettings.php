<?php

namespace App\Filament\Pages;

use App\Models\Setting;
use App\Services\AdSpendSync;
use App\Services\GoogleAdsOffline;
use App\Support\RoleGate;
use App\Support\SetupGuide;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Carbon;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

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
                        ->helperText('Pixel › Pengaturan › Buat token akses. Wajib untuk Qualified & Booking.'),
                ]),
                Section::make('2. Event yang dikirim otomatis')->schema([self::events([
                    ['Kunjungan', 'PageView', 'Browser + server', $mPixel, 'Isi Pixel ID'],
                    ['Kunjungan berkualitas', 'QualityVisit', 'Browser + server', $mPixel, 'Isi Pixel ID'],
                    ['Klik WhatsApp', 'Contact', 'Browser + server', $mPixel, 'Isi Pixel ID'],
                    ['Chat Qualified', 'Lead', 'Server (Asal Pelanggan)', $mCapi, 'Isi token'],
                    ['Booking', 'Purchase + nilai Rp', 'Server (Asal Pelanggan)', $mCapi, 'Isi token'],
                ])]),
                self::metaSpendSection(),
                Section::make('3. Uji (opsional)')->collapsed()->schema([
                    TextInput::make('meta_test_event_code')->label('Test event code')->placeholder('TEST12345')->maxLength(20)
                        ->helperText('Events Manager › Uji event › salin kode. Isi hanya saat menguji, lalu kosongkan lagi.'),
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
                self::googleSpendSection(),
            ]),
            Tab::make('TikTok Ads')->icon(Heroicon::OutlinedMusicalNote)->badge($tb)->badgeColor($tc)->schema([
                Section::make('1. Sambungkan TikTok')->columns(2)->schema([
                    TextInput::make('tiktok_pixel_id')->label('Pixel ID')->placeholder('C1ABCDEF2GHIJKLMN3OP')->regex('/^[A-Z0-9]{10,30}$/')
                        ->helperText(SetupGuide::help('Event web › pilih Pixel › salin ID.', ['Buka TikTok Events' => 'https://ads.tiktok.com/i18n/events_manager'])),
                    TextInput::make('tiktok_events_token')->label('Token Events API')->password()->revealable()
                        ->helperText('Pixel › Pengaturan › Buat token akses. Wajib untuk Qualified & Booking.'),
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
                        ->helperText('TikTok Events › Uji event › salin kode. Isi hanya saat menguji, lalu kosongkan lagi.'),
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

    private static function ago(?string $iso): string
    {
        return $iso ? Carbon::parse($iso)->diffForHumans() : '';
    }

    /** Meta: tarik biaya iklan (baca saja) untuk laporan & AI. */
    private static function metaSpendSection(): Section
    {
        $ok = AdSpendSync::metaEnabled();
        $err = Setting::get('meta_ads_error');
        $last = Setting::get('meta_ads_last_sync');
        $status = ! $ok ? '✗ Belum disambungkan' : ($err ? '⚠ '.e($err) : ($last ? '✓ Tersambung · data terakhir ditarik '.self::ago($last) : '✓ Tersimpan · klik Tes koneksi'));

        return Section::make('4. Data biaya iklan (untuk laporan & AI)')->collapsible()->collapsed($ok && ! $err)
            ->description(new HtmlString('Sistem menarik biaya, klik, dan chat dari iklan setiap hari (baca saja), lalu menghitung biaya per chat, biaya per booking, dan ROAS. <b>'.$status.'</b>'))
            ->columns(2)->schema([
                SetupGuide::steps([
                    ['Klik tombol ini, buka <b>Pengguna sistem</b> › <b>Tambah</b>: nama <i>mauku-laporan</i>, peran <b>Karyawan</b>.', 'Buka Business Settings Meta' => 'https://business.facebook.com/settings/system-users'],
                    '<b>Tetapkan aset</b> › Akun iklan › pilih akun iklan Mauku › izin <b>Lihat performa</b> saja.',
                    '<b>Buat token</b> › pilih aplikasi (jika belum ada, buat aplikasi jenis <i>Bisnis</i> di developers.facebook.com) › centang <b>ads_read</b> › Buat. Salin token ke kolom di bawah.',
                    'Isi <b>ID akun iklan</b>: angka setelah <code>act=</code> di alamat Ads Manager. Lalu <b>Simpan</b> dan klik <b>Tes koneksi</b>.',
                ])->columnSpanFull(),
                TextInput::make('meta_ad_account')->label('ID akun iklan')->placeholder('mis. 123456789012345')->maxLength(30)
                    ->dehydrateStateUsing(fn ($state) => filled($state) ? preg_replace('/\D/', '', (string) $state) : null),
                TextInput::make('meta_ads_token')->label('Token baca iklan (ads_read)')->password()->revealable()
                    ->dehydrateStateUsing(fn ($state) => filled($state) ? trim((string) $state) : $state)
                    ->helperText('Hanya bisa membaca angka iklan, tidak bisa mengubah iklan atau memakai saldo.'),
                Actions::make([
                    Action::make('metaSpendTest')->label('Tes koneksi & tarik data')->icon(Heroicon::OutlinedSignal)->color('gray')
                        ->visible(fn () => AdSpendSync::metaEnabled())
                        ->action(function () {
                            try {
                                $a = AdSpendSync::metaTest();
                                $n = AdSpendSync::metaSync();
                                $cur = $a['currency'] && $a['currency'] !== 'IDR' ? ' Perhatian: mata uang akun '.$a['currency'].', bukan Rupiah.' : '';
                                Notification::make()->success()->title('Tersambung: '.($a['name'] ?: 'akun iklan Meta'))
                                    ->body(($n ? $n.' baris data kampanye ditarik.' : 'Tersambung. Belum ada biaya iklan di periode ini.').' Selanjutnya diperbarui otomatis.'.$cur)->send();
                            } catch (\Throwable $e) {
                                Setting::putMany(['meta_ads_error' => Str::limit($e->getMessage(), 250)]);
                                Notification::make()->danger()->title('Belum tersambung')->body($e->getMessage())->persistent()->send();
                            }
                        }),
                ])->columnSpanFull(),
            ]);
    }

    /** Google: biaya iklan dikirim Google Ads Script ke sistem (tanpa developer token). */
    private static function googleSpendSection(): Section
    {
        $last = Setting::get('gads_script_last');
        $cur = (string) Setting::get('gads_script_currency');
        $status = $last ? '✓ Data terakhir masuk '.self::ago($last).' ('.(int) Setting::get('gads_script_rows').' baris)'.($cur && $cur !== 'IDR' ? ' · mata uang '.$cur.', bukan Rupiah' : '') : '✗ Belum ada data masuk';
        $script = AdSpendSync::googleScript();

        return Section::make('4. Data biaya iklan (untuk laporan & AI)')->collapsible()->collapsed((bool) $last)
            ->description(new HtmlString('Skrip kecil di Google Ads mengirim biaya, klik, dan konversi per kampanye ke sistem setiap hari. Tanpa pengajuan API. <b>'.e($status).'</b>'))
            ->schema([
                SetupGuide::steps([
                    ['Klik tombol ini (Google Ads › Alat › <b>Skrip</b>) › tombol <b>+</b> › <b>Skrip baru</b>.', 'Buka Skrip Google Ads' => 'https://ads.google.com/aw/bulk/scripts'],
                    'Hapus isi bawaan, tempel skrip di bawah (klik <b>Salin skrip</b>). Beri nama <i>Mauku laporan</i>.',
                    'Klik <b>Otorisasi</b>, lalu <b>Pratinjau</b>. Di log muncul <i>Mauku: 200</i> = berhasil.',
                    'Simpan › <b>Frekuensi: Harian</b>. Selesai, data masuk sendiri setiap hari.',
                ]),
                Text::make(new HtmlString('<div x-data="{ s: '.e(json_encode($script)).' }">'
                    .'<button type="button" class="mk-go" x-on:click="navigator.clipboard.writeText(s); $tooltip(\'Skrip disalin\')">Salin skrip</button>'
                    .'<pre style="margin-top:10px;max-height:220px;overflow:auto;padding:10px 12px;border:1px solid rgba(127,127,127,.3);border-radius:10px;font-size:11.5px;line-height:1.45;white-space:pre-wrap;word-break:break-all">'.e($script).'</pre>'
                    .'<p style="font-size:12px;opacity:.7;margin-top:6px">Skrip berisi link rahasia Mauku. Jangan dibagikan. Hanya angka iklan yang dikirim, tanpa data pelanggan.</p></div>')),
            ]);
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

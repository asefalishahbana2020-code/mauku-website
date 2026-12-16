<?php

namespace App\Filament\Pages;

use App\Models\Setting;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class SiteSettings extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPencilSquare;

    protected static ?string $navigationLabel = 'Isi website';

    protected static string|\UnitEnum|null $navigationGroup = 'Website';

    protected static ?string $title = 'Isi website';

    protected static ?int $navigationSort = 2;

    protected static ?string $slug = 'isi-website';

    public ?array $data = [];

    public function mount(): void
    {
        $values = Setting::all_();
        $values['sections'] = self::normalizeSections($values['sections'] ?? []);
        $this->form->fill($values);
    }

    /** Pastikan semua bagian ada (bagian baru ditambahkan di akhir). */
    public static function normalizeSections(array $sections): array
    {
        $known = array_keys(config('site.sections'));
        $out = [];
        foreach ($sections as $s) {
            if (in_array($s['key'] ?? null, $known, true) && ! isset($out[$s['key']])) {
                $out[$s['key']] = ['key' => $s['key'], 'visible' => (bool) ($s['visible'] ?? true)];
            }
        }
        foreach ($known as $k) {
            $out[$k] ??= ['key' => $k, 'visible' => true];
        }

        return array_values($out);
    }

    private static function image(string $name, string $label, string $dir = 'situs'): FileUpload
    {
        return FileUpload::make($name)->label($label)->image()->disk('public')->directory($dir)->maxSize(40960)->imageEditor()->automaticallyResizeImagesMode('contain')->automaticallyResizeImagesToWidth('1920')->automaticallyResizeImagesToHeight('1920');
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Tabs::make('Pengaturan')->persistTabInQueryString()->tabs($this->tabs()),
            ]);
    }

    /** Tab isi website (teks, foto, kontak, tampilan). */
    protected function tabs(): array
    {
        return [
                    Tab::make('Merek & kontak')->icon(Heroicon::OutlinedBuildingStorefront)->schema([
                        Section::make('Target pelanggan')->description('Dibaca semua fitur AI (postingan Google Maps, halaman SEO, optimasi, laporan) agar tulisannya selalu untuk wanita.')->schema([
                            Textarea::make('target_audience')->label('Siapa pelanggan Mauku')->rows(2)->maxLength(300),
                            Toggle::make('female_therapists')->label('Semua terapis wanita')->helperText('Nyalakan hanya jika benar. Jika aktif, AI boleh menonjolkannya sebagai keunggulan.'),
                        ]),
                        Section::make('Merek')->columns(2)->schema([
                            TextInput::make('brand_name')->label('Nama usaha')->required()->maxLength(40),
                            TextInput::make('tagline')->label('Tagline')->maxLength(40),
                            TextInput::make('city')->label('Kota')->maxLength(40),
                            self::image('logo', 'Logo')->helperText('Disarankan PNG transparan, bentuk persegi.'),
                        ]),
                        Section::make('Tombol WhatsApp')->description('Satu-satunya tombol WA di website, selalu terlihat di bawah layar.')->columns(2)->schema([
                            TextInput::make('wa_number')->label('Nomor WhatsApp')->required()->tel()
                                ->helperText('Format internasional tanpa + dan spasi, mis. 6281234567890'),
                            TextInput::make('slots_today')->label('Slot hari ini tersisa')->maxLength(10),
                            TextInput::make('wa_button_text')->label('Teks tombol')->required()->maxLength(40),
                            TextInput::make('wa_button_subtext')->label('Teks kecil di tombol')->maxLength(60)->helperText('{slot} diganti jumlah slot.'),
                            Textarea::make('wa_message')->label('Pesan otomatis saat tombol diklik')->rows(6)->columnSpanFull()
                                ->helperText('{brand} diganti nama usaha. Baris yang diakhiri ": " akan diisi pelanggan.'),
                        ]),
                        Section::make('Kontak & lokasi')->columns(2)->schema([
                            TextInput::make('phone')->label('Nomor telepon (tampil)')->maxLength(30),
                            TextInput::make('hours')->label('Jam buka store')->maxLength(30),
                            Textarea::make('address')->label('Alamat store')->rows(2)->columnSpanFull(),
                            TextInput::make('parking')->label('Info parkir')->maxLength(60),
                            TextInput::make('maps_url')->label('Link Google Maps')->url()->columnSpanFull()
                                ->helperText('Di Google Maps: Bagikan → Salin link.'),
                            TextInput::make('maps_embed_url')->label('Link sematkan peta (embed)')->url()->columnSpanFull()
                                ->helperText('Di Google Maps: Bagikan → Sematkan peta → salin isi src="…". Kosongkan untuk peta otomatis dari alamat.'),
                            TextInput::make('home_care_area')->label('Area free transport home care')->maxLength(60),
                            TextInput::make('home_care_hours')->label('Jam home care')->maxLength(30),
                            TextInput::make('instagram')->label('Instagram (tanpa @)')->maxLength(40),
                            TextInput::make('tiktok')->label('TikTok (tanpa @)')->maxLength(40),
                        ]),
                    ]),

                    Tab::make('Bagian pembuka')->icon(Heroicon::OutlinedSparkles)->schema([
                        Section::make('Bar paling atas')->columns(1)->schema([
                            Toggle::make('topbar_enabled')->label('Tampilkan bar atas'),
                            TextInput::make('topbar_text')->label('Teks bar atas')->maxLength(90),
                        ]),
                        Section::make('Bagian pembuka (hero)')->columns(2)->schema([
                            TextInput::make('hero_badge')->label('Label kecil')->maxLength(60),
                            TextInput::make('hero_title')->label('Judul besar')->required()->maxLength(80)
                                ->helperText('Bungkus kata dengan *bintang* untuk huruf miring, mis. Me time, *cara Mauku*.'),
                            Textarea::make('hero_text')->label('Teks di bawah judul')->rows(3)->maxLength(260)->columnSpanFull(),
                            self::image('hero_image', 'Foto latar')->helperText('Foto lebar (landscape), min. 1600 px. Juga dipakai sebagai cadangan video.'),
                            TextInput::make('hero_video_url')->label('Video latar (link YouTube)')->url()->maxLength(300)
                                ->placeholder('https://youtu.be/xxxxxxxxxxx')
                                ->helperText('Upload video ke YouTube (boleh Unlisted), lalu tempel link-nya di sini. Diputar tanpa suara & berulang. Kosongkan untuk memakai foto.'),
                            TextInput::make('hero_video_start')->label('Mulai dari detik ke- (di video YouTube)')->numeric()->minValue(0)->placeholder('0')
                                ->helperText('Contoh: 10 = diputar mulai detik ke-10 video YouTube-nya.'),
                            TextInput::make('hero_video_end')->label('Berhenti di detik ke- (di video YouTube)')->numeric()->minValue(1)->placeholder('sampai habis')
                                ->helperText('Contoh: 25 = sampai detik ke-25, lalu kembali ke detik mulai. Kosongkan = sampai video habis.'),
                            Select::make('hero_video_shape')->label('Bentuk video')->native(false)->selectablePlaceholder(false)
                                ->options(['h' => 'Horizontal / landscape (16:9)', 'v' => 'Vertikal / Shorts / Reels (9:16)'])->default('h')
                                ->helperText('Video vertikal di layar desktop diperbesar supaya penuh, jadi bagian atas & bawahnya terpotong. Paling bagus untuk desktop: video horizontal.'),
                        ]),
                    ]),

                    Tab::make('Teks bagian')->icon(Heroicon::OutlinedDocumentText)->schema([
                        Section::make('Pilihan layanan (store & home care)')->columns(2)->collapsible()->schema([
                            TextInput::make('care_eyebrow')->label('Label kecil'),
                            TextInput::make('care_title')->label('Judul'),
                            Textarea::make('care_text')->label('Teks')->rows(2)->columnSpanFull(),
                            Grid::make(1)->schema([
                                Text::make('Kartu store'),
                                self::image('store_image', 'Foto store'),
                                TextInput::make('store_badge')->label('Label'),
                                TextInput::make('store_title')->label('Judul'),
                                Textarea::make('store_text')->label('Teks')->rows(2),
                                Repeater::make('store_points')->label('Poin')->simple(TextInput::make('point')->required())->reorderableWithDragAndDrop()->addActionLabel('Tambah poin')->maxItems(6),
                            ]),
                            Grid::make(1)->schema([
                                Text::make('Kartu home care'),
                                self::image('home_image', 'Foto home care'),
                                TextInput::make('home_badge')->label('Label'),
                                TextInput::make('home_title')->label('Judul'),
                                Textarea::make('home_text')->label('Teks')->rows(2),
                                Repeater::make('home_points')->label('Poin')->simple(TextInput::make('point')->required())->reorderableWithDragAndDrop()->addActionLabel('Tambah poin')->maxItems(6),
                            ]),
                        ]),
                        Section::make('Judul bagian lain')->columns(2)->collapsible()->schema([
                            TextInput::make('services_eyebrow')->label('Layanan: label kecil'),
                            TextInput::make('services_title')->label('Layanan: judul'),
                            TextInput::make('gallery_eyebrow')->label('Galeri: label kecil'),
                            TextInput::make('gallery_title')->label('Galeri: judul'),
                            Textarea::make('gallery_text')->label('Galeri: teks')->rows(2)->columnSpanFull(),
                            TextInput::make('faq_eyebrow')->label('FAQ: label kecil'),
                            TextInput::make('faq_title')->label('FAQ: judul'),
                            Textarea::make('faq_text')->label('FAQ: teks')->rows(2)->columnSpanFull(),
                            self::image('faq_image', 'FAQ: foto (tampil di desktop)')->columnSpanFull(),
                            TextInput::make('location_title')->label('Lokasi: judul'),
                            TextInput::make('reviews_eyebrow')->label('Ulasan: label kecil'),
                            TextInput::make('reviews_title')->label('Ulasan: judul'),
                        ]),
                        Section::make('Ajakan booking')->columns(2)->collapsible()->schema([
                            TextInput::make('booking_eyebrow')->label('Label kecil'),
                            TextInput::make('booking_title')->label('Judul'),
                            Textarea::make('booking_text')->label('Teks')->rows(2)->columnSpanFull(),
                            Repeater::make('booking_points')->label('Kotak info')->schema([
                                TextInput::make('title')->label('Judul')->required(),
                                TextInput::make('text')->label('Keterangan'),
                            ])->columns(2)->maxItems(4)->addActionLabel('Tambah kotak')->columnSpanFull(),
                            Toggle::make('booking_video_on')->label('Tampilkan video latar di bagian ini')->columnSpanFull(),
                            TextInput::make('booking_video_url')->label('Link YouTube khusus bagian ini (opsional)')->url()->maxLength(300)
                                ->helperText('Kosongkan = memakai video header (termasuk detik mulai/berhenti-nya).'),
                            Select::make('booking_video_shape')->label('Bentuk video (jika pakai link khusus)')->native(false)->selectablePlaceholder(false)
                                ->options(['h' => 'Horizontal / landscape (16:9)', 'v' => 'Vertikal / Shorts / Reels (9:16)'])->default('h'),
                        ]),
                        Section::make('Rating Google & footer')->columns(2)->collapsible()->schema([
                            TextInput::make('rating')->label('Rating Google')->placeholder('mis. 4,9')->maxLength(5),
                            TextInput::make('review_count')->label('Jumlah ulasan')->placeholder('mis. 120+')->maxLength(10),
                            TextInput::make('google_reviews_url')->label('Link semua ulasan Google')->url()->columnSpanFull(),
                            TextInput::make('google_review_write_url')->label('Link tulis ulasan Google ("Minta ulasan")')->url()->maxLength(300)->columnSpanFull()
                                ->placeholder('https://g.page/r/xxxxxxxx/review')
                                ->helperText('Dari Google Maps (akun pemilik) › Bisnis Anda › Minta ulasan › salin link. Dipakai untuk maukusalonspa.id/ulasan dan QR.'),
                            Textarea::make('footer_about')->label('Teks footer')->rows(2)->columnSpanFull(),
                        ]),
                    ]),

                    Tab::make('Tampilan')->icon(Heroicon::OutlinedSwatch)->schema([
                        Section::make('Warna')->columns(3)->schema([
                            ColorPicker::make('color_primary')->label('Warna utama')->required(),
                            ColorPicker::make('color_accent')->label('Warna aksen')->required(),
                            ColorPicker::make('color_bg')->label('Warna latar')->required(),
                            ColorPicker::make('color_dark')->label('Warna gelap')->required(),
                            ColorPicker::make('color_wa')->label('Warna tombol WhatsApp')->required(),
                        ]),
                        Section::make('Huruf')->columns(2)->schema([
                            Select::make('font_heading')->label('Huruf judul')->options(array_combine(config('site.fonts.heading'), config('site.fonts.heading')))->required(),
                            Select::make('font_body')->label('Huruf teks')->options(array_combine(config('site.fonts.body'), config('site.fonts.body')))->required(),
                        ]),
                    ]),

                    Tab::make('Susunan halaman')->icon(Heroicon::OutlinedQueueList)->schema([
                        Repeater::make('sections')->hiddenLabel()
                            ->schema([
                                Hidden::make('key'),
                                Toggle::make('visible')->label('Tampilkan'),
                            ])
                            ->itemLabel(fn (array $state): string => config('site.sections')[$state['key'] ?? ''] ?? ($state['key'] ?? ''))
                            ->addable(false)->deletable(false)->reorderableWithDragAndDrop()->collapsible(false)
                            ->helperText('Seret untuk mengubah urutan. Header, footer dan tombol WhatsApp selalu tampil.'),
                    ]),

                    Tab::make('SEO')->icon(Heroicon::OutlinedMagnifyingGlass)->schema([
                        Section::make()->schema([
                            TextInput::make('seo_title')->label('Judul di Google')->maxLength(70)->helperText('Maks ±60 karakter.'),
                            Textarea::make('seo_description')->label('Deskripsi di Google')->rows(3)->maxLength(170)->helperText('Maks ±155 karakter.'),
                            self::image('og_image', 'Gambar saat link dibagikan (WhatsApp/Facebook)')->helperText('Ukuran ideal 1200 × 630 px.'),
                            self::image('favicon', 'Ikon tab browser (favicon)')->helperText('Persegi, min. 512 × 512 px.'),
                        ]),
                    ]),

                            ];
    }

    /** Tab pengaturan teknis: token AI, kode iklan, Search Console. */
    public static function techTabs(): array
    {
        return [
                    Tab::make('Token AI')->icon(Heroicon::OutlinedSparkles)->schema([
                        Section::make('Analis iklan AI (laporan mingguan)')->description('Setiap Senin pagi AI membaca statistik website seminggu terakhir lalu menulis laporan dan saran iklan di menu Laporan AI. Yang dikirim ke AI hanya angka statistik, tanpa IP atau data pribadi.')->columns(2)->schema([
                            Select::make('ai_provider')->label('Penyedia AI')->options(\App\Services\AiAnalyst::PROVIDERS)->placeholder('Pilih'),
                            TextInput::make('ai_model')->label('Model (opsional)')->placeholder('deepseek-chat / gemini-2.5-flash')->maxLength(60)
                                ->helperText('Kosongkan untuk memakai model standar.'),
                            TextInput::make('ai_api_key')->label('API key')->password()->revealable()->columnSpanFull()
                                ->helperText('DeepSeek: platform.deepseek.com › API keys. Gemini: aistudio.google.com › Get API key. Jangan kirim key ke chat siapa pun.'),
                            Toggle::make('ai_weekly')->label('Buat laporan otomatis setiap Senin pagi')->default(true),
                            TextInput::make('ai_gemini_key')->label('Token Gemini untuk "Cari KOL AI" (opsional)')->password()->revealable()->columnSpanFull()
                                ->helperText('Cari KOL butuh Gemini karena bisa mencari di Google. Kosongkan jika penyedia AI di atas sudah Gemini (token yang sama dipakai).'),
                        ]),
                    ]),
                    Tab::make('Kode iklan')->icon(Heroicon::OutlinedChartPie)->schema([
                        Section::make('Google')->description('Setiap klik tombol WhatsApp dikirim sebagai event "whatsapp_click" (GA4/GTM) dan konversi Google Ads.')->columns(2)->schema([
                            TextInput::make('ga4_id')->label('Google Analytics 4 – Measurement ID')->placeholder('G-XXXXXXXXXX')->regex('/^G-[A-Z0-9]+$/'),
                            TextInput::make('gtm_id')->label('Google Tag Manager – Container ID (opsional)')->placeholder('GTM-XXXXXXX')->regex('/^GTM-[A-Z0-9]+$/'),
                            TextInput::make('gads_id')->label('Google Ads – Conversion ID')->placeholder('AW-123456789')->regex('/^AW-\d+$/'),
                            TextInput::make('gads_label')->label('Google Ads – Conversion label (klik WA)')->placeholder('AbCdEfGhIjKlMnOp')->maxLength(60),
                            TextInput::make('gads_offline_name')->label('Google Ads – nama konversi booking (impor)')->placeholder('Booking Mauku')->maxLength(100)
                                ->helperText('Harus sama persis dengan nama tindakan konversi "Impor dari klik" di Google Ads. Link upload otomatis ada di menu Leads WhatsApp.'),
                            TextInput::make('gads_qualified_name')->label('Google Ads – nama konversi chat Qualified (impor)')->placeholder('Chat Qualified Mauku')->maxLength(100)
                                ->helperText('Opsional. Dikirim lewat link yang sama saat lead ditandai "Qualified" di Leads WhatsApp.'),
                        ]),
                        Section::make('Meta (Facebook & Instagram Ads)')->description('Pixel mengirim PageView di setiap kunjungan dan event standar "Contact" saat tombol WhatsApp diklik.')->columns(2)->schema([
                            TextInput::make('meta_pixel_id')->label('Meta Pixel ID')->placeholder('123456789012345')->regex('/^\d{10,20}$/'),
                            TextInput::make('meta_test_event_code')->label('Test event code (opsional)')->placeholder('TEST12345')->maxLength(20)
                                ->helperText('Isi hanya saat menguji di Events Manager, lalu kosongkan lagi.'),
                            TextInput::make('meta_capi_token')->label('Conversions API – access token (opsional)')->password()->revealable()->columnSpanFull()
                                ->helperText('Jika diisi, server ikut mengirim ke Meta: kunjungan halaman (PageView), klik WA (Contact), kunjungan berkualitas (QualityVisit), chat Qualified (Lead), dan booking (Purchase + nilai rupiah) dari menu Leads WhatsApp. Lebih akurat, tidak terblokir ad-blocker.'),
                        ]),
                        Section::make('TikTok Ads')->description('TikTok Pixel mengirim kunjungan, Contact saat tombol WhatsApp diklik, serta ViewContent dan FindLocation. Chat Qualified dikirim sebagai Lead, booking sebagai Purchase + nilai rupiah.')->columns(2)->schema([
                            TextInput::make('tiktok_pixel_id')->label('TikTok Pixel ID')->placeholder('C1ABCDEF2GHIJKLMN3OP')->regex('/^[A-Z0-9]{10,30}$/'),
                            TextInput::make('tiktok_test_event_code')->label('Test event code (opsional)')->placeholder('TEST12345')->maxLength(20)
                                ->helperText('Isi hanya saat menguji di TikTok Events Manager, lalu kosongkan lagi.'),
                            TextInput::make('tiktok_events_token')->label('Events API – access token (opsional)')->password()->revealable()->columnSpanFull()
                                ->helperText('Jika diisi, klik WA dan booking juga dikirim dari server ke TikTok (lebih akurat).'),
                        ]),
                        Section::make('Kode tambahan')->collapsed()->schema([
                            Textarea::make('custom_head')->label('Kode tambahan di <head>')->rows(5)
                                ->helperText('Untuk tag lain (mis. TikTok Pixel). Hanya tempel kode dari sumber resmi.'),
                        ]),
                    ]),
                    Tab::make('Google Search Console')->icon(Heroicon::OutlinedMagnifyingGlass)->schema([
                        Section::make()->schema([
                            TextInput::make('gsc_verification')->label('Kode verifikasi Google (Search Console)')->maxLength(300)
                                ->placeholder('<meta name="google-site-verification" content="..." />')
                                ->helperText('Tempel tag HTML dari Google Search Console (boleh seluruh tag atau kodenya saja). Lihat menu Website → Halaman & SEO untuk langkahnya.')
                                ->dehydrateStateUsing(fn ($state) => filled($state) ? (preg_match('/content=["\']([^"\']+)["\']/', $state, $m) ? $m[1] : preg_replace('/[^A-Za-z0-9_\-]/', '', $state)) : null),
                        ]),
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
                        Action::make('save')->label('Simpan perubahan')->submit('save')->keyBindings(['mod+s']),
                        Action::make('view')->label('Lihat website')->color('gray')->url('/', shouldOpenInNewTab: true),
                    ])->sticky(),
                ]),
        ]);
    }

    public function save(): void
    {
        $data = $this->form->getState();
        if (array_key_exists('sections', $data)) {
            $data['sections'] = self::normalizeSections($data['sections']);
        }
        Setting::putMany($data);

        Notification::make()->success()->title('Perubahan disimpan')->body('Website sudah diperbarui.')->send();
    }
}

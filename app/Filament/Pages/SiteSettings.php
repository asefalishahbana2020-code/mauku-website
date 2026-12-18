<?php

namespace App\Filament\Pages;

use App\Models\Setting;
use App\Services\AiAnalyst;
use App\Services\GscApi;
use App\Support\RoleGate;
use App\Support\SetupGuide;
use App\Support\WebTheme;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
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
use Illuminate\Support\HtmlString;

class SiteSettings extends Page
{
    use RoleGate;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPencilSquare;

    protected static ?string $navigationLabel = 'Isi website';

    protected static string|\UnitEnum|null $navigationGroup = 'Isi Website';

    protected static ?string $title = 'Isi website';

    protected static ?int $navigationSort = 2;

    protected static ?string $slug = 'isi-website';

    public ?array $data = [];

    public function mount(): void
    {
        // rahasia (mis. PIN Owner teracak) tidak pernah dikirim ke browser
        $values = array_filter(Setting::all_(), fn ($k) => ! str_ends_with((string) $k, '_secret'), ARRAY_FILTER_USE_KEY);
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
                ...($this->plain() ?? [Tabs::make('Pengaturan')->persistTabInQueryString()->tabs($this->tabs())]),
            ]);
    }

    /** Halaman satu bagian (tanpa tab) mengembalikan komponennya di sini. */
    protected function plain(): ?array
    {
        return null;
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
                        ->helperText(SetupGuide::help('Cari Mauku di Google Maps › Bagikan › Salin link.', ['Buka Google Maps' => 'https://www.google.com/maps/search/Mauku+Salon+%26+Spa+Bekasi'])),
                    TextInput::make('maps_embed_url')->label('Link sematkan peta (embed)')->url()->columnSpanFull()
                        ->helperText(SetupGuide::help('Kosongkan untuk peta otomatis dari alamat. Atau: Google Maps › Bagikan › Sematkan peta › salin isi src="…".', ['Buka Google Maps' => 'https://www.google.com/maps/search/Mauku+Salon+%26+Spa+Bekasi'])),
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
                        ->helperText(SetupGuide::help('Login akun pemilik › profil Mauku › <b>Minta ulasan</b> › salin link. Dipakai untuk maukusalonspa.id/ulasan dan QR.', ['Buka profil bisnis' => 'https://business.google.com/locations'])),
                    Textarea::make('footer_about')->label('Teks footer')->rows(2)->columnSpanFull(),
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
    /** Tema website, warna & huruf (halaman Pengaturan › Sistem › Tema website). */
    public static function appearanceSchema(): array
    {
        return [
            Section::make('Tema website')->description('Hanya mengganti tampilan. Isi, urutan bagian dan tombol WhatsApp tetap sama di semua tema.')->schema([
                Radio::make('site_theme')->label('Pilih tema')->required()
                    ->options(collect(WebTheme::THEMES)->map(fn ($t) => $t[0])->all())
                    ->descriptions(collect(WebTheme::THEMES)->map(fn ($t, $k) => new HtmlString(WebTheme::preview($k).e($t[1]).' <a href="'.url('/').'?tema='.$k.'" target="_blank" rel="noopener" style="text-decoration:underline;font-weight:600">Lihat contoh</a>'))->all()),
                Text::make(new HtmlString(WebTheme::previewFonts().'<span style="font-size:.85rem;opacity:.8">"Lihat contoh" membuka website dengan tema itu hanya untuk Anda yang sedang login. Pengunjung baru melihatnya setelah tema dipilih lalu disimpan. Warna & huruf di bawah hanya berlaku untuk tema Level 1 Premium.</span>')),
            ]),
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
        ];
    }

    public static function tokenAiSchema(): array
    {
        return [
            Section::make('Kunci AI')->description('Dipakai untuk laporan iklan mingguan, tulis postingan & halaman SEO, dan cari KOL. Yang dikirim ke AI hanya angka statistik dan data layanan, tanpa IP atau data pribadi pelanggan.')->columns(2)->schema([
                Select::make('ai_provider')->label('Penyedia AI')->options(AiAnalyst::PROVIDERS)->placeholder('Pilih'),
                TextInput::make('ai_model')->label('Model (opsional)')->placeholder('deepseek-chat / gemini-3.5-flash-lite')->maxLength(60)
                    ->helperText('Kosongkan untuk memakai model standar.'),
                TextInput::make('ai_api_key')->label('API key')->password()->revealable()->columnSpanFull()->dehydrateStateUsing(fn ($state) => filled($state) ? trim((string) $state) : $state)
                    ->helperText(SetupGuide::help('Gemini: Create API key › Copy key. DeepSeek: Create new API key. Tempel di sini; jangan kirim key ke chat siapa pun.', ['Ambil key Gemini' => 'https://aistudio.google.com/app/apikey', 'Ambil key DeepSeek' => 'https://platform.deepseek.com/api_keys'])),
                Toggle::make('ai_weekly')->label('Buat laporan otomatis setiap Senin pagi')->default(true),
                TextInput::make('ai_gemini_key')->label('Token Gemini untuk "Cari KOL AI" (opsional)')->password()->revealable()->columnSpanFull()->dehydrateStateUsing(fn ($state) => filled($state) ? trim((string) $state) : $state)
                    ->helperText(SetupGuide::help('Cari KOL butuh Gemini karena bisa mencari di Google. Kosongkan jika penyedia AI di atas sudah Gemini.', ['Ambil key Gemini' => 'https://aistudio.google.com/app/apikey'])),
            ]),
        ];
    }

    public static function gscSchema(): array
    {
        $prop = GscApi::property();
        $email = GscApi::email();

        return [
            Section::make('1. Verifikasi website (sekali)')->description(fn () => filled(Setting::get('gsc_verification')) ? '✓ Kode sudah diisi.' : '✗ Belum diisi.')->schema([
                SetupGuide::steps([
                    ['Buka Search Console, pilih jenis <b>Awalan URL</b>, isi <b>'.e(rtrim(url('/'), '/')).'</b> › Lanjutkan.', 'Buka Search Console' => 'https://search.google.com/search-console/welcome'],
                    'Pilih cara <b>Tag HTML</b> › Salin, tempel di kolom bawah › <b>Simpan perubahan</b>.',
                    'Kembali ke Search Console › klik <b>Verifikasi</b>.',
                ]),
                TextInput::make('gsc_verification')->label('Kode verifikasi Google (Search Console)')->maxLength(300)
                    ->placeholder('<meta name="google-site-verification" content="..." />')
                    ->helperText('Boleh tempel seluruh tag atau kodenya saja.')
                    ->dehydrateStateUsing(fn ($state) => filled($state) ? (preg_match('/content=["\']([^"\']+)["\']/', $state, $m) ? $m[1] : preg_replace('/[^A-Za-z0-9_\-]/', '', $state)) : null),
            ]),
            Section::make('2. Tarik ranking otomatis (wajib, sekali setup)')->description(fn () => (GscApi::enabled() ? '✓ Kunci tersimpan ('.GscApi::email().'). Klik "Tes koneksi" untuk memastikan. ' : '✗ Belum tersambung. ').'Posisi kata kunci & status index ditarik otomatis setiap hari ke menu Target kata kunci. Hanya-baca.')->schema([
                SetupGuide::steps([
                    ['Buat project baru (nama bebas, mis. <i>mauku-seo</i>) › Buat.', 'Buat project' => 'https://console.cloud.google.com/projectcreate'],
                    ['Aktifkan <b>Google Search Console API</b> › klik <b>Aktifkan</b>.', 'Aktifkan API' => 'https://console.cloud.google.com/apis/library/searchconsole.googleapis.com'],
                    ['Buat akun layanan: nama <i>mauku-seo</i> › <b>Buat dan lanjutkan</b> › lewati peran › <b>Selesai</b>.', 'Buat akun layanan' => 'https://console.cloud.google.com/iam-admin/serviceaccounts/create'],
                    ['Klik email akun layanan itu › tab <b>Kunci</b> › <b>Tambahkan kunci</b> › Buat kunci baru › <b>JSON</b>. File terunduh.', 'Buka daftar akun layanan' => 'https://console.cloud.google.com/iam-admin/serviceaccounts'],
                    'Buka file itu (Notepad), salin <b>semua</b> isinya, tempel di kolom bawah › <b>Simpan perubahan</b>. Jangan kirim isi file ke chat siapa pun.',
                    ['Di Search Console › <b>Tambahkan pengguna</b> › email: '.($email ? '<b>'.e($email).'</b>' : 'email akun layanan (muncul di sini setelah langkah 5)').' › izin <b>Terbatas</b> › Tambahkan.', 'Buka Pengguna & izin' => 'https://search.google.com/search-console/users?resource_id='.rawurlencode($prop)],
                    'Klik <b>Tes koneksi</b> di bawah. Selesai, selanjutnya berjalan sendiri setiap hari.',
                ]),
                TextInput::make('gsc_service_json')->label('Kunci akun layanan (isi file JSON)')->password()->revealable()
                    ->dehydrateStateUsing(fn ($state) => filled($state) ? trim(preg_replace('/\s*\n\s*/', ' ', (string) $state)) : $state)
                    ->rule(fn () => function ($attr, $value, $fail) {
                        $j = json_decode(trim((string) $value), true);
                        if (filled($value) && (! is_array($j) || empty($j['client_email']) || empty($j['private_key']))) {
                            $fail('Tempel SELURUH isi file JSON akun layanan (berisi client_email dan private_key).');
                        }
                    }),
                TextInput::make('gsc_property')->label('Properti Search Console (opsional)')->placeholder('kosongkan = '.rtrim(url('/'), '/').'/  ·  atau sc-domain:maukusalonspa.id')->maxLength(120)
                    ->helperText('Isi "sc-domain:maukusalonspa.id" hanya jika properti Bapak jenis Domain.'),
                Actions::make([
                    Action::make('gscTest')->label('Tes koneksi')->icon(Heroicon::OutlinedSignal)->color('gray')
                        ->visible(fn () => GscApi::enabled())
                        ->action(function () {
                            try {
                                $n = GscApi::test();
                                Notification::make()->success()->title('Tersambung ke Search Console')
                                    ->body($n ? $n.' baris data kata kunci ditemukan. Ranking diperbarui otomatis setiap hari.' : 'Tersambung. Data kata kunci belum ada (website baru / belum ada tayangan). Nanti terisi sendiri.')->send();
                            } catch (\Throwable $e) {
                                Notification::make()->danger()->title('Belum bisa tersambung')->body($e->getMessage())->persistent()->send();
                            }
                        }),
                ]),
            ]),
        ];
    }

    public static function techTabs(): array
    {
        return [
            Tab::make('Token AI')->icon(Heroicon::OutlinedSparkles)->schema(self::tokenAiSchema()),
            Tab::make('Google Search Console')->icon(Heroicon::OutlinedMagnifyingGlass)->schema(self::gscSchema()),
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
                        Action::make('view')->label('Lihat website')->color('gray')->url('/', shouldOpenInNewTab: true)->visible(fn () => $this->isWebsitePage()),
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

        Notification::make()->success()->title('Perubahan disimpan')->body($this->isWebsitePage() ? 'Website sudah diperbarui.' : 'Pengaturan sudah diperbarui.')->send();
    }

    /** Halaman pengaturan website (tombol "Lihat website" tampil). Halaman ERP mengembalikan false. */
    protected function isWebsitePage(): bool
    {
        return true;
    }
}

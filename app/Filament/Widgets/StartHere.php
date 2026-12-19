<?php

namespace App\Filament\Widgets;

use App\Filament\Pages\AdAnalytics;
use App\Filament\Pages\AdSettings;
use App\Filament\Pages\AiReports;
use App\Filament\Pages\GoogleReviews;
use App\Filament\Pages\GscSettings;
use App\Filament\Pages\SiteSettings;
use App\Filament\Pages\TechSettings;
use App\Filament\Pages\WebPages;
use App\Filament\Resources\GalleryImages\GalleryImageResource;
use App\Filament\Resources\GbpPosts\GbpPostResource;
use App\Filament\Resources\KolPosts\KolPostResource;
use App\Filament\Resources\Kols\KolResource;
use App\Filament\Resources\Kols\MediaResource;
use App\Filament\Resources\Leads\LeadResource;
use App\Filament\Resources\Services\ServiceResource;
use App\Models\GalleryImage;
use App\Models\Service;
use App\Models\Setting;
use App\Services\Apify;
use App\Services\GscApi;
use App\Support\Access;
use App\Support\Site;
use Filament\Widgets\Widget;

/** Panel "Mulai di sini": langkah persiapan + jalan pintas + kamus istilah, untuk admin baru. */
class StartHere extends Widget
{
    public static function canView(): bool
    {
        return Access::full();
    }

    protected static ?int $sort = 0;

    protected int|string|array $columnSpan = 'full';

    protected string $view = 'filament.widgets.start-here';

    /** Placeholder bawaan config yang berarti "belum diisi". */
    private static function isSet(string $key): bool
    {
        $v = Setting::get($key);
        $def = config('site.defaults.'.$key);

        return filled($v) && $v !== $def && ! str_contains((string) json_encode($v), 'xxxx');
    }

    /** Nama akun medsos sudah diisi (bukan contoh bawaan). */
    private static function social(string $key): bool
    {
        return (new Site(Setting::all_()))->handle($key) !== '';
    }

    private static function settings(string $tab): string
    {
        return SiteSettings::getUrl(['tab' => $tab.'::data::tab']);
    }

    public static function steps(): array
    {
        return [
            ['done' => self::isSet('wa_number'), 'icon' => 'heroicon-o-chat-bubble-left-right', 'title' => 'Isi nomor WhatsApp',
                'why' => 'Semua tombol "Booking" di website membuka chat ke nomor ini.',
                'url' => self::settings('merek-kontak'), 'btn' => 'Isi nomor'],
            ['done' => self::isSet('address') && filled(Setting::get('maps_url')), 'icon' => 'heroicon-o-map-pin', 'title' => 'Alamat & link Google Maps',
                'why' => 'Supaya pelanggan bisa menemukan store dan Google percaya bisnis ini lokal.',
                'url' => self::settings('merek-kontak'), 'btn' => 'Isi alamat'],
            ['done' => Service::query()->exists(), 'icon' => 'heroicon-o-sparkles', 'title' => 'Tambah layanan',
                'why' => 'Daftar layanan yang tampil di website (tanpa harga).',
                'url' => ServiceResource::getUrl('index'), 'btn' => 'Buka layanan'],
            ['done' => GalleryImage::query()->exists(), 'icon' => 'heroicon-o-photo', 'title' => 'Upload foto galeri',
                'why' => 'Foto suasana store membuat calon pelanggan lebih yakin.',
                'url' => GalleryImageResource::getUrl('index'), 'btn' => 'Upload foto'],
            ['done' => filled(Setting::get('google_review_write_url')), 'icon' => 'heroicon-o-star', 'title' => 'Isi link ulasan Google',
                'why' => 'Untuk QR di kasir & pesan WA minta ulasan. Ulasan = faktor terbesar naik di Google Maps.',
                'url' => GoogleReviews::getUrl(), 'btn' => 'Isi link'],
            ['done' => filled(Setting::get('gsc_verification')), 'icon' => 'heroicon-o-magnifying-glass', 'title' => 'Hubungkan Google Search Console',
                'why' => 'Agar website cepat muncul di pencarian Google. Langkahnya ada di menu Halaman & SEO.',
                'url' => GscSettings::getUrl(), 'btn' => 'Isi kode'],
            ['done' => GscApi::enabled(), 'icon' => 'heroicon-o-arrow-trending-up', 'title' => 'Ranking otomatis (Search Console)',
                'why' => 'Wajib: posisi kata kunci & status index ditarik otomatis tiap hari ke menu Target kata kunci, tanpa cek manual.',
                'url' => GscSettings::getUrl(), 'btn' => 'Sambungkan'],
            ['done' => filled(Setting::get('ai_api_key')) || filled(Setting::get('ai_gemini_key')), 'icon' => 'heroicon-o-cpu-chip', 'title' => 'Aktifkan asisten AI',
                'why' => 'Untuk laporan mingguan, cari KOL dan menulis halaman SEO otomatis.',
                'url' => TechSettings::getUrl(), 'btn' => 'Isi API key'],
            ['done' => Apify::enabled() && blank(Setting::get('apify_error')), 'icon' => 'heroicon-o-user-group', 'title' => 'Data asli KOL (Apify)',
                'why' => 'Wajib: followers, engagement & views KOL diisi angka asli otomatis, akun pesaing & followers palsu tersaring, angka posting KOL terisi sendiri. Di halaman KOL klik tombol "Data asli (Apify)".',
                'url' => KolResource::getUrl('index'), 'btn' => 'Sambungkan'],
            ['done' => self::social('instagram') && self::social('tiktok'), 'icon' => 'heroicon-o-device-phone-mobile', 'title' => 'Akun Instagram & TikTok Mauku',
                'why' => 'Wajib: tombol medsos di website, dan followers Mauku ditarik otomatis tiap minggu ke Trust Building (target vs aktual). Cukup nama akun, tanpa login.',
                'url' => self::settings('merek-kontak'), 'btn' => 'Isi akun'],
            ['done' => filled(Setting::get('ga4_id')) || filled(Setting::get('meta_pixel_id')) || filled(Setting::get('tiktok_pixel_id')), 'icon' => 'heroicon-o-megaphone', 'title' => 'Kode iklan (jika beriklan)',
                'why' => 'Agar Google/Meta/TikTok tahu iklan mana yang menghasilkan chat.',
                'url' => AdSettings::getUrl(), 'btn' => 'Pasang kode', 'optional' => true],
        ];
    }

    public static function tasks(): array
    {
        return [
            ['icon' => 'heroicon-o-chart-bar', 'title' => 'Berapa chat masuk?', 'text' => 'Lihat pengunjung & klik WhatsApp, dari mana asalnya.', 'url' => AdAnalytics::getUrl()],
            ['icon' => 'heroicon-o-check-badge', 'title' => 'Catat booking', 'text' => 'Tandai chat yang jadi booking agar laporan akurat.', 'url' => LeadResource::getUrl('index')],
            ['icon' => 'heroicon-o-pencil-square', 'title' => 'Ubah teks & foto website', 'text' => 'Judul, foto pembuka, kontak, jam buka.', 'url' => SiteSettings::getUrl()],
            ['icon' => 'heroicon-o-magnifying-glass', 'title' => 'Naikkan ranking Google', 'text' => 'Cek nilai SEO, buat halaman untuk area baru dengan AI.', 'url' => WebPages::getUrl()],
            ['icon' => 'heroicon-o-user-group', 'title' => 'Kerja sama KOL lokal', 'text' => 'Cari influencer lokal, beri link & kode voucher.', 'url' => KolResource::getUrl('index')],
            ['icon' => 'heroicon-o-newspaper', 'title' => 'Promosi di media lokal', 'text' => 'Akun info kota, media berita, grup komunitas.', 'url' => MediaResource::getUrl('index')],
            ['icon' => 'heroicon-o-star', 'title' => 'Tambah ulasan Google', 'text' => 'QR kasir, kartu home care, pesan WA minta ulasan.', 'url' => GoogleReviews::getUrl()],
            ['icon' => 'heroicon-o-map-pin', 'title' => 'Posting di Google Maps', 'text' => 'AI menulis postingan mingguan, Bapak tinggal salin.', 'url' => GbpPostResource::getUrl('index')],
            ['icon' => 'heroicon-o-video-camera', 'title' => 'Catat hasil posting KOL', 'text' => 'Views & like terisi otomatis (Apify), tekan +1 Chat / +1 Booking.', 'url' => KolPostResource::getUrl('index')],
            ['icon' => 'heroicon-o-sparkles', 'title' => 'Baca saran AI', 'text' => 'Ringkasan mingguan: apa yang jalan, apa yang perlu diubah.', 'url' => AiReports::getUrl()],
        ];
    }

    public const GLOSSARY = [
        'Leads' => 'Calon pelanggan yang sudah klik tombol WhatsApp.',
        'Konversi' => 'Pengunjung yang melakukan tindakan penting: chat WA atau booking.',
        'KOL' => 'Influencer / akun lokal yang diajak promosi.',
        'Kenalan (TOFU)' => 'Konten KOL untuk dikenal banyak orang. Ukurannya views.',
        'Ajakan booking (BOFU)' => 'Konten KOL yang mengajak booking pakai kode voucher. Ukurannya booking.',
        'SEO' => 'Usaha agar website muncul di atas hasil pencarian Google tanpa bayar.',
        'Kata kunci' => 'Kata yang diketik orang di Google, mis. "pijat panggilan Bekasi".',
        'Nilai SEO' => 'Skor 0–100 seberapa siap halaman bersaing di Google. Target ≥ 75 (hijau).',
        'Index' => 'Halaman sudah tersimpan di Google sehingga bisa muncul di pencarian.',
        'Sitemap' => 'Daftar alamat halaman website untuk Google. Dibuat otomatis.',
        'UTM' => 'Label di ujung link untuk tahu kunjungan datang dari mana (IG, iklan, KOL).',
        'CTR' => 'Persentase orang yang klik setelah melihat iklan / hasil Google.',
        'CPM / CPC' => 'Biaya iklan per 1.000 tayangan / per klik.',
        'ROAS' => 'Pendapatan dibagi biaya iklan. 3x artinya Rp1 iklan menghasilkan Rp3.',
        'Pixel' => 'Kode kecil dari Google/Meta/TikTok agar iklan belajar mencari pelanggan yang tepat.',
        'Google Business / Google Maps' => 'Profil Mauku di Google Maps. Postingan & ulasan di sana membantu muncul di pencarian sekitar.',
        'Draft' => 'Halaman belum tampil untuk umum, hanya admin yang bisa lihat.',
    ];

    protected function getViewData(): array
    {
        $steps = self::steps();
        $required = array_filter($steps, fn ($s) => empty($s['optional']));

        return [
            'steps' => $steps,
            'done' => count(array_filter($required, fn ($s) => $s['done'])),
            'total' => count($required),
            'tasks' => self::tasks(),
            'glossary' => self::GLOSSARY,
            'name' => explode(' ', (string) auth()->user()?->name)[0] ?: 'Bapak',
        ];
    }
}

<?php

namespace App\Support;

use App\Models\Setting;
use App\Services\AdSpendSync;
use App\Services\AiAnalyst;
use App\Services\Apify;
use App\Services\Backup;
use App\Services\CsWa\Sendwia;
use App\Services\GbpApi;
use App\Services\GscApi;

/**
 * Isi menu Tutorial: 6 halaman per peran (Owner: "Cs dan kasir jadi 1 ya").
 * Tiap langkah: [judul, penjelasan singkat, path menu (tombol "Buka menu"), gambar di public/img/tutorial].
 * Gambar dibuat dari server uji (data simulasi), bukan data pelanggan asli.
 */
class Tutorial
{
    public const PAGES = [
        'mulai' => [
            'title' => 'Mulai di sini',
            'for' => 'Semua',
            'roles' => ['owner', 'admin', 'kasir', 'terapis', 'karyawan'],
            'intro' => 'Baca halaman ini dulu, lalu buka halaman sesuai pekerjaan Anda.',
            'steps' => [
                ['Masuk ke aplikasi', 'Buka maukusalonspa.id/admin di HP atau laptop. Isi email atau no. HP dan kata sandi dari Owner. Jangan beri tahu kata sandi ke orang lain.', null, null],
                ['Kenali menu', 'Di HP, tekan tombol ☰ di kiri atas untuk membuka menu. Menu yang tampil hanya menu sesuai pekerjaan Anda. Tombol bawah (Dasbor, Booking, Kasir, Chat) untuk menu yang paling sering dipakai.', '/admin', 'mulai-menu'],
                ['Absen setiap hari', 'Buka Absen saya, tekan Absen masuk saat datang dan Absen pulang saat pulang. Absen hanya bisa di salon, jadi izinkan HP membaca lokasi.', '/admin/erp/absen-saya', 'absen'],
                ['Halaman sesuai pekerjaan', 'Kasir & CS: halaman "Kasir & CS". Terapis & karyawan salon: "Terapis & karyawan". Admin: "Admin". Tim marketing: "Marketing". Owner: semua halaman.', null, null],
                ['Butuh bantuan?', 'Tanya admin atau Owner. Agen AI di Grup Tim AI hanya memantau dan melapor; pekerjaan harian tetap dikerjakan tim.', null, null],
            ],
        ],
        'kasir' => [
            'title' => 'Kasir & CS',
            'for' => 'Kasir & CS',
            'roles' => ['owner', 'admin', 'kasir'],
            'intro' => 'Pekerjaan harian di meja depan: buka kasir, terima pelanggan, catat nota, balas chat, dan tutup kasir.',
            'steps' => [
                ['Buka kasir setiap pagi', 'Buka menu Kasir, tekan Buka kasir, isi Modal awal di laci (uang tunai di laci), lalu simpan. Selama kasir belum dibuka, nota tidak bisa dibuat.', '/admin/erp/kasir', 'kasir'],
                ['Catat booking dari chat atau telepon', 'Buka Jadwal terapis, tekan Tambah booking, pilih pelanggan, layanan, terapis, jam, dan tempat (Outlet atau Home Care). Tekan Kirim konfirmasi agar pelanggan dapat pesan WhatsApp.', '/admin/erp/jadwal', 'jadwal'],
                ['Pelanggan datang', 'Di Jadwal terapis, tekan booking pelanggan lalu Pelanggan datang. Pelanggan tanpa booking: tekan Tambah booking atau langsung buat nota di Kasir.', '/admin/erp/booking', 'booking'],
                ['Buat nota & terima bayar', 'Di Kasir pilih Dari booking hari ini atau Pelanggan terdaftar. Bila pelanggan menambah layanan, tambahkan di keranjang. Isi kode voucher bila ada (pelanggan baru yang membawa Kode Ajak Teman temannya juga diisi di sini), pilih Metode bayar, isi Jumlah diterima, lalu simpan. Tekan Kirim struk via WhatsApp.', '/admin/erp/kasir', null],
                ['Balas chat WhatsApp', 'Buka Chat WhatsApp. Chat yang bertanda Perlu CS harus dibalas manusia. Chat lain dijawab CS AI. Setelah selesai, tandai Selesai ditangani.', '/admin/inbox-whatsapp', 'chat'],
                ['Follow-up pelanggan', 'Buka Follow-up pelanggan. Hubungi pelanggan di daftar, lalu tekan Catat hasil. Bila pelanggan tidak mau dihubungi, tekan Jangan dihubungi.', '/admin/erp/follow-up', 'followup'],
                ['Uang keluar dari laci', 'Bila ada uang keluar dari laci (misal ongkos ojek), tekan Uang keluar laci di Kasir dan isi keterangannya. Jangan ambil uang laci tanpa dicatat.', '/admin/erp/kasir', null],
                ['Tutup kasir', 'Sebelum pulang: hitung uang tunai di laci, tekan Tutup kasir, isi Uang tunai yang dihitung di laci. Selisih akan tercatat otomatis. Lalu tekan Kirim laporan harian ke WA Owner.', '/admin/erp/nota', 'nota'],
            ],
        ],
        'terapis' => [
            'title' => 'Terapis & karyawan',
            'for' => 'Terapis & karyawan salon',
            'roles' => ['owner', 'admin', 'terapis', 'karyawan'],
            'intro' => 'Cukup dari HP sendiri: absen, lihat booking hari ini, komisi, dan slip gaji.',
            'steps' => [
                ['Absen masuk', 'Buka Absen saya, tekan Absen masuk saat tiba di salon. Bila terlambat, menit telat tercatat otomatis.', '/admin/erp/absen-saya', 'absen'],
                ['Booking saya hari ini', 'Di halaman Absen saya ada daftar Booking saya hari ini: jam, pelanggan, layanan, dan tempat (Outlet atau Home Care). Siapkan bahan sebelum jamnya.', '/admin/erp/absen-saya', null],
                ['Home Care', 'Untuk Home Care, cek alamat di booking dan berangkat tepat waktu. Ongkos ojek dipesan dan dicatat oleh kasir.', null, null],
                ['Komisi & slip gaji', 'Komisi saya bertambah otomatis dari nota layanan yang Anda kerjakan. Slip gaji saya muncul setelah gaji dibayar.', '/admin/erp/absen-saya', null],
                ['Absen pulang', 'Tekan Absen pulang sebelum meninggalkan salon. Lupa absen pulang akan tercatat sebagai pelanggaran SOP.', '/admin/erp/absen-saya', null],
            ],
        ],
        'admin' => [
            'title' => 'Admin',
            'for' => 'Admin',
            'roles' => ['owner', 'admin'],
            'intro' => 'Menjaga data dasar, jadwal, stok, keuangan, dan gaji tetap benar.',
            'steps' => [
                ['Layanan & harga', 'Buka Layanan & harga untuk menambah atau mengubah layanan, harga Outlet, dan harga Home Care. Harga tidak tampil di website.', '/admin/erp/layanan', 'layanan'],
                ['Karyawan & terapis', 'Tambah karyawan baru lengkap dengan NIK, tanggal masuk, dan gaji. Akun login karyawan dibuat Owner di menu Akun login & peran.', '/admin/erp/karyawan', 'karyawan'],
                ['Jadwal kerja bulanan', 'Buka Buat jadwal kerja. Isi tiap kolom: masuk (hijau), off atau cuti (merah). Tekan Atur shift untuk jam shift.', '/admin/erp/jadwal-bulanan', 'jadwal-kerja'],
                ['Stok bahan', 'Catat bahan masuk saat belanja. Bahan terpakai otomatis per layanan. Stok menipis diingatkan Sinta di Grup Tim AI.', '/admin/erp/stok-bahan', 'stok'],
                ['Keuangan', 'Tekan Catat uang keluar / masuk untuk setiap biaya. Biaya bulanan (listrik, sewa) cukup sekali lewat Tambah rutin, lalu tekan Catat saat jatuh tempo.', '/admin/erp/keuangan', 'keuangan'],
                ['Gaji & kasbon', 'Di Penggajian tekan Buat draf gaji, cek, lalu Bayar gaji. Kasbon dicatat lewat Kasbon baru dan dipotong otomatis.', '/admin/erp/penggajian', 'gaji'],
                ['Absensi tim', 'Buka Absensi untuk melihat siapa telat atau tidak masuk. Pelanggaran juga dilaporkan Sinta setiap pagi di Grup Tim AI.', '/admin/erp/absensi', 'absensi'],
            ],
        ],
        'marketing' => [
            'title' => 'Marketing',
            'for' => 'Tim marketing',
            'roles' => ['owner', 'admin'],
            'intro' => 'Sebagian besar berjalan otomatis. Tugas tim: review, posting, deal KOL, dan mengatur iklan.',
            'steps' => [
                ['Baca Funnel Lokal', 'Funnel Lokal menunjukkan target vs hasil bulan ini per tahap (TOFU = kenal, MOFU = tertarik, BOFU = booking). Fokus ke tahap yang merah.', '/admin/funnel-lokal', 'funnel'],
                ['Artikel', 'Artikel dibuat AI sesuai jadwal. Tugas tim: buka draft, baca, lalu terbitkan. Setiap artikel terbit wajib juga diposting ke Google Maps.', '/admin/artikel', 'artikel'],
                ['Postingan Google Maps', 'Selama API belum aktif: salin teks, unduh foto, buka Google, lalu posting. Setelah itu tandai sudah diposting agar jejaknya tercatat.', '/admin/google-maps/postingan-google-maps', 'gmaps'],
                ['Minta ulasan Google', 'Kirim link ulasan ke pelanggan yang puas. Jangan beri hadiah untuk ulasan dan jangan menyaring pelanggan.', '/admin/google-maps/ulasan-google', 'ulasan'],
                ['KOL & media lokal', 'Cari kandidat di KOL Lokal; data asli ditarik otomatis. Link dan voucher KOL baru dibuat setelah status Deal. Catat setiap posting di Posting KOL & media.', '/admin/kol-media/kol', 'kol'],
                ['Iklan', 'Iklan diatur di Meta dan Google. Sistem hanya membaca angkanya. Cek biaya per chat dan per booking di Analitik iklan.', '/admin/analitik', 'iklan'],
            ],
        ],
        'setup' => [
            'title' => 'Setup',
            'for' => 'Owner & admin',
            'roles' => ['owner', 'admin'],
            'intro' => 'Setup sekali agar semuanya berjalan otomatis. Kerjakan yang wajib dulu, urut dari atas. Tanda ✓ = sudah tersambung.',
            'steps' => [],
        ],
        'owner' => [
            'title' => 'Owner',
            'for' => 'Bapak',
            'roles' => ['owner'],
            'intro' => 'Pantau semuanya dari Dasbor dan Grup Tim AI. Keputusan uang tetap di Bapak.',
            'steps' => [
                ['Dasbor & setup wajib', 'Dasbor menampilkan ringkasan hari ini dan setup wajib. Ubin bertanda ✓ sudah selesai; yang belum, tekan untuk mengisi.', '/admin', 'dasbor'],
                ['Grup Tim AI', 'Lima agen AI melapor tiap minggu dan langsung bila ada insiden. Tulis pertanyaan biasa; agen yang sesuai job desk akan menjawab. Kotak merah "Menunggu Bapak" berisi hal yang butuh keputusan.', '/admin/grup-tim-ai', 'grup'],
                ['Kesiapan uji coba real', 'Sinta memposting daftar ✓/✗ kesiapan setiap hari di Grup Tim AI sampai semua beres.', '/admin/grup-tim-ai', null],
                ['Anti-fraud', 'Tanda kecurangan (rekening beda di chat, layanan tanpa nota, selisih kas) muncul di sini dan dilaporkan Budi. Tanda belum tentu curang; Bapak yang memutuskan.', '/admin/erp/anti-fraud', 'fraud'],
                ['Hapus nota & akun login', 'Hanya akun Owner yang bisa menghapus nota. Akun karyawan dan perannya diatur di Akun login & peran.', '/admin/akun-login', 'akun'],
                ['Backup', 'Backup berjalan otomatis setiap hari. Setel cadangan di awan (R2) agar data aman bila hosting bermasalah.', '/admin/backup', 'backup'],
                ['Data simulasi', 'Sebelum uji real, hapus data simulasi agar laporan tidak tercampur data contoh.', '/admin/pengaturan/data-simulasi', null],
            ],
        ],
    ];

    /**
     * Tutorial setup (Owner: "tutorial setup… setup iklan, token dll, dengan info grafis dan link nya").
     * Satu link awal per setup (aturan Owner), langkah berikutnya teks pendek, tombol ke menu tempat menempel.
     * 'need': wajib | sebaiknya | opsional. Status ✓/✗ dihitung langsung dari sistem (done()).
     */
    public const SETUPS = [
        'ai' => ['title' => 'Token AI (Gemini / DeepSeek)', 'need' => 'wajib', 'time' => '5 menit', 'cost' => 'Gemini ada kuota gratis; DeepSeek bayar sesuai pemakaian',
            'why' => 'Menghidupkan agen AI, artikel otomatis, Chat AI, dan cari KOL.',
            'start' => ['Ambil key Gemini', 'https://aistudio.google.com/app/apikey'], 'menu' => ['Token AI', '/admin/token-ai'],
            'flow' => ['Buka Google AI Studio', 'Create API key', 'Salin key', 'Tempel di menu Token AI', 'Simpan'],
            'note' => 'Jangan kirim key ke chat siapa pun.'],
        'wa' => ['title' => 'WhatsApp otomatis (Sendwia)', 'need' => 'wajib', 'time' => '10 menit', 'cost' => 'Berbayar sesuai paket Sendwia',
            'why' => 'Pengingat booking H-1, survei kepuasan, struk WA, dan Chat AI.',
            'start' => ['Buka Sendwia', 'https://sendwia.com'], 'menu' => ['WhatsApp otomatis', '/admin/cs-whatsapp'],
            'flow' => ['Login Sendwia', 'Pengaturan › API Keys', 'Buat key & salin', 'Tempel di menu WhatsApp otomatis', 'Pilih akun WA & simpan'],
            'note' => 'Nomor WhatsApp harus tersambung (scan QR) di Sendwia dulu.'],
        'mesin' => ['title' => 'Mesin 24 jam (cadangan cron cPanel)', 'need' => 'sebaiknya', 'time' => '3 menit', 'cost' => 'Gratis',
            'why' => 'Mesin utama sudah jalan sendiri tiap 30 menit dari GitHub. Cron cPanel menjadi cadangan bila GitHub terlambat atau berhenti.',
            'start' => null, 'menu' => ['Grup Tim AI (Sinta memantau)', '/admin/grup-tim-ai'],
            'flow' => ['Login cPanel hosting', 'Advanced › Cron Jobs', 'Pilih Once Per Five Minutes', 'Command: curl -s https://maukusalonspa.id/tick', 'Add New Cron Job'],
            'note' => 'Bila mesin berhenti lebih dari 3 jam, Sinta melapor di Grup Tim AI.'],
        'r2' => ['title' => 'Cadangan backup di awan (Cloudflare R2)', 'need' => 'sebaiknya', 'time' => '10 menit', 'cost' => 'Gratis s/d 10 GB',
            'why' => 'Bila hosting bermasalah, backup tetap aman di luar hosting.',
            'start' => ['Buka Cloudflare R2', 'https://dash.cloudflare.com/?to=/:account/r2/overview'], 'menu' => ['Backup', '/admin/backup'],
            'flow' => ['Daftar / login Cloudflare', 'Create bucket (mauku-backup)', 'Manage API tokens › Create token (Object Read & Write)', 'Salin 4 isian ke menu Backup', 'Simpan kunci R2'],
            'note' => 'Hanya akun Owner yang bisa membuka menu Backup.'],
        'gsc' => ['title' => 'Google Search Console + ranking otomatis', 'need' => 'wajib', 'time' => '15 menit', 'cost' => 'Gratis',
            'why' => 'Website cepat muncul di Google; posisi kata kunci ditarik otomatis tiap hari.',
            'start' => ['Buka Search Console', 'https://search.google.com/search-console/welcome'], 'menu' => ['Google Search Console', '/admin/google-search-console'],
            'flow' => ['Awalan URL › isi alamat web', 'Tag HTML › salin', 'Tempel kode › Verifikasi', 'Google Cloud: buat akun layanan + kunci JSON', 'Tempel JSON › Tes koneksi'],
            'note' => 'Langkah lengkap dengan tombol ada di menu Google Search Console.'],
        'ga' => ['title' => 'Google Analytics', 'need' => 'sebaiknya', 'time' => '5 menit', 'cost' => 'Gratis',
            'why' => 'Melihat jumlah pengunjung dan dari mana mereka datang.',
            'start' => ['Buka Google Analytics', 'https://analytics.google.com'], 'menu' => ['Google Analytics', '/admin/google-analytics'],
            'flow' => ['Buat properti Mauku', 'Admin › Aliran data › Web', 'Salin ID G-…', 'Tempel di menu Google Analytics', 'Simpan'],
            'note' => null],
        'meta' => ['title' => 'Iklan Meta: data biaya otomatis', 'need' => 'opsional', 'time' => '15 menit', 'cost' => 'Gratis (hanya membaca angka iklan)',
            'why' => 'Biaya per chat & per booking dari iklan Meta terhitung otomatis.',
            'start' => ['Buka Business Settings Meta', 'https://business.facebook.com/settings/system-users'], 'menu' => ['Setup Iklan', '/admin/setup-iklan'],
            'flow' => ['Pengguna sistem › Tambah (Karyawan)', 'Tetapkan aset: akun iklan, izin Lihat performa', 'Buat token › centang ads_read', 'Tempel token + ID akun iklan', 'Tes koneksi'],
            'note' => 'Token hanya bisa membaca angka, tidak bisa mengubah iklan atau memakai saldo.'],
        'gads' => ['title' => 'Iklan Google: skrip laporan', 'need' => 'opsional', 'time' => '5 menit', 'cost' => 'Gratis, tanpa pengajuan API',
            'why' => 'Biaya, klik & konversi Google Ads masuk sendiri setiap hari.',
            'start' => ['Buka Skrip Google Ads', 'https://ads.google.com/aw/bulk/scripts'], 'menu' => ['Setup Iklan', '/admin/setup-iklan'],
            'flow' => ['Skrip › + Skrip baru', 'Salin skrip dari menu Setup Iklan', 'Tempel › Otorisasi › Pratinjau', 'Simpan › Frekuensi Harian'],
            'note' => 'Di log pratinjau muncul "Mauku: 200" = berhasil.'],
        'pixel' => ['title' => 'Kode iklan (Pixel & konversi)', 'need' => 'opsional', 'time' => '10 menit', 'cost' => 'Gratis',
            'why' => 'Agar Meta/Google/TikTok tahu iklan mana yang menghasilkan chat WhatsApp.',
            'start' => ['Buka Events Manager Meta', 'https://business.facebook.com/events_manager2'], 'menu' => ['Setup Iklan', '/admin/setup-iklan'],
            'flow' => ['Sumber data › pilih Pixel', 'Salin ID 15–16 digit', 'Google Ads: konversi Klik WhatsApp › salin AW-…', 'Tempel di menu Setup Iklan', 'Simpan'],
            'note' => 'Isi hanya bila beriklan.'],
        'apify' => ['title' => 'Data asli KOL (Apify)', 'need' => 'wajib', 'time' => '5 menit', 'cost' => 'Kredit gratis ±$5/bulan, ada rem otomatis',
            'why' => 'Followers, engagement & views KOL berisi angka asli, akun palsu tersaring.',
            'start' => ['Buka Apify', 'https://console.apify.com/settings/integrations'], 'menu' => ['KOL Lokal', '/admin/kol-media/kol'],
            'flow' => ['Daftar / login (boleh akun Google)', 'API & Integrations › Personal API token', 'Salin token', 'KOL Lokal › tombol Data asli (Apify)', 'Tempel › Simpan › Tes koneksi'],
            'note' => 'Cukup satu akun Apify.'],
        'gbp' => ['title' => 'Google Maps: posting otomatis', 'need' => 'opsional', 'time' => '20 menit + tunggu persetujuan Google', 'cost' => 'Gratis',
            'why' => 'Postingan Google Maps tayang sendiri sesuai jadwal.',
            'start' => ['Ajukan akses API', 'https://support.google.com/business/contact/api_default'], 'menu' => ['Postingan Google Maps', '/admin/google-maps/postingan-google-maps'],
            'flow' => ['Isi formulir akses API', 'Tunggu email persetujuan', 'Google Cloud: aktifkan 3 API + OAuth client', 'Tempel Client ID & secret', 'Sambungkan akun Google'],
            'note' => 'Selama belum disetujui, pakai posting cepat (salin teks + buka Google).'],
        'review' => ['title' => 'Link ulasan Google', 'need' => 'wajib', 'time' => '2 menit', 'cost' => 'Gratis',
            'why' => 'Untuk QR di kasir dan pesan WhatsApp minta ulasan.',
            'start' => ['Buka profil bisnis', 'https://business.google.com/locations'], 'menu' => ['Minta ulasan Google', '/admin/google-maps/ulasan-google'],
            'flow' => ['Login akun pemilik', 'Profil Mauku › Minta ulasan', 'Salin link', 'Tempel di menu Minta ulasan Google', 'Simpan'],
            'note' => 'Tanpa hadiah untuk ulasan dan tanpa menyaring pelanggan.'],
        'social' => ['title' => 'Akun Instagram & TikTok Mauku', 'need' => 'wajib', 'time' => '2 menit', 'cost' => 'Gratis',
            'why' => 'Tombol medsos di website dan followers Mauku ditarik otomatis ke Trust Building.',
            'start' => null, 'menu' => ['Isi website › Merek & kontak', '/admin/isi-website'],
            'flow' => ['Buka Isi website', 'Tab Merek & kontak', 'Isi nama akun IG & TikTok', 'Simpan'],
            'note' => 'Cukup nama akun, tanpa login.'],
    ];

    /** Status tiap setup, dibaca langsung dari sistem. */
    public static function done(string $key): bool
    {
        return (bool) rescue(fn () => match ($key) {
            'ai' => AiAnalyst::enabled(),
            'wa' => Sendwia::key() && filled(Setting::get('cs_account_id')),
            'r2' => Backup::r2Ready(),
            'mesin' => time() - (int) Setting::get('engine_tick_luar') <= 86400,
            'gsc' => GscApi::enabled() && filled(Setting::get('gsc_verification')),
            'ga' => filled(Setting::get('ga4_id')),
            'meta' => AdSpendSync::metaEnabled(),
            'gads' => filled(Setting::get('gads_script_last')),
            'pixel' => filled(Setting::get('meta_pixel_id')) || filled(Setting::get('gads_id')),
            'apify' => Apify::enabled() && blank(Setting::get('apify_error')),
            'gbp' => GbpApi::connected(),
            'review' => filled(Setting::get('google_review_write_url')),
            'social' => (new Site(Setting::all_()))->handle('instagram') !== '' && (new Site(Setting::all_()))->handle('tiktok') !== '',
            default => false,
        }, false, false);
    }

    /** Halaman yang boleh dilihat peran yang sedang login. */
    public static function forRole(?string $role): array
    {
        return array_filter(self::PAGES, fn ($p) => in_array($role ?: 'owner', $p['roles'], true));
    }
}

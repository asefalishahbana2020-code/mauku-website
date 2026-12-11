# Website Mauku Salon & Spa

Website (tema Level 1 Premium) + panel admin di `/admin`. Dibangun dengan Laravel 13 dan Filament 5.

## Fitur admin
- **Pengaturan situs**: merek, nomor WhatsApp, isi pesan WA, slot hari ini, foto/video hero, teks semua bagian, warna & font, urutan/sembunyikan bagian, SEO.
- **Layanan utama, Keunggulan, Galeri, Ulasan, FAQ, Angka pencapaian**: tambah/ubah/hapus, geser urutan, tampil/sembunyikan.
- **Dasbor**: jumlah klik tombol WhatsApp per hari dan asal kliknya.
- **Tracking & iklan**: GA4, Google Ads (konversi klik WA), Google Tag Manager, Meta Pixel (+ Conversions API opsional). Kosongkan ID = tag tidak dipasang.

## Event yang dikirim saat tombol WhatsApp diklik
| Platform | Event |
|---|---|
| GA4 | `whatsapp_click` (param `wa_source`) + `generate_lead` |
| Google Ads | `conversion` ke `AW-xxx/label` |
| GTM | `dataLayer.push({event: 'whatsapp_click'})` |
| Meta Pixel | `Contact` (event_id sama dengan Conversions API untuk deduplikasi) |

Di GA4, tandai `generate_lead` (atau `whatsapp_click`) sebagai *key event*. Di Google Ads, buat konversi "Website → manual", lalu salin Conversion ID dan label ke admin.

## Pasang di Biznet NEO Web Hosting (tanpa SSH)
NEO Web Hosting mendukung PHP 8.3, tapi tidak punya SSH/Terminal. Karena itu Composer dijalankan saat membuat paket ZIP.

1. (Jagoan/CloudLinux, PHP akun bukan 8.3) tambahkan `PHP_HANDLER=application/x-httpd-alt-php83___lsphp` agar hanya folder ini memakai PHP 8.3.
1. Buat paket: `deploy/build.sh` (domain utama) atau `PUBLIC_DIR=namadomain deploy/build.sh` (addon domain, folder publiknya `~/namadomain`, jangan di dalam `public_html`) → menghasilkan `mauku-deploy.zip` + kunci instalasi.
2. cPanel → **Select PHP Version** → pilih **8.3**.
3. cPanel → **MySQL® Databases**: buat database, buat user, lalu tambahkan user ke database dengan centang **ALL PRIVILEGES**.
4. cPanel → **File Manager**: hapus file bawaan di `public_html` (mis. `index.html`, `default.php`). Upload `mauku-deploy.zip` ke folder home (satu tingkat di atas `public_html`), klik kanan → **Extract**.
5. Buka `https://domainanda/install.php?key=KUNCI`, isi formulir → **Pasang sekarang**. Halaman ini menghapus dirinya sendiri setelah berhasil.
6. Login di `https://domainanda/admin`.

**Update saat website sudah jalan (tanpa SSH):**
1. Buat paket update: `UPDATE=1 PUBLIC_DIR=namadomain deploy/build.sh mauku-update.zip` (tanpa `PHP_HANDLER` bila PHP akun sudah 8.3).
2. Upload ke folder home cPanel → **Extract** (timpa file lama).
3. Buka `https://namadomain/update.php?key=KUNCI` → migrasi database + cache disegarkan, lalu file ini terhapus sendiri.

Paket update tidak berisi `.env`, folder `storage` (foto), maupun installer, jadi data, foto, dan pengaturan admin tetap aman.

## Pasang di hosting (shared hosting dengan SSH)
Syarat: PHP 8.3+, MySQL, Composer, akses SSH.

1. Buat database MySQL dan user-nya di cPanel.
2. Lewat SSH, clone repo di luar `public_html`, misalnya `~/mauku-web`, lalu:
   ```bash
   composer install --no-dev --optimize-autoloader
   cp .env.example .env
   php artisan key:generate
   ```
3. Ubah `.env`: `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://domainanda.com`, `DB_CONNECTION=mysql`, dan `DB_HOST/DB_DATABASE/DB_USERNAME/DB_PASSWORD`.
4. Jalankan:
   ```bash
   php artisan migrate --seed --force
   php artisan storage:link
   php artisan mauku:admin email@anda.com
   php artisan optimize
   ```
5. Arahkan *document root* domain ke folder `~/mauku-web/public`. Kalau tidak bisa, hapus `public_html` lalu buat symlink: `ln -s ~/mauku-web/public ~/public_html`.
6. Buka `https://domainanda.com/admin` dan login.

Ganti password admin kapan saja dengan `php artisan mauku:admin email@anda.com`.

## Update kode
```bash
git pull && composer install --no-dev -o && php artisan migrate --force && php artisan optimize
```

## Update otomatis (GitHub → hosting)

Setiap push ke `main`, GitHub Actions (`.github/workflows/deploy.yml`) membuat ZIP berisi file yang berubah
(`deploy/ci-package.sh`) dan mengirimnya lewat FTP ke `mauku/.deploy/`. Pengunjung pertama memicu pembongkaran
(`deploy/index.php`), lalu migrasi + cache dijalankan otomatis (`App\Http\Middleware\FinishDeploy`).
Secret yang dibutuhkan: `FTP_SERVER`, `FTP_USERNAME`, `FTP_PASSWORD` (akun FTP cPanel dengan folder `/`).
Kirim ulang semua file: tab **Actions → Update website → Run workflow**.

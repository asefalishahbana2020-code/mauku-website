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

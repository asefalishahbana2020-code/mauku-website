# Penilaian Fitur Admin Mauku Salon & Spa

Penilaian mandiri oleh Claude, 19 Desember 2026. Dibuat sebelum tutorial dan uji real.

## Cara menilai

- **Skor 1–5** untuk tiap aspek. 5 = sudah optimal, 3 = cukup tapi ada yang perlu dirapikan, 1 = belum layak.
- **Mudah** = mudah dipakai orang awam (karyawan, bukan programmer).
- **Fungsi** = fiturnya lengkap dan hitungannya benar.
- **Tampilan** = rapi di laptop dan HP.
- **Otomatis** = seberapa banyak kerja manual yang sudah diganti sistem/AI.
- **Aman** = keamanan data, hak akses, privasi (UU PDP), anti-fraud.
- **Dikerjakan / dipantau**: *Tim* = **dikerjakan** manusia (contoh: kasir). *Sistem* = jalan sendiri otomatis. *Agen* = agen AI hanya **memantau**, mengingatkan dan melapor. Semua menu dipantau satu agen; agen tidak mengerjakan pekerjaan harian tim.

## Data uji (sweep otomatis)

- 61 halaman admin dibuka di laptop (1280 px) dan HP (390 px) = 122 kali buka.
- Hasil: **0 masalah**. Semua status 200, tidak ada error server, tidak ada error JavaScript, tidak ada halaman yang melebar ke samping di HP.
- Waktu buka: median **545 ms**, paling lama **1.058 ms** (Analitik iklan). Ini di server uji lokal, bukan hosting.
- 8 menu teknis tidak ikut sweep dan dinilai dari kode: Akun login & peran, Backup, Data simulasi, Riwayat perubahan, Tema tampilan, Tema website, Token AI, WhatsApp otomatis.

## Ringkasan nilai per kelompok

| Kelompok menu | Mudah | Fungsi | Tampilan | Otomatis | Aman | Rata-rata |
|---|---|---|---|---|---|---|
| Dasbor & Grup Tim AI | 4 | 4 | 4 | 5 | 4 | 4,2 |
| Operasional Harian | 4 | 5 | 4 | 3 | 5 | 4,2 |
| Karyawan | 4 | 5 | 4 | 4 | 4 | 4,2 |
| Pelanggan | 4 | 4 | 4 | 4 | 5 | 4,2 |
| Keuangan & Stok | 4 | 5 | 4 | 4 | 5 | 4,4 |
| Layanan & Promo | 5 | 4 | 4 | 3 | 4 | 4,0 |
| Funnel Marketing | 3 | 5 | 4 | 4 | 4 | 4,0 |
| Iklan | 3 | 4 | 4 | 3 | 4 | 3,6 |
| Leads & Chat WhatsApp | 4 | 4 | 4 | 4 | 4 | 4,0 |
| SEO & Pengunjung | 4 | 5 | 4 | 5 | 4 | 4,4 |
| Social Proof & Branding (KOL, Media, Google Maps) | 3 | 5 | 4 | 4 | 4 | 4,0 |
| Isi Website | 4 | 4 | 4 | 3 | 4 | 3,8 |
| Pengaturan & Teknis | 4 | 4 | 4 | 4 | 5 | 4,2 |
| **Rata-rata semua** | **3,8** | **4,5** | **4,0** | **3,8** | **4,3** | **4,1** |

**Kesimpulan singkat:** fungsi dan keamanan sudah kuat. Yang paling perlu dirapikan adalah **kemudahan** di halaman panduan admin yang panjang (Panduan iklan, Funnel Lokal, Halaman & SEO) dan **otomatisasi iklan** yang masih menunggu izin API dari Google/Meta.

## Rincian per menu

Kolom: Mudah / Fungsi / Tampilan / Otomatis / Aman. Waktu = waktu buka di laptop. Tinggi HP = panjang halaman di HP (piksel).

### Dasbor & Grup Tim AI

| Menu | Dikerjakan / dipantau | M | F | T | O | A | Catatan |
|---|---|---|---|---|---|---|---|
| Dasbor | Sistem | 4 | 4 | 4 | 5 | 4 | Setup wajib dan ringkasan ada di satu tempat. Di HP cukup panjang (3.749 px). |
| Grup Tim AI | Agen + Owner | 4 | 4 | 4 | 5 | 4 | 5 agen (Nadia, Raka, Dimas, Sinta, Budi). Laporan mingguan, fraud dan keluhan langsung masuk, tanda "Butuh Bapak". Semua menu sudah ada agen pemantaunya. Kekurangan: belum diuji dengan data asli. |
| Laporan AI | Agen | 4 | 3 | 4 | 5 | 4 | Halaman masih sepi (36 kata) sebelum ada laporan. |

### Operasional Harian

| Menu | Dikerjakan / dipantau | M | F | T | O | A | Catatan |
|---|---|---|---|---|---|---|---|
| Kasir | **Tim (kasir)** | 4 | 5 | 4 | 3 | 5 | Tambah layanan, voucher, cashback, PIN owner untuk hapus. Halaman kosong (35 kata) sampai shift dibuka. Perlu pesan yang lebih jelas: "Buka shift dulu". |
| Booking | Tim + Sistem | 4 | 5 | 4 | 4 | 4 | Pengingat H-1 otomatis. Agen Sinta cek booking yang belum diproses. |
| Jadwal terapis | Tim | 4 | 4 | 4 | 3 | 4 | Kalender jelas. Penjadwalan masih diisi tim. |
| Riwayat nota | Sistem | 4 | 5 | 4 | 4 | 5 | Nota tercatat, hapus hanya dari akun owner. |
| Laporan harian | Sistem | 4 | 4 | 4 | 5 | 4 | Terisi otomatis dari transaksi. |
| Absen saya | **Tim (karyawan)** | 4 | 4 | 4 | 3 | 4 | Paling lambat di grup ini (736 ms). |

### Karyawan

| Menu | Dikerjakan / dipantau | M | F | T | O | A | Catatan |
|---|---|---|---|---|---|---|---|
| Karyawan & terapis | Tim | 4 | 5 | 4 | 3 | 4 | NIK dan tanggal masuk sudah ada. |
| Buat jadwal kerja | Tim | 4 | 5 | 4 | 3 | 4 | Isi masuk/off/cuti per kolom, warna merah/hijau. 124 isian, wajar karena berbentuk tabel. |
| Absensi | Sistem | 4 | 4 | 4 | 4 | 4 | Telat dan tidak masuk dilaporkan Sinta. |
| Komisi | Sistem | 4 | 5 | 4 | 5 | 4 | Dihitung otomatis dari nota. |
| Penggajian | Tim + Sistem | 4 | 5 | 4 | 4 | 5 | Gaji tetap dan persentase. Pembayaran tetap oleh tim. |
| Rekonsiliasi | Tim | 3 | 4 | 4 | 3 | 5 | Istilah "rekonsiliasi" sulit untuk orang awam; perlu kalimat penjelas di tutorial. |
| Kinerja terapis | Sistem | 4 | 4 | 4 | 5 | 4 | |

### Pelanggan

| Menu | Dikerjakan / dipantau | M | F | T | O | A | Catatan |
|---|---|---|---|---|---|---|---|
| Data Pelanggan | Tim + Sistem | 4 | 4 | 4 | 4 | 5 | Tabel banyak tombol (103), tapi standar Filament. |
| Member | Sistem | 4 | 4 | 4 | 4 | 4 | |
| Follow-up pelanggan | Tim + Sistem | 4 | 4 | 4 | 4 | 4 | Kirim chat tetap oleh tim; sistem mengingatkan. |
| Siklus pelanggan | Sistem | 3 | 5 | 4 | 4 | 4 | Isinya bagus, tapi panjang di HP (4.842 px). |
| Analisa pelanggan | Sistem | 4 | 4 | 4 | 5 | 5 | Hanya data gabungan ke AI. |

### Keuangan & Stok

| Menu | Dikerjakan / dipantau | M | F | T | O | A | Catatan |
|---|---|---|---|---|---|---|---|
| Keuangan | Tim + Sistem | 4 | 5 | 4 | 4 | 5 | Proyeksi bulan, saldo, pengeluaran rutin. Budi memantau. |
| Anti-fraud | Sistem + Agen | 4 | 5 | 4 | 5 | 5 | Deteksi rekening beda di chat, tanpa nota, selisih kas. Kasus berat langsung ke grup dengan @owner. |
| Stok bahan | Tim | 4 | 4 | 4 | 4 | 4 | Stok menipis diingatkan Sinta. Belanja tetap oleh tim. |

### Layanan & Promo

| Menu | Dikerjakan / dipantau | M | F | T | O | A | Catatan |
|---|---|---|---|---|---|---|---|
| Layanan & harga | Tim | 5 | 4 | 4 | 3 | 4 | Harga tidak tampil di website (sesuai aturan). |
| Paket | Tim | 5 | 4 | 4 | 3 | 4 | |
| Promo & voucher | Tim | 5 | 4 | 4 | 3 | 4 | |
| Voucher hadiah | Tim | 5 | 4 | 4 | 3 | 4 | |

### Funnel Marketing

| Menu | Dikerjakan / dipantau | M | F | T | O | A | Catatan |
|---|---|---|---|---|---|---|---|
| Funnel Lokal | Agen + Tim | 3 | 5 | 4 | 4 | 4 | TOFU/MOFU/BOFU, target bulanan, anggaran, rencana-aksi-hasil per aktivitas. Panjang di HP (5.013 px) dan teks banyak (1.171 kata). Saran: bagian tahap bisa dilipat. |

### Iklan

| Menu | Dikerjakan / dipantau | M | F | T | O | A | Catatan |
|---|---|---|---|---|---|---|---|
| Setup Iklan | Tim (sekali) | 4 | 4 | 4 | 3 | 5 | Kunci API hanya di kolom sandi. |
| Analitik iklan | Sistem | 4 | 4 | 4 | 3 | 4 | Paling lambat dari semua menu (1.058 ms). Data belanja iklan menunggu token Meta dan Script Google Ads. |
| Panduan iklan | Baca saja | 2 | 4 | 4 | 3 | 5 | Paling panjang di HP (7.475 px). Saran: pecah per langkah atau buat daftar isi. |

### Leads & Chat WhatsApp

| Menu | Dikerjakan / dipantau | M | F | T | O | A | Catatan |
|---|---|---|---|---|---|---|---|
| Chat WhatsApp | **Tim (CS)** + Chat AI | 4 | 4 | 4 | 4 | 4 | Chat AI membantu; balasan manual tetap oleh tim. Tidak ada fitur mengelabui deteksi WhatsApp. |
| Asal Pelanggan | Sistem | 4 | 4 | 4 | 5 | 5 | Nomor HP disimpan sebagai hash. |
| WhatsApp otomatis | Tim (sekali) | 4 | 4 | 4 | 4 | 4 | Dinilai dari kode. |

### SEO & Pengunjung

| Menu | Dikerjakan / dipantau | M | F | T | O | A | Catatan |
|---|---|---|---|---|---|---|---|
| Artikel | Sistem + Owner review | 5 | 5 | 4 | 5 | 4 | Dibuat AI, foto sesuai konteks, jadwal posting, wajib ikut posting Google Maps. |
| Target kata kunci | Sistem | 4 | 5 | 4 | 5 | 4 | Ranking ditarik otomatis dari Search Console. |
| Halaman & SEO | Tim | 3 | 5 | 4 | 4 | 4 | 1 kata kunci, H1/H2/H3, kepadatan kata. Panjang di HP (5.723 px). |
| Google Search Console | Sistem | 4 | 5 | 4 | 5 | 5 | Pakai akun layanan, bukan login Google pribadi. |
| Google Analytics | Sistem | 4 | 4 | 4 | 4 | 5 | IP disimpan maksimal 90 hari. |

### Social Proof & Branding

| Menu | Dikerjakan / dipantau | M | F | T | O | A | Catatan |
|---|---|---|---|---|---|---|---|
| Trust Building | Sistem + Agen | 4 | 5 | 4 | 4 | 4 | Target vs aktual. |
| Target Market | Tim | 3 | 4 | 4 | 3 | 4 | 29 isian. Saran: isian bisa diisi AI dulu, tim tinggal cek. |
| KOL Lokal | Tim + Apify | 3 | 5 | 4 | 4 | 4 | 38 isian dan 112 tombol: paling padat di grup ini. Metrik wajib diisi AI. Link WA hanya untuk nomor aktif. |
| Media Lokal | Tim | 4 | 4 | 4 | 3 | 4 | Link baru dibuat setelah deal. |
| Posting KOL & media | Tim | 4 | 4 | 4 | 4 | 4 | |
| Laporan KOL & media | Sistem | 4 | 4 | 4 | 5 | 4 | |
| Ulasan di website | Tim | 4 | 4 | 4 | 3 | 5 | Tidak ada testimoni palsu; nama disingkat ("Rina S."). |
| Minta ulasan Google | Sistem | 4 | 4 | 4 | 4 | 5 | Tanpa hadiah dan tanpa menyaring ulasan (sesuai aturan Google). |
| Postingan Google Maps | Sistem + Tim | 4 | 4 | 4 | 3 | 4 | Posting otomatis menunggu izin API Google. Sementara pakai link manual + jejak. |
| Posisi Google Maps | Sistem | 4 | 3 | 4 | 4 | 4 | Masih sepi sebelum ada data. |

### Isi Website

| Menu | Dikerjakan / dipantau | M | F | T | O | A | Catatan |
|---|---|---|---|---|---|---|---|
| Isi website | Tim | 4 | 4 | 4 | 3 | 4 | 111 isian karena isi web company profile memang harus lengkap; panjangnya sudah pas (keputusan Owner: konten tidak dipendekkan agar informasi lengkap). |
| Layanan utama, Keunggulan, Angka pencapaian, FAQ, Galeri | Tim | 4 | 4 | 4 | 3 | 4 | Sederhana. Foto hanya model Asia. |
| Tema website | Tim (sekali) | 4 | 4 | 4 | 3 | 4 | Dinilai dari kode. |

### Pengaturan & Teknis

| Menu | Dikerjakan / dipantau | M | F | T | O | A | Catatan |
|---|---|---|---|---|---|---|---|
| Kasir, nota & pajak; Saldo awal; Saldo, cashback & voucher | Tim (sekali) | 4 | 4 | 4 | 3 | 5 | |
| Anti-fraud (pengaturan) | Tim (sekali) | 4 | 5 | 4 | 4 | 5 | |
| Jam buka, home care & absen | Tim (sekali) | 4 | 4 | 4 | 3 | 4 | |
| Pesan WhatsApp otomatis | Tim (sekali) | 4 | 4 | 4 | 5 | 4 | |
| Backup | Sistem + Agen | 4 | 4 | 4 | 5 | 4 | Backup otomatis; Sinta melapor bila >2 hari tidak backup. **Cadangan R2 (di luar hosting) belum disetel.** |
| Akun login & peran; Riwayat perubahan | Owner | 4 | 4 | 4 | 4 | 5 | Menu yang tidak diatur hanya untuk owner & admin. |
| Token AI; Data simulasi; Tema tampilan | Owner | 4 | 4 | 4 | 4 | 4 | Dinilai dari kode. Data simulasi harus dihapus di live sebelum uji real. |

## Pekerjaan yang tetap dikerjakan tim (bukan agen AI)

Agen AI hanya memantau, mengingatkan, menganalisa dan melapor. Ini tetap pekerjaan manusia:

- Kasir: buka/tutup shift, input nota, terima pembayaran.
- Terapis: mengerjakan treatment dan Home Care.
- CS: membalas chat manual, konfirmasi booking.
- Admin: belanja bahan, bayar gaji dan tagihan, isi jadwal kerja.
- Marketing: deal dengan KOL/media, mengatur iklan di Google/Meta, posting manual ke Google Maps selama API belum disetujui.
- Owner: keputusan uang dan menangani pesan "Butuh Bapak".

## 10 saran perbaikan (urut prioritas)

1. **Setel cadangan R2** agar backup tersimpan di luar hosting. Risiko terbesar saat ini.
2. **Hapus data simulasi di live** sebelum uji real.
3. **Isi website tidak dipendekkan**: untuk web company profile, isinya sudah ringkas; memotongnya membuat informasi tidak lengkap (koreksi Owner).
4. **Panduan iklan, Funnel Lokal, Halaman & SEO, Siklus pelanggan** (halaman admin, bukan website): boleh diberi daftar isi agar mudah dicari di HP, tanpa memotong isinya.
5. **Kasir**: tampilkan pesan besar "Buka shift dulu" saat belum ada shift.
6. **Analitik iklan**: percepat (paling lambat, ~1 detik). Bisa disimpan sementara (cache) per jam.
7. **Iklan otomatis**: lengkapi token Meta ads_read dan Google Ads Script agar data belanja iklan masuk sendiri.
8. **Target Market & KOL Lokal**: biarkan AI mengisi draf isian, tim tinggal cek.
9. **Istilah**: tambahkan penjelasan singkat untuk "Rekonsiliasi", "TOFU/MOFU/BOFU" di tutorial.
10. **Uji real di hosting**: ukur ulang kecepatan di hosting asli dan uji Grup Tim AI dengan data asli satu minggu.

## Batas penilaian ini

- Kecepatan diukur di server uji lokal, bukan di hosting asli.
- Data yang dipakai adalah data simulasi, bukan data pelanggan asli.
- Integrasi luar (Google, Meta, Apify, WhatsApp, AI) diuji dengan data palsu, tidak memanggil layanan asli.
- Skor adalah penilaian mandiri, bukan hasil survei pengguna.

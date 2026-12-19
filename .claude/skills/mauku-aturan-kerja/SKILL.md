---
name: mauku-aturan-kerja
description: Aturan kerja tetap dari Owner Mauku Salon & Spa untuk admin (ERP) dan website ini. Pakai setiap kali mengubah, menambah fitur, atau membuat halaman di repo ini, termasuk KOL, SEO, Search Console, dan halaman admin.
---

# Aturan kerja Mauku (dari perintah Owner)

Daftar ini berasal dari perintah Owner selama pengembangan. Tambahkan perintah tetap yang baru di bagian yang cocok.

## 1. Aturan umum: otomatis dulu, manual terakhir
- "Saya tidak suka pekerjaan manual, orientasi dikerjakan oleh AI automation."
- Untuk setiap fitur, cari dulu cara agar AI atau sistem yang mengerjakan: isi otomatis, tarik data otomatis, sinkron harian, cek otomatis.
- Tombol manual hanya jadi cadangan, ketika sambungan otomatis belum disetel.
- Langkah setup yang membuat fitur jadi otomatis dijadikan **wajib** di daftar "Persiapan website" di Dasbor (`app/Filament/Widgets/StartHere.php`), bukan opsional.
- Tidak ada cron di hosting. Tugas berkala dijalankan dari middleware `AiWeeklyReport::terminate`, dengan kunci cache dan jeda waktu.

## 1b. Setup wajib: tombol link langsung
- "Saya mau setiap setup atau yang wajib diisi kamu referensikan tombol link direct, karena itu akan pusing buat orang baru."
- "Mudahkanlah pekerjaan user."
- Setiap kolom setup atau kolom wajib yang angkanya diambil dari layanan lain (Google, Meta, TikTok, Cloudflare, Sendwia, AI) harus punya **tombol link langsung** ke halaman tujuan.
- Pakai `App\Support\SetupGuide`:
  - `SetupGuide::help('teks', ['Label' => url])` untuk helperText atau description;
  - `SetupGuide::steps([...])` untuk langkah bernomor.
- Cukup **1 link awal** per bagian setup, yaitu tombol di langkah pertama yang membuka halaman tempat mulai. Langkah berikutnya cukup teks pendek, tanpa tombol di tiap langkah (Owner: "untuk pengaturan google console cukup 1 link awal saja").
- Panduan lengkap langkah demi langkah nanti dibuat Owner di **halaman Tutorial**, setelah semua fitur berjalan lancar. Di halaman setup cukup langkah ringkas.
- Tulis langkah sependek mungkin, dengan nama tombol yang sama persis seperti di layar tujuan.
- Isi otomatis apa pun yang bisa diisi (mis. email akun layanan, alamat website).
- Tampilkan status ✓/✗ di setiap bagian setup, dan beri tombol "Tes koneksi" bila memungkinkan.

## 2. Tampilan: ringkas dan simpel
- "Halaman terlalu padat… buat ringkas dan simple." Orang yang tidak paham teknis harus tetap mengerti.
- Subjudul halaman cukup satu kalimat pendek.
- Isi website company profile (dan halaman admin "Isi website") JANGAN disarankan dipendekkan (Owner: "sudah sangat pendek untuk ukuran web compro, kalau pendek informasi yg disampaikan tidak lengkap"). Aturan "halaman pendek" berlaku untuk tampilan admin, bukan untuk kelengkapan isi website.
- Detail tambahan disembunyikan: kolom tersembunyi secara bawaan, tooltip, atau `<details>`.
- Aksi per baris dikumpulkan dalam satu tombol ⋮ (ActionGroup `iconButton`), dan tabel tidak boleh terpotong di kanan.
- Bahasa Indonesia sehari-hari. Sapa pengguna dengan "Bapak".

## 3. Alur Git
- Kerja lewat branch + PR. Jangan push ke main, karena main langsung auto-deploy ke live.
- Merge hanya setelah Owner bilang "merge" ("Merge PR N" juga berarti setuju).
- CSS hasil build harus ikut terkirim ke hosting.

## 4. KOL & Media Lokal
- Akun resmi pesaing tidak boleh masuk. Yang dicari adalah KOL dan media lokal sungguhan.
- Link ke akun IG/TikTok dibuat otomatis, dan ada tombol analisa metrik.
- Gemini **wajib** mengisi metrik wajib (followers, rate, % lokal, % wanita). Angka hasil perkiraan AI ditandai "≈".
- KOL atau media tanpa nomor telepon/WA **tidak disimpan**. Link WA (wa.me) dibuat otomatis, dan nomornya dicek sebagai nomor HP Indonesia yang valid. Email tidak perlu.
- Alur cepat: tempel balasan KOL, lalu AI mengisi kolom-kolomnya.
- Link khusus KOL/Media (maukusalonspa.id/nama, /ig, /tt) dan kode voucher **baru dibuat (tidak dibuat sama sekali sebelumnya) setelah status Deal** (deal, visit, posting, selesai). Sebelum Deal: tidak muncul di tabel, form, Halaman & SEO, atau pesan ajakan, dan linknya belum aktif.
- **Data asli lewat Apify** (Owner, 2026-12-19: "integrasikan sistem kita ke APIFY dan buatkan pengaturan setup"; "kita pakai 1 akun saja"): followers, engagement, rata-rata views, keaktifan, dan tanda followers palsu diambil dari profil publik IG/TikTok (`App\Services\Apify`), menggantikan perkiraan "≈". KOL baru diisi otomatis (±15 menit), data disegarkan 30 hari sekali, angka posting KOL tiap 3 hari selama 30 hari pertama. Akun usaha sejenis otomatis dipindah ke "Tidak lanjut".
- Setup Apify adalah **langkah wajib** di Dasbor › Persiapan website (Owner, 2026-12-19: "jadikan setup wajib ya di dashboard sistem"); selesai bila token tersimpan dan tanpa error.
- Apify **satu akun saja** (jangan pernah membuat banyak akun untuk kredit gratis; itu melanggar aturan Apify). Hemat: robot resmi IG (1 hasil = profil + ±12 postingan), tidak diambil ulang dalam 30 hari, maks 10 akun per putaran, ada **rem otomatis** sebelum batas pemakaian bulanan (default $4,5 dari kredit gratis $5).
- Demografi pengikut (% lokal, % wanita) **tidak publik**, jadi tidak bisa ditarik Apify. Tetap dari screenshot Insights KOL (tombol "Isi dari balasan KOL"); sebelum itu ditandai "≈".

## 5. SEO
- Satu halaman = **satu** kata kunci lokal.
- Halaman SEO tampil sebagai **Artikel**, bukan halaman lepas:
  - menu ARTIKEL ada di header, menu HP, dan footer;
  - daftar artikel di `/artikel`, tiap artikel di `/artikel/slug`; alamat lama `/slug` dialihkan 301;
  - tombol di admin bernama "Buat artikel" (Owner: "ubah buat halaman SEO jadi Buat Artikel").
- Struktur halaman: 1 H1, 4–5 H2, dan H3 di bawah H2.
- Densitas kata kunci sekitar 1–2%.
- Satu foto utama per halaman, dengan alt dan og:image sesuai kata kunci. Foto **dibuat sendiri oleh Gemini** sesuai isi halaman (`App\Services\SeoImage`), **bukan dari Galeri** ("jangan dari galeri, dia buat sendiri sesuai konteks"). Foto mengikuti aturan konten di bagian 6.
- "Buat halaman" berjalan otomatis tanpa formulir ("tidak ada isi, hanya review sebelum diposting"):
  - AI menulis halaman dan membuat fotonya, lalu menyimpannya sebagai draft;
  - sistem memberi info "siap direview";
  - Owner membuka "Review & terbitkan" (nilai SEO, struktur, densitas, foto), lalu klik Terbitkan;
  - Owner sudah memakai Gemini, jadi jangan minta isian yang bisa diisi AI.
- Menu "Target kata kunci": Gemini berperan sebagai spesialis SEO lokal terbaik dan merekomendasikan kata kunci.
- Setiap kata kunci punya **volume pencarian per bulan**. AI mengisinya otomatis sebagai perkiraan (≈), angka dari Keyword Planner boleh diketik, dan tayangan nyata dari Search Console ditampilkan di sampingnya.
- **Jadwal posting otomatis** (`App\Services\ArticleAutopilot`, tombol "Jadwal posting"):
  - hari, jam, dan artikel per hari diatur sendiri oleh user ("tergantung user nanti buat jadwal");
  - Owner ingin artikel tiap hari, **dicampur artikel edukasi** (kata kunci `intent = info`) secara bergantian dengan artikel lokal;
  - antrian kata kunci habis → Gemini riset sendiri;
  - hasilnya draft yang dikabarkan ke WA Owner; terbit otomatis hanya bila diizinkan dan nilai SEO ≥ 80.
- Laporan progres ranking dan status index per kata kunci.
- Ranking ditarik **otomatis** dari Google Search Console lewat akun layanan, hanya-baca. Setup Search Console wajib.

## 5b. Iklan (Meta & Google)
- Iklan dibuat dan diatur di Meta Ads Manager / Google Ads. Sistem hanya **membaca** angkanya untuk laporan & AI (Owner: "saya butuh laporan integrasi aja agar AI sistem bisa konek baca data iklan").
- Meta: Marketing API (Insights) dengan token pengguna sistem izin **ads_read** saja. Google: **Google Ads Script** harian yang mengirim angka ke link rahasia (tanpa developer token / pengajuan API). Google Ads API baru dipakai bila nanti Owner ingin membuat iklan dari sistem.
- Biaya digabung dengan hasil di sistem (chat WA, Qualified, booking, omzet): biaya per chat, biaya per booking, ROAS; masuk ke laporan AI mingguan. Hanya angka iklan, tanpa data pelanggan.

## 5c. Postingan Google Maps
- Dibuat seperti menu Artikel (Owner: "saya seperti buat artikel itu sudah bagus"; "pakai kaidah full automation jangan ada manual kerjaan"): tombol "Buat postingan" tanpa isian (AI pilih jenis/layanan/persona/area sendiri, tulis teks + buat foto 4:3 dengan Gemini), lalu Review → "Tayangkan di Google".
- Jadwal posting (hari & jam dipilih user, saran 2×/minggu) → tayang langsung di Google lewat API Google Business Profile (OAuth sekali dari akun pemilik; hanya refresh token disimpan, bukan sandi). Tanpa laporan WA ke Owner (user, 2026-12-19: "laporan ke wa owner tidak perlu, hanya saja ada jejak sudah dikerjakan dan belum"): cukup jejak status di menu.
- Akses API Google Business Profile harus diajukan ke Google dulu. Sebelum disetujui/tersambung, postingan jadi draft dan bisa diposting manual (cadangan).
- Hemat token (Owner setuju): setiap artikel terbit otomatis jadi postingan Google Maps TANPA panggilan AI (judul + ringkasan + poin H2, foto artikel dipakai ulang, tombol ke artikel). Jadwal mendahulukan postingan artikel yang belum tayang; AI menulis postingan baru hanya bila stok artikel habis.
- **WAJIB (standar Owner): setiap artikel terbit juga diposting ke Google Maps**, dengan jejak yang bisa dipantau: kolom "Google Maps" di menu Artikel (Tayang + tanggal + oleh siapa: API otomatis / nama admin; Belum diposting; Belum dibuat), angka peringatan di menu Artikel, dan artikel terbit tanpa postingan dibuatkan otomatis.
- Selama API belum tersambung: "Posting cepat" di Review (① salin teks + buka Google, ② unduh foto, ③ salin link) (tanpa WA ke Owner).
- Teks tanpa harga/diskon/telepon/link (aturan Google); tombol "Pelajari lebih lanjut" memakai link UTM per postingan.

## 5d. Social Proof & Branding (Trust Building)
- Owner, 2026-12-19: "Social Proof / Trust Building / Branding = kasih menu ini ya jadi paham". Grup menu **Social Proof & Branding** (menu KOL & Media Lokal digabung ke sini, Owner: "menu utama Social Proof dan Branding itu jadi satu dengan KOL Media lokal"): Trust Building, Ulasan di website, **Google Maps** (Owner: "Google map lebih baik masuk ke Social Proof dan Branding saja"; satu menu dengan tab Postingan Google Maps, Posisi Google Maps, Minta ulasan Google; cluster `App\Filament\Clusters\GoogleMaps`), **Target Market** (dulu Target Pasar), dan **KOL & Media**: satu menu berisi tab KOL Lokal, Media Lokal, Posting KOL & media, Laporan KOL & media (Owner: "5678 jadi satu"; Filament cluster `App\Filament\Clusters\KolMedia`, alamat lama /admin/kol dll. dialihkan).
- Lewat Apify (akun yang sama dengan KOL, rem pemakaian tetap berlaku), **seminggu sekali**: rating & jumlah ulasan Google asli → website; ulasan Google asli masuk otomatis (6 ulasan bintang 5 terbaru yang ada isinya tampil); followers IG & TikTok Mauku dicatat untuk melihat pertumbuhan dan masuk laporan AI.
- Trust Building memakai **target vs aktual** (Owner: "saya mau ada target ada data aktual"): target rating, jumlah ulasan, followers IG & TikTok + tanggal target; aktual ditarik otomatis dan diberi label sumber ("Asli dari Google" / "Angka manual"). Setup cukup data publik (Apify, link Google Maps, akun IG & TikTok di Merek & kontak), tanpa login akun medsos/Google. Akun Instagram & TikTok Mauku jadi **langkah wajib** di Dasbor (Owner: "setup media social tolong dibuatkan disetup wajib di dashboard").
- Tidak ada testimoni karangan. Nama pengulas disingkat ("Rina S."), ada link "Lihat di Google". Tidak memberi hadiah untuk ulasan. Konten pelanggan (tag @mauku) hanya tampil setelah izin.

## 5e. Funnel akuisisi lokal (TOFU · MOFU · BOFU · LOYAL)
- Target utama marketing = **akuisisi pelanggan lokal** (kota cabang, mis. Bekasi). Semua konten, KOL, artikel, Maps, dan iklan WAJIB punya tahap funnel dan isinya mengikuti tahap itu.
- Peta kanal: artikel SEO edukasi = TOFU; artikel membandingkan = MOFU; artikel lokal "mau booking" = BOFU; KOL = TOFU/MOFU/BOFU (field Tujuan konten); postingan Google Maps = MOFU; iklan tayangan = TOFU, retargeting = MOFU, klik-ke-WA & Google Search = BOFU; ulasan Google = MOFU; Chat AI WA = BOFU; pengingat, sapa ulang, minta ulasan = LOYAL.
- Aturan isi: TOFU kenalkan tanpa jualan · MOFU edukasi + bukti asli · BOFU ajakan jelas chat admin.
- Kode: `App\Support\Funnel` (ofIntent, ofCampaign, aiRule, actual, mix, targets). Niat kata kunci = tahap (info=TOFU, banding=MOFU, booking=BOFU). Semua prompt AI penulis (SeoWriter, GbpWriter) memakai `Funnel::aiRule()`.
- Jadwal artikel default "Ikuti funnel lokal": pilih tahap yang paling kurang dari porsi ideal konten 50/30/20. TOFU tanpa iklan (diisi organik, KOL, media lokal); porsi ideal iklan dihitung dari rencana anggaran (awal: MOFU Meta Rp 1,2 jt, BOFU Meta klik-WA Rp 1,3 jt, Google Search Rp 50 rb/hari).
- Kampanye iklan dibaca tahapnya dari nama (kata TOFU/MOFU/BOFU atau retarget/WA/awareness); yang belum berlabel diberi peringatan.
- Menu: Funnel Marketing › Funnel Lokal (/admin/funnel-lokal): aktual 30 hari vs target (Atur target), porsi konten & iklan.
- Anggaran per kanal per bulan (Atur anggaran): kanal gratis ditulis "Gratis" (isi 0), biaya tidak diketahui "belum diisi" (kosong), sisanya perkiraan ideal 1 Outlet; dibandingkan dengan aktual (iklan + biaya KOL 30 hari).

- **Satuan target = per BULAN berjalan** (bukan 30 hari bergulir). Status kecepatan: Tercapai / Di jalur / Tertinggal / Belum mulai / Perlu setup, dengan proyeksi akhir bulan.
- Setiap aktivitas marketing punya **Rencana · Aksi · Hasil** (tabel di Funnel Lokal) dan **notifikasi** bila tertinggal/belum mulai/perlu setup (badge menu). Aksi & hasil ditarik otomatis (artikel, unggahan IG/TikTok via Apify, KOL, Maps, iklan, chat, survei, pengingat, follow-up).
- **Semua agen AI wajib berorientasi target marketing bulan ini tercapai**: `Funnel::aiGoal()` dimasukkan ke laporan AI mingguan (bagian "Target bulan ini"), Asisten Manager, riset kata kunci, penulis Maps, dan KOL Scout. Chat AI ke pelanggan tidak diberi target (jangan menekan pelanggan).

## 5f. Tim agen AI & Grup Tim AI
- 5 agen: Nadia (Konten & SEO, isi website, Google Maps, ulasan), Raka (KOL & Media, Target Market), Dimas (Iklan & Konversi: Funnel Lokal, leads, Chat WA, promo/paket/voucher; menyusun prioritas marketing mingguan), Sinta (Manajer Operasional: kasir, booking, karyawan, pelanggan, stok, kesehatan sistem termasuk backup), Budi (Manajer Keuangan: keuangan, gaji, komisi, kasbon, diskon, fraud, akun & riwayat perubahan). Agen "Reputasi & Loyal" dan Laras (Manajer Marketing, dobel informasi) TIDAK dipakai.
- Agen AI hanya MEMANTAU, mengingatkan, menganalisa & melapor. Pekerjaan harian (kasir, layanan/treatment, input booking, absen, bayar/transfer, mengatur iklan, negosiasi KOL) tetap dikerjakan tim manusia; job desk WAJIB memisahkan jelas dua bagian: "Dipantau agen (nama, AI)" dan "Dikerjakan tim (manusia)" dengan peran siapa yang mengerjakan (kasir, terapis, CS, admin, Bapak).
- Agen menjawab OTOMATIS tanpa dipanggil nama (Owner, 2026-12-19: "Saya mau ai agen menjawab tanpa harus dipanggil namanya, mereka otomatis menjawab sesuai tanggungjawab dan job desk"): pesan tim tanpa @nama dijawab SATU agen yang paling cocok (kata kunci job desk AgentTeam::TOPICS, bila tidak ada kata kunci AI memilih, cadangan Sinta). Pesan pendek tanpa pertanyaan ("ok", "siap", "terima kasih") tidak dijawab. @nama tetap bisa dipakai.
- Semua agen WAJIB cerdas (Owner: "Buat semua ai agen cerdas"): keahlian setara spesialis senior per bidang (EXPERTISE), cara berpikir sama (angka vs target → penyebab → 1–3 tindakan: apa, siapa, kapan, dampak), tahu pembagian tugas seluruh tim (directory), dan ingat laporan terakhirnya sendiri saat menjawab.
- Kesiapan uji coba real = tanggung jawab Sinta (Owner: "Buat PR tersebut jadi tanggungjawab agen ai operasional… Jadi dia nanti info di grup"): AgentTeam::readiness() mengecek data simulasi, data dasar, akun, jadwal, saldo awal, Token AI, WhatsApp, backup, R2, target; Sinta memposting daftar ✓/✗ ke grup sekali sehari sampai semua wajib beres, lalu satu pesan "siap" dengan @owner.
- Setiap menu sistem WAJIB punya satu agen pemantau (AgentTeam::SCOPE). Menu baru ditambahkan ke SCOPE; Job desk agen memberi tanda bila ada menu yang belum punya penanggung jawab.
- Sinta mengawal backup: backup harian macet >2 hari atau salinan awan (R2) gagal = darurat, langsung dieskalasi dengan @owner.
- Laporan agen TIDAK lewat WhatsApp. Semua masuk ke menu **Grup Tim AI** (portal grup): Owner & tim bisa mengobrol dengan agen lewat @konten, @kol, @iklan, @operasional, @keuangan, @manajer.
- Laporan kerja: **seminggu sekali** (Senin pagi). Target tertinggal masuk laporan mingguan, bukan notifikasi harian.
- Insiden penting **wajib langsung dieskalasi ke grup** (±5 menit): fraud (oleh Manajer Keuangan) dan pelanggan kurang puas (oleh Manajer Operasional).
- Manajer Operasional mengawal SOP setiap hari (hanya bila ada pelanggaran): absen telat/tidak hadir, kasir tidak ditutup, status booking tidak diperbarui, pengingat H-1, survei gagal/keluhan belum ditangani, stok menipis.
- Kerja otomatis sistem (artikel, postingan Maps, data Apify, gagal tarik iklan) dilaporkan agen pemiliknya ke grup.
- Agen punya nama manusia + wajah kartun (SVG buatan sendiri di public/img/agents, gaya orang Indonesia; bukan inisial/ikon), tetap berlabel "AI": Disapa @nadia, @raka, @dimas, @sinta, @budi.
- Agen boleh saling berinteraksi (saling menyapa @nama minta data/bantuan), dibatasi maks 2 lompatan per rantai dan 20 balasan antar-agen per hari agar tidak berputar.
- Menu "Asisten AI" dimatikan (digantikan Grup Tim AI). Catatan deploy: file yang DIHAPUS tidak ikut terhapus di hosting, jadi halaman lama dimatikan lewat canAccess/shouldRegisterNavigation = false, bukan dihapus.
- Setiap agen punya **job desk** (Tugas, Tanggung jawab target bulanan, Batas wewenang) yang bisa diubah Owner di Grup Tim AI › Job desk agen; job desk ikut dikirim ke AI dan tampil saat agen dipilih.
- Hal PENTING yang butuh Owner: agen menulis **@owner**. Muncul di kotak "Menunggu Bapak" (badge merah di menu) sampai ditandai Selesai. Fraud penting otomatis memanggil @owner.
- Semua agen berorientasi target bulanan. Agen tidak memutuskan pengeluaran uang ("Perlu keputusan Bapak"). Data ke AI hanya agregat; nama terapis diganti kode.

## 6. Website publik
- UI tombol WA bawah dan animasinya sudah final. Jangan diubah.
- Tidak ada harga dan tidak ada formulir.
- Salon hanya di Outlet. Spa ada di Outlet dan Home Care (wanita & anak, gratis transport di Bekasi).
- Jangan menulis bahwa semua terapis wanita.
- Konten: model Asia saja; terapis dan seragam tidak tampil di frame. Tidak ada testimoni palsu, dan jangan memakai video orang lain.

## 7. Keamanan & privasi
- Sandi, token, dan API key tidak pernah dikirim lewat chat. Isinya hanya ke kolom sandi di admin.
- Jangan pernah meminta, menulis, atau mencetak isi `.env` atau kunci rahasia.
- Tes hanya dengan data palsu (`Http::fake`), tanpa memanggil Google atau AI sungguhan.
- UU PDP:
  - IP disimpan paling lama 90 hari;
  - nomor HP di data kunjungan disimpan sebagai hash;
  - ke AI hanya dikirim statistik agregat.
- Ulasan Google: tanpa imbalan dan tanpa review gating.
- Mengirim pesan WA ke pelanggan sungguhan hanya bila Owner memintanya dengan jelas.

## 5g. Menu Tutorial
- Satu menu "Tutorial" (App\Support\Tutorial + Filament page Tutorial), halaman per peran: Mulai di sini, Kasir & CS (Owner: "Cs dan kasir jadi 1 ya"), Terapis & karyawan, Admin, Marketing, Setup, Owner. Tiap orang hanya melihat halaman perannya.
- Langkah pendek + gambar layar asli dari server uji (data simulasi, public/img/tutorial/*.jpg) + tombol "Buka menu".
- Tutorial Setup (Owner: "tutorial setup… setup iklan, token dll, dengan info grafis dan link nya"): tiap setup punya info grafis alur langkah, status ✓/✗ langsung dari sistem, waktu & biaya, SATU link awal ke situs luar, dan tombol ke menu tempat menempel.
- Bila menu atau alur berubah, perbarui Tutorial dan gambar layarnya.

## 5h. Mesin 24 jam
- Owner: "mesin harus jalan 24 jam". Pekerjaan otomatis tidak boleh bergantung pada pengunjung. GitHub Actions "Mesin 24 jam" (.github/workflows/mesin.yml) mengetuk /tick tiap 30 menit; cron cPanel tiap 5 menit = cadangan (Tutorial › Setup).
- Pekerjaan otomatis baru WAJIB didaftarkan di AiWeeklyReport::terminate dan punya kunci/jadwal sendiri (aman diketuk berulang).
- Sinta melapor bila mesin tidak diketuk >3 jam (systemHealth 'mesin'); mesin juga masuk daftar kesiapan uji real.

## 5i. Ajak Teman (referral)
- Owner: "Gas kode referal, buatkan komisi khusus buat yg ngajak". Komisi pengajak = SALDO (cashback), bukan uang tunai; saldo dipakai untuk layanan berikutnya.
- Kode per pelanggan (Referral::codeFor, mis. RINA-7K3) tercetak di struk WA. Teman BARU (belum pernah ada nota lunas, cek id & nomor WA) mengisi kode di kolom "Kode voucher" kasir → diskon kunjungan pertama; kode sendiri & pelanggan lama ditolak.
- Saldo pengajak masuk saat nota teman lunas (ledger type 'referral' dengan transaction_id nota teman); nota teman batal → saldo ditarik (boleh minus). Batas komisi per pengajak per bulan.
- Pengaturan di Saldo, cashback & voucher; laporan di menu Pelanggan › Ajak Teman (dipantau Dimas, biayanya dipantau Budi).
- Cek saldo: Owner setuju pakai nomor WA. Halaman website /referal (alias /ajak-teman) berisi info program, form nomor WA (throttle 6/menit) yang menampilkan nama disingkat, saldo, kode, dan jumlah teman bulan ini. Pelanggan juga bisa ketik CEK SALDO di WA: sistem membalas langsung dari data (bukan AI), hanya untuk nomor pengirim, dan tetap jalan walau CS AI mati.
- Periode kampanye (nama, mulai, selesai, angka diskon/komisi). Lewat tanggal selesai, aturan otomatis kembali ke biasa.
- Retargeting (Owner: "jadi bahan retargeting buat repeat booking dengan wa blast"): tab "Punya saldo" di Follow-up pelanggan, untuk pelanggan bersaldo ≥ Rp 10.000 yang tidak datang ≥ 14 hari. Pesan WA berisi saldo + ajakan booking + kode Ajak Teman, dan hasilnya dicatat.
- Poin reward terpisah tidak dibuat: cashback ke saldo (Rupiah) sudah menjadi reward.


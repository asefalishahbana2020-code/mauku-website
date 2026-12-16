<x-filament-panels::page>
<style>
.gd{--g:#535E33;--gold:#A8823F;--line:rgba(83,94,51,.12);font-size:14.5px;line-height:1.7;display:flex;flex-direction:column;gap:22px}
.dark .gd{--line:rgba(255,255,255,.1)}
.gd-card{border:1px solid var(--line);border-radius:22px;padding:26px 28px;background:rgba(255,255,255,.88);box-shadow:0 1px 2px rgba(28,33,22,.04),0 14px 36px -18px rgba(28,33,22,.18)}
.dark .gd-card{background:rgba(255,255,255,.03)}
.gd-eye{font-size:10.5px;letter-spacing:.2em;text-transform:uppercase;font-weight:700;color:var(--gold)}
.gd h2{font-family:'Cormorant Garamond',Georgia,serif;font-size:28px;font-weight:600;margin:2px 0 6px;line-height:1.15}
.gd .lead{opacity:.7;margin:0 0 18px;font-size:13.5px}
.gd ol.st{counter-reset:s;list-style:none;margin:0;padding:0;display:flex;flex-direction:column;gap:14px}
.gd ol.st>li{counter-increment:s;position:relative;padding-left:46px}
.gd ol.st>li::before{content:counter(s);position:absolute;left:0;top:1px;width:30px;height:30px;border-radius:50%;display:grid;place-items:center;font-weight:700;font-size:13px;color:#F6F3EC;background:linear-gradient(135deg,#5f6b3a,#3f4826)}
.gd b.p{font-weight:600;background:rgba(83,94,51,.08);padding:1px 7px;border-radius:6px;white-space:nowrap}
.gd code.cp{display:block;margin-top:8px;padding:10px 12px;border-radius:10px;background:rgba(83,94,51,.08);word-break:break-all;font-size:12.5px;cursor:pointer;user-select:all}
.gd .tip{margin-top:16px;padding:12px 16px;border-radius:14px;background:rgba(201,168,106,.12);border:1px solid rgba(201,168,106,.3);font-size:13px}
.gd .st-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:10px}
.gd .st-i{display:flex;align-items:center;gap:10px;padding:12px 14px;border-radius:14px;border:1px solid var(--line);font-size:13px;font-weight:500}
.gd .ok,.gd .no{width:24px;height:24px;border-radius:50%;display:grid;place-items:center;font-size:12px;font-weight:800;flex:none}
.gd .ok{background:rgba(63,154,107,.16);color:#2f7d52}.gd .no{background:rgba(180,71,46,.12);color:#b4472e}
.gd a.btn{display:inline-flex;align-items:center;gap:6px;margin-top:14px;padding:9px 16px;border-radius:12px;color:#fff;font-weight:600;font-size:13px;background:linear-gradient(135deg,#5f6b3a,#3f4826);text-decoration:none}
.gd .two{display:grid;grid-template-columns:repeat(auto-fit,minmax(380px,1fr));gap:22px}
</style>
<div class="gd" x-data="{ copy(e) { navigator.clipboard.writeText(e.target.innerText.trim()); $tooltip('Disalin', { timeout: 1200 }) } }">

  <div class="gd-card">
    <div class="gd-eye">Wajib di semua iklan</div>
    <h2>Target: wanita di sekitar Bekasi</h2>
    <p class="lead">Pelanggan Mauku wanita (dan anak lewat ibunya). Iklan ke pria membuang budget.</p>
    <ol class="st">
      <li><b>Jenis kelamin</b>: <b class="p">Wanita</b> saja. Di Meta, jika memakai Advantage+ audience, tetap atur jenis kelamin di <b>kontrol audiens</b>.</li>
      <li><b>Usia</b>: <b class="p">22–45</b> (mulai dari sini, lalu lihat usia yang paling banyak booking di laporan).</li>
      <li><b>Lokasi</b>: radius <b class="p">3–8 km</b> dari store, atau kecamatan sasaran. Pilih <b>orang yang tinggal di lokasi ini</b>, bukan sekadar pernah lewat.</li>
      <li><b>Minat</b> (opsional): kehamilan, parenting, ibu, spa, kecantikan, perawatan diri.</li>
      <li><b>Materi iklan</b>: model wanita Asia, suasana tenang & privat, terapis tidak tampil, tanpa harga. Bahasa menyapa wanita (Bunda/Kak).</li>
    </ol>
  </div>

  <div class="gd-card">
    <div class="gd-eye">Status</div>
    <h2>Yang sudah terpasang</h2>
    <div class="st-grid" style="margin-top:12px">
      @foreach ($status as $l => $ok)
        <div class="st-i"><span class="{{ $ok ? 'ok' : 'no' }}">{{ $ok ? '✓' : '!' }}</span>{{ $l }}</div>
      @endforeach
    </div>
    @if ($testCode)<div class="tip">⚠️ <b>Test event code</b> Meta/TikTok masih terisi. Kosongkan lagi setelah selesai menguji.</div>@endif
    <a class="btn" href="{{ $settingsUrl }}">Buka Iklan & Leads › Pengaturan iklan →</a>
  </div>

  <div class="gd-card">
    <div class="gd-eye">Cara kerja</div>
    <h2>Yang sudah otomatis di website</h2>
    <p class="lead" style="margin-bottom:0">Bapak tidak perlu memasang kode apa pun. Cukup isi ID di admin, dan website langsung mengirim: <b>Contact</b> (Meta) dan <b>konversi Google Ads</b> setiap tombol WhatsApp diklik, <b>Purchase + nilai rupiah</b> saat lead ditandai booking, serta data kedalaman gulir dan kunjungan berkualitas. Setiap pesan WhatsApp membawa <b>kode web</b> (mis. MK-7F3K2) untuk dicocokkan di menu Leads WhatsApp.</p>
  </div>

  <div class="two">
  <div class="gd-card">
    <div class="gd-eye">Bagian A</div>
    <h2>Meta Pixel (Facebook &amp; Instagram Ads)</h2>
    <p class="lead">Butuh akun Meta Business (business.facebook.com).</p>
    <ol class="st">
      <li>Buka <b class="p">Events Manager</b> › <b class="p">Hubungkan sumber data</b> › <b class="p">Web</b> › <b class="p">Meta Pixel</b>. Beri nama, mis. "Mauku Website".</li>
      <li>Saat ditanya cara memasang, pilih <b>pasang kode sendiri</b> atau tutup saja. Kodenya sudah ada di website.</li>
      <li>Salin <b>Pixel ID</b> (angka 15–16 digit) lalu tempel di <b class="p">Iklan & Leads › Pengaturan iklan › Meta Pixel ID</b>. Simpan.</li>
      <li><b>Conversions API</b> (disarankan): di Events Manager pilih Pixel › <b class="p">Setelan</b> › <b class="p">Conversions API</b> › <b class="p">Buat token akses</b>. Salin token ke kolom <b>Conversions API – access token</b>. Simpan.</li>
      <li><b>Verifikasi domain</b>: Business Settings › <b class="p">Keamanan merek › Domain</b> › tambah:
        <code class="cp" x-on:click="copy">{{ $host }}</code>
        Pilih metode <b>tag meta</b>, salin tag <code>&lt;meta name="facebook-domain-verification" …&gt;</code> ke <b class="p">Iklan & Leads › Pengaturan iklan › Kode tambahan di &lt;head&gt;</b>, simpan, lalu klik Verifikasi.</li>
      <li><b>Uji</b>: Events Manager › <b class="p">Uji event</b>, salin kodenya (TEST…) ke kolom <b>Test event code</b>. Buka website, gulir, klik tombol WhatsApp. Harus muncul <b>PageView</b> dan <b>Contact</b> (Browser + Server, "diduplikasi"). Setelah itu <b>kosongkan</b> lagi Test event code.</li>
      <li><b>Saat membuat iklan</b>: tujuan <b>Prospek</b> (Leads), lokasi konversi <b>Situs web</b>, pilih Pixel ini, event <b>Kontak (Contact)</b>. Di level iklan › Tracking › <b>URL parameters</b> tempel:
        <code class="cp" x-on:click="copy">utm_source=facebook&amp;utm_medium=paid&amp;utm_campaign={{ '{' }}{campaign.name}}&amp;utm_term={{ '{' }}{adset.name}}&amp;utm_content={{ '{' }}{ad.name}}</code></li>
    </ol>
    <div class="tip">💡 Setelah ada ±30 booking per bulan yang ditandai di menu Leads, ganti event optimasi ke <b>Pembelian (Purchase)</b>. Meta akan mencari orang yang benar-benar booking, bukan sekadar chat.</div>
  </div>

  <div class="gd-card">
    <div class="gd-eye">Bagian B</div>
    <h2>Tag Google Ads (konversi klik WhatsApp)</h2>
    <p class="lead">Butuh akun Google Ads (ads.google.com).</p>
    <ol class="st">
      <li>Buka <b class="p">Sasaran</b> › <b class="p">Konversi</b> › <b class="p">Ringkasan</b> › <b class="p">+ Buat tindakan konversi</b> › <b class="p">Situs web</b>. Masukkan domain lalu <b>Pindai</b>:
        <code class="cp" x-on:click="copy">{{ $host }}</code></li>
      <li>Pilih <b>+ Tambahkan tindakan konversi secara manual</b>. Isi: kategori <b>Kontak</b>, nama <b>Klik WhatsApp</b>, nilai <b>Jangan gunakan nilai</b> (atau isi rata-rata, mis. 50.000), penghitungan <b>Satu</b>. Selesai.</li>
      <li>Pada pilihan pemasangan pilih <b class="p">Gunakan Google tag › Pasang sendiri</b>. Akan muncul cuplikan seperti:
        <code style="display:block;margin-top:8px;padding:10px 12px;border-radius:10px;background:rgba(83,94,51,.08);font-size:12.5px">send_to: 'AW-<b>123456789</b>/<b>AbCdEfGhIjK</b>'</code>
        Bagian sebelum garis miring (<b>AW-123456789</b>) = <b>Conversion ID</b>. Bagian setelahnya (<b>AbCdEfGhIjK</b>) = <b>Conversion label</b>.</li>
      <li>Tempel keduanya di <b class="p">Iklan & Leads › Pengaturan iklan</b>: <b>Google Ads – Conversion ID</b> dan <b>Conversion label (klik WA)</b>. Simpan. Kode tidak perlu ditempel ke website.</li>
      <li>Aktifkan <b class="p">Admin › Setelan akun › Penandaan otomatis (auto-tagging)</b>, lalu di <b>Akhiran URL final</b> tempel:
        <code class="cp" x-on:click="copy">utm_source=google&amp;utm_medium=cpc&amp;utm_campaign={_campaign}&amp;utm_term={keyword}&amp;utm_content={creative}</code></li>
      <li><b>Uji</b>: buka website, klik tombol WhatsApp. Dalam 1–3 jam status konversi berubah menjadi <b>Merekam konversi</b>. Bisa juga dicek dengan Google Tag Assistant (tagassistant.google.com).</li>
      <li><b>Booking otomatis ke Google Ads</b>: buat satu tindakan konversi lagi › <b>Impor</b> › <b>Konversi dari klik</b> bernama persis:
        <code class="cp" x-on:click="copy">{{ $offlineName }}</code>
        Lalu <b class="p">Sasaran › Upload › Jadwal › + › HTTPS</b>, tempel link ini, frekuensi <b>Setiap hari</b>:
        <code class="cp" x-on:click="copy">{{ $feed }}</code></li>
    </ol>
    <div class="tip">💡 Awalnya jadikan <b>Klik WhatsApp</b> sebagai konversi <b>Utama</b>. Setelah booking rutin masuk, jadikan <b>{{ $offlineName }}</b> Utama dan Klik WhatsApp <b>Sekunder</b>, supaya Google mengejar orang yang benar-benar booking.</div>
  </div>
  </div>

  <div class="two">
  <div class="gd-card">
    <div class="gd-eye">Bagian C</div>
    <h2>Link bio Instagram, TikTok &amp; Google Maps</h2>
    <p class="lead">Aplikasi IG dan TikTok menyembunyikan asal kunjungan, sehingga pengunjung dari bio sering tercatat "Langsung". Pakai link khusus ini supaya chat dari media sosial terhitung benar di Analitik.</p>
    <ol class="st">
      @foreach ($bio as $l => $u)
        <li><b>{{ $l }}</b>: ganti link website dengan
          <code class="cp" x-on:click="copy">{{ $u }}</code></li>
      @endforeach
    </ol>
    <div class="tip">💡 Untuk link di postingan/story tertentu, tambahkan nama konten, mis. <code>{{ url('/ig') }}?utm_content=reels-hotstone</code>, supaya terlihat konten mana yang mendatangkan chat (tabel "Per iklan / materi").</div>
  </div>

  <div class="gd-card">
    <div class="gd-eye">Bagian D</div>
    <h2>TikTok Pixel (TikTok Ads)</h2>
    <p class="lead">Butuh akun TikTok Ads Manager (ads.tiktok.com).</p>
    <ol class="st">
      <li>Buka <b class="p">Tools</b> › <b class="p">Events Manager</b> › <b class="p">Connect data source</b> › <b class="p">Web</b>. Masukkan domain:
        <code class="cp" x-on:click="copy">{{ $host }}</code></li>
      <li>Pilih <b>Manual setup</b> › <b>TikTok Pixel + Events API</b>. Tidak perlu menempel kode, kodenya sudah ada di website.</li>
      <li>Salin <b>Pixel ID</b> (huruf + angka, mis. C1ABC…) ke <b class="p">Iklan & Leads › Pengaturan iklan › TikTok Pixel ID</b>.</li>
      <li>Di Pixel tersebut › <b class="p">Settings</b> › <b class="p">Events API</b> › <b class="p">Generate access token</b>. Salin ke kolom <b>Events API – access token</b>. Simpan.</li>
      <li><b>Uji</b>: tab <b class="p">Test events</b>, salin kodenya ke <b>Test event code</b>, buka website dan klik tombol WhatsApp. Harus muncul <b>Contact</b> (Browser + Server). Lalu kosongkan lagi.</li>
      <li><b>Saat membuat iklan</b>: tujuan <b>Lead generation</b> atau <b>Website conversions</b>, event optimasi <b>Contact</b>. Di level iklan, isi <b>URL parameters</b>:
        <code class="cp" x-on:click="copy">utm_source=tiktok&amp;utm_medium=paid&amp;utm_campaign=__CAMPAIGN_NAME__&amp;utm_term=__AID_NAME__&amp;utm_content=__CID_NAME__</code></li>
    </ol>
    <div class="tip">💡 Booking yang ditandai di menu Leads WhatsApp otomatis dikirim ke TikTok sebagai <b>Purchase</b> + nilai rupiah. Setelah booking rutin masuk, ganti event optimasi ke Purchase.</div>
  </div>
  </div>

  <div class="gd-card">
    <div class="gd-eye">Setiap hari</div>
    <h2>Kebiasaan admin supaya iklan makin pintar</h2>
    <ol class="st">
      <li>Saat ada chat WhatsApp masuk, lihat <b>Kode web</b> di pesan pelanggan (mis. MK-7F3K2).</li>
      <li>Setelah pelanggan booking/bayar, buka <a href="{{ $leadsUrl }}" style="color:#535E33;font-weight:600">Leads WhatsApp</a>, cari kodenya, klik <b>Jadi booking</b>, isi nilai rupiah.</li>
      <li>Selesai. Data booking terkirim ke Meta saat itu juga, dan ke Google Ads lewat jadwal harian. Hasilnya bisa dilihat di <b>Analitik iklan</b>.</li>
    </ol>
  </div>
</div>
</x-filament-panels::page>

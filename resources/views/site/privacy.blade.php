@php
    $brand = $site->get('brand_name', 'Mauku');
    $fav = $site->img($site->get('favicon')) ?? $site->img($site->get('logo'));
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Kebijakan Privasi · {{ $brand }}</title>
<meta name="robots" content="noindex, follow">
<link rel="canonical" href="{{ url('/kebijakan-privasi') }}">
@if ($site->get('gsc_verification'))<meta name="google-site-verification" content="{{ $site->get('gsc_verification') }}">@endif
@include('site.partials.tracking-head')
@if ($fav)<link rel="icon" href="{{ $fav }}">@endif
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="{{ $site->fontsUrl() }}">
<style>
:root{--c1:{{ $site->get('color_primary') }};--bg:{{ $site->get('color_bg') }};--ink:{{ $site->get('color_dark') }};
  --fh:'{{ $site->get('font_heading') }}',Georgia,serif;--fb:'{{ $site->get('font_body') }}',system-ui,sans-serif}
*{box-sizing:border-box}
body{margin:0;background:var(--bg);color:var(--ink);font:16px/1.75 var(--fb)}
main{max-width:760px;margin:0 auto;padding:56px 22px 80px}
a{color:var(--c1)}
.back{display:inline-flex;gap:8px;align-items:center;font-size:14px;font-weight:600;text-decoration:none;margin-bottom:28px}
h1{font:500 clamp(34px,6vw,48px)/1.1 var(--fh);margin:0 0 8px}
h2{font:600 24px/1.25 var(--fh);margin:36px 0 8px}
.meta{font-size:13px;opacity:.65;margin:0 0 28px}
ul{padding-left:20px}li{margin-bottom:6px}
</style>
</head>
<body>
<main>
  <a class="back" href="{{ url('/') }}">← Kembali ke {{ $brand }}</a>
  <h1>Kebijakan Privasi</h1>
  <p class="meta">Berlaku untuk website {{ request()->getHost() }} · diperbarui {{ \Illuminate\Support\Carbon::parse('2026-12-12')->translatedFormat('d F Y') }}</p>

  <p>{{ $brand }} menghargai privasi Anda. Halaman ini menjelaskan data apa yang kami kumpulkan saat Anda membuka website ini, untuk apa, dan berapa lama disimpan, sesuai Undang-Undang No. 27 Tahun 2022 tentang Pelindungan Data Pribadi (UU PDP).</p>

  <h2>Data yang kami kumpulkan</h2>
  <ul>
    <li><b>Data kunjungan:</b> halaman yang dibuka, seberapa jauh halaman digulir, lama kunjungan, bagian yang dilihat, dan tombol yang diklik.</li>
    <li><b>Asal kunjungan:</b> situs perujuk dan parameter iklan (misalnya nama kampanye, ID klik Google/Meta).</li>
    <li><b>Data teknis:</b> alamat IP, jenis perangkat dan browser. Dari alamat IP kami memperkirakan kota/provinsi (tidak akurat dan tidak menunjukkan alamat rumah).</li>
    <li><b>Kode web di pesan WhatsApp:</b> saat Anda menekan tombol WhatsApp, pesan berisi kode singkat (mis. MK-7F3K2) agar kami tahu chat berasal dari website.</li>
    <li><b>Cookie / penyimpanan browser:</b> ID pengunjung acak, serta cookie Google dan Meta bila layanan tersebut aktif.</li>
  </ul>
  <p>Kami <b>tidak</b> meminta nama, email, atau nomor telepon di website ini. Percakapan WhatsApp diatur oleh kebijakan privasi WhatsApp.</p>

  <h2>Untuk apa data dipakai</h2>
  <ul>
    <li>Memahami bagian website yang berguna dan memperbaikinya.</li>
    <li>Mengukur iklan: iklan mana yang mendatangkan pelanggan, agar biaya iklan tepat sasaran.</li>
    <li>Mencegah penyalahgunaan, misalnya klik iklan palsu berulang.</li>
  </ul>

  <h2>Pihak lain</h2>
  <p>Bila diaktifkan, data kunjungan dan konversi (tanpa nama Anda) dikirim ke <b>Google</b> (Analytics, Ads) dan <b>Meta</b> (Facebook/Instagram) untuk pengukuran dan optimasi iklan. Nomor telepon tidak pernah dikirim dalam bentuk asli, hanya dalam bentuk acak (hash). Data tidak dijual kepada siapa pun.</p>

  <h2>Lama penyimpanan</h2>
  <ul>
    <li>Alamat IP dan data browser dihapus otomatis setelah <b>90 hari</b>.</li>
    <li>Statistik kunjungan tanpa IP disimpan maksimal sekitar 2 tahun, untuk perbandingan dari tahun ke tahun.</li>
  </ul>

  <h2>Hak Anda</h2>
  <p>Anda dapat menolak cookie lewat pengaturan browser atau memakai mode penyamaran. Untuk bertanya, meminta akses, atau penghapusan data, hubungi kami @if ($site->get('phone'))di <a href="{{ $site->telUrl() }}">{{ $site->get('phone') }}</a> @endif atau datang ke {{ $site->get('address') }}.</p>

  <p style="margin-top:40px;font-size:12px;opacity:.6">Perkiraan lokasi memakai <a href="https://db-ip.com" rel="noopener" target="_blank">IP Geolocation by DB-IP</a> (CC BY 4.0).</p>
</main>
<script src="{{ asset('js/site.js') }}?v={{ filemtime(public_path('js/site.js')) }}" defer></script>
</body>
</html>

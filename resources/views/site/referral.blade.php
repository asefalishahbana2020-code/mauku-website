@php
    use App\Services\Erp\Referral;
    $brand = $site->get('brand_name', 'Mauku');
    $fav = $site->img($site->get('favicon')) ?? $site->img($site->get('logo'));
    $on = Referral::enabled();
    $camp = $on ? Referral::campaign() : null;
    $friend = Referral::label('friend');
    $reward = Referral::label('reward').(Referral::cfg('erp_ref_reward_type') === 'persen' ? ' dari nota teman' : '');
    $min = (int) Referral::cfg('erp_ref_min_spend');
    $max = (int) Referral::cfg('erp_ref_month_max');
    $rp = fn ($v) => 'Rp '.number_format((int) $v, 0, ',', '.');
    $tgl = fn ($d) => \Illuminate\Support\Carbon::parse($d)->translatedFormat('j F Y');
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Ajak Teman, Dapat Saldo · {{ $brand }}</title>
<meta name="description" content="Program Ajak Teman {{ $brand }}: teman baru dapat diskon kunjungan pertama, Kakak dapat saldo untuk perawatan berikutnya. Cek saldo cukup dengan nomor WhatsApp.">
<meta name="robots" content="{{ $on ? 'index, follow' : 'noindex, follow' }}">
<link rel="canonical" href="{{ url('/referal') }}">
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
body{margin:0;background:var(--bg);color:var(--ink);font:16px/1.7 var(--fb)}
main{max-width:820px;margin:0 auto;padding:48px 20px 80px}
a{color:var(--c1)}
.back{display:inline-flex;gap:8px;align-items:center;font-size:14px;font-weight:600;text-decoration:none;margin-bottom:24px}
h1{font:500 clamp(34px,6vw,50px)/1.1 var(--fh);margin:0 0 10px}
h2{font:600 clamp(22px,3.5vw,28px)/1.25 var(--fh);margin:44px 0 14px}
.lead{font-size:18px;opacity:.85;margin:0 0 22px}
.camp{background:var(--c1);color:#fff;border-radius:16px;padding:14px 18px;margin:0 0 22px;font-weight:600}
.camp small{display:block;font-weight:400;opacity:.9}
.off{border:1px dashed currentColor;border-radius:16px;padding:14px 18px;opacity:.8}
.gift{display:grid;grid-template-columns:1fr 1fr;gap:14px}
.card{background:#fff;border-radius:18px;padding:20px;box-shadow:0 1px 2px rgba(0,0,0,.05),0 8px 24px rgba(0,0,0,.05)}
.card .k{font-size:13px;text-transform:uppercase;letter-spacing:.06em;opacity:.65;font-weight:600}
.card .v{font:600 clamp(26px,5vw,34px)/1.15 var(--fh);color:var(--c1);margin:4px 0}
.card p{margin:0;font-size:14px;opacity:.8}
.steps{display:grid;grid-template-columns:repeat(4,1fr);gap:12px;counter-reset:s}
.step{background:#fff;border-radius:16px;padding:18px 16px;position:relative}
.step:before{counter-increment:s;content:counter(s);display:grid;place-items:center;width:34px;height:34px;border-radius:50%;background:var(--c1);color:#fff;font-weight:700;margin-bottom:8px}
.step b{display:block;margin-bottom:2px}
.step span{font-size:14px;opacity:.8}
.check{background:#fff;border-radius:20px;padding:22px}
.check form{display:flex;gap:10px;flex-wrap:wrap}
.check input{flex:1 1 220px;font:inherit;font-size:17px;padding:13px 16px;border:1.5px solid rgba(0,0,0,.15);border-radius:12px;background:#fff;color:inherit}
.check input:focus{outline:none;border-color:var(--c1)}
.btn{font:inherit;font-weight:700;border:0;border-radius:12px;padding:13px 22px;background:var(--c1);color:#fff;cursor:pointer;text-decoration:none;display:inline-flex;align-items:center;gap:8px}
.btn.ghost{background:transparent;color:var(--c1);border:1.5px solid var(--c1)}
.note{font-size:13px;opacity:.65;margin:10px 0 0}
.res{margin-top:16px;border-radius:16px;padding:18px;background:var(--bg)}
.res .row{display:flex;justify-content:space-between;align-items:center;gap:12px;padding:8px 0;border-bottom:1px solid rgba(0,0,0,.07)}
.res .row:last-of-type{border-bottom:0}
.res .row>b{white-space:nowrap}
.res .big{font:600 26px/1.2 var(--fh);color:var(--c1)}
.code{font:700 22px/1 ui-monospace,Menlo,monospace;letter-spacing:.08em}
.err{color:#b42318;font-weight:600}
ul{padding-left:20px}li{margin-bottom:6px}
.wa{margin-top:14px}
@media (max-width:680px){.steps{grid-template-columns:1fr 1fr}.gift{grid-template-columns:1fr}}
</style>
</head>
<body>
<main>
  <a class="back" href="{{ url('/') }}">← Kembali ke {{ $brand }}</a>
  <h1>Ajak Teman, dapat saldo</h1>
  <p class="lead">Ajak teman perawatan di {{ $brand }}. Teman dapat diskon kunjungan pertama, Kakak dapat saldo untuk perawatan berikutnya.</p>

  @if ($camp)
    <div class="camp">🎉 {{ $camp['name'] }}<small>Berlaku {{ $tgl($camp['from']) }} – {{ $tgl($camp['to']) }}</small></div>
  @endif

  @if ($on)
    <div class="gift">
      <div class="card"><div class="k">Teman baru dapat</div><div class="v">Diskon {{ $friend }}</div><p>Kunjungan pertama{{ $min ? ', min. belanja '.$rp($min) : '' }}.</p></div>
      <div class="card"><div class="k">Kakak dapat</div><div class="v">Saldo {{ $reward }}</div><p>Per teman{{ $max ? ', maks. '.$max.' teman per bulan' : '' }}. Dipakai untuk perawatan berikutnya.</p></div>
    </div>

    <h2>Caranya</h2>
    <div class="steps">
      <div class="step"><b>Ambil kode</b><span>Kode Ajak Teman ada di struk WhatsApp, atau cek di bawah.</span></div>
      <div class="step"><b>Bagikan</b><span>Kirim kode ke teman yang belum pernah ke {{ $brand }}.</span></div>
      <div class="step"><b>Teman datang</b><span>Teman sebut kode di kasir dan dapat diskon.</span></div>
      <div class="step"><b>Saldo masuk</b><span>Setelah nota teman lunas, saldo Kakak bertambah.</span></div>
    </div>
  @else
    <p class="off">Program Ajak Teman sedang tidak berjalan. Saldo Kakak tetap bisa dicek di bawah.</p>
  @endif

  <h2 id="cek">Cek saldo & kode saya</h2>
  <div class="check">
    <form method="post" action="{{ url('/referal') }}#cek">
      @csrf
      <input type="tel" name="hp" inputmode="numeric" autocomplete="tel" placeholder="Nomor WhatsApp, mis. 0812xxxxxxx" value="{{ $result['hp'] ?? '' }}" required maxlength="20">
      <button class="btn" type="submit">Cek saldo</button>
    </form>
    <p class="note">Masukkan nomor WhatsApp yang dipakai saat datang ke {{ $brand }}.</p>

    @if ($result)
      <div class="res">
        @if (! empty($result['error']))
          <p class="err" style="margin:0">{{ $result['error'] }}</p>
        @elseif (! empty($result['none']))
          <p style="margin:0">Nomor ini belum terdaftar sebagai pelanggan {{ $brand }}.@if ($on) Untuk kunjungan pertama, minta Kode Ajak Teman dari teman yang sudah pernah datang dan dapatkan diskon {{ $friend }}.@endif</p>
        @else
          <p style="margin:0 0 6px">Halo Kak <b>{{ $result['name'] }}</b> 🌿</p>
          <div class="row"><span>Saldo</span><span class="big">{{ $rp($result['saldo']) }}</span></div>
          @if ($result['code'])
            <div class="row"><span>Kode Ajak Teman</span><span class="code">{{ $result['code'] }}</span></div>
            <div class="row"><span>Teman diajak bulan ini</span><b>{{ $result['friends'] }} orang · {{ $rp($result['earned']) }}</b></div>
            <a class="btn ghost wa" href="https://wa.me/?text={{ rawurlencode('Yuk perawatan di '.$brand.'! Sebut kode '.$result['code'].' di kasir, kamu dapat diskon '.$friend.' untuk kunjungan pertama. Info: '.url('/referal')) }}" target="_blank" rel="noopener">Bagikan kode ke teman via WhatsApp</a>
          @endif
        @endif
      </div>
    @endif
  </div>

  <h2>Ketentuan</h2>
  <ul>
    <li>Diskon hanya untuk teman <b>baru</b> (belum pernah bertransaksi di {{ $brand }}), satu kali.</li>
    <li>Kode tidak bisa dipakai oleh pemilik kode sendiri.</li>
    <li>Saldo bukan uang tunai, tidak bisa ditukar uang, dan dipakai untuk membayar perawatan.</li>
    <li>Saldo masuk setelah nota teman lunas. Bila nota teman dibatalkan, saldo ikut ditarik.</li>
    <li>Berlaku di Outlet dan Home Care.</li>
  </ul>
  <p class="note">Ada pertanyaan? <a href="{{ $site->waUrl('Halo, saya mau tanya program Ajak Teman') }}" target="_blank" rel="noopener">Chat kami di WhatsApp</a>.</p>
</main>
<script src="{{ asset('js/site.js') }}?v={{ filemtime(public_path('js/site.js')) }}" defer></script>
</body>
</html>

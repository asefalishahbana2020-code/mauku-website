@php
    $brand = $site->get('brand_name', 'Mauku');
    $title = $site->get('seo_title', $brand);
    $desc = $site->get('seo_description', '');
    $og = $site->img($site->get('og_image')) ?? $site->img($site->get('hero_image'));
    $fav = $site->img($site->get('favicon')) ?? $site->img($site->get('logo'));
    $wafg = $site->waFg();
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $title }}</title>
<meta name="description" content="{{ $desc }}">
<link rel="canonical" href="{{ url('/') }}">
<meta property="og:type" content="website">
<meta property="og:site_name" content="{{ $brand }}">
<meta property="og:title" content="{{ $title }}">
<meta property="og:description" content="{{ $desc }}">
<meta property="og:url" content="{{ url('/') }}">
@if ($og)<meta property="og:image" content="{{ $og }}">@endif
<meta name="twitter:card" content="summary_large_image">
@if ($fav)<link rel="icon" href="{{ $fav }}">@endif
<meta name="theme-color" content="{{ $site->get('color_primary') }}">
@if ($site->youtubeId())
<link rel="preconnect" href="https://www.youtube-nocookie.com">
<link rel="preconnect" href="https://www.youtube.com">
<link rel="preconnect" href="https://i.ytimg.com">
<link rel="preconnect" href="https://www.google.com">
@endif
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="{{ $site->fontsUrl() }}">
<link rel="stylesheet" href="{{ asset('css/site.css') }}?v={{ filemtime(public_path('css/site.css')) }}">
<style>
:root{
  --c1:{{ $site->get('color_primary') }};--c2:{{ $site->get('color_accent') }};--bg:{{ $site->get('color_bg') }};--ink:{{ $site->get('color_dark') }};
  --wa:{{ $site->get('color_wa') }};--wafg:{{ $wafg }};
  --fh:'{{ $site->get('font_heading') }}',Georgia,serif;--fb:'{{ $site->get('font_body') }}',system-ui,sans-serif;
}
</style>
<script type="application/ld+json">{!! json_encode(array_filter([
    '@context' => 'https://schema.org',
    '@type' => 'DaySpa',
    'name' => $brand.' '.$site->get('tagline'),
    'description' => $desc,
    'url' => url('/'),
    'image' => $og,
    'telephone' => $site->get('phone'),
    'address' => ['@type' => 'PostalAddress', 'streetAddress' => $site->get('address'), 'addressLocality' => $site->get('city'), 'addressCountry' => 'ID'],
    'areaServed' => $site->get('home_care_area'),
    'sameAs' => array_values(array_filter([
        $site->handle('instagram') ? 'https://instagram.com/'.$site->handle('instagram') : null,
        $site->handle('tiktok') ? 'https://www.tiktok.com/@'.$site->handle('tiktok') : null,
    ])),
]), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@include('site.partials.tracking-head')
</head>
<body>
@if ($site->get('gtm_id'))
<noscript><iframe src="https://www.googletagmanager.com/ns.html?id={{ $site->get('gtm_id') }}" height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>
@endif
<a class="skip" href="#konten">Langsung ke konten</a>

@include('site.sections.header')

<main id="konten">
@foreach ($site->sections() as $key)
    @include('site.sections.'.$key)
@endforeach
</main>

@include('site.sections.footer')

<div class="bar">
  <a href="#top" class="to-top" aria-label="Kembali ke atas" title="Kembali ke atas">@include('site.partials.icon', ['name' => 'arrow-up', 'size' => 26, 'stroke' => 2])</a>
  <div class="wa-hi" role="status" aria-live="polite" hidden>
    <button type="button" class="wa-hi__x" aria-label="Tutup sapaan">@include('site.partials.icon', ['name' => 'close', 'size' => 14])</button>
    <div class="wa-hi__av">@if ($site->get('favicon'))<img src="{{ $site->img($site->get('favicon')) }}" alt="">@else{{ mb_substr($site->get('brand_name'), 0, 1) }}@endif</div>
    <div class="wa-hi__body">
      <strong>Admin {{ $site->get('brand_name') }} <span class="wa-hi__on">online</span></strong>
      <span class="wa-hi__dots" aria-hidden="true"><i></i><i></i><i></i></span>
      <p class="wa-hi__txt">Halo Kak 👋 Ada yang bisa kami bantu? Silakan konsultasi, tekan tombol WhatsApp di bawah ya.</p>
    </div>
  </div>
  <a class="btn-wa" href="{{ $site->waUrl() }}" target="_blank" rel="noopener" data-wa="bar_bawah">
    <span class="btn-wa__hand" aria-hidden="true">👋</span>
    <span class="btn-wa__tap" aria-hidden="true"><i class="btn-wa__ripple"></i><b>👇</b></span>
    <span class="btn-wa__t">{{ $site->get('wa_button_text') }}</span>
    @if ($site->waSubtext())<span class="btn-wa__s">{{ $site->waSubtext() }}</span>@endif
  </a>
</div>

<script src="{{ asset('js/site.js') }}?v={{ filemtime(public_path('js/site.js')) }}" defer></script>
</body>
</html>

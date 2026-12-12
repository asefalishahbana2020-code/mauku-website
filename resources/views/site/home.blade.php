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
@if ($site->get('gsc_verification'))<meta name="google-site-verification" content="{{ $site->get('gsc_verification') }}">@endif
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
    <span class="btn-wa__ic" aria-hidden="true"><svg viewBox="0 0 24 24" width="24" height="24" fill="currentColor"><path d="M12.04 2C6.58 2 2.13 6.45 2.13 11.91c0 1.75.46 3.45 1.32 4.95L2.05 22l5.25-1.38a9.9 9.9 0 0 0 4.74 1.21h.01c5.46 0 9.9-4.45 9.9-9.91 0-2.65-1.03-5.14-2.9-7.01A9.85 9.85 0 0 0 12.04 2Zm0 18.15h-.01a8.2 8.2 0 0 1-4.19-1.15l-.3-.18-3.12.82.83-3.04-.2-.31a8.23 8.23 0 0 1-1.26-4.38c0-4.54 3.7-8.24 8.25-8.24 2.2 0 4.27.86 5.83 2.42a8.18 8.18 0 0 1 2.41 5.83c0 4.54-3.7 8.23-8.24 8.23Zm4.52-6.16c-.25-.12-1.47-.72-1.7-.81-.23-.08-.39-.12-.56.13-.17.24-.64.8-.79.97-.14.16-.29.18-.54.06-.25-.12-1.05-.39-1.99-1.23-.74-.66-1.23-1.47-1.38-1.72-.14-.25-.01-.38.11-.5.11-.11.25-.29.37-.43.12-.15.16-.25.25-.41.08-.17.04-.31-.02-.43-.06-.13-.56-1.34-.76-1.84-.2-.48-.41-.42-.56-.43h-.48a.92.92 0 0 0-.66.31c-.23.25-.87.85-.87 2.07 0 1.22.89 2.4 1.01 2.56.12.17 1.75 2.67 4.23 3.74.59.26 1.05.41 1.41.52.59.19 1.13.16 1.56.1.48-.07 1.47-.6 1.67-1.18.21-.58.21-1.07.15-1.18-.06-.1-.23-.16-.48-.29Z"/></svg></span>
    <span class="btn-wa__tx">
      <span class="btn-wa__t">{{ $site->get('wa_button_text') }}</span>
      @if ($site->waSubtext())<span class="btn-wa__s"><i class="btn-wa__dot"></i>{{ $site->waSubtext() }}</span>@endif
    </span>
    <span class="btn-wa__go" aria-hidden="true"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M7 17 17 7M8 7h9v9"/></svg></span>
  </a>
</div>

<script src="{{ asset('js/site.js') }}?v={{ filemtime(public_path('js/site.js')) }}" defer></script>
</body>
</html>

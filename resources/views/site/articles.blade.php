@php
    $brand = $site->get('brand_name', 'Mauku');
    $og = $site->img($site->get('og_image')) ?? $site->img($site->get('hero_image'));
    $title = 'Artikel Salon & Spa '.($site->get('city') ?: 'Bekasi').' | '.$site->get('brand_name', 'Mauku');
    $desc = 'Tips perawatan, pijat, spa, dan salon untuk wanita & anak dari '.$site->get('brand_name', 'Mauku').' di '.($site->get('city') ?: 'Bekasi').'.';
    $fav = $site->img($site->get('favicon')) ?? $site->img($site->get('logo'));
    $wafg = $site->waFg();
@endphp
<!DOCTYPE html>
<html lang="id" class="{{ \App\Support\WebTheme::htmlClass() }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $title }}</title>
<meta name="description" content="{{ $desc }}">
@if ($site->get('gsc_verification'))<meta name="google-site-verification" content="{{ $site->get('gsc_verification') }}">@endif
<link rel="canonical" href="{{ url('/artikel') }}">
<meta property="og:type" content="article">
<meta property="og:site_name" content="{{ $brand }}">
<meta property="og:title" content="{{ $title }}">
<meta property="og:description" content="{{ $desc }}">
<meta property="og:url" content="{{ url('/artikel') }}">
@if ($og)<meta property="og:image" content="{{ $og }}">
<meta name="twitter:card" content="summary_large_image">@endif
@if ($fav)<link rel="icon" href="{{ $fav }}">@endif
<meta name="theme-color" content="{{ $site->get('color_primary') }}">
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
.ar-crumb{font-size:13px;opacity:.65;margin:0 0 14px}.ar-crumb a{color:inherit}
.al-hero h1{font-family:var(--fh);font-weight:600;font-size:clamp(34px,5.2vw,58px);line-height:1.08;margin:0 0 12px}
.al-hero p{max-width:60ch;line-height:1.7;opacity:.8;margin:0}
.al-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:clamp(16px,2.4vw,26px)}
.al-card{display:flex;flex-direction:column;border-radius:22px;overflow:hidden;background:color-mix(in srgb,#fff 70%,transparent);border:1px solid color-mix(in srgb,var(--ink) 10%,transparent);text-decoration:none;color:inherit;transition:transform .25s ease,box-shadow .25s ease}
.al-card:hover{transform:translateY(-3px);box-shadow:0 14px 30px color-mix(in srgb,var(--ink) 12%,transparent)}
.al-card img{display:block;width:100%;aspect-ratio:16/9;object-fit:cover;background:color-mix(in srgb,var(--c1) 12%,transparent)}
.al-card div{padding:18px 20px 22px;display:grid;gap:8px}
.al-card h2{font-family:var(--fh);font-weight:600;font-size:22px;line-height:1.2;margin:0}
.al-card p{margin:0;font-size:14.5px;line-height:1.6;opacity:.75}
.al-card small{font-size:12.5px;opacity:.55}
.al-empty{opacity:.7}
/* Tombol WhatsApp: desain final, sama di semua tema website */
.bar{--ink:{{ $site->get('color_dark') }};--bg:{{ $site->get('color_bg') }};--c1:{{ $site->get('color_primary') }};--c2:{{ $site->get('color_accent') }};--fh:'{{ $site->get('font_heading') }}',Georgia,serif;--fb:'{{ $site->get('font_body') }}',system-ui,sans-serif;font-family:var(--fb)}
</style>
{!! \App\Support\WebTheme::head() !!}
<script type="application/ld+json">{!! json_encode(['@context' => 'https://schema.org', '@graph' => [
    ['@type' => 'CollectionPage', 'name' => 'Artikel', 'url' => url('/artikel'), 'description' => $desc, 'hasPart' => $items->map(fn ($a) => ['@type' => 'BlogPosting', 'headline' => $a->h1, 'url' => $a->url()])->values()],
    ['@type' => 'BreadcrumbList', 'itemListElement' => [['@type' => 'ListItem', 'position' => 1, 'name' => 'Beranda', 'item' => url('/')], ['@type' => 'ListItem', 'position' => 2, 'name' => 'Artikel', 'item' => url('/artikel')]]],
]], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@include('site.partials.tracking-head')
</head>
<body>
@if ($site->get('gtm_id'))
<noscript><iframe src="https://www.googletagmanager.com/ns.html?id={{ $site->get('gtm_id') }}" height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>
@endif
<a class="skip" href="#konten">Langsung ke konten</a>
@include('site.sections.header', ['anchorBase' => url('/').'/'])

<main id="konten">
  <section class="sec al-hero" style="padding-bottom:clamp(20px,3vw,32px)">
    <div class="wrap">
      <nav class="ar-crumb" aria-label="Breadcrumb"><a href="{{ url('/') }}">Beranda</a> › Artikel</nav>
      <h1>Artikel</h1>
      <p>{{ $desc }}</p>
    </div>
  </section>
  <section class="sec" style="padding-top:0">
    <div class="wrap">
      @if ($items->isEmpty())
        <p class="al-empty">Artikel segera hadir.</p>
      @else
        <div class="al-grid">
          @foreach ($items as $a)
            <a class="al-card" href="{{ $a->url() }}">
              @if ($a->image)<img src="{{ $site->img($a->image) }}" alt="{{ $a->keyword }}" loading="lazy" width="640" height="360">@endif
              <div>
                <h2>{{ $a->h1 }}</h2>
                <p>{{ \Illuminate\Support\Str::limit($a->meta_description, 150) }}</p>
                @if ($a->published_at)<small>{{ $a->published_at->translatedFormat('d M Y') }}</small>@endif
              </div>
            </a>
          @endforeach
        </div>
      @endif
    </div>
  </section>
</main>

@include('site.sections.footer', ['anchorBase' => url('/').'/'])
@include('site.partials.wa-bar', ['waHref' => $site->waUrl()])
<script src="{{ asset('js/site.js') }}?v={{ filemtime(public_path('js/site.js')) }}" defer></script>
</body>
</html>

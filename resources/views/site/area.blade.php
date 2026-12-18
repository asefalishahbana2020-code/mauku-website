@php
    $brand = $site->get('brand_name', 'Mauku');
    $photo = $site->img($page->image);
    $og = $photo ?? $site->img($site->get('og_image')) ?? $site->img($site->get('hero_image'));
    $fav = $site->img($site->get('favicon')) ?? $site->img($site->get('logo'));
    $wafg = $site->waFg();
    $paras = fn ($t) => collect(preg_split('/\n\s*\n/', trim((string) $t)))->filter()->map(fn ($p) => '<p>'.nl2br(e(trim($p))).'</p>')->implode('');
    $draft = $page->status !== 'published';
@endphp
<!DOCTYPE html>
<html lang="id" class="{{ \App\Support\WebTheme::htmlClass() }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $page->title }}</title>
<meta name="description" content="{{ $page->meta_description }}">
@if ($draft)<meta name="robots" content="noindex, nofollow">@endif
@if ($site->get('gsc_verification'))<meta name="google-site-verification" content="{{ $site->get('gsc_verification') }}">@endif
<link rel="canonical" href="{{ $page->url() }}">
<meta property="og:type" content="article">
<meta property="og:site_name" content="{{ $brand }}">
<meta property="og:title" content="{{ $page->title }}">
<meta property="og:description" content="{{ $page->meta_description }}">
<meta property="og:url" content="{{ $page->url() }}">
@if ($og)<meta property="og:image" content="{{ $og }}">@if ($photo)<meta property="og:image:alt" content="{{ $page->keyword }}">@endif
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
.sec.ar-hero{padding-top:clamp(36px,6vw,80px);padding-bottom:clamp(20px,3vw,36px)}
.ar-crumb{font-size:13px;opacity:.65;margin:0 0 14px}.ar-crumb a{color:inherit}
.ar-hero h1{font-family:var(--fh);font-weight:600;font-size:clamp(34px,5.2vw,58px);line-height:1.08;margin:0 0 18px;max-width:20ch}
.ar-lead{max-width:68ch;font-size:clamp(16px,1.6vw,18px);line-height:1.75}.ar-lead p{margin:0 0 14px}
.ar-chips{display:flex;flex-wrap:wrap;gap:8px;margin-top:18px}.ar-chips span{padding:7px 14px;border-radius:999px;background:color-mix(in srgb,var(--c1) 10%,transparent);font-size:13.5px;font-weight:600}
.ar-body{display:grid;gap:clamp(26px,4vw,40px);max-width:760px}
.ar-photo{margin:18px 0 6px}.ar-photo img{display:block;width:100%;max-height:420px;object-fit:cover;border-radius:20px}
.ar-body h3{font-family:var(--fh);font-weight:600;font-size:clamp(19px,2.2vw,23px);line-height:1.25;margin:22px 0 8px}
.ar-body h2{font-family:var(--fh);font-weight:600;font-size:clamp(26px,3.2vw,36px);line-height:1.15;margin:0 0 12px}
.ar-body p{margin:0 0 14px;line-height:1.8;font-size:16.5px}
.ar-links{display:flex;flex-wrap:wrap;gap:10px}.ar-links a{padding:9px 16px;border-radius:999px;border:1px solid color-mix(in srgb,var(--ink) 15%,transparent);text-decoration:none;color:inherit;font-size:14px;font-weight:600}
.ar-draft{position:sticky;top:0;z-index:60;background:#C98A1E;color:#fff;text-align:center;padding:8px 12px;font:600 13px var(--fb)}
/* Tombol WhatsApp: desain final, sama di semua tema website */
.bar{--ink:{{ $site->get('color_dark') }};--bg:{{ $site->get('color_bg') }};--c1:{{ $site->get('color_primary') }};--c2:{{ $site->get('color_accent') }};--fh:'{{ $site->get('font_heading') }}',Georgia,serif;--fb:'{{ $site->get('font_body') }}',system-ui,sans-serif;font-family:var(--fb)}
</style>
{!! \App\Support\WebTheme::head() !!}
<script type="application/ld+json">{!! json_encode(['@context' => 'https://schema.org', '@graph' => array_values(array_filter([
    array_filter(['@type' => 'DaySpa', 'name' => $brand.' '.$site->get('tagline'), 'url' => url('/'), 'image' => $og, 'telephone' => $site->get('phone'),
        'address' => ['@type' => 'PostalAddress', 'streetAddress' => $site->get('address'), 'addressLocality' => $site->get('city'), 'addressCountry' => 'ID'],
        'areaServed' => array_values(array_filter([$page->area, $page->branch]))]),
    array_filter(['@type' => 'BlogPosting', 'headline' => $page->h1, 'url' => $page->url(), 'description' => $page->meta_description, 'image' => $photo,
        'datePublished' => $page->published_at?->toAtomString(), 'dateModified' => $page->updated_at?->toAtomString(), 'inLanguage' => 'id-ID',
        'author' => ['@type' => 'Organization', 'name' => $brand], 'publisher' => ['@type' => 'Organization', 'name' => $brand]]),
    ['@type' => 'BreadcrumbList', 'itemListElement' => [['@type' => 'ListItem', 'position' => 1, 'name' => 'Beranda', 'item' => url('/')], ['@type' => 'ListItem', 'position' => 2, 'name' => 'Artikel', 'item' => url('/artikel')], ['@type' => 'ListItem', 'position' => 3, 'name' => $page->h1, 'item' => $page->url()]]],
    $page->faqs ? ['@type' => 'FAQPage', 'mainEntity' => collect($page->faqs)->map(fn ($f) => ['@type' => 'Question', 'name' => $f['q'], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f['a']]])->values()] : null,
]))], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@include('site.partials.tracking-head')
</head>
<body>
@if ($site->get('gtm_id'))
<noscript><iframe src="https://www.googletagmanager.com/ns.html?id={{ $site->get('gtm_id') }}" height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>
@endif
@if ($draft)<div class="ar-draft">Pratinjau draft: halaman ini belum tampil untuk umum dan belum masuk Google.</div>@endif
<a class="skip" href="#konten">Langsung ke konten</a>
@include('site.sections.header', ['anchorBase' => url('/').'/'])

<main id="konten">
  <section class="sec ar-hero">
    <div class="wrap">
      <nav class="ar-crumb" aria-label="Breadcrumb"><a href="{{ url('/') }}">Beranda</a> › <a href="{{ url('/artikel') }}">Artikel</a></nav>
      <h1>{{ $page->h1 }}</h1>
      @if ($photo)<figure class="ar-photo"><img src="{{ $photo }}" alt="{{ $page->keyword }}" title="{{ $page->h1 }}" fetchpriority="high"></figure>@endif
      <div class="ar-lead">{!! $paras($page->intro) !!}</div>
      <div class="ar-chips"><span>Home Care wanita & anak</span><span>Free transport area {{ $page->branch }}</span><span>Buka setiap hari {{ $site->get('hours') }}</span></div>
    </div>
  </section>

  <section class="sec" style="padding-top:0">
    <div class="wrap ar-body">
      @foreach ($page->sections ?? [] as $s)
        <div><h2>{{ $s['h2'] }}</h2>{!! $paras($s['body']) !!}
          @foreach ($s['subs'] ?? [] as $h)
            <h3>{{ $h['h3'] }}</h3>{!! $paras($h['body'] ?? '') !!}
          @endforeach
        </div>
      @endforeach
    </div>
  </section>

  @if ($services->isNotEmpty())
    @include('site.sections.services')
  @endif

  @if (! empty($page->faqs))
  <section class="sec" id="faq">
    <div class="wrap faq">
      <div class="faq__head"><div class="faq__sticky"><p class="eye">Pertanyaan umum</p><h2>Seputar {{ $page->keyword }}</h2></div></div>
      <div class="faq__list">
        @foreach ($page->faqs as $i => $f)
          <details class="faq__item" @if ($i === 0) open @endif>
            <summary><span>{{ $f['q'] }}</span><span class="faq__ic">@include('site.partials.icon', ['name' => 'plus', 'size' => 18])</span></summary>
            <p>{!! nl2br(e($f['a'])) !!}</p>
          </details>
        @endforeach
      </div>
    </div>
  </section>
  @endif

  <section class="sec" style="padding-top:0">
    <div class="wrap">
      <p class="eye">Artikel lainnya</p>
      <div class="ar-links">
        <a href="{{ url('/artikel') }}">Semua artikel</a>
        @foreach ($others as $o)<a href="{{ $o->url() }}">{{ $o->h1 }}</a>@endforeach
        <a href="{{ $site->mapsUrl() }}" target="_blank" rel="noopener">Petunjuk arah ke Outlet</a>
      </div>
    </div>
  </section>
</main>

@include('site.sections.footer', ['anchorBase' => url('/').'/'])
@include('site.partials.wa-bar', ['waHref' => $site->waUrl('Halo '.$brand.', saya dari area '.($page->area ?: $page->branch).'. Mau tanya layanan '.$page->keyword.'.')])
<script src="{{ asset('js/site.js') }}?v={{ filemtime(public_path('js/site.js')) }}" defer></script>
</body>
</html>

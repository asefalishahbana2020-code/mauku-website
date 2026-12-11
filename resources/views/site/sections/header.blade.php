<div id="top"></div>
@if ($site->get('topbar_enabled'))
<div class="topbar">
  <div class="wrap topbar__in">
    <div class="d-only topbar__side">
      <span class="ib">@include('site.partials.icon', ['name' => 'clock', 'size' => 15]) Setiap hari {{ $site->get('hours') }}</span>
      <span class="ib">@include('site.partials.icon', ['name' => 'pin', 'size' => 15]) {{ $site->get('city') }}</span>
    </div>
    <div class="topbar__msg">@include('site.partials.icon', ['name' => 'truck', 'size' => 15]) <span class="tb__txt">@foreach (array_filter(array_map('trim', explode('·', (string) $site->get('topbar_text')))) as $part)<span class="tb__part">{{ $part }}</span>@endforeach</span></div>
    <div class="d-only topbar__side">
      @if ($site->get('phone'))<a class="ib" href="{{ $site->telUrl() }}">@include('site.partials.icon', ['name' => 'phone', 'size' => 15]) {{ $site->get('phone') }}</a>@endif
      @if ($site->handle('instagram'))<a href="https://instagram.com/{{ $site->handle('instagram') }}" aria-label="Instagram">@include('site.partials.icon', ['name' => 'instagram', 'size' => 16])</a>@endif
    </div>
  </div>
</div>
@endif
<header class="hdr" id="hdr">
  <div class="wrap hdr__in">
    <a href="#top" class="brand" aria-label="{{ $site->get('brand_name') }}, ke atas">
      @if ($site->get('logo'))
        <img class="brand__img" src="{{ $site->img($site->get('logo')) }}" alt="Logo {{ $site->get('brand_name') }}">
      @else
        <span class="brand__txt"><strong>{{ $site->get('brand_name') }}</strong><small>{{ $site->get('tagline') }}</small></span>
      @endif
    </a>
    <nav class="nav d-only" aria-label="Menu utama">
      @foreach ([['care','Home care'],['services','Layanan'],['gallery','Galeri'],['faq','FAQ'],['reviews','Ulasan'],['location','Lokasi']] as [$k, $l])
        @if (in_array($k, $site->sections()))<a href="#{{ $k }}" data-spy="{{ $k }}">{{ $l }}</a>@endif
      @endforeach
    </nav>
    <div class="hdr__act">
      @if ($site->get('phone'))<a class="hdr__call d-only" href="{{ $site->telUrl() }}" aria-label="Telepon {{ $site->get('phone') }}"><span class="hdr__call-ic">@include('site.partials.icon', ['name' => 'phone', 'size' => 18])</span><span class="hdr__call-tx"><small>Hubungi kami</small><strong>{{ $site->get('phone') }}</strong></span></a>@endif
      <button class="icon-btn m-only" type="button" aria-expanded="false" aria-controls="mmenu" data-menu aria-label="Buka menu">
        <span class="i-open">@include('site.partials.icon', ['name' => 'menu', 'size' => 22])</span><span class="i-close">@include('site.partials.icon', ['name' => 'close', 'size' => 22])</span>
      </button>
    </div>
  </div>
  <nav class="mmenu" id="mmenu" aria-label="Menu mobile" hidden>
    @foreach ([['care','Home care'],['services','Layanan'],['gallery','Galeri'],['faq','FAQ'],['reviews','Ulasan'],['location','Lokasi']] as [$k, $l])
      @if (in_array($k, $site->sections()))<a href="#{{ $k }}" data-close>{{ $l }} @include('site.partials.icon', ['name' => 'chevron', 'size' => 18])</a>@endif
    @endforeach
    <div class="mmenu__info">
      <span class="ib">@include('site.partials.icon', ['name' => 'clock', 'size' => 15]) Setiap hari {{ $site->get('hours') }}</span>
      <span class="ib">@include('site.partials.icon', ['name' => 'pin', 'size' => 15]) {{ $site->get('address') }}</span>
    </div>
  </nav>
</header>

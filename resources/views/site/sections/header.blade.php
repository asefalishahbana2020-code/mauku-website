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
      @if ($site->handle('instagram'))<a href="https://instagram.com/{{ $site->handle('instagram') }}" aria-label="Instagram">@include('site.partials.icon', ['name' => 'instagram', 'size' => 16])</a>@endif
    </div>
  </div>
</div>
@endif
<header class="hdr" id="hdr">
  <div class="wrap hdr__in">
    <a href="{{ $anchorBase ?? '' }}#top" class="brand" aria-label="{{ $site->get('brand_name') }}, ke atas">
      @if ($site->get('logo'))
        <img class="brand__img" src="{{ $site->img($site->get('logo')) }}" alt="Logo {{ $site->get('brand_name') }}">
      @else
        <span class="brand__txt"><strong>{{ $site->get('brand_name') }}</strong><small>{{ $site->get('tagline') }}</small></span>
      @endif
    </a>
    <nav class="nav d-only" aria-label="Menu utama">
      @foreach ([['care','Home Care'],['services','Layanan'],['gallery','Galeri'],['faq','FAQ'],['reviews','Ulasan'],['location','Lokasi']] as [$k, $l])
        @if (in_array($k, $site->sections()))<a href="{{ $anchorBase ?? '' }}#{{ $k }}" data-spy="{{ $k }}">{{ $l }}</a>@endif
      @endforeach
      @if ($site->hasArticles())<a href="{{ url('/artikel') }}" @if (request()->is('artikel*')) class="is-active" aria-current="page" @endif>Artikel</a>@endif
    </nav>
    <div class="hdr__act">
      <a class="hdr__call hdr__call--wa d-only" href="{{ $site->waUrl() }}" target="_blank" rel="noopener" data-wa="header" aria-label="Chat WhatsApp admin {{ $site->get('brand_name') }}"><span class="hdr__call-ic"><svg viewBox="0 0 24 24" width="19" height="19" fill="currentColor" aria-hidden="true"><path d="M12.04 2C6.58 2 2.13 6.45 2.13 11.91c0 1.75.46 3.45 1.32 4.95L2.05 22l5.25-1.38a9.9 9.9 0 0 0 4.74 1.21h.01c5.46 0 9.9-4.45 9.9-9.91 0-2.65-1.03-5.14-2.9-7.01A9.85 9.85 0 0 0 12.04 2Zm0 18.15h-.01a8.2 8.2 0 0 1-4.19-1.15l-.3-.18-3.12.82.83-3.04-.2-.31a8.23 8.23 0 0 1-1.26-4.38c0-4.54 3.7-8.24 8.25-8.24 2.2 0 4.27.86 5.83 2.42a8.18 8.18 0 0 1 2.41 5.83c0 4.54-3.7 8.23-8.24 8.23Zm4.52-6.16c-.25-.12-1.47-.72-1.7-.81-.23-.08-.39-.12-.56.13-.17.24-.64.8-.79.97-.14.16-.29.18-.54.06-.25-.12-1.05-.39-1.99-1.23-.74-.66-1.23-1.47-1.38-1.72-.14-.25-.01-.38.11-.5.11-.11.25-.29.37-.43.12-.15.16-.25.25-.41.08-.17.04-.31-.02-.43-.06-.13-.56-1.34-.76-1.84-.2-.48-.41-.42-.56-.43h-.48a.92.92 0 0 0-.66.31c-.23.25-.87.85-.87 2.07 0 1.22.89 2.4 1.01 2.56.12.17 1.75 2.67 4.23 3.74.59.26 1.05.41 1.41.52.59.19 1.13.16 1.56.1.48-.07 1.47-.6 1.67-1.18.21-.58.21-1.07.15-1.18-.06-.1-.23-.16-.48-.29Z"/></svg></span><span class="hdr__call-tx"><small>Chat admin</small><strong>WhatsApp</strong></span></a>
      <button class="mbtn m-only" type="button" aria-expanded="false" aria-controls="mmenu" data-menu aria-label="Buka menu">
        <span class="mbtn__tx"><span class="mbtn__o">Menu</span><span class="mbtn__c">Tutup</span></span>
        <span class="mbtn__ic" aria-hidden="true"><i></i><i></i></span>
      </button>
    </div>
  </div>
</header>
  <nav class="mmenu" id="mmenu" aria-label="Menu mobile" hidden>
    <div class="mmenu__in">
      <p class="mmenu__eye">Jelajahi</p>
      <ol class="mmenu__list">
        @php $n = 0; @endphp
        @foreach ([['care','Home Care'],['services','Layanan'],['gallery','Galeri'],['faq','FAQ'],['reviews','Ulasan'],['location','Lokasi']] as [$k, $l])
          @if (in_array($k, $site->sections()))
            @php $n++; @endphp
            <li style="--d:{{ $n }}"><a href="{{ $anchorBase ?? '' }}#{{ $k }}" data-close><span class="mmenu__n">{{ str_pad($n, 2, '0', STR_PAD_LEFT) }}</span><span class="mmenu__l">{{ $l }}</span><span class="mmenu__ar">@include('site.partials.icon', ['name' => 'arrow-right', 'size' => 18])</span></a></li>
          @endif
        @endforeach
        @if ($site->hasArticles())
          @php $n++; @endphp
          <li style="--d:{{ $n }}"><a href="{{ url('/artikel') }}" data-close><span class="mmenu__n">{{ str_pad($n, 2, '0', STR_PAD_LEFT) }}</span><span class="mmenu__l">Artikel</span><span class="mmenu__ar">@include('site.partials.icon', ['name' => 'arrow-right', 'size' => 18])</span></a></li>
        @endif
      </ol>
      <div class="mmenu__card" style="--d:{{ $n + 1 }}">
        <span class="ib">@include('site.partials.icon', ['name' => 'clock', 'size' => 16]) Buka setiap hari {{ $site->get('hours') }}</span>
        <span class="ib">@include('site.partials.icon', ['name' => 'pin', 'size' => 16]) {{ $site->get('address') }}</span>
        <div class="mmenu__row">
          @if ($site->get('phone'))<a class="mmenu__call" href="{{ $site->telUrl() }}">@include('site.partials.icon', ['name' => 'phone', 'size' => 16]) {{ $site->get('phone') }}</a>@endif
          @if ($site->handle('instagram'))<a class="mmenu__soc" href="https://instagram.com/{{ $site->handle('instagram') }}" aria-label="Instagram">@include('site.partials.icon', ['name' => 'instagram', 'size' => 18])</a>@endif
        </div>
      </div>
    </div>
  </nav>

<footer class="ft">
  <div class="wrap">
    <div class="ft__grid">
      <div class="ft__brand">
        <span class="ft__name">{{ $site->get('brand_name') }}</span>
        <span class="ft__tag">{{ $site->get('tagline') }}</span>
        @if ($site->get('footer_about'))<p>{{ $site->get('footer_about') }}</p>@endif
        <div class="ft__soc">
          @if ($site->handle('instagram'))<a href="https://instagram.com/{{ $site->handle('instagram') }}" aria-label="Instagram {{ '@'.$site->handle('instagram') }}" target="_blank" rel="noopener">@include('site.partials.icon', ['name' => 'instagram', 'size' => 18])</a>@endif
          @if ($site->handle('tiktok'))<a href="{{ 'https://www.tiktok.com/@'.$site->handle('tiktok') }}" aria-label="TikTok {{ '@'.$site->handle('tiktok') }}" target="_blank" rel="noopener"><svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M16.6 3c.3 2.3 1.7 3.9 4 4.1v3.2c-1.5.1-2.8-.4-4-1.2v6.1c0 3.6-2.6 6-5.8 6-3.3 0-5.8-2.6-5.8-5.8 0-3.5 3-6.2 6.6-5.7v3.3c-.4-.1-.7-.2-1-.2-1.4 0-2.5 1.1-2.5 2.6 0 1.4 1.1 2.6 2.6 2.6 1.6 0 2.6-1.2 2.6-2.9V3h3.3z"/></svg></a>@endif
        </div>
      </div>
      <nav aria-label="Jelajahi"><h3>Jelajahi</h3><ul>
        @foreach ([['care','Home Care'],['services','Layanan'],['gallery','Galeri']] as [$k, $l]) @if (in_array($k, $site->sections()))<li><a href="{{ $anchorBase ?? '' }}#{{ $k }}">{{ $l }}</a></li>@endif @endforeach
      </ul></nav>
      <nav aria-label="Informasi"><h3>Informasi</h3><ul>
        @foreach ([['reviews','Ulasan'],['location','Lokasi'],['faq','FAQ']] as [$k, $l]) @if (in_array($k, $site->sections()))<li><a href="{{ $anchorBase ?? '' }}#{{ $k }}">{{ $l }}</a></li>@endif @endforeach
        @if ($site->hasArticles())<li><a href="{{ url('/artikel') }}">Artikel</a></li>@endif
      </ul></nav>
      <div class="ft__contact"><h3>Kunjungi kami</h3><ul>
        <li>@include('site.partials.icon', ['name' => 'pin', 'size' => 18])<a href="{{ $site->mapsUrl() }}" target="_blank" rel="noopener">{{ $site->get('address') }}</a></li>
        <li>@include('site.partials.icon', ['name' => 'clock', 'size' => 18])<span>Setiap hari {{ $site->get('hours') }}</span></li>
        @if ($site->get('phone'))<li>@include('site.partials.icon', ['name' => 'phone', 'size' => 18])<a href="{{ $site->telUrl() }}">{{ $site->get('phone') }}</a></li>@endif
        <li>@include('site.partials.icon', ['name' => 'home', 'size' => 18])<span>Free transport Home Care: {{ $site->get('home_care_area') }}</span></li>
      </ul></div>
    </div>
    <div class="ft__bottom">© {{ date('Y') }} {{ $site->get('brand_name') }}. Hak cipta dilindungi. · <a href="{{ route('privacy') }}">Kebijakan privasi</a></div>
  </div>
</footer>

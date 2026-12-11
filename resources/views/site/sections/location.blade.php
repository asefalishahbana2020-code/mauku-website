<section class="sec" id="location">
  <div class="wrap">
    <div class="sec__head"><div><p class="eye">{{ $site->get('location_eyebrow', 'Lokasi') }}</p><h2>{{ $site->get('location_title') }}</h2></div></div>
    <div class="loc">
      <div class="loc__card">
        <address>
          @foreach ([['pin','Alamat','address'],['flag','Patokan','landmark'],['clock','Jam buka','hours'],['phone','Telepon','phone'],['car','Parkir','parking']] as [$ic, $lb, $k])
            @if ($site->get($k))
            <div class="loc__row"><span class="loc__ic">@include('site.partials.icon', ['name' => $ic])</span><span><small>{{ $lb }}</small>{{ $k === 'hours' ? 'Setiap hari '.$site->get($k) : $site->get($k) }}</span></div>
            @endif
          @endforeach
        </address>
        <a class="btn-main" href="{{ $site->mapsUrl() }}" target="_blank" rel="noopener">@include('site.partials.icon', ['name' => 'nav', 'size' => 18]) Petunjuk arah</a>
      </div>
      <div class="loc__map">
        <iframe src="{{ $site->mapsEmbedUrl() }}" title="Peta lokasi {{ $site->get('brand_name') }}" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe>
      </div>
    </div>
  </div>
</section>

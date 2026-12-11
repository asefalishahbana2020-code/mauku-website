@if ($gallery->isNotEmpty())
<section class="sec" id="gallery">
  <div class="wrap">
    <div class="sec__head">
      <div><p class="eye">{{ $site->get('gallery_eyebrow') }}</p><h2>{{ $site->get('gallery_title') }}</h2></div>
      @if ($site->get('gallery_text'))<p class="sec__lead">{{ $site->get('gallery_text') }}</p>@endif
    </div>
    <div class="gal">
      @foreach ($gallery as $i => $g)
        <figure class="gal__item {{ $i === 0 ? 'is-big' : '' }}"><img src="{{ $site->img($g->image) }}" alt="{{ $g->caption ?: 'Suasana '.$site->get('brand_name') }}" loading="lazy"></figure>
      @endforeach
    </div>
  </div>
</section>
@endif

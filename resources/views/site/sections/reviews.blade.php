@if ($reviews->isNotEmpty())
<section class="sec sec--white" id="reviews">
  <div class="wrap">
    <div class="sec__head">
      <div><p class="eye">{{ $site->get('reviews_eyebrow') }}</p><h2>{{ $site->get('reviews_title') }}</h2></div>
      @if ($site->get('rating'))
      <div class="rv-sum"><span class="rv-sum__v">{{ $site->get('rating') }}</span><span><span class="stars">★★★★★</span><small>{{ $site->get('review_count') }} ulasan di Google</small></span></div>
      @endif
    </div>
    <div class="rv-grid">
      @foreach ($reviews as $r)
      <figure class="rv lift">
        <div class="rv__who"><span class="rv__av">{{ mb_strtoupper(mb_substr($r->name, 0, 1)) }}</span><span><strong>{{ $r->name }}</strong>@if ($r->time_label)<small>{{ $r->time_label }}</small>@endif</span></div>
        <span class="stars" role="img" aria-label="{{ $r->rating }} dari 5 bintang">{{ str_repeat('★', $r->rating) }}</span>
        <svg class="rv__q" width="34" height="34" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M4 18v-5c0-4 2.2-6.8 6-8l.8 1.6C8.6 7.7 7.6 9.3 7.5 11H10v7H4zm10 0v-5c0-4 2.2-6.8 6-8l.8 1.6c-2.2 1.1-3.2 2.7-3.3 4.4H20v7h-6z"/></svg>
        <blockquote>{{ $r->body }}</blockquote>
        <figcaption>Diposting di Google</figcaption>
      </figure>
      @endforeach
    </div>
    @if ($site->get('google_reviews_url'))
    <div class="center"><a class="btn-line" href="{{ $site->get('google_reviews_url') }}" target="_blank" rel="noopener">Lihat semua ulasan di Google</a></div>
    @endif
  </div>
</section>
@endif

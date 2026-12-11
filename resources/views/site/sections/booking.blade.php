@php $bv = $site->bookingVideo(); @endphp
<section class="sec sec--dark @if($bv) sec--vbg @endif" id="booking">
  @if ($bv)
  @include('site.partials.ytbg', $bv + ['lazy' => true])
  <div class="vbg__scrim" aria-hidden="true"></div>
  @endif
  <div class="wrap booking">
    <p class="eye">{{ $site->get('booking_eyebrow') }}</p>
    <h2>{{ $site->get('booking_title') }}</h2>
    @if ($site->get('booking_text'))<p class="booking__text">{{ $site->get('booking_text') }}</p>@endif
    <div class="booking__pts">
      @foreach ((array) $site->get('booking_points', []) as $bp)
        <div class="booking__pt"><strong>{{ $bp['title'] ?? '' }}</strong>@if (! empty($bp['text']))<span>{{ $bp['text'] }}</span>@endif</div>
      @endforeach
    </div>
  </div>
</section>

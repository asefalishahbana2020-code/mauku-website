@php $yt = $site->youtubeId(); $video = $yt ? null : $site->videoFileUrl(); $photo = $site->img($site->get('hero_image')); [$vs, $ve] = $site->videoRange(); @endphp
<section class="hero @if($yt || $video) hero--video @endif" id="hero" aria-label="Pembuka">
  <div class="hero__media">
    @if ($photo)<img class="hero__img kb" src="{{ $photo }}" alt="" fetchpriority="high">@endif
    @if ($video)<video class="hero__vid" src="{{ $video }}" data-start="{{ $vs }}" data-end="{{ $ve }}" @if($photo) poster="{{ $photo }}" @endif autoplay muted loop playsinline preload="metadata" aria-hidden="true" data-video></video>@endif
    @if ($yt)@include('site.partials.ytbg', ['id' => $yt, 'start' => $vs, 'end' => $ve, 'shape' => $site->get('hero_video_shape'), 'cls' => 'hero__yt'])@endif
  </div>
  <div class="hero__scrim" aria-hidden="true"></div>
  <div class="wrap hero__in">
    <div class="hero__copy">
      @if ($site->get('hero_badge'))<span class="hero__badge"><span>Baru</span>{{ $site->get('hero_badge') }}</span>@endif
      <h1>{{ $site->heroTitle() }}</h1>
      @if ($site->get('hero_text'))<p class="hero__text">{{ $site->get('hero_text') }}</p>@endif
      <div class="hero__cta">
        @if (in_array('services', $site->sections()))<a href="#services" class="btn-ghost">Lihat layanan</a>@endif
      </div>
      @if ($site->get('rating'))
      <div class="hero__rating">
        <span class="hero__score">{{ $site->get('rating') }}</span>
        <p><span class="stars" aria-hidden="true">★★★★★</span><br>dari {{ $site->get('review_count') }} ulasan Google</p>
      </div>
      @endif
    </div>
    <div class="hero__side">
      @if ($site->get('slots_today'))
      <div class="slot-card">
        <span class="slot-card__ic">@include('site.partials.icon', ['name' => 'clock'])</span>
        <span><strong>Slot hari ini tersisa {{ $site->get('slots_today') }}</strong><small>Buka {{ $site->get('hours') }}</small></span>
      </div>
      @endif
      @if ($video || $yt)
      <button type="button" class="vid-btn" data-vidbtn aria-label="Jeda video latar">
        <span class="i-pause">@include('site.partials.icon', ['name' => 'pause', 'size' => 16])</span><span class="i-play">@include('site.partials.icon', ['name' => 'play', 'size' => 16])</span>
      </button>
      @endif
    </div>
  </div>
</section>

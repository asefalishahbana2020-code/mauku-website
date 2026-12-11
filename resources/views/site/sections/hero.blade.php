@php $yt = $site->youtubeId(); $video = $yt ? null : $site->videoFileUrl(); $photo = $site->img($site->get('hero_image')); [$vs, $ve] = $site->videoRange(); @endphp
<section class="hero @if($yt || $video) hero--video @endif" id="hero" aria-label="Pembuka">
  <div class="hero__media">
    @if ($photo)<img class="hero__img kb" src="{{ $photo }}" alt="" fetchpriority="high">@endif
    @if ($video)<video class="hero__vid" src="{{ $video }}" data-start="{{ $vs }}" data-end="{{ $ve }}" @if($photo) poster="{{ $photo }}" @endif autoplay muted loop playsinline preload="metadata" aria-hidden="true" data-video></video>@endif
    @if ($yt)<div class="hero__yt @if($site->get('hero_video_shape') === 'v') hero__yt--v @endif" aria-hidden="true"><iframe src="https://www.youtube-nocookie.com/embed/{{ $yt }}?autoplay=1&amp;mute=1&amp;start={{ $vs }}&amp;controls=0&amp;rel=0&amp;playsinline=1&amp;modestbranding=1&amp;iv_load_policy=3&amp;disablekb=1&amp;enablejsapi=1&amp;origin={{ urlencode(url('/')) }}" title="Video latar" data-start="{{ $vs }}" data-end="{{ $ve }}" tabindex="-1" allow="autoplay; encrypted-media; picture-in-picture" referrerpolicy="strict-origin-when-cross-origin" data-yt></iframe></div>@endif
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

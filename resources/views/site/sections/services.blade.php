<section class="sec" id="services">
  <div class="wrap">
    <div class="sec__head">
      <div><p class="eye">{{ $site->get('services_eyebrow') }}</p><h2>{{ $site->get('services_title') }}</h2></div>
    </div>
    <div class="svc-grid">
      @foreach ($services as $sv)
      <article class="svc lift">
        <div class="svc__media">
          @if ($sv->image)<img src="{{ $site->img($sv->image) }}" alt="{{ $sv->name }}" loading="lazy">@else<div class="ph">Foto {{ $sv->name }}</div>@endif
          @if ($sv->duration)<span class="chip chip--l">{{ $sv->duration }}</span>@endif
          <span class="chip chip--r {{ $sv->home_care ? 'is-home' : '' }}">{{ $sv->home_care ? 'Outlet & Home Care' : 'Di Outlet' }}</span>
        </div>
        <div class="svc__body">
          <div class="svc__top">
            <h3>{{ $sv->name }}</h3>
            <p class="svc__pl">
              <span class="svc__pl-ic" aria-hidden="true"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 5h16v11H9l-5 4z"/><path d="M8.5 10.5h7"/></svg></span>
              <span class="svc__pl-tx"><b>Info PL</b> hubungi admin<br>di WhatsApp</span>
            </p>
          </div>
          @if ($sv->description)<p>{{ $sv->description }}</p>@endif
        </div>
      </article>
      @endforeach
    </div>
  </div>
</section>

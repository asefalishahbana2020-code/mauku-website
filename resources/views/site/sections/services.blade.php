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
          <span class="chip chip--r {{ $sv->home_care ? 'is-home' : '' }}">{{ $sv->home_care ? 'Store & home care' : 'Di store' }}</span>
        </div>
        <div class="svc__body">
          <h3>{{ $sv->name }}</h3>
          @if ($sv->description)<p>{{ $sv->description }}</p>@endif
          <span class="svc__note">Info harga via WhatsApp</span>
        </div>
      </article>
      @endforeach
    </div>
  </div>
</section>

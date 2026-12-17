<section class="sec" id="care">
  <div class="wrap">
    <div class="sec__head">
      <div><p class="eye">{{ $site->get('care_eyebrow') }}</p><h2>{{ $site->get('care_title') }}</h2></div>
      @if ($site->get('care_text'))<p class="sec__lead">{{ $site->get('care_text') }}</p>@endif
    </div>
    <div class="care">
      @foreach ([['store', false, 'home'], ['home', true, 'heart']] as [$k, $dark, $ic])
      <article class="care__card lift {{ $dark ? 'is-dark' : '' }}">
        <div class="care__media">
          @if ($site->get($k.'_image'))<img src="{{ $site->img($site->get($k.'_image')) }}" alt="{{ $site->get($k.'_title') }}" loading="lazy">@else<div class="ph">Foto {{ $k === 'store' ? 'Outlet' : 'Home Care' }}</div>@endif
          <span class="care__chip"><span>@include('site.partials.icon', ['name' => $ic, 'size' => 15])</span>{{ $site->get($k.'_badge') }}</span>
        </div>
        <div class="care__body">
          <h3>{{ $site->get($k.'_title') }}</h3>
          @if ($site->get($k.'_text'))<p class="care__text">{{ $site->get($k.'_text') }}</p>@endif
          <ul class="checks">
            @foreach ((array) $site->get($k.'_points', []) as $pt)
              <li>@include('site.partials.icon', ['name' => 'check', 'size' => 18, 'stroke' => 2])<span>{{ is_array($pt) ? ($pt['point'] ?? '') : $pt }}</span></li>
            @endforeach
          </ul>
          <p class="care__foot">
            @if ($k === 'store') Buka setiap hari {{ $site->get('hours') }} · {{ $site->get('address') }}
            @else Jadwal Home Care {{ $site->get('home_care_hours') }} · area {{ $site->get('home_care_area') }} @endif
          </p>
        </div>
      </article>
      @endforeach
    </div>
  </div>
</section>

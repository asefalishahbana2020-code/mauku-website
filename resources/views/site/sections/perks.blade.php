@if ($perks->isNotEmpty())
<section class="perks" id="perks" aria-label="Keunggulan">
  <div class="wrap perks__grid">
    @foreach ($perks as $p)
      <div class="perk">
        <span class="perk__ic">@include('site.partials.icon', ['name' => $p->icon])</span>
        <span><strong>{{ $p->title }}</strong>@if ($p->subtitle)<small>{{ $p->subtitle }}</small>@endif</span>
      </div>
    @endforeach
  </div>
</section>
@endif

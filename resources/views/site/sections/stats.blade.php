@if ($stats->isNotEmpty())
<section class="sec sec--stats" aria-label="Dalam angka">
  <div class="wrap stats">
    @foreach ($stats as $st)
      <div class="stat"><span class="stat__v">{{ $st->value }}</span><span class="stat__l">{{ $st->label }}</span></div>
    @endforeach
  </div>
</section>
@endif

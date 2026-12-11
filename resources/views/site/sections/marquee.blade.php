@if ($services->isNotEmpty())
<div class="mq" aria-hidden="true">
  <div class="mq__track">
    @foreach ([1, 2] as $_)
      @foreach ($services as $sv)
        <span class="mq__item">{{ $sv->name }}<svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor"><path d="M12 1l2.2 8.8L23 12l-8.8 2.2L12 23l-2.2-8.8L1 12l8.8-2.2z"/></svg></span>
      @endforeach
    @endforeach
  </div>
</div>
@endif

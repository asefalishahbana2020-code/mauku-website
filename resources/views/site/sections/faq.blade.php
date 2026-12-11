@if ($faqs->isNotEmpty())
<section class="sec" id="faq">
  <div class="wrap faq">
    <div class="faq__head"><h2>{{ $site->get('faq_title') }}</h2></div>
    <div class="faq__list">
      @foreach ($faqs as $i => $f)
        <details class="faq__item" @if ($i === 0) open @endif>
          <summary><span>{{ $f->question }}</span><span class="faq__ic">@include('site.partials.icon', ['name' => 'plus', 'size' => 18])</span></summary>
          <p>{!! nl2br(e($f->answer)) !!}</p>
        </details>
      @endforeach
    </div>
  </div>
</section>
<script type="application/ld+json">{!! json_encode(['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => $faqs->map(fn ($f) => ['@type' => 'Question', 'name' => $f->question, 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f->answer]])->values()], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@endif

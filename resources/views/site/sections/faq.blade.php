@if ($faqs->isNotEmpty())
<section class="sec" id="faq">
  <div class="wrap faq">
    <div class="faq__head">
      <div class="faq__sticky">
        @if ($site->get('faq_eyebrow'))<p class="eye">{{ $site->get('faq_eyebrow') }}</p>@endif
        <h2>{{ $site->get('faq_title') }}</h2>
        @if ($site->get('faq_text'))<p class="faq__lead">{{ $site->get('faq_text') }}</p>@endif
        @if ($site->get('faq_image'))
          <figure class="faq__media d-only">
            <img src="{{ $site->img($site->get('faq_image')) }}" alt="Terapis {{ $site->get('brand_name') }}" loading="lazy">
            @if ($site->get('hours'))<figcaption class="faq__chip">@include('site.partials.icon', ['name' => 'clock', 'size' => 15]) Buka setiap hari {{ $site->get('hours') }}</figcaption>@endif
          </figure>
        @endif
      </div>
    </div>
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

<x-filament-panels::page>
<style>
.tb{display:grid;gap:18px}
.tb-card{background:rgba(255,255,255,.9);border-radius:20px;box-shadow:var(--mk-shadow);border:1px solid var(--mk-line);padding:20px}
.dark .tb-card{background:rgba(255,255,255,.04)}
.tb-eye{font-size:.68rem;letter-spacing:.16em;text-transform:uppercase;font-weight:700;color:var(--mk-gold2)}
.tb-h{font-family:var(--mk-serif);font-size:1.3rem;font-weight:600;margin:2px 0 4px}
.tb-sub{opacity:.72;font-size:.88rem}
.tb-stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:10px;margin-top:12px}
.tb-stat{border:1px solid var(--mk-line);border-radius:16px;padding:14px}
.tb-stat b{display:block;font-size:1.6rem;font-weight:700;line-height:1.15}
.tb-stat small{display:block;opacity:.72;font-size:.8rem}
.tb-up{color:#2f8f5b;font-weight:600;font-size:.78rem}
.tb-warn{border-color:rgba(201,168,106,.55);background:rgba(201,168,106,.1)}
.tb-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(200px,1fr));gap:10px;margin-top:12px}
.tb-link{display:flex;align-items:center;gap:12px;padding:10px 12px;border-radius:16px;border:1px solid var(--mk-line);background:rgba(246,243,236,.5)}
.tb-link:hover{border-color:var(--mk-gold)}
.tb-link .ic{flex:none;width:38px;height:38px;border-radius:12px;display:grid;place-items:center;background:rgba(83,94,51,.1);color:var(--mk-olive)}
.tb-link b{display:block;font-size:.92rem}.tb-link small{display:block;opacity:.7;font-size:.78rem}
.tb ul{margin:8px 0 0;padding-left:18px;list-style:disc;display:grid;gap:4px;font-size:.86rem}
@media (max-width:640px){.tb-stats{grid-template-columns:1fr 1fr}.tb-grid{grid-template-columns:1fr 1fr}.tb-link{flex-direction:column;align-items:flex-start}}
.tb-setup{display:grid;grid-template-columns:repeat(auto-fill,minmax(210px,1fr));gap:8px;margin-top:10px}
.tb-setup a{display:grid;grid-template-columns:20px 1fr;column-gap:8px;padding:9px 12px;border-radius:12px;border:1px solid rgba(201,168,106,.55);background:rgba(255,255,255,.6);font-size:.86rem}
.tb-setup a span{color:#b45309;font-weight:700}.tb-setup a.ok span{color:#2f8f5b}.tb-setup a.ok{border-color:rgba(47,143,91,.3)}
.tb-setup a small{grid-column:2;opacity:.75;font-size:.76rem}
.tb-tbar{height:6px;border-radius:6px;background:rgba(83,94,51,.12);overflow:hidden;margin:8px 0 4px}
.tb-tbar i{display:block;height:100%;background:linear-gradient(90deg,var(--mk-sage),var(--mk-olive))}
.tb-src{margin-top:6px;font-size:.72rem!important;color:#b45309;opacity:1!important}.tb-src.ok{color:#2f8f5b}
</style>
<div class="tb">
  @if (collect($setup)->contains('ok', false))
    <div class="tb-card tb-warn">
      <div class="tb-eye">Setup agar data aktual masuk otomatis</div>
      <div class="tb-sub">Tidak perlu login akun Instagram, TikTok, atau Google. Cukup data publik ini:</div>
      <div class="tb-setup">
        @foreach ($setup as $x)
          <a href="{{ $x['url'] }}" class="{{ $x['ok'] ? 'ok' : '' }}"><span>{{ $x['ok'] ? '✓' : '✗' }}</span><b>{{ $x['label'] }}</b>@unless($x['ok'])<small>{{ $x['hint'] }} →</small>@endunless</a>
        @endforeach
      </div>
    </div>
  @endif

  <div class="tb-card">
    <div class="tb-eye">Target vs aktual</div>
    <div class="tb-h">Bukti orang percaya Mauku</div>
    <div class="tb-sub">Angka aktual ditarik otomatis tiap minggu, dibandingkan dengan target.@if($until) Target tercapai pada <b>{{ $until }}</b>.@endif @if(!collect($cards)->pluck('target')->filter()->count()) <b>Target belum diatur</b>: klik "Atur target".@endif</div>
    <div class="tb-stats">
      @foreach ($cards as $c)
        <div class="tb-stat">
          <small>{{ $c['label'] }}</small>
          <b>{{ $c['value'] }}@if($c['label'] === 'Rating Google' && $c['value'] !== '–') <span style="color:#e0a526;font-size:1rem">★</span>@endif</b>
          @if ($c['target'])
            <div class="tb-tbar"><i style="width:{{ $c['pct'] ?? 0 }}%"></i></div>
            <small>Target {{ $c['target'] }} · {{ $c['pct'] !== null ? $c['pct'].'%' : '–' }}@if($c['left']) · kurang {{ $c['left'] }}@elseif($c['pct'] === 100) · <span class="tb-up">tercapai ✓</span>@endif</small>
          @endif
          @if ($c['growth'])<span class="tb-up">{{ $c['growth'] > 0 ? '+' : '' }}{{ number_format($c['growth'], 0, ',', '.') }} sejak {{ \Illuminate\Support\Carbon::parse($s['since'])->translatedFormat('d M') }}</span>@endif
          <small class="tb-src {{ str_starts_with($c['source'], 'Asli') ? 'ok' : '' }}">{{ $c['source'] }}</small>
        </div>
      @endforeach
      <div class="tb-stat"><small>Ulasan Google tampil di website</small><b>{{ $s['google_shown'] }}</b><small>dari {{ $s['google_total'] }} yang tertarik</small></div>
    </div>
    @if ($log)<p class="tb-sub" style="margin-top:10px">Terakhir: {{ $log }}</p>@endif
    @if ($error)<p style="margin-top:6px;color:#b45309;font-size:.86rem">⚠ {{ $error }}</p>@endif
  </div>

  <div class="tb-card">
    <div class="tb-eye">Branding</div>
    <div class="tb-h">Tambah bukti sosial</div>
    <div class="tb-grid">
      @foreach ($links as $l)
        <a class="tb-link" href="{{ $l['url'] }}"><span class="ic"><x-filament::icon :icon="$l['icon']" class="h-5 w-5" /></span><span><b>{{ $l['title'] }}</b><small>{{ $l['text'] }}</small></span></a>
      @endforeach
    </div>
    <details style="margin-top:12px"><summary class="tb-sub" style="cursor:pointer">Aturan yang dijaga</summary>
      <ul>
        <li>Hanya ulasan & angka asli dari Google, Instagram, TikTok. Tidak ada testimoni karangan.</li>
        <li>Tidak memberi hadiah/diskon untuk ulasan (dilarang Google).</li>
        <li>Nama pengulas disingkat (mis. "Rina S."), ada link "Lihat di Google".</li>
        <li>Otomatis tampil: 6 ulasan bintang 5 terbaru yang ada isinya. Bisa disembunyikan di "Ulasan di website".</li>
      </ul>
    </details>
  </div>
</div>
</x-filament-panels::page>

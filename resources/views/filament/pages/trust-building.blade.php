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
</style>
<div class="tb">
  @unless ($connected && $hasMaps)
    <div class="tb-card tb-warn">
      <div class="tb-eye">Perlu disiapkan</div>
      <ul>
        @unless ($connected)<li>Sambungkan <b>Apify</b> di halaman KOL Lokal › tombol <b>Data asli (Apify)</b>. <a href="{{ $apifyUrl }}" style="text-decoration:underline">Buka</a></li>@endunless
        @unless ($hasMaps)<li>Isi <b>link Google Maps</b> Mauku di Pengaturan › Merek & kontak.</li>@endunless
      </ul>
    </div>
  @endunless

  <div class="tb-card">
    <div class="tb-eye">Social proof</div>
    <div class="tb-h">Bukti orang percaya Mauku</div>
    <div class="tb-sub">Angka asli, tampil otomatis di website. Tidak ada ulasan karangan.</div>
    <div class="tb-stats">
      <div class="tb-stat"><small>Rating Google</small><b>{{ $s['rating'] ?: '–' }} @if($s['rating'])<span style="color:#e0a526;font-size:1rem">★</span>@endif</b></div>
      <div class="tb-stat"><small>Ulasan Google</small><b>{{ $s['reviews'] ?: '–' }}</b>@if($s['reviews_growth'])<span class="tb-up">+{{ $s['reviews_growth'] }} sejak {{ \Illuminate\Support\Carbon::parse($s['since'])->translatedFormat('d M') }}</span>@endif</div>
      <div class="tb-stat"><small>Followers Instagram</small><b>{{ $s['ig'] !== null ? number_format($s['ig'], 0, ',', '.') : '–' }}</b>@if($s['ig_growth'])<span class="tb-up">{{ $s['ig_growth'] > 0 ? '+' : '' }}{{ number_format($s['ig_growth'], 0, ',', '.') }}</span>@endif</div>
      <div class="tb-stat"><small>Followers TikTok</small><b>{{ $s['tt'] !== null ? number_format($s['tt'], 0, ',', '.') : '–' }}</b>@if($s['tt_growth'])<span class="tb-up">{{ $s['tt_growth'] > 0 ? '+' : '' }}{{ number_format($s['tt_growth'], 0, ',', '.') }}</span>@endif</div>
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

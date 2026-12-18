@php
    $pct = fn ($a, $b) => $b > 0 ? round($a / $b * 100, 1) : 0;
    $n = fn ($v) => number_format((float) $v, 0, ',', '.');
    $dur = function ($s) { $s = (int) round($s); return $s >= 60 ? intdiv($s, 60).'m '.($s % 60).'d' : $s.' dtk'; };
@endphp
<x-filament-panels::page>
@include('filament.partials-mk-style')
<style>
.wp-more{margin-top:14px}.wp-more>summary{cursor:pointer;font-size:13px;font-weight:600;opacity:.75;padding:6px 0}.wp-more[open]>summary{margin-bottom:10px}
.wp-top{display:flex;justify-content:space-between;align-items:flex-start;gap:14px;flex-wrap:wrap}
.wp-url{font-size:12.5px;opacity:.65;word-break:break-all}.wp-url a{color:inherit;text-decoration:underline;text-underline-offset:3px}
.wp-stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(118px,1fr));gap:10px;margin:16px 0}
.wp-stat{border:1px solid var(--line);border-radius:14px;padding:10px 12px}.wp-stat span{display:block;font-size:10.5px;letter-spacing:.08em;text-transform:uppercase;opacity:.6;font-weight:700}
.wp-stat b{font-family:'Cormorant Garamond',Georgia,serif;font-size:26px;font-weight:600;line-height:1.2}.wp-stat small{display:block;font-size:11.5px;opacity:.65}
.wp-cols{display:grid;grid-template-columns:1fr 1fr;gap:18px}@media(max-width:1000px){.wp-cols{grid-template-columns:1fr}}
.wp-seo{display:grid;grid-template-columns:1fr 1fr;gap:22px;margin-top:18px;padding-top:18px;border-top:1px solid var(--line)}@media(max-width:1000px){.wp-seo{grid-template-columns:1fr}}
.wp-score{width:66px;height:66px;border-radius:50%;flex:none;display:grid;place-items:center;background:conic-gradient(var(--c) calc(var(--p)*1%),rgba(127,127,127,.15) 0)}
.wp-score b{width:52px;height:52px;border-radius:50%;display:grid;place-items:center;background:#fff;font-size:18px;color:var(--c)}.dark .wp-score b{background:#1c2116}
.wp-snip{border:1px solid var(--line);border-radius:14px;padding:12px 14px;background:#fff;font-family:Arial,sans-serif}.dark .wp-snip{background:rgba(255,255,255,.04)}
.wp-snip .u{font-size:12px;color:#4d5156}.wp-snip .t{font-size:18px;color:#1a0dab;line-height:1.3;margin:3px 0}.wp-snip .d{font-size:13px;color:#4d5156;line-height:1.5}.dark .wp-snip .t{color:#8ab4f8}.dark .wp-snip .u,.dark .wp-snip .d{color:#bdc1c6}
.wp-ck .dot{width:10px;height:10px;border-radius:50%;margin-top:5px;flex:none}.dot.good{background:#3F9A6B}.dot.ok{background:#D9A23A}.dot.bad{background:#C4553A}
.wp-btn{display:inline-flex;align-items:center;gap:4px;padding:6px 12px;border-radius:9px;border:1px solid var(--line);font-size:13px;font-weight:600;text-decoration:none;color:inherit}
.wp-copy{border:0;background:none;padding:0;font:inherit;font-weight:700;color:var(--g);cursor:pointer;text-align:left;text-decoration:underline;text-underline-offset:3px}
.wp-copy[data-ok]::after{content:' ✓ disalin';color:#2f7d52;text-decoration:none;font-weight:600}
.gs-step{display:flex;gap:10px;padding:7px 0;font-size:13.5px}.gs-step em{font-style:normal;width:22px;height:22px;border-radius:50%;flex:none;display:grid;place-items:center;font-size:11px;font-weight:700;background:rgba(83,94,51,.12)}
.gs-step em.ok{background:#3F9A6B;color:#fff}
.wp-h{font-size:11px;letter-spacing:.1em;text-transform:uppercase;font-weight:700;color:var(--gold);margin:0 0 8px}
.wp-ch{display:flex;justify-content:space-between;gap:8px;font-size:13px;padding:5px 0;border-bottom:1px dashed var(--line)}
.wp-ck{display:flex;gap:8px;font-size:13px;padding:4px 0}.wp-ck i{font-style:normal;font-weight:700;width:16px;flex:none}
.wp-bars{display:flex;align-items:flex-end;gap:4px;height:90px}.wp-bars div{flex:1;display:flex;flex-direction:column;align-items:center;gap:3px;height:100%;justify-content:flex-end}
.wp-bars i{display:block;width:100%;border-radius:4px 4px 0 0;background:linear-gradient(180deg,#8E9A6B,#535E33);min-height:2px;position:relative}
.wp-bars i u{position:absolute;left:0;right:0;bottom:0;background:#3F9A6B;border-radius:4px 4px 0 0;opacity:.9}
.wp-bars span{font-size:9.5px;opacity:.6}
</style>
<div class="mk" style="display:flex;flex-direction:column;gap:22px">
  <div class="mk-tabs">
    @foreach ($ranges as $k => $l)
      <button type="button" wire:click="$set('range', '{{ $k }}')" class="{{ $range === (string) $k ? 'on' : '' }}">{{ $l }}</button>
    @endforeach
  </div>

  <div class="mk-card">
    <details {{ $gsc ? '' : 'open' }}><summary style="cursor:pointer">
    <div class="mk-eye">Google Search Console</div>
    <h3 style="display:inline">{{ $gsc ? '✓ Sudah terhubung ke Google' : 'Supaya cepat masuk Google' }}</h3></summary>
    <p class="d">Website sudah menyiapkan semua yang dibutuhkan Google. Bapak cukup lakukan langkah yang belum hijau, sekali saja.</p>
    <div class="wp-cols" style="margin-top:10px">
      <div>
        <div class="gs-step"><em class="ok">✓</em><span><b>Sitemap otomatis</b>: <a href="{{ $sitemap }}" target="_blank" style="text-decoration:underline">{{ preg_replace('#^https?://#', '', $sitemap) }}</a>. Halaman baru masuk sendiri.</span></div>
        <div class="gs-step"><em class="ok">✓</em><span><b>robots.txt</b> menunjuk ke sitemap, halaman admin disembunyikan dari Google.</span></div>
        <div class="gs-step"><em class="ok">✓</em><span><b>Alamat utama (canonical)</b> terpasang, link iklan/KOL tidak dianggap halaman ganda.</span></div>
        <div class="gs-step"><em class="{{ $gsc ? 'ok' : '' }}">{{ $gsc ? '✓' : '!' }}</em><span><b>Kode verifikasi Google</b>: {{ $gsc ? 'terpasang.' : 'belum diisi.' }}</span></div>
      </div>
      <div>
        <div class="gs-step"><em>1</em><span>Buka <a href="https://search.google.com/search-console" target="_blank" rel="noopener" style="text-decoration:underline">Google Search Console</a> → <b>Tambahkan properti</b> → pilih <b>Awalan URL</b> → isi <code>{{ $property }}</code>.</span></div>
        <div class="gs-step"><em>2</em><span>Pilih verifikasi <b>Tag HTML</b> → salin kodenya → tempel di <b>Pengaturan › Google Search Console</b> → Simpan → klik <b>Verifikasi</b>.</span></div>
        <div class="gs-step"><em>3</em><span>Menu <b>Sitemap</b> → isi <code>sitemap.xml</code> → Kirim.</span></div>
        <div class="gs-step"><em>4</em><span>Setiap ada halaman baru/diubah: klik <b>Minta Google index</b> di kartu halaman → <b>Minta pengindeksan</b>. Ini cara tercepat (biasanya 1–3 hari).</span></div>
      </div>
    </div>
    </details>
  </div>

  <h2 class="mk-serif" style="font-size:28px;font-weight:600;margin:6px 0 -6px">Halaman</h2>
  @if (! $pages->contains(fn ($p) => ! empty($p->meta['area_id'])))
    <div class="mk-card" style="border-style:dashed"><b>Belum ada halaman SEO per area.</b> <span class="d">Klik <b>Buat halaman area (AI)</b> di kanan atas: pilih area, AI memberi rekomendasi kata kunci lokal lalu menulis halamannya.</span></div>
  @endif
  @foreach ($pages as $p)
    @php $r = $p->r; $V = (int) ($r->visits ?? 0); $mx = max(1, $p->months->max('n')); @endphp
    <div class="mk-card">
      <div class="wp-top">
        <div>
          <div class="mk-eye">{{ ! empty($p->meta['area_id']) ? 'Halaman area · '.$p->meta['area'] : ($p->meta['index'] ? 'Halaman utama' : 'Halaman (tidak di Google)') }}@if (! empty($p->meta['draft'])) <span class="mk-chip" style="background:#C98A1E;color:#fff;margin-left:6px">DRAFT · belum tampil</span>@endif</div>
          <h3>{{ $p->meta['name'] }}</h3>
          <div class="wp-url"><a href="{{ url($p->path) }}" target="_blank" rel="noopener">{{ preg_replace('#^https?://#', '', url($p->path)) }}</a></div>
          @if (! empty($p->meta['title']))<div style="font-size:12.5px;margin-top:6px"><b>Judul di Google:</b> {{ $p->meta['title'] }}</div>@endif
        </div>
        <span class="mk-chip {{ $V ? 'up' : '' }}">{{ $V ? $pct($V, max(1, $total)).'% dari semua kunjungan' : 'Belum ada kunjungan' }}</span>
      </div>

      <div class="wp-stats">
        <div class="wp-stat"><span>Kunjungan</span><b>{{ $n($V) }}</b><small>{{ $n($r->visitors ?? 0) }} orang</small></div>
        <div class="wp-stat"><span>Dari Google</span><b>{{ $n($r->seo ?? 0) }}</b><small>pencarian organik{{ ($r->maps ?? 0) ? ' · Maps '.$n($r->maps) : '' }}</small></div>
        <div class="wp-stat"><span>Klik WA</span><b>{{ $n($r->wa ?? 0) }}</b><small>konversi {{ $pct($r->wa ?? 0, $V) }}%</small></div>
        <div class="wp-stat"><span>Chat dari Google</span><b>{{ $n($r->seo_wa ?? 0) }}</b><small>{{ ($r->seo ?? 0) ? 'konversi '.$pct($r->seo_wa, $r->seo).'%' : '–' }}</small></div>
        <div class="wp-stat"><span>Booking</span><b>{{ $n($r->bk ?? 0) }}</b><small>{{ ($r->bk_val ?? 0) ? 'Rp '.$n($r->bk_val) : '–' }}</small></div>
        <div class="wp-stat"><span>Dibaca</span><b>{{ $V ? $pct($r->s50, $V).'%' : '–' }}</b><small>gulir ≥50% · {{ $V ? $dur($r->avg_sec) : '–' }}</small></div>
      </div>

      <details class="wp-more"><summary>Lihat detail: sumber, grafik{{ $p->seo ? ', analisa SEO ('.$p->seo['score'].'/100)' : '' }}</summary>
      <div class="wp-cols">
        <div>
          <p class="wp-h">Sumber kunjungan</p>
          @forelse ($p->channels as $c)
            <div class="wp-ch"><span>{{ $c->label }}</span><span>{{ $n($c->n) }} · <b>{{ $c->wa }} chat</b></span></div>
          @empty <p class="d" style="margin:0">Belum ada data.</p> @endforelse
        </div>
        <div>
          <p class="wp-h">12 bulan terakhir</p>
          <div class="wp-bars">
            @foreach ($p->months as $m)
              <div title="{{ $m['full'] }}: {{ $m['n'] }} kunjungan, {{ $m['seo'] }} dari Google"><i style="height:{{ round($m['n'] / $mx * 100) }}%"><u style="height:{{ $m['n'] ? round($m['seo'] / $m['n'] * 100) : 0 }}%"></u></i><span>{{ $m['label'] }}</span></div>
            @endforeach
          </div>
          <div class="mk-legend" style="margin-top:6px;font-size:11px"><span><i style="background:#535E33"></i>Kunjungan</span><span><i style="background:#3F9A6B"></i>Dari Google</span></div>
        </div>
      </div>

      @if ($p->seo)
        @php $sq = $p->seo; $kwl = mb_strtolower((string) ($p->meta['keyword'] ?? '')); $bold = fn ($t) => $kwl !== '' ? preg_replace('/('.preg_quote(e($p->meta['keyword']), '/').')/iu', '<b>$1</b>', e($t)) : e($t); @endphp
        <div class="wp-seo">
          <div>
            <p class="wp-h">SEO halaman ini</p>
            <div style="display:flex;align-items:center;gap:14px">
              <div class="wp-score" style="--c:{{ $sq['color'] }};--p:{{ $sq['score'] }}"><b>{{ $sq['score'] }}</b></div>
              <div><div style="font-weight:700;color:{{ $sq['color'] }}">{{ $sq['label'] }}</div>
                <div style="font-size:12.5px;opacity:.7">Kata kunci utama: <b>{{ $p->meta['keyword'] ?: 'belum diisi' }}</b></div></div>
            </div>
            <p class="wp-h" style="margin-top:16px">Tampilan di Google</p>
            <div class="wp-snip">
              <div class="u">{{ preg_replace('#^https?://#', '', rtrim(url('/'), '/')) }}{{ $p->path === '/' ? '' : ' › '.trim($p->path, '/') }}</div>
              <div class="t">{!! $bold(\Illuminate\Support\Str::limit($p->meta['title'], 60, ' …')) !!}</div>
              <div class="d">{!! $bold(\Illuminate\Support\Str::limit($p->meta['desc'] ?: 'Google akan mengambil teks dari halaman karena deskripsi kosong.', 158, ' …')) !!}</div>
            </div>
          </div>
          <div>
            <p class="wp-h">Analisis ({{ count($sq['checks']) }} poin)</p>
            @foreach ($sq['checks'] as [$st, $label, $tip])
              <div class="wp-ck" title="{{ $tip }}"><i class="dot {{ $st }}"></i><span>{{ $label }}@if ($tip && $st !== 'good')<small style="display:block;opacity:.6">{{ $tip }}</small>@endif</span></div>
            @endforeach
          </div>
        </div>
      @endif
      </details>
      @if ($p->seo)
        @php $sq = $p->seo; @endphp
        <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:12px">
              @if ($sq['score'] < 100){{ ($this->optimizeAction)(['path' => $p->path]) }}@endif
              @if (! empty($p->meta['edit_url']))<a href="{{ $p->meta['edit_url'] }}" class="wp-btn">✎ Ubah halaman</a>{{ ($this->toggleAction)(['id' => $p->meta['area_id'], 'draft' => ! empty($p->meta['draft'])]) }}<a href="{{ url($p->path) }}" target="_blank" rel="noopener" class="wp-btn">Lihat ↗</a>@else{{ ($this->seoAction)(['path' => $p->path]) }}@endif
              @if (empty($p->meta['draft']))<a href="https://search.google.com/search-console/inspect?resource_id={{ urlencode($property) }}&id={{ urlencode(url($p->path)) }}" target="_blank" rel="noopener" class="wp-btn">Minta Google index ↗</a>@endif
            </div>
      @endif
    </div>
  @endforeach


  <div class="mk-card">
    <div class="mk-eye">Link pendek & link KOL</div>
    <h3>Semua link yang mengarah ke website</h3>
    <p class="d">Link ini tidak dibaca Google sebagai halaman (langsung diarahkan ke beranda), tapi setiap kunjungan dari link tercatat sesuai sumbernya. Klik link untuk menyalin.</p>
    <div class="mk-tw"><table>
      <tr><th>Link</th><th>Dipakai untuk</th><th class="r">Kunjungan</th><th class="r">Chat WA</th><th class="r">Konversi</th><th class="r">Booking</th><th class="r">Nilai</th></tr>
      @foreach ($short as $l)
        @php $r = $l->r; @endphp
        <tr><td><button type="button" class="wp-copy" x-data x-on:click="navigator.clipboard.writeText('{{ url($l->path) }}'); $el.dataset.ok = 1; setTimeout(() => delete $el.dataset.ok, 1500)">{{ preg_replace('#^https?://#', '', url($l->path)) }}</button>@if ($l->alias)<small style="display:block;opacity:.55">juga {{ implode(', ', $l->alias) }}</small>@endif</td>
          <td>{{ $l->label }}</td><td class="r">{{ $n($r->visits ?? 0) }}</td><td class="r"><b>{{ $n($r->wa ?? 0) }}</b></td><td class="r">{{ ($r->visits ?? 0) ? $pct($r->wa, $r->visits).'%' : '–' }}</td>
          <td class="r">{{ $n($r->bk ?? 0) }}</td><td class="r">{{ ($r->bk_val ?? 0) ? 'Rp '.$n($r->bk_val) : '–' }}</td></tr>
      @endforeach
      @forelse ($kolLinks as $l)
        @php $r = $l->r; @endphp
        <tr><td><button type="button" class="wp-copy" x-data x-on:click="navigator.clipboard.writeText('{{ url($l->path) }}'); $el.dataset.ok = 1; setTimeout(() => delete $el.dataset.ok, 1500)">{{ preg_replace('#^https?://#', '', url($l->path)) }}</button></td>
          <td>KOL: {{ $l->label }}<small style="display:block;opacity:.55">{{ $l->note }}</small></td><td class="r">{{ $n($r->visits ?? 0) }}</td><td class="r"><b>{{ $n($r->wa ?? 0) }}</b></td><td class="r">{{ ($r->visits ?? 0) ? $pct($r->wa, $r->visits).'%' : '–' }}</td>
          <td class="r">{{ $n($r->bk ?? 0) }}</td><td class="r">{{ ($r->bk_val ?? 0) ? 'Rp '.$n($r->bk_val) : '–' }}</td></tr>
      @empty
        <tr><td colspan="7" style="opacity:.6">Link KOL muncul otomatis setelah KOL ditambahkan di menu Daftar KOL.</td></tr>
      @endforelse
    </table></div>
  </div>

  <div class="mk-card mk-tip">
    <h3>Kata kunci yang dicari orang di Google</h3>
    <p class="d" style="margin:0">Website bisa mencatat kunjungan dari Google per halaman (di atas). Kata kunci persisnya (mis. "spa bekasi timur") hanya tersedia di Google Search Console. Bisa disambungkan nanti bersama halaman SEO per area.</p>
  </div>
</div>
</x-filament-panels::page>

@php
    $pct = fn ($a, $b) => $b > 0 ? round($a / $b * 100, 1) : 0;
    $n = fn ($v) => number_format((float) $v, 0, ',', '.');
    $rp = function ($v) { $v = (float) $v; return $v >= 1e9 ? 'Rp '.number_format($v / 1e9, 1, ',', '.').' M' : ($v >= 1e6 ? 'Rp '.number_format($v / 1e6, 1, ',', '.').' jt' : 'Rp '.number_format($v, 0, ',', '.')); };
    $dur = function ($s) { $s = (int) round($s); return $s >= 60 ? intdiv($s, 60).'m '.($s % 60).'d' : $s.' dtk'; };
    $V = (int) ($t->visits ?? 0);
    $yoy = function ($now, $prev) {
        $now = (float) $now; $prev = (float) $prev;
        if ($prev <= 0) return $now > 0 ? '<span class="mk-chip up">baru</span>' : '<span class="mk-chip">–</span>';
        $c = round(($now - $prev) / $prev * 100);
        return '<span class="mk-chip '.($c >= 0 ? 'up' : 'down').'">'.($c >= 0 ? '▲ ' : '▼ ').abs($c).'%</span>';
    };
    // Grafik tren (SVG)
    $W = 1000; $H = 200; $cnt = max(1, count($trend) - 1);
    $mv = max(1, collect($trend)->max('visits')); $mw = max(1, collect($trend)->max('wa'));
    $pt = fn ($i, $v, $m) => round($i / $cnt * $W, 1).','.round($H - 8 - ($v / $m) * ($H - 30), 1);
    $lineV = collect($trend)->values()->map(fn ($r, $i) => $pt($i, $r['visits'], $mv))->implode(' ');
    $lineW = collect($trend)->values()->map(fn ($r, $i) => $pt($i, $r['wa'], $mw))->implode(' ');
    // Donat asal chat
    $chatTotal = array_sum($chat); $C = 2 * M_PI * 70; $off = 0;
    $donutColors = ['Iklan' => '#A8823F', 'Organik' => '#8E9A6B', 'Langsung / tidak diketahui' => '#D9D2C1'];
    $ring = function ($p, $color = '#535E33') { $c = 2 * M_PI * 26; $d = max(0, min(100, $p)) / 100 * $c;
        return '<svg viewBox="0 0 64 64" class="mk-ring"><circle cx="32" cy="32" r="26" fill="none" stroke="rgba(83,94,51,.12)" stroke-width="7"/><circle cx="32" cy="32" r="26" fill="none" stroke="'.$color.'" stroke-width="7" stroke-linecap="round" stroke-dasharray="'.round($d, 1).' '.round($c, 1).'" transform="rotate(-90 32 32)"/></svg>'; };
    $chColors = ['google-ads' => '#4C7BD9', 'meta-ads' => '#7B61C9', 'tiktok-ads' => '#1c2116', 'google' => '#3F9A6B', 'instagram' => '#C85A8E', 'facebook' => '#4867AA', 'tiktok' => '#444', 'whatsapp' => '#25A35A', 'maps' => '#D08A2E', 'campaign' => '#A8823F', 'referral' => '#8E9A6B', 'direct' => '#B7AE9A'];
    $rangeLabel = $ranges[$range] ?? '';
@endphp
<x-filament-panels::page>
<style>
.mk{--g:#535E33;--sage:#8E9A6B;--gold:#A8823F;--gold2:#C9A86A;--ink:#1c2116;--line:rgba(83,94,51,.12);font-size:14px;color:var(--ink)}
.dark .mk{--line:rgba(255,255,255,.1);color:#ECE8DD}
.mk-serif{font-family:'Cormorant Garamond',Georgia,serif}
.mk-tabs{display:inline-flex;gap:4px;padding:5px;border-radius:999px;background:rgba(255,255,255,.75);box-shadow:0 1px 2px rgba(0,0,0,.04),inset 0 0 0 1px var(--line)}
.dark .mk-tabs{background:rgba(255,255,255,.04)}
.mk-tabs{max-width:100%;overflow-x:auto;scrollbar-width:none}
.mk-tabs button{white-space:nowrap;flex:none;padding:8px 16px;border-radius:999px;border:0;background:transparent;font-weight:600;font-size:13px;cursor:pointer;color:inherit;opacity:.7;transition:.2s}
.mk-tabs button:hover{opacity:1}
.mk-tabs button.on{background:linear-gradient(135deg,#2b3322,#1c2116);color:#F6F3EC;opacity:1;box-shadow:0 6px 16px -8px rgba(0,0,0,.6)}
.mk-card{border:1px solid var(--line);border-radius:22px;padding:22px;background:rgba(255,255,255,.88);box-shadow:0 1px 2px rgba(28,33,22,.04),0 14px 36px -18px rgba(28,33,22,.18)}
.dark .mk-card{background:rgba(255,255,255,.03)}
.mk h3{font-family:'Cormorant Garamond',Georgia,serif;font-size:22px;font-weight:600;margin:0 0 2px;letter-spacing:-.005em}
.mk p.d{margin:0 0 16px;font-size:12.5px;opacity:.6}
.mk-eye{font-size:10.5px;letter-spacing:.2em;text-transform:uppercase;font-weight:700;color:var(--gold)}
.mk-chip{display:inline-flex;align-items:center;gap:3px;padding:2px 8px;border-radius:999px;font-size:11px;font-weight:700;background:rgba(127,127,127,.12);opacity:.85}
.mk-chip.up{background:rgba(63,154,107,.14);color:#2f7d52}.mk-chip.down{background:rgba(180,71,46,.12);color:#b4472e}
/* Hero */
.mk-hero{position:relative;overflow:hidden;border-radius:26px;padding:28px 30px 18px;color:#F6F3EC;background:radial-gradient(700px 300px at 100% 0%,rgba(201,168,106,.28),transparent 60%),radial-gradient(500px 300px at 0% 100%,rgba(142,154,107,.25),transparent 60%),linear-gradient(135deg,#2e3724,#1a1f14);box-shadow:0 30px 60px -30px rgba(28,33,22,.7)}
.mk-hero::after{content:"";position:absolute;inset:0;background:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='40' height='40'%3E%3Cpath d='M0 40L40 0' stroke='rgba(255,255,255,.025)'/%3E%3C/svg%3E");pointer-events:none}
.mk-hero .mk-chip{background:rgba(255,255,255,.1);color:#F6F3EC}.mk-hero .mk-chip.up{background:rgba(120,200,150,.18);color:#a8e6c0}.mk-hero .mk-chip.down{background:rgba(240,120,90,.2);color:#ffb7a3}
.mk-kpis{display:grid;grid-template-columns:repeat(4,1fr);gap:0;margin-top:18px}
.mk-kpi{padding:4px 22px;border-left:1px solid rgba(255,255,255,.1)}.mk-kpi:first-child{padding-left:0;border-left:0}
.mk-kpi small{display:block;font-size:11px;letter-spacing:.14em;text-transform:uppercase;opacity:.6;font-weight:600}
.mk-kpi b{display:block;font-family:'Cormorant Garamond',Georgia,serif;font-size:46px;line-height:1.05;font-weight:600;margin:6px 0 6px;letter-spacing:-.01em}
.mk-kpi b.gold{color:var(--gold2)}
.mk-kpi em{font-style:normal;font-size:12px;opacity:.65}
.mk-trend{margin-top:18px;position:relative}
.mk-trend svg{width:100%;height:190px;display:block;overflow:visible}
.mk-trend-l{display:flex;justify-content:space-between;font-size:10.5px;opacity:.45;margin-top:6px}
.mk-legend{display:flex;gap:16px;font-size:12px;opacity:.8}.mk-legend i{display:inline-block;width:10px;height:10px;border-radius:3px;margin-right:6px;vertical-align:-1px}
@media(max-width:600px){.mk-hero{padding:22px 20px 14px;border-radius:22px}.mk-kpi{padding:4px 14px}.mk-kpi b{font-size:32px}.mk-kpi small{font-size:10px}.mk-trend svg{height:140px}}
@media(max-width:900px){.mk-kpis{grid-template-columns:repeat(2,1fr);row-gap:18px}.mk-kpi:nth-child(3){padding-left:0;border-left:0}}
/* Mini KPI */
.mk-minis{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:12px}
.mk-mini{display:flex;align-items:center;gap:12px;padding:16px}
.mk-ring{width:50px;height:50px;flex:none}
.mk-mini small{display:block;font-size:10px;letter-spacing:.08em;text-transform:uppercase;opacity:.55;font-weight:700;white-space:nowrap}
.mk-mini em{display:block;line-height:1.35}
.mk-mini b{display:block;font-family:'Cormorant Garamond',Georgia,serif;font-size:30px;font-weight:600;line-height:1.1}
.mk-mini em{font-style:normal;font-size:11.5px;opacity:.6}
/* Corong */
.mk-fun{display:flex;flex-direction:column;align-items:center;gap:4px}
.mk-fun-s{position:relative;height:46px;border-radius:12px;display:flex;align-items:center;justify-content:space-between;padding:0 16px;color:#fff;font-weight:600;font-size:13px;min-width:220px;transition:width .6s}
.mk-fun-s b{font-family:'Cormorant Garamond',Georgia,serif;font-size:22px;font-weight:600}
.mk-fun-d{font-size:11px;opacity:.55;font-weight:600}
/* Donat */
.mk-donut{display:flex;align-items:center;gap:22px;flex-wrap:wrap}
.mk-donut svg{width:170px;height:170px;flex:none}
.mk-lg{flex:1;min-width:180px;display:flex;flex-direction:column;gap:12px}
.mk-lg div{display:flex;align-items:center;gap:10px}.mk-lg i{width:12px;height:12px;border-radius:4px;flex:none}
.mk-lg span{flex:1;font-size:13px}.mk-lg b{font-family:'Cormorant Garamond',Georgia,serif;font-size:22px}
/* Peringkat sumber */
.mk-rank{display:flex;flex-direction:column;gap:12px}
.mk-rank-r{display:grid;grid-template-columns:170px 1fr 70px 80px 100px;gap:14px;align-items:center;font-size:13px}
.mk-rank-r .bar{height:10px;border-radius:999px;background:rgba(83,94,51,.08);overflow:hidden}.mk-rank-r .bar i{display:block;height:100%;border-radius:999px}
.mk-rank-r .dot{display:inline-block;width:9px;height:9px;border-radius:50%;margin-right:8px}
.mk-rank-h{font-size:10.5px;letter-spacing:.12em;text-transform:uppercase;opacity:.5;font-weight:700}
@media(max-width:800px){.mk-rank-r{grid-template-columns:120px 1fr 60px}.mk-rank-r>:nth-child(4),.mk-rank-r>:nth-child(5){display:none}}
/* Interaksi */
.mk-tiles{display:grid;grid-template-columns:repeat(2,1fr);gap:10px}
.mk-tile{display:flex;align-items:center;gap:12px;padding:12px 14px;border-radius:16px;background:rgba(246,243,236,.8);border:1px solid var(--line)}
.dark .mk-tile{background:rgba(255,255,255,.03)}
.mk-tile .ic{width:36px;height:36px;border-radius:11px;display:grid;place-items:center;background:linear-gradient(135deg,#535E33,#3f4826);color:#F6F3EC;flex:none}
.mk-tile .ic svg{width:18px;height:18px}
.mk-tile span{display:block;font-size:11.5px;opacity:.6;line-height:1.3}.mk-tile b{font-family:'Cormorant Garamond',Georgia,serif;font-size:24px;line-height:1}
/* Umum */
.mk-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:12px}
.mk-tw{overflow-x:auto}
.mk table{width:100%;border-collapse:collapse;font-size:13px}
.mk th{text-align:left;font-weight:700;font-size:10.5px;letter-spacing:.1em;text-transform:uppercase;opacity:.55;padding:10px;border-bottom:1px solid var(--line);white-space:nowrap}
.mk td{padding:11px 10px;border-bottom:1px solid var(--line);white-space:nowrap}
.mk tr:last-child td{border-bottom:0}
.mk tbody tr:hover td,.mk tr:hover td{background:rgba(201,168,106,.05)}
.mk td.r,.mk th.r{text-align:right}
.mk-bar{position:relative;height:34px;border-radius:10px;background:rgba(83,94,51,.06);overflow:hidden;margin-bottom:8px}
.mk-bar i{position:absolute;inset:0 auto 0 0;background:linear-gradient(90deg,rgba(83,94,51,.55),rgba(142,154,107,.35));border-radius:10px}
.mk-bar span{position:relative;display:flex;justify-content:space-between;align-items:center;height:100%;padding:0 14px;font-size:12.5px;font-weight:600}
.mk-2{display:grid;grid-template-columns:repeat(auto-fit,minmax(360px,1fr));gap:18px}
.mk-tip{font-size:12.5px;line-height:1.65}
.mk-tip li{margin-bottom:4px}
.mk-hr{display:flex;align-items:flex-end;gap:4px;height:150px}
.mk-hr div{flex:1;background:linear-gradient(180deg,#8E9A6B,#535E33);border-radius:6px 6px 2px 2px;min-height:3px;position:relative;opacity:.85}
.mk-hr div.pk{background:linear-gradient(180deg,#C9A86A,#A8823F);opacity:1}
.mk-hr-l{display:flex;gap:4px;font-size:10px;opacity:.5;margin-top:6px}.mk-hr-l span{flex:1;text-align:center}
.mk-yoy{display:flex;align-items:flex-end;gap:10px;height:170px;padding-top:10px}
.mk-yoy>div{flex:1;display:flex;flex-direction:column;align-items:center;gap:6px;height:100%;justify-content:flex-end}
.mk-yoy .bs{display:flex;align-items:flex-end;gap:3px;height:100%;width:100%;justify-content:center}
.mk-yoy .bs i{width:40%;max-width:16px;border-radius:5px 5px 2px 2px;min-height:2px}
.mk-yoy span{font-size:10px;opacity:.55;white-space:nowrap}
</style>
<div class="mk" style="display:flex;flex-direction:column;gap:22px">

  <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap">
    <div class="mk-tabs">
      @foreach ($ranges as $k => $l)
        <button type="button" wire:click="$set('range', '{{ $k }}')" class="{{ $range === (string) $k ? 'on' : '' }}">{{ $l }}</button>
      @endforeach
    </div>
    <span style="font-size:12px;opacity:.55">Tanpa bot · IP disimpan maks. 90 hari · data ±2 tahun</span>
  </div>

  {{-- HERO --}}
  <section class="mk-hero">
    <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:12px;flex-wrap:wrap;position:relative;z-index:1">
      <div>
        <div class="mk-eye" style="color:#C9A86A">Ringkasan · {{ $rangeLabel }}</div>
        <div class="mk-serif" style="font-size:30px;font-weight:600;line-height:1.15;margin-top:4px">Performa website &amp; iklan</div>
      </div>
      <div class="mk-legend" style="margin-top:8px"><span><i style="background:#8E9A6B"></i>Kunjungan</span><span><i style="background:#C9A86A"></i>Chat WhatsApp</span></div>
    </div>
    <div class="mk-kpis" style="position:relative;z-index:1">
      <div class="mk-kpi"><small>Kunjungan</small><b>{{ $n($V) }}</b><em>{!! $yoy($V, $ly->visits ?? 0) !!} vs tahun lalu</em></div>
      <div class="mk-kpi"><small>Chat WhatsApp</small><b>{{ $n($t->wa ?? 0) }}</b><em>{!! $yoy($t->wa ?? 0, $ly->wa ?? 0) !!} · konversi {{ $pct($t->wa ?? 0, $V) }}%</em></div>
      <div class="mk-kpi"><small>Jadi booking</small><b>{{ $n($t->bk ?? 0) }}</b><em>{!! $yoy($t->bk ?? 0, $ly->bk ?? 0) !!} · {{ $pct($t->bk ?? 0, $t->wa ?? 0) }}% dari chat</em></div>
      <div class="mk-kpi"><small>Nilai booking</small><b class="gold">{{ $rp($t->bk_val ?? 0) }}</b><em>{!! $yoy($t->bk_val ?? 0, $ly->bk_val ?? 0) !!} vs tahun lalu</em></div>
    </div>
    <div class="mk-trend" style="z-index:1">
      <svg viewBox="0 0 {{ $W }} {{ $H }}" preserveAspectRatio="none" aria-label="Grafik tren kunjungan dan chat">
        <defs>
          <linearGradient id="mkA" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#8E9A6B" stop-opacity=".55"/><stop offset="1" stop-color="#8E9A6B" stop-opacity="0"/></linearGradient>
          <linearGradient id="mkB" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#C9A86A" stop-opacity=".35"/><stop offset="1" stop-color="#C9A86A" stop-opacity="0"/></linearGradient>
        </defs>
        @for ($g = 1; $g <= 3; $g++)<line x1="0" x2="{{ $W }}" y1="{{ $H - 8 - $g * ($H - 30) / 3 }}" y2="{{ $H - 8 - $g * ($H - 30) / 3 }}" stroke="rgba(255,255,255,.07)" stroke-dasharray="4 6"/>@endfor
        <polygon points="0,{{ $H }} {{ $lineV }} {{ $W }},{{ $H }}" fill="url(#mkA)"/>
        <polyline points="{{ $lineV }}" fill="none" stroke="#B5C08F" stroke-width="2.5" vector-effect="non-scaling-stroke" stroke-linejoin="round"/>
        <polygon points="0,{{ $H }} {{ $lineW }} {{ $W }},{{ $H }}" fill="url(#mkB)"/>
        <polyline points="{{ $lineW }}" fill="none" stroke="#C9A86A" stroke-width="2.5" vector-effect="non-scaling-stroke" stroke-linejoin="round"/>
      </svg>
      @php $tl = collect($trend)->values(); $every = max(1, (int) ceil($tl->count() / 8)); @endphp
      <div class="mk-trend-l">@foreach ($tl as $i => $r)@if ($i % $every === 0 || $i === $tl->count() - 1)<span>{{ $r['label'] }}</span>@endif @endforeach</div>
    </div>
  </section>

  {{-- KPI cincin --}}
  <div class="mk-minis">
    <div class="mk-card mk-mini">{!! $ring($pct($t->quality ?? 0, $V)) !!}<div><small>Berkualitas</small><b>{{ $pct($t->quality ?? 0, $V) }}%</b><em>gulir ≥50% &amp; aktif ≥30 dtk</em></div></div>
    <div class="mk-card mk-mini">{!! $ring($pct($t->wa ?? 0, $V) * 5, '#A8823F') !!}<div><small>Konversi chat</small><b>{{ $pct($t->wa ?? 0, $V) }}%</b><em>kunjungan → chat WhatsApp</em></div></div>
    <div class="mk-card mk-mini">{!! $ring($pct($t->bk ?? 0, $t->wa ?? 0), '#3F9A6B') !!}<div><small>Chat → booking</small><b>{{ $pct($t->bk ?? 0, $t->wa ?? 0) }}%</b><em>ditandai di Leads WhatsApp</em></div></div>
    <div class="mk-card mk-mini">{!! $ring($pct($t->bounce ?? 0, $V), '#B4472E') !!}<div><small>Bounce</small><b>{{ $pct($t->bounce ?? 0, $V) }}%</b><em>gulir &lt;25% &amp; &lt;10 dtk</em></div></div>
    <div class="mk-card mk-mini">{!! $ring(min(100, ($t->avg_sec ?? 0) / 120 * 100), '#8E9A6B') !!}<div><small>Waktu aktif</small><b>{{ $dur($t->avg_sec ?? 0) }}</b><em>rata-rata gulir {{ round($t->avg_scroll ?? 0) }}% · {{ $pct($t->ret_n ?? 0, $V) }}% kembali</em></div></div>
  </div>

  {{-- Corong + Donat --}}
  <div class="mk-2">
    <div class="mk-card">
      <div class="mk-eye">Corong</div>
      <h3>Dari kunjungan sampai booking</h3>
      <p class="d">Setiap tahap menunjukkan berapa yang lanjut ke tahap berikutnya.</p>
      @php
        $steps = [['Masuk halaman', $V, '#8E9A6B'], ['Gulir 50%', $t->s50 ?? 0, '#76824f'], ['Berkualitas (≥30 dtk)', $t->quality ?? 0, '#535E33'], ['Chat WhatsApp', $t->wa ?? 0, '#A8823F'], ['Jadi booking', $t->bk ?? 0, '#2f7d52']];
        $prev = null;
      @endphp
      <div class="mk-fun">
        @foreach ($steps as [$l, $v, $c])
          @if ($prev !== null)<div class="mk-fun-d">↓ {{ min(100, $pct($v, $prev)) }}% lanjut</div>@endif
          <div class="mk-fun-s" style="width:{{ max(40, 100 - $loop->index * 14) }}%;height:52px;background:linear-gradient(135deg,{{ $c }},{{ $c }}dd)"><span>{{ $l }}</span><b>{{ $n($v) }}</b></div>
          @php $prev = $v; @endphp
        @endforeach
      </div>
    </div>
    <div style="display:flex;flex-direction:column;gap:18px">
      <div class="mk-card">
        <div class="mk-eye">Asal chat</div>
        <h3>Chat WhatsApp masuk dari mana?</h3>
        <p class="d">Iklan berbayar, organik (Google, Instagram, Maps), atau langsung.</p>
        <div class="mk-donut">
          <svg viewBox="0 0 180 180">
            <circle cx="90" cy="90" r="70" fill="none" stroke="rgba(83,94,51,.08)" stroke-width="22"/>
            @foreach ($chat as $l => $v)
              @php $len = $chatTotal ? $v / $chatTotal * $C : 0; @endphp
              @if ($len > 0)<circle cx="90" cy="90" r="70" fill="none" stroke="{{ $donutColors[$l] }}" stroke-width="22" stroke-dasharray="{{ round($len, 2) }} {{ round($C, 2) }}" stroke-dashoffset="{{ round(-$off, 2) }}" transform="rotate(-90 90 90)"/>@endif
              @php $off += $len; @endphp
            @endforeach
            <text x="90" y="88" text-anchor="middle" style="font:600 34px 'Cormorant Garamond',Georgia,serif;fill:currentColor">{{ $n($chatTotal) }}</text>
            <text x="90" y="110" text-anchor="middle" style="font:600 10px Inter,sans-serif;letter-spacing:.15em;fill:currentColor;opacity:.5">CHAT</text>
          </svg>
          <div class="mk-lg">
            @foreach ($chat as $l => $v)
              <div><i style="background:{{ $donutColors[$l] }}"></i><span>{{ $l }}<br><small style="opacity:.55">konversi {{ $pct($v, $chatVisits[$l]) }}% dari {{ $n($chatVisits[$l]) }} kunjungan</small></span><b>{{ $pct($v, $chatTotal) }}%</b></div>
            @endforeach
          </div>
        </div>
      </div>
      <div class="mk-card">
        <div class="mk-eye">Sinyal minat</div>
        <h3>Interaksi penting</h3>
        @php
          $ic = [
            'phone' => '<path d="M3 5a2 2 0 012-2h2.3a1 1 0 01.95.68l1.1 3.3a1 1 0 01-.5 1.2l-1.6.8a11 11 0 005.5 5.5l.8-1.6a1 1 0 011.2-.5l3.3 1.1a1 1 0 01.68.95V19a2 2 0 01-2 2h-1C9.7 21 3 14.3 3 6V5z"/>',
            'pin' => '<path d="M12 21s-7-6.2-7-11a7 7 0 1114 0c0 4.8-7 11-7 11z"/><circle cx="12" cy="10" r="2.5"/>',
            'heart' => '<path d="M12 20s-7-4.4-7-10a4 4 0 017-2.6A4 4 0 0119 10c0 5.6-7 10-7 10z"/>',
            'q' => '<circle cx="12" cy="12" r="9"/><path d="M9.5 9.5a2.5 2.5 0 114 2c-.9.6-1.5 1.1-1.5 2.2M12 17h.01"/>',
            'chat' => '<path d="M4 5h16v11H8l-4 4V5z"/>',
            'tap' => '<path d="M9 11V5a2 2 0 114 0v5l4.5.9a2 2 0 011.6 2.3L18 19a2 2 0 01-2 1.6H11a2 2 0 01-1.6-.8L5.6 15a1.5 1.5 0 012.3-1.9L9 14"/>',
          ];
          $tiles = [['phone', 'Klik telepon', $t->phone ?? 0], ['pin', 'Petunjuk arah', $t->dir ?? 0], ['heart', 'Klik IG / TikTok', $t->social ?? 0], ['q', 'Buka FAQ', $t->faq ?? 0], ['chat', 'Sapaan admin tampil', $t->hi ?? 0], ['tap', 'Chat setelah sapaan', ($t->hi_wa ?? 0)]];
        @endphp
        <div class="mk-tiles" style="margin-top:12px">
          @foreach ($tiles as [$k, $l, $v])
            <div class="mk-tile"><div class="ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">{!! $ic[$k] !!}</svg></div><div><span>{{ $l }}</span><b>{{ $n($v) }}</b></div></div>
          @endforeach
        </div>
      </div>
    </div>
  </div>

  {{-- Peringkat sumber --}}
  <div class="mk-card">
    <div class="mk-eye">Sumber trafik</div>
    <h3>Sumber mana yang paling menghasilkan?</h3>
    <p class="d">Panjang batang = jumlah kunjungan. Bandingkan konversi dan nilai booking antar sumber.</p>
    @if ($channels->isEmpty())<p class="d" style="margin:0">Belum ada data.</p>@else
    @php $mxv = max(1, $channels->max('visits')); @endphp
    <div class="mk-rank">
      <div class="mk-rank-r mk-rank-h"><span>Sumber</span><span>Kunjungan</span><span style="text-align:right">Chat</span><span style="text-align:right">Konversi</span><span style="text-align:right">Booking</span></div>
      @foreach ($channels as $r)
        @php $col = $chColors[$r->k] ?? '#8E9A6B'; @endphp
        <div class="mk-rank-r">
          <span><i class="dot" style="background:{{ $col }}"></i><b>{{ $r->label }}</b></span>
          <span style="display:flex;align-items:center;gap:10px"><span class="bar" style="flex:1"><i style="width:{{ max(2, $r->visits / $mxv * 100) }}%;background:linear-gradient(90deg,{{ $col }},{{ $col }}99)"></i></span><span style="min-width:44px;text-align:right;opacity:.7">{{ $n($r->visits) }}</span></span>
          <span style="text-align:right"><b>{{ $n($r->wa) }}</b></span>
          <span style="text-align:right"><span class="mk-chip {{ $pct($r->wa, $r->visits) >= $pct($t->wa ?? 0, $V) ? 'up' : '' }}">{{ $pct($r->wa, $r->visits) }}%</span></span>
          <span style="text-align:right">{{ $r->bk ? $n($r->bk).' · '.$rp($r->bk_val) : '–' }}</span>
        </div>
      @endforeach
    </div>
    <details style="margin-top:16px"><summary style="cursor:pointer;font-size:12.5px;font-weight:600;opacity:.7">Lihat corong lengkap per sumber</summary>
    <div class="mk-tw" style="margin-top:10px"><table>
      <tr><th>Sumber</th><th class="r">Kunjungan</th><th class="r">Gulir 25%</th><th class="r">50%</th><th class="r">75%</th><th class="r">100%</th><th class="r">Berkualitas</th><th class="r">Waktu aktif</th><th class="r">Bounce</th><th class="r">Chat WA</th><th class="r">Konversi</th><th class="r">Booking</th><th class="r">Nilai</th></tr>
      @foreach ($channels as $r)
        <tr><td><b>{{ $r->label }}</b></td><td class="r">{{ $n($r->visits) }}</td><td class="r">{{ $pct($r->s25, $r->visits) }}%</td><td class="r">{{ $pct($r->s50, $r->visits) }}%</td><td class="r">{{ $pct($r->s75, $r->visits) }}%</td><td class="r">{{ $pct($r->s100, $r->visits) }}%</td><td class="r">{{ $pct($r->quality, $r->visits) }}%</td><td class="r">{{ $dur($r->avg_sec) }}</td><td class="r">{{ $pct($r->bounce, $r->visits) }}%</td><td class="r"><b>{{ $n($r->wa) }}</b></td><td class="r"><b style="color:#535E33">{{ $pct($r->wa, $r->visits) }}%</b></td><td class="r"><b>{{ $n($r->bk) }}</b></td><td class="r">{{ $r->bk_val ? 'Rp '.$n($r->bk_val) : '–' }}</td></tr>
      @endforeach
    </table></div>
    </details>
    @endif
  </div>

  @foreach ([['Per kampanye iklan', 'Nama kampanye dari parameter utm_campaign di link iklan (lihat cara pasang di bawah).', $campaigns, 'Kampanye'], ['Per ad set / kata kunci', 'Meta: nama ad set. Google: kata kunci yang dicari (utm_term).', $terms, 'Ad set / kata kunci'], ['Per iklan / materi', 'Nama iklan atau materi (utm_content), untuk membandingkan video/foto/teks iklan.', $contents, 'Iklan / materi'], ['Perangkat', '', $devices, 'Perangkat']] as [$title, $desc, $rows, $col])
  <div class="mk-card">
    <h3>{{ $title }}</h3>
    @if ($desc)<p class="d">{{ $desc }}</p>@endif
    @if ($rows->isEmpty())
      <p class="d" style="margin:0">Belum ada data.</p>
    @else
    <div class="mk-tw"><table>
      <tr>@if (isset($rows->first()->src))<th>Sumber</th>@endif<th>{{ $col }}</th><th class="r">Kunjungan</th><th class="r">Gulir 50%</th><th class="r">Gulir 75%</th><th class="r">Berkualitas</th><th class="r">Waktu aktif</th><th class="r">Bounce</th><th class="r">Chat WA</th><th class="r">Konversi</th><th class="r">Booking</th><th class="r">Nilai</th></tr>
      @foreach ($rows as $r)
        <tr>
          @if (isset($r->src))<td>{{ $r->src }}</td>@endif
          <td><b>{{ $r->label ?? $r->k }}</b></td>
          <td class="r">{{ $n($r->visits) }}</td>
          <td class="r">{{ $pct($r->s50, $r->visits) }}%</td>
          <td class="r">{{ $pct($r->s75, $r->visits) }}%</td>
          <td class="r">{{ $pct($r->quality, $r->visits) }}%</td>
          <td class="r">{{ $dur($r->avg_sec) }}</td>
          <td class="r">{{ $pct($r->bounce, $r->visits) }}%</td>
          <td class="r"><b>{{ $n($r->wa) }}</b></td>
          <td class="r"><b style="color:#535E33">{{ $pct($r->wa, $r->visits) }}%</b></td>
          <td class="r"><b>{{ $n($r->bk) }}</b></td>
          <td class="r">{{ $r->bk_val ? 'Rp '.$n($r->bk_val) : '–' }}</td>
        </tr>
      @endforeach
    </table></div>
    @endif
  </div>
  @endforeach

  <div class="mk-card">
    <div class="mk-eye">Lokasi</div>
    <h3>Perkiraan lokasi pengunjung</h3>
    <p class="d">Dari alamat IP. Internet HP sering tercatat di kota pusat operator (mis. Jakarta), jadi anggap sebagai perkiraan. Pakai untuk menyetel target lokasi iklan.</p>
    @if ($locations->isEmpty())<p class="d" style="margin:0">Belum ada data.</p>@else
    <div class="mk-tw"><table>
      <tr><th>Lokasi</th><th class="r">Kunjungan</th><th class="r">Berkualitas</th><th class="r">Chat WA</th><th class="r">Konversi</th><th class="r">Booking</th></tr>
      @php $mxl = max(1, $locations->max('visits')); @endphp
      @foreach ($locations as $r)
        <tr><td style="min-width:260px"><b>{{ $r->label }}</b><div class="mk-rank-r" style="display:block;margin-top:6px"><span class="bar" style="display:block;max-width:260px"><i style="width:{{ max(2, $r->visits / $mxl * 100) }}%;background:linear-gradient(90deg,#535E33,#8E9A6B)"></i></span></div></td><td class="r">{{ $n($r->visits) }}</td><td class="r">{{ $pct($r->quality, $r->visits) }}%</td><td class="r"><b>{{ $n($r->wa) }}</b></td><td class="r"><b style="color:#535E33">{{ $pct($r->wa, $r->visits) }}%</b></td><td class="r">{{ $n($r->bk) }}</td></tr>
      @endforeach
    </table></div>
    @endif
  </div>

  <div class="mk-card">
    <div class="mk-eye" style="color:#b4472e">Keamanan iklan</div>
    <h3>IP mencurigakan (klik iklan berulang tanpa chat)</h3>
    <p class="d">IP yang datang dari iklan 3 kali atau lebih tanpa pernah klik WhatsApp, bisa pesaing atau klik palsu. Salin daftar IP lalu masukkan ke Google Ads: <i>Setelan kampanye › Pengecualian IP</i>. Hati-hati: satu IP internet HP bisa dipakai banyak orang.</p>
    @if ($suspicious->isEmpty())<p class="d" style="margin:0">Tidak ada. Bagus.</p>@else
    <div class="mk-tw"><table>
      <tr><th>IP</th><th class="r">Klik iklan</th><th>Sumber</th><th>Perkiraan lokasi</th><th class="r">Rata-rata waktu</th><th>Terakhir</th></tr>
      @foreach ($suspicious as $r)
        <tr><td><b style="user-select:all">{{ $r->ip }}</b></td><td class="r"><b>{{ $n($r->n) }}</b></td><td>{{ \App\Models\Visit::CHANNELS[$r->channel] ?? $r->channel }}</td><td>{{ $r->city ?: '–' }}</td><td class="r">{{ $dur($r->avg_sec) }}</td><td>{{ \Illuminate\Support\Carbon::parse($r->last_at)->translatedFormat('d M, H:i') }}</td></tr>
      @endforeach
    </table></div>
    <p style="margin:10px 0 4px;font-size:12px;opacity:.7">Semua IP (klik untuk pilih, lalu salin):</p>
    <code style="display:block;padding:10px 12px;border-radius:10px;background:rgba(83,94,51,.08);word-break:break-all;user-select:all;white-space:pre-wrap">{{ $suspicious->pluck('ip')->implode("\n") }}</code>
    @endif
  </div>

  <div class="mk-2">
    <div class="mk-card">
      <div class="mk-eye">Konten</div>
      <h3>Bagian yang dilihat</h3>
      <p class="d">Persentase kunjungan yang melihat tiap bagian halaman.</p>
      @foreach ($sections as $l => $v)
        @php $w = $pct($v, $V); @endphp
        <div class="mk-bar {{ $w < 35 ? 'lt' : '' }}"><i style="width:{{ max($w, 0.5) }}%"></i><span><span>{{ $l }}</span><b>{{ $w }}%</b></span></div>
      @endforeach
    </div>
    <div class="mk-card">
      <div class="mk-eye">Waktu</div>
      <h3>Jam klik WhatsApp</h3>
      <p class="d">Jam paling ramai calon pelanggan menghubungi. Pakai untuk jadwal iklan & jam jaga admin.</p>
      @php $mx = max(1, $hours->max() ?? 1); @endphp
      <div class="mk-hr">@for ($h = 0; $h < 24; $h++)<div class="{{ ($hours[$h] ?? 0) === $mx && $mx > 1 ? 'pk' : '' }}" title="{{ $h }}:00 · {{ $hours[$h] ?? 0 }} klik" style="height:{{ round(($hours[$h] ?? 0) / $mx * 100) }}%"></div>@endfor</div>
      <div class="mk-hr-l">@for ($h = 0; $h < 24; $h++)<span>{{ $h % 3 === 0 ? $h : '' }}</span>@endfor</div>
    </div>
  </div>

  <div class="mk-card">
    <div class="mk-eye">Tahun ke tahun</div>
    <h3>Per bulan: tahun ini vs tahun lalu</h3>
    <p class="d">Chat WhatsApp 12 bulan terakhir dibandingkan bulan yang sama tahun sebelumnya. Data disimpan ±2 tahun.</p>
    @php $mm = max(1, $months->max(fn ($m) => max((int) ($m->now->wa ?? 0), (int) ($m->prev->wa ?? 0)))); @endphp
    <div class="mk-legend" style="margin-bottom:4px"><span><i style="background:#D9D2C1"></i>Tahun lalu</span><span><i style="background:#535E33"></i>Tahun ini</span></div>
    <div class="mk-yoy">
      @foreach ($months->reverse() as $m)
        <div title="{{ $m->date->translatedFormat('M Y') }}: {{ (int) ($m->now->wa ?? 0) }} chat (tahun lalu {{ (int) ($m->prev->wa ?? 0) }})">
          <div class="bs"><i style="height:{{ round(($m->prev->wa ?? 0) / $mm * 100) }}%;background:#D9D2C1"></i><i style="height:{{ round(($m->now->wa ?? 0) / $mm * 100) }}%;background:linear-gradient(180deg,#8E9A6B,#535E33)"></i></div>
          <span>{{ $m->date->translatedFormat('M') }}</span>
        </div>
      @endforeach
    </div>
    <details style="margin-top:14px"><summary style="cursor:pointer;font-size:12.5px;font-weight:600;opacity:.7">Lihat tabel per bulan</summary>
    <div class="mk-tw"><table>
      <tr><th>Bulan</th><th class="r">Kunjungan</th><th class="r">Tahun lalu</th><th class="r">Perubahan</th><th class="r">Chat WA</th><th class="r">Tahun lalu</th><th class="r">Perubahan</th><th class="r">Booking</th><th class="r">Tahun lalu</th><th class="r">Nilai booking</th></tr>
      @foreach ($months as $m)
        <tr>
          <td><b>{{ $m->date->translatedFormat('M Y') }}</b></td>
          <td class="r">{{ $n($m->now->visits ?? 0) }}</td><td class="r" style="opacity:.6">{{ $n($m->prev->visits ?? 0) }}</td><td class="r">{!! $yoy($m->now->visits ?? 0, $m->prev->visits ?? 0) !!}</td>
          <td class="r"><b>{{ $n($m->now->wa ?? 0) }}</b></td><td class="r" style="opacity:.6">{{ $n($m->prev->wa ?? 0) }}</td><td class="r">{!! $yoy($m->now->wa ?? 0, $m->prev->wa ?? 0) !!}</td>
          <td class="r"><b>{{ $n($m->now->bk ?? 0) }}</b></td><td class="r" style="opacity:.6">{{ $n($m->prev->bk ?? 0) }}</td>
          <td class="r">{{ ($m->now->bk_val ?? 0) ? 'Rp '.$n($m->now->bk_val) : '–' }}</td>
        </tr>
      @endforeach
    </table></div>
    </details>
  </div>

  <div class="mk-card">
    <div class="mk-eye">Harian</div>
    <h3>Per hari</h3>
    @if ($daily->isEmpty())<p class="d" style="margin:0">Belum ada data.</p>@else
    <details><summary style="cursor:pointer;font-size:12.5px;font-weight:600;opacity:.7">Lihat tabel per hari (31 hari terakhir dalam periode)</summary>
    <div class="mk-tw"><table>
      <tr><th>Tanggal</th><th class="r">Kunjungan</th><th class="r">Pengunjung</th><th class="r">Gulir 50%</th><th class="r">Berkualitas</th><th class="r">Klik WA</th><th class="r">Konversi</th></tr>
      @foreach ($daily as $r)
        <tr><td>{{ \Illuminate\Support\Carbon::parse($r->k)->translatedFormat('D, d M Y') }}</td><td class="r">{{ $n($r->visits) }}</td><td class="r">{{ $n($r->visitors) }}</td><td class="r">{{ $pct($r->s50, $r->visits) }}%</td><td class="r">{{ $pct($r->quality, $r->visits) }}%</td><td class="r"><b>{{ $n($r->wa) }}</b></td><td class="r">{{ $pct($r->wa, $r->visits) }}%</td></tr>
      @endforeach
    </table></div></details>
    @endif
  </div>

  <div class="mk-card">
    <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:12px;flex-wrap:wrap">
      <div><div class="mk-eye">Bulanan</div><h3>Per bulan: Januari – Desember {{ $year }}</h3>
      <p class="d">Semua bulan dalam satu tahun. Tidak terpengaruh pilihan periode di atas.</p></div>
      @if (count($years) > 1)
        <select wire:model.live="year" style="border:1px solid rgba(83,94,51,.25);border-radius:10px;padding:6px 30px 6px 12px;font-size:13px;background-color:transparent">
          @foreach ($years as $y)<option value="{{ $y }}">{{ $y }}</option>@endforeach
        </select>
      @endif
    </div>
    <div class="mk-tw"><table>
      <tr><th>Bulan</th><th class="r">Kunjungan</th><th class="r">Pengunjung</th><th class="r">Gulir 50%</th><th class="r">Berkualitas</th><th class="r">Klik WA</th><th class="r">Konversi</th><th class="r">Booking</th><th class="r">Nilai booking</th></tr>
      @foreach ($yearMonths as $m)
        @php $r = $m->r; @endphp
        <tr style="{{ $m->future ? 'opacity:.4' : '' }}">
          <td><b>{{ $m->date->translatedFormat('F') }}</b></td>
          @if ($m->future)<td class="r" colspan="8" style="text-align:right">belum berjalan</td>
          @else
          <td class="r">{{ $n($r->visits ?? 0) }}</td><td class="r">{{ $n($r->visitors ?? 0) }}</td>
          <td class="r">{{ ($r->visits ?? 0) ? $pct($r->s50, $r->visits).'%' : '–' }}</td><td class="r">{{ ($r->visits ?? 0) ? $pct($r->quality, $r->visits).'%' : '–' }}</td>
          <td class="r"><b>{{ $n($r->wa ?? 0) }}</b></td><td class="r">{{ ($r->visits ?? 0) ? $pct($r->wa, $r->visits).'%' : '–' }}</td>
          <td class="r"><b>{{ $n($r->bk ?? 0) }}</b></td><td class="r">{{ ($r->bk_val ?? 0) ? 'Rp '.$n($r->bk_val) : '–' }}</td>
          @endif
        </tr>
      @endforeach
      <tr style="border-top:2px solid rgba(83,94,51,.3)">
        <td><b>Total {{ $year }}</b></td><td class="r"><b>{{ $n($yearTotal->visits ?? 0) }}</b></td><td class="r"><b>{{ $n($yearTotal->visitors ?? 0) }}</b></td>
        <td class="r">{{ ($yearTotal->visits ?? 0) ? $pct($yearTotal->s50, $yearTotal->visits).'%' : '–' }}</td><td class="r">{{ ($yearTotal->visits ?? 0) ? $pct($yearTotal->quality, $yearTotal->visits).'%' : '–' }}</td>
        <td class="r"><b>{{ $n($yearTotal->wa ?? 0) }}</b></td><td class="r">{{ ($yearTotal->visits ?? 0) ? $pct($yearTotal->wa, $yearTotal->visits).'%' : '–' }}</td>
        <td class="r"><b>{{ $n($yearTotal->bk ?? 0) }}</b></td><td class="r"><b>{{ ($yearTotal->bk_val ?? 0) ? 'Rp '.$n($yearTotal->bk_val) : '–' }}</b></td>
      </tr>
    </table></div>
  </div>

  <div class="mk-card mk-tip">
    <h3>Cara pasang supaya nama kampanye tercatat</h3>
    <p class="d">Tempel sekali di pengaturan iklan. Nama kampanye, ad set, dan iklan akan terisi otomatis.</p>
    <p style="margin:10px 0 4px"><b>Meta Ads</b> (Facebook/Instagram) → di level iklan, bagian <i>Tracking → URL parameters</i>:</p>
    <code style="display:block;padding:10px 12px;border-radius:10px;background:rgba(83,94,51,.08);word-break:break-all;user-select:all">utm_source=facebook&amp;utm_medium=paid&amp;utm_campaign={{ '{' }}{campaign.name}}&amp;utm_term={{ '{' }}{adset.name}}&amp;utm_content={{ '{' }}{ad.name}}</code>
    <p style="margin:12px 0 4px"><b>Google Ads</b> → <i>Setelan akun → Pelacakan → Akhiran URL final</i> (Final URL suffix):</p>
    <code style="display:block;padding:10px 12px;border-radius:10px;background:rgba(83,94,51,.08);word-break:break-all;user-select:all">utm_source=google&amp;utm_medium=cpc&amp;utm_campaign={_campaign}&amp;utm_term={keyword}&amp;utm_content={creative}</code>
    <p style="margin:8px 0 0">Untuk Google, buat <i>parameter khusus</i> <code>_campaign</code> berisi nama kampanye di setiap kampanye (Setelan kampanye → Opsi URL kampanye). Tanpa itu, Google Ads tetap terdeteksi lewat gclid, tapi nama kampanyenya tampil "(tanpa nama)".</p>
  </div>

  <div class="mk-card mk-tip">
    <h3>Event yang dikirim ke platform iklan (otomatis, jika ID diisi di Pengaturan situs → Tracking)</h3>
    <ul style="margin:8px 0 0;padding-left:18px">
      <li><b>Konversi utama:</b> klik WhatsApp → Meta <code>Contact</code> (+ server API), Google <code>generate_lead</code> + konversi Google Ads. Pesan WhatsApp membawa <b>kode web</b> (mis. MK-7F3K2) untuk dicocokkan di menu Leads WhatsApp.</li>
      <li><b>Booking</b> (ditandai di menu Leads WhatsApp) → Meta <code>Purchase</code> + nilai rupiah lewat server API, dan Google Ads lewat link upload otomatis harian (konversi offline dari GCLID).</li>
      <li><b>Kunjungan berkualitas</b> (gulir ≥50% &amp; aktif ≥30 dtk) → Meta <code>QualityVisit</code>, GA4 <code>quality_visit</code>. Cocok sebagai konversi sekunder / audiens saat iklan masih sedikit konversi.</li>
      <li><b>Kedalaman gulir</b> 25/50/75/100% → Meta <code>ScrollDepth25…100</code>, GA4 <code>scroll_depth</code>.</li>
      <li><b>Waktu aktif</b> 30/60/120/300 dtk → Meta <code>TimeOnPage30…</code>, GA4 <code>engaged_time</code>.</li>
      <li><b>Lihat layanan</b> → Meta <code>ViewContent</code>; lihat lokasi/ulasan → <code>ViewLocation</code>/<code>ViewReviews</code>.</li>
      <li><b>Klik petunjuk arah</b> → Meta <code>FindLocation</code>; klik telepon → <code>ClickPhone</code>; juga FAQ, menu, sapaan → GA4/GTM.</li>
    </ul>
  </div>
</div>
</x-filament-panels::page>

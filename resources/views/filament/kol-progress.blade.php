@php
  $W = 640; $H = 230; $pl = 34; $pr = 44; $pt = 28; $pb = 28;
  $n = count($rows); $cw = ($W - $pl - $pr) / max(1, $n);
  $maxV = max(1, max(array_column($rows, 'visits')));
  $maxC = max(1, max(array_column($rows, 'cum_chats')));
  $viewPts = array_values(array_filter($rows, fn ($r) => $r['views'] !== null));
  $maxViews = max(1, ...array_map(fn ($r) => $r['views'], $viewPts ?: [['views' => 1]]));
  $y = fn ($v, $m) => $pt + ($H - $pt - $pb) * (1 - $v / $m);
  $x = fn ($i) => $pl + $cw * $i + $cw / 2;
  $line = collect($rows)->reject(fn ($r) => $r['future'])->map(fn ($r, $i) => round($x($i), 1).','.round($y($r['cum_chats'], $maxC), 1))->implode(' ');
  $vline = collect($viewPts)->map(fn ($r) => round($x($r['day']), 1).','.round($y($r['views'], $maxViews), 1))->implode(' ');
  $f = fn ($v) => number_format((float) $v, 0, ',', '.');
  $past = array_values(array_filter($rows, fn ($r) => ! $r['future']));
  $last = end($past) ?: $rows[0];
  $peak = collect($past)->sortByDesc('visits')->first();
@endphp
<div style="font-size:13px">
<style>
.kp-k{display:grid;grid-template-columns:repeat(5,1fr);gap:8px;margin-bottom:14px}
.kp-k div{border:1px solid rgba(83,94,51,.15);border-radius:14px;padding:9px 12px}
.kp-k span{display:block;font-size:10px;letter-spacing:.12em;text-transform:uppercase;opacity:.6;font-weight:700}
.kp-k b{font-family:'Cormorant Garamond',Georgia,serif;font-size:26px;font-weight:600;line-height:1.1}
@media(max-width:640px){.kp-k{grid-template-columns:repeat(2,1fr)}}
.kp-l{display:flex;gap:16px;flex-wrap:wrap;font-size:12px;opacity:.8;margin:8px 0 2px}.kp-l i{display:inline-block;width:10px;height:10px;border-radius:3px;margin-right:6px;vertical-align:-1px}
.kp-n{font-size:12px;opacity:.65;margin-top:8px}
</style>
<div class="kp-k">
  <div><span>Hari ke</span><b>{{ $last['day'] }}</b></div>
  <div><span>Kunjungan</span><b>{{ $f($last['cum_visits']) }}</b></div>
  <div><span>Chat WA</span><b>{{ $f($last['cum_chats']) }}</b></div>
  <div><span>Booking</span><b>{{ $f($last['cum_bookings']) }}</b></div>
  <div><span>Views terakhir</span><b>{{ $viewPts ? $f(end($viewPts)['views']) : '–' }}</b></div>
</div>
<svg viewBox="0 0 {{ $W }} {{ $H }}" style="width:100%;height:auto;display:block">
  @foreach ([0, .5, 1] as $g)
    <line x1="{{ $pl }}" x2="{{ $W - $pr }}" y1="{{ $y($maxV * $g, $maxV) }}" y2="{{ $y($maxV * $g, $maxV) }}" stroke="currentColor" stroke-opacity=".08"/>
    <text x="{{ $pl - 6 }}" y="{{ $y($maxV * $g, $maxV) + 4 }}" text-anchor="end" font-size="10" fill="currentColor" fill-opacity=".45">{{ round($maxV * $g) }}</text>
  @endforeach
  @foreach ($rows as $i => $r)
    @php $bh = ($H - $pt - $pb) * $r['visits'] / $maxV; @endphp
    <rect x="{{ $pl + $cw * $i + $cw * .18 }}" y="{{ $H - $pb - $bh }}" width="{{ $cw * .64 }}" height="{{ max(0, $bh) }}" rx="3" fill="{{ $r['future'] ? 'rgba(127,127,127,.12)' : '#8E9A6B' }}"/>
    <text x="{{ $x($i) }}" y="{{ $H - 10 }}" text-anchor="middle" font-size="10" fill="currentColor" fill-opacity="{{ $r['future'] ? .3 : .6 }}">H{{ $r['day'] }}</text>
  @endforeach
  @if ($line)<polyline points="{{ $line }}" fill="none" stroke="#535E33" stroke-width="2.5" stroke-linejoin="round"/>@endif
  @if ($vline)<polyline points="{{ $vline }}" fill="none" stroke="#C9A86A" stroke-width="2" stroke-dasharray="5 4"/>@endif
  @foreach ($viewPts as $r)
    <circle cx="{{ $x($r['day']) }}" cy="{{ $y($r['views'], $maxViews) }}" r="5" fill="#C9A86A" stroke="#fff" stroke-width="2"/>
    <text x="{{ $x($r['day']) }}" y="{{ $y($r['views'], $maxViews) - 9 }}" text-anchor="middle" font-size="10" font-weight="700" fill="#A8823F">{{ $r['views'] >= 1000 ? str_replace('.', ',', round($r['views'] / 1000, 1)).' rb' : $r['views'] }}</text>
  @endforeach
  <text x="{{ $W - $pr + 6 }}" y="{{ $pt + 8 }}" font-size="10" fill="#535E33" font-weight="700">{{ $maxC }} chat</text>
</svg>
<div class="kp-l"><span><i style="background:#8E9A6B"></i>Kunjungan per hari (otomatis)</span><span><i style="background:#535E33"></i>Total chat WA (otomatis)</span><span><i style="background:#C9A86A"></i>Views dari screenshot</span></div>
<p class="kp-n">
  @if ($peak && $peak['visits'])Kunjungan tertinggi di <b>hari ke-{{ $peak['day'] }}</b> ({{ $peak['visits'] }} kunjungan). @endif
  Kunjungan, chat, dan booking dari link KOL bergerak otomatis setiap hari. Views bertambah setiap kali screenshot baru dibaca (tombol "Baca screenshot").
</p>
</div>

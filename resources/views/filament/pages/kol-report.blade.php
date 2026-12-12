<x-filament-panels::page>
<style>
.kr{--g:#535E33;--gold:#A8823F;--gold2:#C9A86A;--line:rgba(83,94,51,.12);font-size:14px}
.dark .kr{--line:rgba(255,255,255,.1)}
.kr-bar{display:flex;flex-wrap:wrap;gap:10px;align-items:center;justify-content:space-between}
.kr-tabs{display:inline-flex;gap:4px;padding:5px;border-radius:999px;background:rgba(255,255,255,.75);box-shadow:inset 0 0 0 1px var(--line);max-width:100%;overflow-x:auto}
.dark .kr-tabs{background:rgba(255,255,255,.04)}
.kr-tabs button{white-space:nowrap;padding:8px 16px;border-radius:999px;font-weight:600;font-size:13px;opacity:.7}
.kr-tabs button.on{background:linear-gradient(135deg,#2b3322,#1c2116);color:#F6F3EC;opacity:1}
.kr select{border-radius:999px;border:1px solid var(--line);padding:8px 34px 8px 14px;font-size:13px;font-weight:600;background-color:transparent}
.kr-hero{margin-top:16px;border-radius:26px;padding:26px 30px;color:#F6F3EC;background:radial-gradient(700px 300px at 100% 0%,rgba(201,168,106,.28),transparent 60%),linear-gradient(135deg,#2e3724,#1a1f14);box-shadow:0 30px 60px -30px rgba(28,33,22,.7)}
.kr-hero small.e{font-size:10.5px;letter-spacing:.2em;text-transform:uppercase;font-weight:700;color:var(--gold2)}
.kr-kpis{display:grid;grid-template-columns:repeat(6,1fr);margin-top:14px}
.kr-kpis div{padding:2px 18px;border-left:1px solid rgba(255,255,255,.1)}.kr-kpis div:first-child{padding-left:0;border-left:0}
.kr-kpis span{display:block;font-size:10.5px;letter-spacing:.14em;text-transform:uppercase;opacity:.6;font-weight:600;white-space:nowrap}
.kr-kpis b{display:block;font-family:'Cormorant Garamond',Georgia,serif;font-size:34px;line-height:1.1;font-weight:600;white-space:nowrap}
.kr-kpis b.gold{color:var(--gold2)}
@media(max-width:1000px){.kr-kpis{grid-template-columns:repeat(3,1fr);row-gap:14px}.kr-kpis div:nth-child(4){padding-left:0;border-left:0}}
@media(max-width:560px){.kr-kpis{grid-template-columns:repeat(2,1fr)}.kr-kpis div{padding-left:0!important;border-left:0!important}.kr-kpis b{font-size:28px}}
.kr-card{margin-top:18px;border:1px solid var(--line);border-radius:22px;padding:22px;background:rgba(255,255,255,.88);box-shadow:0 14px 36px -18px rgba(28,33,22,.18)}
.dark .kr-card{background:rgba(255,255,255,.03)}
.kr-card h3{font-family:'Cormorant Garamond',Georgia,serif;font-size:23px;font-weight:600;margin:0}
.kr-card p.d{margin:2px 0 14px;font-size:12.5px;opacity:.6}
.kr-t{width:100%;border-collapse:collapse;font-size:13px}
.kr-wrap{overflow-x:auto}
.kr-t th{font-size:10px;letter-spacing:.08em;text-transform:uppercase;opacity:.55;text-align:right;padding:8px 8px;font-weight:700;white-space:nowrap}
.kr-t th:first-child,.kr-t td:first-child{text-align:left}
.kr-t td{padding:11px 8px;border-top:1px solid var(--line);text-align:right;white-space:nowrap}
.kr-t td.n{font-weight:700}
.kr-rk{display:inline-grid;place-items:center;width:26px;height:26px;border-radius:50%;font-size:12px;font-weight:800;margin-right:10px;background:rgba(127,127,127,.12)}
.kr-rk.g1{background:linear-gradient(135deg,#d9bb7c,#A8823F);color:#fff}.kr-rk.g2{background:#c9c9c0;color:#333}.kr-rk.g3{background:#c99a72;color:#fff}
.kr-name{display:inline-flex;align-items:center}.kr-name small{display:block;font-size:11px;opacity:.55;font-weight:500}
.kr-chip{display:inline-block;padding:3px 9px;border-radius:999px;font-size:11px;font-weight:700;background:rgba(127,127,127,.12)}
.kr-chip.up{background:rgba(63,154,107,.14);color:#2f7d52}.kr-chip.down{background:rgba(180,71,46,.12);color:#b4472e}.kr-chip.warn{background:rgba(201,168,106,.2);color:#8a6a2c}
.kr-roas{display:flex;align-items:center;gap:8px;justify-content:flex-end}
.kr-roas i{display:block;height:6px;border-radius:9px;background:linear-gradient(90deg,#8E9A6B,#535E33);min-width:2px}
.kr-empty{text-align:center;padding:34px 10px}.kr-empty h3{margin-bottom:6px}
.kr-note{margin-top:12px;font-size:12.5px;opacity:.65}
</style>
@php
  $f = fn ($v) => $v === null ? '–' : number_format((float) $v, 0, ',', '.');
  $rp = fn ($v) => $v === null ? '–' : (($v = (float) $v) >= 1e6 ? 'Rp '.number_format($v / 1e6, 1, ',', '.').' jt' : 'Rp '.number_format($v, 0, ',', '.'));
  $maxRoas = max(1, (float) $rank->max('roas'));
@endphp
<div class="kr">
  <div class="kr-bar">
    <div class="kr-tabs">
      @foreach (\App\Filament\Pages\KolReport::RANGES as $d => $label)
        <button type="button" wire:click="setDays({{ $d }})" class="{{ $days === $d ? 'on' : '' }}">{{ $label }}</button>
      @endforeach
    </div>
    <select wire:model.live="branch">
      <option value="">Semua cabang</option>
      @foreach ($branches as $b)<option value="{{ $b }}">{{ $b }}</option>@endforeach
    </select>
  </div>

  <div class="kr-hero">
    <small class="e">Hasil KOL & media · {{ \App\Filament\Pages\KolReport::RANGES[$days] }}{{ $branch ? ' · '.$branch : '' }}</small>
    <div class="kr-kpis">
      <div><span>Biaya</span><b>{{ $rp($tot['cost']) }}</b></div>
      <div><span>Views</span><b>{{ $f($tot['views']) }}</b>@if($tot['local_views'])<small style="display:block;opacity:.75;font-size:11px">≈ {{ $f($tot['local_views']) }} views {{ $branch ?: 'kota cabang' }}</small>@endif</div>
      <div><span>Chat WA</span><b>{{ $f($tot['chats']) }}</b></div>
      <div><span>Booking</span><b>{{ $f($tot['bookings']) }}</b></div>
      <div><span>Nilai booking</span><b class="gold">{{ $rp($tot['value']) }}</b></div>
      <div><span>ROAS</span><b class="gold">{{ $tot['roas'] === null ? '–' : str_replace('.', ',', $tot['roas']).'×' }}</b></div>
    </div>
  </div>

  @if ($byPlatform->isNotEmpty())
  <div class="kr-card">
    <h3>Per platform</h3>
    <p class="d">Instagram vs TikTok (dan media lokal): mana yang paling banyak views, interaksi, dan booking.</p>
    <div class="kr-wrap"><table class="kr-t">
      <thead><tr><th>Platform</th><th>Posting</th><th>Views</th><th>Views lokal</th><th>Interaksi (ER)</th><th>Chat</th><th>Booking</th><th>Nilai</th><th>Biaya</th><th>CPM</th><th>ROAS</th></tr></thead>
      <tbody>
      @foreach ($byPlatform as $r)
        <tr><td><b>{{ $r['label'] }}</b></td><td>{{ $r['posts'] }}</td><td>{{ $f($r['views']) }}</td><td>{{ $r['local_views'] === null ? '–' : $f($r['local_views']) }}</td><td>{{ $r['er'] === null ? '–' : str_replace('.', ',', $r['er']).'%' }}</td>
          <td class="n">{{ $f($r['chats']) }}</td><td class="n">{{ $f($r['bookings']) }}</td><td>{{ $rp($r['value']) }}</td><td>{{ $rp($r['cost']) }}</td><td>{{ $rp($r['cpm']) }}</td>
          <td><b>{{ $r['roas'] === null ? '–' : str_replace('.', ',', $r['roas']).'×' }}</b></td></tr>
      @endforeach
      </tbody>
    </table></div>
  </div>
  @endif

  <div class="kr-card">
    <h3>Peringkat KOL</h3>
    <p class="d">Urut dari ROAS tertinggi (nilai booking ÷ biaya). Lanjutkan yang di atas 1×, evaluasi yang belum menghasilkan booking.</p>
    @if ($rank->isEmpty())
      <div class="kr-empty"><h3>Belum ada data</h3><p class="d">Tambahkan KOL di menu KOL & media, lalu klik "Catat posting" saat KOL sudah posting.</p></div>
    @else
    <div class="kr-wrap"><table class="kr-t">
      <thead><tr><th>KOL</th><th>Posting</th><th>Views</th><th>Views lokal</th><th>Kunjungan</th><th>Chat</th><th>Booking</th><th>Nilai</th><th>Biaya</th><th>Rp / booking</th><th>CPM</th><th>ROAS</th><th>Hasil</th></tr></thead>
      <tbody>
      @foreach ($rank as $i => $r)
        <tr>
          <td><span class="kr-name"><span class="kr-rk {{ $i < 3 ? 'g'.($i + 1) : '' }}">{{ $i + 1 }}</span><span>{{ $r['kol']->name }}<small>{{ $r['kol']->handle }} · {{ $r['kol']->branch }}</small>@if($r['voucher'])<small>{{ $r['voucher'] }}</small>@endif</span></span></td>
          <td>{{ $r['posts'] }}</td><td>{{ $f($r['views']) }}</td><td>{{ $r['local_views'] === null ? '–' : $f($r['local_views']) }}</td><td>{{ $f($r['link_visits']) }}</td><td class="n">{{ $f($r['chats']) }}</td><td class="n">{{ $f($r['bookings']) }}</td>
          <td>{{ $rp($r['value']) }}</td><td>{{ $rp($r['cost']) }}</td><td>{{ $rp($r['cost_per_booking']) }}</td><td>{{ $rp($r['cpm']) }}</td>
          <td><div class="kr-roas"><i style="width:{{ $r['roas'] ? max(2, min(70, $r['roas'] / $maxRoas * 70)) : 2 }}px"></i><b>{{ $r['roas'] === null ? '–' : str_replace('.', ',', $r['roas']).'×' }}</b></div></td>
          <td><span class="kr-chip {{ $r['verdict'][1] }}">{{ $r['verdict'][0] }}</span></td>
        </tr>
      @endforeach
      </tbody>
    </table></div>
    @endif
  </div>

  <div class="kr-card">
    <h3>Posting terbaru</h3>
    <p class="d">Hasil 7 hari setelah posting. "Kenaikan chat" membandingkan chat WA website 7 hari sesudah dengan 7 hari sebelum posting.@if ($missing) <span class="kr-chip warn">{{ $missing }} posting belum lengkap metriknya</span>@endif</p>
    @if ($posts->isEmpty())
      <div class="kr-empty"><p class="d">Belum ada posting pada periode ini.</p></div>
    @else
    <div class="kr-wrap"><table class="kr-t">
      <thead><tr><th>Posting</th><th>Views</th><th>Views lokal</th><th>ER</th><th>CTR link</th><th>Chat</th><th>Booking</th><th>Nilai</th><th>Biaya</th><th>Kenaikan chat</th><th>Metrik wajib</th></tr></thead>
      <tbody>
      @foreach ($posts as $row)
        @php $p = $row['p']; $m = $row['m']; @endphp
        <tr>
          <td><span class="kr-name"><span>{{ $p->kol->name }}<small>{{ $p->format === 'promote' && $p->sourceKol ? 'Repost konten '.$p->sourceKol->name : (\App\Models\KolPost::FORMATS[$p->format] ?? $p->format) }} · {{ $p->posted_at->translatedFormat('d M Y') }}</small></span></span></td>
          <td>{{ $f($m['views']) }}</td><td>{{ $m['local_views'] === null ? '–' : $f($m['local_views']).' ('.$m['local_pct'].'%)' }}</td><td>{{ $m['er'] === null ? '–' : str_replace('.', ',', $m['er']).'%' }}</td><td>{{ $m['ctr'] === null ? '–' : str_replace('.', ',', $m['ctr']).'%' }}</td>
          <td class="n">{{ $m['chats'] }}</td><td class="n">{{ $m['bookings'] }}</td><td>{{ $rp($m['value']) }}</td><td>{{ $rp($m['cost']) }}</td>
          <td>@if ($m['lift'] === null)–@else<span class="kr-chip {{ $m['lift'] >= 0 ? 'up' : 'down' }}">{{ $m['lift'] >= 0 ? '+' : '' }}{{ $m['lift'] }}%</span>@endif</td>
          <td>@if ($m['missing'])<span class="kr-chip warn">Belum: {{ implode(', ', array_slice($m['missing'], 0, 2)) }}{{ count($m['missing']) > 2 ? ' …' : '' }}</span>@else<span class="kr-chip up">Lengkap</span>@endif</td>
        </tr>
      @endforeach
      </tbody>
    </table></div>
    @endif
    <p class="kr-note">Views lokal = views × % penonton dari kota cabang (dari screenshot Insights). CPM = biaya per 1.000 views. ER = (like + komentar + share + simpan) ÷ reach. CTR link = kunjungan dari link ÷ views. ROAS 1× = balik modal.</p>
  </div>
</div>
</x-filament-panels::page>

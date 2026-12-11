<x-filament-panels::page>
<style>
.air{--line:rgba(83,94,51,.12);display:grid;grid-template-columns:minmax(0,1fr) 280px;gap:22px;align-items:start}
@media(max-width:1000px){.air{grid-template-columns:1fr}}
.dark .air{--line:rgba(255,255,255,.1)}
.air-card{border:1px solid var(--line);border-radius:22px;background:rgba(255,255,255,.9);box-shadow:0 1px 2px rgba(28,33,22,.04),0 14px 36px -18px rgba(28,33,22,.18)}
.dark .air-card{background:rgba(255,255,255,.03)}
.air-head{padding:24px 30px;border-radius:22px 22px 0 0;color:#F6F3EC;background:radial-gradient(500px 200px at 100% 0%,rgba(201,168,106,.3),transparent 60%),linear-gradient(135deg,#2e3724,#1a1f14)}
.air-head small{font-size:10.5px;letter-spacing:.2em;text-transform:uppercase;font-weight:700;color:#C9A86A}
.air-head h2{font-family:'Cormorant Garamond',Georgia,serif;font-size:30px;font-weight:600;margin:4px 0 4px;line-height:1.15}
.air-head p{font-size:12.5px;opacity:.65;margin:0}
.air-body{padding:26px 30px 30px;font-size:15px;line-height:1.75}
.air-body h2{font-family:'Cormorant Garamond',Georgia,serif;font-size:23px;font-weight:600;margin:22px 0 6px;padding-top:16px;border-top:1px solid var(--line)}
.air-body h2:first-child{margin-top:0;padding-top:0;border-top:0}
.air-body ul,.air-body ol{padding-left:22px;margin:6px 0}.air-body ul{list-style:disc}.air-body ol{list-style:decimal}
.air-body li{margin-bottom:6px}.air-body li::marker{color:#A8823F}
.air-body strong{color:#3f4826}.dark .air-body strong{color:#C9D3A8}
.air-body p{margin:6px 0}
.air-kpi{display:grid;grid-template-columns:repeat(4,1fr);gap:0;margin-top:16px}
.air-kpi div{padding:0 16px;border-left:1px solid rgba(255,255,255,.12)}.air-kpi div:first-child{padding-left:0;border-left:0}
.air-kpi span{display:block;font-size:10px;letter-spacing:.14em;text-transform:uppercase;opacity:.6}
.air-kpi b{font-family:'Cormorant Garamond',Georgia,serif;font-size:30px;font-weight:600}
.air-list{padding:10px}
.air-list h3{font-size:10.5px;letter-spacing:.2em;text-transform:uppercase;font-weight:700;color:#A8823F;padding:10px 12px 6px;margin:0}
.air-list button{display:block;width:100%;text-align:left;padding:10px 12px;border-radius:12px;font-size:13px;line-height:1.4}
.air-list button:hover{background:rgba(201,168,106,.08)}
.air-list button.on{background:linear-gradient(90deg,rgba(201,168,106,.2),rgba(201,168,106,.04));box-shadow:inset 0 0 0 1px rgba(201,168,106,.3)}
.air-list button small{display:block;font-size:11px;opacity:.55}
.air-empty{padding:40px 30px;text-align:center}
.air-empty h2{font-family:'Cormorant Garamond',Georgia,serif;font-size:28px;font-weight:600;margin:10px 0 6px}
</style>
@php
  $fmt = fn ($v) => number_format((float) $v, 0, ',', '.');
  $rp = fn ($v) => ($v = (float) $v) >= 1e6 ? 'Rp '.number_format($v / 1e6, 1, ',', '.').' jt' : 'Rp '.number_format($v, 0, ',', '.');
@endphp
<div class="air">
  <div class="air-card">
    @if ($current)
      @php $s = $current->stats['total'] ?? []; @endphp
      <div class="air-head">
        <small>{{ $current->is_auto ? 'Laporan mingguan otomatis' : 'Laporan manual' }} · {{ $providers[$current->provider] ?? $current->provider }}</small>
        <h2>{{ $current->period_start->translatedFormat('d M') }} – {{ $current->period_end->translatedFormat('d M Y') }}</h2>
        <p>Dibuat {{ $current->created_at->timezone('Asia/Jakarta')->translatedFormat('l, d M Y H:i') }} WIB · model {{ $current->model }}</p>
        <div class="air-kpi">
          <div><span>Kunjungan</span><b>{{ $fmt($s['kunjungan'] ?? 0) }}</b></div>
          <div><span>Chat WA</span><b>{{ $fmt($s['chat_wa'] ?? 0) }}</b></div>
          <div><span>Booking</span><b>{{ $fmt($s['booking'] ?? 0) }}</b></div>
          <div><span>Nilai</span><b style="color:#C9A86A;white-space:nowrap">{{ $rp($s['nilai_booking_rp'] ?? 0) }}</b></div>
        </div>
      </div>
      <div class="air-body">{!! \Illuminate\Support\Str::markdown($current->content, ['html_input' => 'strip', 'allow_unsafe_links' => false]) !!}</div>
    @else
      <div class="air-empty">
        <div style="font-size:40px">✨</div>
        <h2>Belum ada laporan</h2>
        @if ($enabled)
          <p style="opacity:.7">Klik <b>Buat laporan sekarang</b> di kanan atas, atau tunggu laporan otomatis Senin pagi.</p>
        @else
          <p style="opacity:.7">Isi <b>penyedia AI</b> (DeepSeek atau Gemini) dan <b>API key</b> di <a href="{{ \App\Filament\Pages\SiteSettings::getUrl() }}" style="color:#535E33;font-weight:600">Pengaturan situs › Tracking &amp; iklan</a>.</p>
        @endif
      </div>
    @endif
  </div>
  <div class="air-card air-list">
    <h3>Riwayat</h3>
    @forelse ($list as $r)
      <button type="button" wire:click="show({{ $r->id }})" class="{{ $current && $current->id === $r->id ? 'on' : '' }}">
        <b>{{ $r->period_start->translatedFormat('d M') }} – {{ $r->period_end->translatedFormat('d M Y') }}</b>
        <small>{{ $r->is_auto ? 'Otomatis' : 'Manual' }} · {{ $providers[$r->provider] ?? $r->provider }}{{ $r->read_at ? '' : ' · baru' }}</small>
      </button>
    @empty
      <p style="padding:8px 12px;font-size:13px;opacity:.6">Belum ada.</p>
    @endforelse
  </div>
</div>
</x-filament-panels::page>

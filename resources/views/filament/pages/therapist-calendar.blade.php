<x-filament-panels::page>
<style>
.tc-nav{display:flex;gap:8px;align-items:center;flex-wrap:wrap}
.tc-nav button{border:1px solid var(--mk-line,rgba(0,0,0,.12));border-radius:10px;padding:6px 12px;background:#fff;font-size:.88rem}
.dark .tc-nav button{background:rgba(255,255,255,.05)}
.tc-day{font-family:var(--mk-serif);font-size:1.4rem;font-weight:600;margin-right:6px}
.tc-wrap{overflow-x:auto;border-radius:18px;border:1px solid var(--mk-line,rgba(0,0,0,.1));background:rgba(255,255,255,.85)}
.dark .tc-wrap{background:rgba(255,255,255,.03)}
.tc-grid{display:grid;min-width:max-content}
.tc-head{position:sticky;top:0;z-index:2;background:inherit;padding:10px 8px;font-weight:600;font-size:.9rem;border-bottom:1px solid var(--mk-line,rgba(0,0,0,.1));text-align:center}
.tc-head small{display:block;font-weight:400;opacity:.6;font-size:.72rem}
.tc-col{position:relative;border-left:1px solid var(--mk-line,rgba(0,0,0,.08))}
.tc-off{position:absolute;inset:0;background:repeating-linear-gradient(45deg,rgba(127,127,127,.08) 0 8px,transparent 8px 16px)}
.tc-work{position:absolute;left:0;right:0;background:rgba(138,154,91,.06)}
.tc-line{position:absolute;left:0;right:0;border-top:1px dashed rgba(127,127,127,.18)}
.tc-time{position:relative;font-size:.7rem;opacity:.6}
.tc-time span{position:absolute;right:6px;transform:translateY(-50%)}
.tc-b{position:absolute;left:4px;right:4px;border-radius:10px;padding:4px 7px;font-size:.74rem;line-height:1.25;overflow:hidden;color:#1f2412;border-left:4px solid var(--c);background:color-mix(in srgb,var(--c) 22%,#fff)}
.dark .tc-b{color:#f4f1e8;background:color-mix(in srgb,var(--c) 30%,#111)}
.tc-b b{display:block;font-size:.78rem}
.tc-b.datang{outline:2px solid #f59e0b}
.tc-b.selesai{opacity:.55}
.tc-trip{position:absolute;left:4px;right:4px;border-radius:8px;font-size:.68rem;padding:2px 6px;overflow:hidden;color:#6b5a2e;border:1px dashed rgba(180,140,60,.7);background:repeating-linear-gradient(135deg,rgba(212,175,55,.14) 0 6px,rgba(212,175,55,.05) 6px 12px)}
.dark .tc-trip{color:#e8d9a8}
.tc-un{margin-top:12px;font-size:.85rem;padding:10px 14px;border-radius:12px;background:rgba(245,158,11,.1)}
</style>
<div class="tc-nav">
    <span class="tc-day">{{ $day->translatedFormat('l, d F Y') }}</span>
    <button wire:click="go(-1)">‹ Kemarin</button>
    @unless ($isToday)<button wire:click="today">Hari ini</button>@endunless
    <button wire:click="go(1)">Besok ›</button>
    <input type="date" wire:model.live="tgl" value="{{ $day->toDateString() }}" style="border:1px solid rgba(0,0,0,.15);border-radius:10px;padding:5px 8px;font-size:.88rem">
</div>

@if ($cols->isEmpty())
    <div class="tc-un">Belum ada terapis aktif. Tambahkan di menu <b>Karyawan & terapis</b> (centang "Melayani pelanggan").</div>
@else
@php $px = 1.1; $h = $span * $px; @endphp
<div class="tc-wrap">
  <div class="tc-grid" style="grid-template-columns:54px repeat({{ $cols->count() }}, minmax(140px,1fr))">
    <div class="tc-head"></div>
    @foreach ($cols as $c)
        <div class="tc-head" style="border-top:3px solid {{ $c['color'] }}">{{ $c['name'] }}<small>{{ $c['off'] ?? $c['division'] }}</small></div>
    @endforeach
    <div class="tc-time" style="height:{{ $h }}px">
        @for ($m = 0; $m <= $span; $m += 60)
            <span style="top:{{ $m * $px }}px">{{ sprintf('%02d:%02d', intdiv($from + $m, 60), ($from + $m) % 60) }}</span>
        @endfor
    </div>
    @foreach ($cols as $c)
        <div class="tc-col" style="height:{{ $h }}px">
            @if ($c['off'])<div class="tc-off"></div>@elseif ($c['work'])
                <div class="tc-work" style="top:{{ max(0, $c['work'][0]) * $px }}px;height:{{ max(0, $c['work'][1] - max(0, $c['work'][0])) * $px }}px"></div>
            @endif
            @for ($m = 60; $m < $span; $m += 60)<div class="tc-line" style="top:{{ $m * $px }}px"></div>@endfor
            @foreach ($c['trips'] as $t)
                <div class="tc-trip" style="top:{{ $t['top'] * $px }}px;height:{{ $t['h'] * $px - 2 }}px" title="Perjalanan home care ({{ $t['label'] }}) {{ $t['h'] }} menit">🛵 {{ $t['label'] }} · {{ $t['h'] }} mnt</div>
            @endforeach
            @foreach ($c['blocks'] as $b)
                <div class="tc-b {{ $b['status'] }}" style="--c:{{ $c['color'] }};top:{{ $b['top'] * $px }}px;height:{{ $b['h'] * $px - 2 }}px" title="{{ $b['time'] }} {{ $b['name'] }} · {{ $b['svc'] }}">
                    <b>{{ $b['name'] }}</b>{{ $b['time'] }}{{ $b['home'] ? ' · Home care' : '' }}<br>{{ $b['svc'] }}
                </div>
            @endforeach
        </div>
    @endforeach
  </div>
</div>
@endif
@if ($unassigned->isNotEmpty())
    <div class="tc-un"><b>Belum ada terapis:</b> {{ $unassigned->join(' · ') }}</div>
@endif
<p style="font-size:.78rem;opacity:.6">Arsiran = libur/cuti. Area hijau muda = jam kerja. Garis kuning = pelanggan sudah datang. Kotak garis-garis 🛵 = terapis dalam perjalanan home care.</p>
</x-filament-panels::page>

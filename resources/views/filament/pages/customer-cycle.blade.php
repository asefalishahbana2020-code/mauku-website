<x-filament-panels::page>
@include('filament.pages.partials.erp-style')
@php([$from] = $this->range())
@php($s = $this->stats())
@php($board = $this->board())
<style>
    .cy-bar{display:flex;gap:8px;flex-wrap:wrap;align-items:center}
    .cy-seg{display:inline-flex;border:1px solid rgba(127,127,127,.3);border-radius:10px;overflow:hidden}
    .cy-seg button{padding:6px 14px;font-size:13px;background:transparent}
    .cy-seg button.on{background:var(--primary-600,#5f7d5f);color:#fff;font-weight:600}
    .cy-kpi{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:10px}
    .cy-kpi .km-card{padding:12px 14px;margin:0}
    .cy-kpi b{display:block;font-size:22px;line-height:1.2;margin:2px 0}
    .cy-board{display:grid;grid-template-columns:repeat(auto-fill,minmax(230px,1fr));gap:10px}
    @media (min-width:1280px){.cy-board{grid-template-columns:repeat(4,1fr)}}
    .cy-col{background:rgba(127,127,127,.07);border-radius:12px;padding:10px;min-height:180px;max-height:560px;overflow-y:auto;display:flex;flex-direction:column;gap:8px}
    .cy-col.key{background:rgba(95,125,95,.12);outline:1px solid rgba(95,125,95,.35)}
    .cy-col h3{font-size:13px;font-weight:700;display:flex;justify-content:space-between;gap:6px;margin:0}
    .cy-col h3 span{background:rgba(127,127,127,.18);border-radius:99px;padding:0 8px;font-weight:600}
    .cy-hint{font-size:11.5px;opacity:.7;margin:-2px 0 2px}
    .cy-phase{font-size:10.5px;letter-spacing:.08em;text-transform:uppercase;opacity:.6;font-weight:700}
    .cy-card{background:var(--cy-card,#fff);border:1px solid rgba(127,127,127,.2);border-radius:10px;padding:9px 10px;font-size:12.5px;display:flex;flex-direction:column;gap:3px}
    .dark .cy-card{--cy-card:rgba(255,255,255,.04)}
    .cy-card.warn{border-left:3px solid #d97706}
    .cy-card.home{border-left:3px solid #7c6ba8}
    .cy-card.ok{border-left:3px solid #4d8b5d}
    .cy-card .t{display:flex;justify-content:space-between;gap:6px}
    .cy-card .t b{font-size:13px}
    .cy-card .t small{opacity:.7;white-space:nowrap}
    .cy-card .m{opacity:.75}
    .cy-card .a{display:flex;gap:6px;flex-wrap:wrap;margin-top:3px}
    .cy-card .a a,.cy-card .a button{font-size:11.5px;font-weight:600;border:1px solid rgba(127,127,127,.35);border-radius:8px;padding:2px 8px}
    .cy-empty{font-size:12px;opacity:.55;text-align:center;padding:16px 4px}
    .cy-2{display:grid;grid-template-columns:repeat(auto-fit,minmax(340px,1fr));gap:12px}
</style>

<div class="cy-bar">
    <div class="cy-seg" role="group" aria-label="Lokasi">
        @foreach (\App\Services\Erp\Cycle::LOCATIONS as $k => $l)
            <button type="button" wire:click="$set('loc', '{{ $k }}')" @class(['on' => $loc === $k]) aria-pressed="{{ $loc === $k ? 'true' : 'false' }}">{{ $k === 'home' ? '🏠 ' : '' }}{{ $l }}</button>
        @endforeach
    </div>
    <select wire:model.live="m" aria-label="Bulan">
        @foreach ($this->months() as $k => $l)
            <option value="{{ $k }}" @selected(substr($from, 0, 7) === $k)>{{ $l }}</option>
        @endforeach
    </select>
    <span class="km-muted">Papan = keadaan sekarang. Angka & tabel = bulan yang dipilih.</span>
</div>

<div class="cy-kpi">
    <div class="km-card"><span class="km-muted">Chat masuk</span><b>{{ $s['chats'] }}</b><small class="km-muted">{{ $s['bookings'] }} jadi booking</small></div>
    <div class="km-card"><span class="km-muted">Omzet lunas</span><b>{{ \App\Support\Erp::rp($s['omzet']) }}</b><small class="km-muted">{{ $s['nota'] }} nota</small></div>
    <div class="km-card"><span class="km-muted">Nilai survei</span><b>{{ $s['avg'] !== null ? number_format($s['avg'], 1, ',', '.').' ★' : '–' }}</b><small class="km-muted">{{ $s['puas'] !== null ? $s['puas'].'% puas · ' : '' }}{{ $s['answered'] }}/{{ $s['sent'] }} menjawab</small></div>
    <div class="km-card"><span class="km-muted">Kurang puas, belum ditangani</span><b @style(['color:#b45309' => $s['low_open']])>{{ $s['low_open'] }}</b><small class="km-muted">Owner menghubungi dulu</small></div>
    <div class="km-card"><span class="km-muted">Waktunya kembali</span><b>{{ $board['kembali']['count'] }}</b><small class="km-muted">{{ $board['kembali']['money'] ? 'potensi '.$board['kembali']['money'] : 'belum ada' }}</small></div>
    <div class="km-card"><span class="km-muted">Pelanggan kembali</span><b>{{ $s['repeat_pct'] !== null ? $s['repeat_pct'].'%' : '–' }}</b><small class="km-muted">{{ $s['repeat'] }} dari {{ $s['customers'] }} pelanggan</small></div>
</div>

<div class="cy-board" aria-label="Papan siklus pelanggan">
    @foreach ($board as $key => $col)
        <section @class(['cy-col', 'key' => $key === 'kembali']) aria-label="{{ $col['name'] }}" tabindex="0">
            <div class="cy-phase">{{ ['chat' => 'Datang', 'booking' => 'Datang', 'datang' => 'Layanan', 'lunas' => 'Layanan', 'disurvei' => 'Layanan', 'kembali' => 'Kembali lagi', 'dihubungi' => 'Kembali lagi', 'ulang' => 'Kembali lagi'][$key] }}</div>
            <h3>{{ $col['name'] }} <span>{{ $col['count'] }}</span></h3>
            <p class="cy-hint">{{ $col['hint'] }}@if ($col['money'])<br><b>{{ $col['money'] }}</b>@endif</p>
            @forelse ($col['cards'] as $c)
                <article class="cy-card {{ $c['tone'] }}" wire:key="{{ $key }}-{{ $loop->index }}">
                    <div class="t"><b>{{ $c['name'] }}</b><small>{{ $c['when'] }}</small></div>
                    @if ($c['svc'])<div>{{ $c['svc'] }}</div>@endif
                    <div class="m">{{ $c['meta'] }}</div>
                    @if ($c['error'] ?? null)<div class="m" style="color:#b45309">{{ $c['error'] }}</div>@endif
                    <div class="a">
                        @if ($c['tag'])<span class="km-badge {{ $c['tone'] === 'warn' ? 'warn' : ($c['tone'] === 'ok' ? 'ok' : '') }}">{{ $c['tag'] }}</span>@endif
                        @if ($c['src'])<span class="km-badge">{{ $c['src'] }}</span>@endif
                    </div>
                    @if (($c['wa'] ?? null) || ($c['survey_id'] ?? null) || ($c['customer_id'] ?? null))
                        <div class="a">
                            @if ($c['wa'] ?? null)<a href="{{ $c['wa'] }}" target="_blank" rel="noopener">Kirim WA</a>@endif
                            @if ($c['customer_id'] ?? null)<button type="button" wire:click="contacted({{ $c['customer_id'] }})">Catat dihubungi</button>@endif
                            @if ($c['survey_id'] ?? null)<button type="button" wire:click="handled({{ $c['survey_id'] }})">Sudah ditangani</button>@endif
                        </div>
                    @endif
                </article>
            @empty
                <p class="cy-empty">Kosong</p>
            @endforelse
        </section>
    @endforeach
</div>

<div class="cy-2">
    <div class="km-card" style="overflow-x:auto">
        <h3 class="km-h">Outlet vs Home Care</h3>
        <table class="km-t" style="min-width:420px">
            <tr><th></th><th class="r">Nota</th><th class="r">Omzet</th><th class="r">Ojek</th><th class="r">Bersih/nota</th><th class="r">Kembali</th></tr>
            @foreach ($s['places'] as $p)
                <tr><td><b>{{ $p['label'] === 'Home Care' ? '🏠 ' : '' }}{{ $p['label'] }}</b></td><td class="r">{{ $p['nota'] }}</td><td class="r">{{ \App\Support\Erp::rp($p['omzet']) }}</td>
                    <td class="r">{{ $p['transport'] ? \App\Support\Erp::rp($p['transport']) : '–' }}</td><td class="r">{{ \App\Support\Erp::rp($p['net']) }}</td><td class="r">{{ $p['repeat'] !== null ? $p['repeat'].'%' : '–' }}</td></tr>
            @endforeach
        </table>
        <p class="km-muted" style="margin-top:6px">Bersih = omzet dikurangi ongkos ojek terapis, dibagi jumlah nota. Kembali = pelanggan yang pernah datang sebelum bulan ini.</p>
    </div>
    <div class="km-card" style="overflow-x:auto">
        <h3 class="km-h">Asal pelanggan → uang</h3>
        @if (! $s['sources'])
            <p class="km-muted">Belum ada nota lunas di bulan ini.</p>
        @else
            <table class="km-t" style="min-width:420px">
                <tr><th>Asal</th><th class="r">Pelanggan</th><th class="r">Nota</th><th class="r">Omzet</th></tr>
                @foreach ($s['sources'] as $r)
                    <tr><td>{{ $r['source'] }}</td><td class="r">{{ $r['customers'] }}</td><td class="r">{{ $r['nota'] }}</td><td class="r">{{ \App\Support\Erp::rp($r['omzet']) }}</td></tr>
                @endforeach
            </table>
            <p class="km-muted" style="margin-top:6px">Dari kode web di chat (iklan, Google, TikTok…), lalu "Asal pelanggan" di data pelanggan.</p>
        @endif
    </div>
</div>

<div class="km-card" style="overflow-x:auto">
    <h3 class="km-h">Siklus kembali per layanan</h3>
    @if (! $s['services'])
        <p class="km-muted">Belum ada pelanggan yang jatuh tempo kembali di bulan ini.</p>
    @else
        <table class="km-t" style="min-width:420px">
            <tr><th>Layanan</th><th class="r">Siklus</th><th class="r">Jatuh tempo</th><th class="r">Kembali tepat waktu</th><th class="r">%</th></tr>
            @foreach ($s['services'] as $r)
                <tr><td>{{ $r['service'] }}</td><td class="r">{{ $r['cycle'] }} hari</td><td class="r">{{ $r['due'] }}</td><td class="r">{{ $r['back'] }}</td>
                    <td class="r">{{ $r['passed'] ? round($r['back'] / $r['passed'] * 100).'%' : 'berjalan' }}</td></tr>
            @endforeach
        </table>
    @endif
    <p class="km-muted" style="margin-top:6px">Siklus diatur per layanan di Layanan › "Siklus kembali" (bawaan 30 hari). Tepat waktu = datang lagi paling lambat 7 hari setelah jatuh tempo.</p>
</div>
</x-filament-panels::page>

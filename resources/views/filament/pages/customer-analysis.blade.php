<x-filament-panels::page>
@include('filament.pages.partials.erp-style')
@php($d = $this->data())
@php($rp = fn ($v) => \App\Support\Erp::rp($v))
@php($pct = fn ($v) => $v === null ? '–' : str_replace('.', ',', (string) $v).'%')
@php($mon = fn ($m) => \Carbon\Carbon::parse($m.'-01')->translatedFormat('M y'))
<style>
    .ca-tabs{display:inline-flex;border:1px solid rgba(127,127,127,.3);border-radius:10px;overflow:hidden}
    .ca-tabs button{padding:7px 16px;font-size:13px}
    .ca-tabs button.on{background:var(--primary-600,#5f7d5f);color:#fff;font-weight:600}
    .ca-kpi{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:10px}
    .ca-kpi .km-card{margin:0;padding:12px 14px}
    .ca-kpi b{display:block;font-size:22px;line-height:1.25}
    .ca-bars{display:flex;align-items:flex-end;gap:6px;height:150px;padding-top:10px}
    .ca-bars div{flex:1;display:flex;flex-direction:column;justify-content:flex-end;align-items:center;gap:2px;font-size:10.5px;opacity:.9;height:100%}
    .ca-bars i{display:block;width:100%;border-radius:4px 4px 0 0}
    .ca-a{background:#7c9a7c}.ca-b{background:#c9a66b}
    .ca-2{display:grid;grid-template-columns:repeat(auto-fit,minmax(360px,1fr));gap:12px}
    .ca-2 .km-card{overflow-x:auto}
</style>
<div class="km-bar" style="flex-wrap:wrap;gap:8px">
    <div class="ca-tabs" role="tablist">
        <button type="button" role="tab" wire:click="$set('tab', 'lengkap')" @class(['on' => $tab === 'lengkap']) aria-selected="{{ $tab === 'lengkap' ? 'true' : 'false' }}">Analisa lengkap</button>
        <button type="button" role="tab" wire:click="$set('tab', 'repeat')" @class(['on' => $tab === 'repeat']) aria-selected="{{ $tab === 'repeat' ? 'true' : 'false' }}">Rasio repeat</button>
    </div>
    <label class="km-muted">Dari <input type="date" wire:model.live="from" aria-label="Dari tanggal"></label>
    <label class="km-muted">sampai <input type="date" wire:model.live="to" aria-label="Sampai tanggal"></label>
    @if ($tab === 'repeat')
        <label class="km-muted">per <select wire:model.live="unit" aria-label="Satuan periode">@foreach ([1 => '1 bulan', 2 => '2 bulan', 3 => '3 bulan', 6 => '6 bulan', 12 => '1 tahun'] as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></label>
    @endif
</div>

@if ($d['error'] ?? null)
    <div class="km-card"><p class="km-badge bad">{{ $d['error'] }}</p></div>
@elseif ($r = $d['report'] ?? null)
    @php($s = $r['summary'])
    <div class="ca-kpi">
        <div class="km-card"><span class="km-muted">Pelanggan datang</span><b>{{ $s['active'] }}</b><small class="km-muted">{{ $s['visits'] }} kunjungan · {{ $rp($s['spent']) }}</small></div>
        <div class="km-card"><span class="km-muted">Pelanggan baru</span><b>{{ $s['baru'] }}</b><small class="km-muted">{{ $s['baru_kembali'] }} sudah datang lagi</small></div>
        <div class="km-card"><span class="km-muted">Pelanggan kembali</span><b>{{ $s['kembali'] }}</b><small class="km-muted">{{ $pct($s['return_rate']) }} dari yang datang</small></div>
        <div class="km-card"><span class="km-muted">Rata-rata jarak kunjungan</span><b>{{ $s['avg_gap'] !== null ? $s['avg_gap'].' hari' : '–' }}</b><small class="km-muted">{{ str_replace('.', ',', (string) $s['avg_visits']) }}x datang / pelanggan</small></div>
        <div class="km-card"><span class="km-muted">Hilang (≥ {{ $r['window'] }} hari)</span><b>{{ $r['segments']['hilang']['count'] }}</b><small class="km-muted">{{ $s['never'] }} terdaftar belum pernah datang</small></div>
    </div>

    <div class="km-card">
        <p class="km-h">12 bulan: pelanggan baru vs kembali</p>
        @php($max = max(1, collect($r['monthly'])->max(fn ($m) => $m['baru'] + $m['kembali'])))
        <div class="ca-bars" role="img" aria-label="Grafik pelanggan baru dan kembali per bulan">
            @foreach ($r['monthly'] as $m)
                <div title="{{ $mon($m['month']) }}: {{ $m['baru'] }} baru, {{ $m['kembali'] }} kembali">
                    <span>{{ $m['baru'] + $m['kembali'] ?: '' }}</span>
                    <i class="ca-b" style="height:{{ $m['kembali'] / $max * 110 }}px"></i><i class="ca-a" style="height:{{ $m['baru'] / $max * 110 }}px;border-radius:0"></i>
                    <span>{{ $mon($m['month']) }}</span>
                </div>
            @endforeach
        </div>
        <p class="km-muted" style="margin-top:6px"><span class="ca-a" style="display:inline-block;width:10px;height:10px;border-radius:2px"></span> Baru &nbsp; <span class="ca-b" style="display:inline-block;width:10px;height:10px;border-radius:2px"></span> Kembali</p>
    </div>

    <div class="ca-2">
        <div class="km-card">
            <p class="km-h">Kelompok pelanggan (hari ini)</p>
            <table class="km-t" style="min-width:0">
                <tr><th>Kelompok</th><th class="r">Pelanggan</th><th class="r">Total belanja</th></tr>
                @foreach ($r['segments'] as $k => $g)
                    <tr><td><span class="km-badge {{ ['setia' => 'ok', 'rutin' => 'ok', 'jarang' => 'warn', 'hilang' => 'bad'][$k] ?? '' }}">{{ $g['label'] }}</span></td><td class="r">{{ $g['count'] }}</td><td class="r">{{ $rp($g['spent']) }}</td></tr>
                @endforeach
            </table>
            <p class="km-muted" style="margin-top:6px">Mulai jarang = {{ $r['warn'] }}–{{ $r['window'] - 1 }} hari tidak datang. Hilang = {{ $r['window'] }} hari atau lebih (diatur di Pengaturan › Pesan otomatis).</p>
        </div>
        <div class="km-card">
            <p class="km-h">Pelanggan baru yang datang lagi</p>
            @if (! $r['cohort'])
                <p class="km-muted">Belum ada pelanggan baru dalam 12 bulan.</p>
            @else
                <table class="km-t" style="min-width:0">
                    <tr><th>Datang pertama</th><th class="r">Baru</th><th class="r">≤ 30 hari</th><th class="r">≤ 60 hari</th><th class="r">≤ 90 hari</th></tr>
                    @foreach ($r['cohort'] as $c)
                        <tr><td>{{ $mon($c['month']) }}</td><td class="r">{{ $c['n'] }}</td>
                            @foreach (['r30', 'r60', 'r90'] as $k)<td class="r" title="{{ $c[$k]['back'] }} dari {{ $c[$k]['of'] }}">{{ $pct($c[$k]['pct']) }}</td>@endforeach</tr>
                    @endforeach
                </table>
                <p class="km-muted" style="margin-top:6px">Persen dihitung dari pelanggan yang sudah melewati batas harinya.</p>
            @endif
        </div>
    </div>

    <div class="ca-2">
        <div class="km-card">
            <p class="km-h">Per terapis: pelanggan datang lagi dalam {{ $r['window'] }} hari</p>
            <table class="km-t" style="min-width:0">
                <tr><th>Terapis</th><th class="r">Pelanggan</th><th class="r">Kembali</th><th class="r">Menunggu</th><th class="r">Tidak</th><th class="r">%</th></tr>
                @forelse ($r['therapists'] as $t)
                    <tr><td>{{ $t['name'] }}<br><small class="km-muted">{{ \App\Support\Erp::DIVISIONS[$t['division']] ?? '' }}</small></td><td class="r">{{ $t['customers'] }}</td><td class="r">{{ $t['kembali'] }}</td><td class="r">{{ $t['menunggu'] }}</td><td class="r">{{ $t['tidak'] }}</td><td class="r"><b>{{ $pct($t['rate']) }}</b></td></tr>
                @empty
                    <tr><td colspan="6" class="km-muted">Belum ada layanan dengan terapis di periode ini.</td></tr>
                @endforelse
            </table>
        </div>
        <div class="km-card">
            <p class="km-h">Per layanan pertama (pelanggan baru)</p>
            <table class="km-t" style="min-width:0">
                <tr><th>Layanan</th><th class="r">Pelanggan</th><th class="r">Kembali</th><th class="r">Menunggu</th><th class="r">Tidak</th><th class="r">%</th></tr>
                @forelse ($r['first_services'] as $f)
                    <tr><td>{{ $f['name'] }}</td><td class="r">{{ $f['n'] }}</td><td class="r">{{ $f['kembali'] }}</td><td class="r">{{ $f['menunggu'] }}</td><td class="r">{{ $f['tidak'] }}</td><td class="r"><b>{{ $pct($f['rate']) }}</b></td></tr>
                @empty
                    <tr><td colspan="6" class="km-muted">Belum ada pelanggan baru di periode ini.</td></tr>
                @endforelse
            </table>
        </div>
    </div>
    <p class="km-muted">Kembali = datang lagi paling lambat {{ $r['window'] }} hari setelahnya. Menunggu = belum datang, tapi belum lewat {{ $r['window'] }} hari. % = kembali ÷ (kembali + tidak).</p>
@elseif ($p = $d['repeat'] ?? null)
    @php($t = $p['total'])
    <div class="ca-kpi">
        <div class="km-card"><span class="km-muted">Rasio repeat seluruh rentang</span><b>{{ $pct($t['ratio']) }}</b><small class="km-muted">{{ $t['repeat'] }} dari {{ $t['active'] }} pelanggan datang ≥ 2x</small></div>
        <div class="km-card"><span class="km-muted">Rata-rata datang</span><b>{{ str_replace('.', ',', (string) $t['avg']) }}x</b><small class="km-muted">{{ $t['visits'] }} kunjungan</small></div>
        @foreach ($p['freq'] as $k => $n)
            <div class="km-card"><span class="km-muted">Datang {{ $k }}</span><b>{{ $n }}</b><small class="km-muted">pelanggan</small></div>
        @endforeach
    </div>
    <div class="km-card">
        <p class="km-h">Rasio repeat per periode</p>
        @php($max = max(1, collect($p['rows'])->max('active')))
        <div class="ca-bars" role="img" aria-label="Grafik pelanggan dan pelanggan repeat per periode">
            @foreach ($p['rows'] as $row)
                <div title="{{ $row['from'] }} – {{ $row['to'] }}: {{ $row['repeat'] }} repeat dari {{ $row['active'] }}">
                    <span>{{ $row['ratio'] !== null ? round($row['ratio']).'%' : '' }}</span>
                    <i class="ca-b" style="height:{{ $row['repeat'] / $max * 110 }}px"></i><i class="ca-a" style="height:{{ ($row['active'] - $row['repeat']) / $max * 110 }}px;border-radius:0"></i>
                    <span>{{ \Carbon\Carbon::parse($row['from'])->translatedFormat($unit >= 12 ? 'Y' : 'M y') }}</span>
                </div>
            @endforeach
        </div>
        <div style="overflow-x:auto;margin-top:10px">
            <table class="km-t">
                <tr><th>Periode</th><th class="r">Pelanggan</th><th class="r">Baru</th><th class="r">Datang ≥ 2x</th><th class="r">Rasio repeat</th><th class="r">Kunjungan</th><th class="r">Datang lagi dari periode sebelumnya</th></tr>
                @foreach ($p['rows'] as $row)
                    <tr><td>{{ \Carbon\Carbon::parse($row['from'])->translatedFormat('d M Y') }} – {{ \Carbon\Carbon::parse($row['to'])->translatedFormat('d M Y') }}@if ($row['partial']) <small class="km-muted">(berjalan)</small>@endif</td>
                        <td class="r">{{ $row['active'] }}</td><td class="r">{{ $row['baru'] }}</td><td class="r">{{ $row['repeat'] }}</td><td class="r"><b>{{ $pct($row['ratio']) }}</b></td><td class="r">{{ $row['visits'] }}</td>
                        <td class="r">{{ $row['retention'] === null ? '–' : $row['retained'].' ('.$pct($row['retention']).')' }}</td></tr>
                @endforeach
            </table>
        </div>
        <p class="km-muted" style="margin-top:6px">Rasio repeat = pelanggan yang datang 2x atau lebih dalam satu periode ÷ semua pelanggan yang datang di periode itu.</p>
    </div>
@endif
</x-filament-panels::page>

<x-filament-panels::page>
@include('filament.pages.partials.erp-style')
@php([$from] = $this->range())
@php($rows = $this->rows())
<div class="km-bar">
    <select wire:model.live="m">
        @foreach ($this->months() as $k => $l)
            <option value="{{ $k }}" @selected(substr($from, 0, 7) === $k)>{{ $l }}</option>
        @endforeach
    </select>
    <span class="km-muted">Nilai A ≥ 4,5 · B ≥ 4,0 · C ≥ 3,5 · D di bawahnya</span>
</div>
<div class="km-card">
    @if (! $rows)
        <p class="km-muted" style="text-align:center;padding:16px">Belum ada terapis aktif.</p>
    @else
    <table class="km-t" style="min-width:820px">
        <tr><th>Terapis</th><th class="r">Nilai pelanggan</th><th class="r">Puas</th><th class="r">Layanan</th><th class="r">Pelanggan</th><th class="r">Nilai layanan</th><th class="r">Komisi</th><th class="r">Hadir</th></tr>
        @foreach ($rows as $r)
            <tr>
                <td><b>{{ $r['e']->name }}</b><br><small class="km-muted">{{ \App\Support\Erp::DIVISIONS[$r['e']->division] ?? '' }}</small>
                    @foreach ($r['comments'] as $c)<br><small class="km-muted">“{{ $c }}”</small>@endforeach</td>
                <td class="r">
                    @if ($r['grade'])
                        <span class="km-badge {{ in_array($r['grade'][1], ['A', 'B'], true) ? 'ok' : ($r['grade'][1] === 'C' ? 'warn' : 'bad') }}">{{ $r['grade'][1] }} · {{ $r['grade'][2] }}</span>
                        <br><small>{{ number_format($r['avg'], 2, ',', '.') }} ★ dari {{ $r['n'] }} nota</small>
                    @else
                        <span class="km-muted">Belum dinilai</span>
                    @endif
                </td>
                <td class="r">{{ $r['puas'] !== null ? $r['puas'].'%' : '–' }}</td>
                <td class="r">{{ $r['qty'] }}</td>
                <td class="r">{{ $r['customers'] }}</td>
                <td class="r">{{ \App\Support\Erp::rp($r['value']) }}</td>
                <td class="r">{{ \App\Support\Erp::rp($r['commission']) }}</td>
                <td class="r">{{ $r['present'] }}/{{ $r['work_days'] }}@if ($r['late'])<br><small class="km-muted">{{ $r['late'] }}× terlambat</small>@endif</td>
            </tr>
        @endforeach
    </table>
    @endif
    <p class="km-muted" style="margin-top:8px">Nilai pelanggan diisi kasir setelah bayar (bintang di struk) atau lewat Riwayat nota → "Nilai". Satu nota dihitung untuk setiap terapis yang mengerjakan layanan di nota itu.</p>
</div>
</x-filament-panels::page>

<x-filament-panels::page>
@include('filament.pages.partials.erp-style')
@php($d = $this->data())
@php($rp = fn ($v) => \App\Support\Erp::rp($v))
<div class="km-bar" style="flex-wrap:wrap;gap:8px">
    <label class="km-muted">Dibayar dari <input type="date" wire:model.live="from" aria-label="Dari tanggal"></label>
    <label class="km-muted">sampai <input type="date" wire:model.live="to" aria-label="Sampai tanggal"></label>
    @unless (isset($d['error']))<button type="button" wire:click="csv" class="km-badge" style="cursor:pointer">⬇ Unduh CSV</button>@endunless
</div>
@if (isset($d['error']))
    <div class="km-card"><span class="km-badge bad">{{ $d['error'] }}</span></div>
@else
    <div class="km-card" style="overflow-x:auto">
        @if (! $d['rows'])
            <p class="km-muted" style="text-align:center;padding:14px">Belum ada gaji, komisi, atau kasbon di rentang ini.</p>
        @else
        <table class="km-t">
            <tr><th>Karyawan</th><th class="r">Gaji</th><th class="r">+ Komisi</th><th class="r">− Potongan kasbon</th><th class="r">= Uang diterima</th><th class="r">Kasbon diambil</th><th class="r">Sisa kasbon</th></tr>
            @foreach ($d['rows'] as $r)
                <tr><td><b>{{ $r['e']->name }}</b><br><small class="km-muted">{{ \App\Support\Erp::DIVISIONS[$r['e']->division] ?? '' }}</small></td>
                    <td class="r">{{ $rp($r['salary']) }}</td><td class="r">{{ $rp($r['commission']) }}</td><td class="r">{{ $r['cut'] ? $rp($r['cut']) : '–' }}</td>
                    <td class="r"><b>{{ $rp($r['received']) }}</b></td><td class="r">{{ $r['loan'] ? $rp($r['loan']) : '–' }}</td><td class="r">{{ $r['loan_left'] ? $rp($r['loan_left']) : '–' }}</td></tr>
            @endforeach
            @php($t = $d['total'])
            <tr style="font-weight:700"><td>Total</td><td class="r">{{ $rp($t['salary']) }}</td><td class="r">{{ $rp($t['commission']) }}</td><td class="r">{{ $rp($t['cut']) }}</td><td class="r">{{ $rp($t['received']) }}</td><td class="r">{{ $rp($t['loan']) }}</td><td class="r">{{ $rp($t['loan_left']) }}</td></tr>
        </table>
        @endif
    </div>
    <div class="km-card">
        <p class="km-h">Dicocokkan dengan Keuangan</p>
        <table class="km-t" style="min-width:0">
            <tr><th></th><th class="r">Di sini</th><th class="r">Di Keuangan</th><th class="r">Hasil</th></tr>
            @foreach ($d['checks'] as $c)
                <tr><td>{{ $c['label'] }}</td><td class="r">{{ $rp($c['here']) }}</td><td class="r">{{ $rp($c['finance']) }}</td>
                    <td class="r"><span class="km-badge {{ $c['ok'] ? 'ok' : 'bad' }}">{{ $c['ok'] ? '✓ Cocok' : '✗ Selisih '.$rp(abs($c['here'] - $c['finance'])) }}</span></td></tr>
            @endforeach
        </table>
        <p class="km-muted" style="margin-top:6px">Gaji = gaji pokok, tunjangan, uang makan & bonus setelah potongan tidak hadir / lain-lain. Komisi = komisi lewat gaji + komisi yang dibayar terpisah.</p>
    </div>
@endif
</x-filament-panels::page>

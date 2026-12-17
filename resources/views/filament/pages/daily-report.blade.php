<x-filament-panels::page>
@include('filament.pages.partials.erp-style')
@php($r = $this->report())
@php($rp = fn ($v) => \App\Support\Erp::rp($v))
@php($wa = \App\Services\Erp\DailyReport::ownerWa($this->date()))
<div class="km-bar">
    <button type="button" wire:click="prev" class="km-badge" style="padding:6px 12px">‹</button>
    <input type="date" wire:model.live="d" value="{{ $this->date() }}" max="{{ today()->toDateString() }}">
    <button type="button" wire:click="next" class="km-badge" style="padding:6px 12px" @disabled($this->date() >= today()->toDateString())>›</button>
    <b>{{ $r['date']->translatedFormat('l, d F Y') }}</b>
    @if ($wa)
        <a href="{{ $wa }}" target="_blank" rel="noopener" class="km-badge ok" style="padding:6px 14px;margin-left:auto;font-weight:600">Kirim ke WA Owner</a>
    @else
        <span class="km-muted" style="margin-left:auto">Isi "No. WA Owner" di kanan atas untuk mengirim laporan.</span>
    @endif
</div>
<div class="km-card">
    <div class="km-sum">
        <div><span>Omzet</span><b>{{ $rp($r['sales']) }}</b></div>
        <div><span>Uang diterima</span><b>{{ $rp($r['collected']) }}</b></div>
        <div><span>Nota</span><b>{{ $r['count'] }}</b></div>
        <div><span>Pelanggan</span><b>{{ $r['customers'] }}</b></div>
        <div><span>Pengeluaran</span><b>{{ $rp($r['expenses']) }}</b></div>
    </div>
    <p class="km-muted" style="margin:10px 0 0">
        @forelse ($r['methods'] as $m => $v){{ \App\Models\Transaction::METHODS[$m] ?? $m }} {{ $rp($v) }}@if (! $loop->last) · @endif @empty Belum ada pembayaran. @endforelse
        @if ($r['home']) · {{ $r['home'] }} nota home care @endif
    </p>
</div>
<div class="km-card">
    <p style="margin:0 0 8px"><b>Laci kasir</b></p>
    @forelse ($r['shifts'] as $s)
        <p style="margin:4px 0">{{ $s['user'] }} · tutup {{ $s['at']->format('H.i') }} ·
            <span class="km-badge {{ $s['diff'] === 0 ? 'ok' : 'bad' }}">{{ $s['diff'] === 0 ? 'Pas' : ($s['diff'] > 0 ? 'Lebih ' : 'Kurang ').$rp(abs($s['diff'])) }}</span>
            @if ($s['notes'])<small class="km-muted"> {{ $s['notes'] }}</small>@endif</p>
    @empty
        <p class="km-muted" style="margin:0">Belum ada kasir yang ditutup di tanggal ini.</p>
    @endforelse
    @if ($r['open_shift'])<p style="margin:6px 0 0"><span class="km-badge warn">Kasir masih terbuka</span></p>@endif
</div>
<div class="km-card">
    <p style="margin:0 0 8px"><b>Nota batal</b></p>
    @forelse ($r['void'] as $v)
        <p style="margin:4px 0">{{ $v['number'] }} · {{ $rp($v['total']) }} · {{ $v['reason'] ?: '-' }} <small class="km-muted">{{ $v['by'] }}</small></p>
    @empty
        <p class="km-muted" style="margin:0">Tidak ada.</p>
    @endforelse
</div>
<div class="km-card">
    <p style="margin:0 0 8px"><b>Pratinjau pesan WA</b></p>
    <pre style="white-space:pre-wrap;font-family:inherit;font-size:13px;margin:0">{{ \App\Services\Erp\DailyReport::text($r) }}</pre>
</div>
</x-filament-panels::page>

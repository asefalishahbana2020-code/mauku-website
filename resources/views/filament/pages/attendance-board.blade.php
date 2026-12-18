<x-filament-panels::page>
@include('filament.pages.partials.erp-style')
@php($badge = fn ($s) => \App\Filament\Pages\MyAttendance::badge($s))
<div class="km-card">
    <p class="km-h">Hari ini · {{ now()->translatedFormat('l, d M Y') }}</p>
    <table class="km-t">
        <tr><th>Karyawan</th><th>Jadwal</th><th>Masuk</th><th>Pulang</th><th>Status</th><th></th></tr>
        @foreach ($this->todayRows() as $r)
            <tr>
                <td><b>{{ $r['e']->name }}</b><br><small style="opacity:.6">{{ \App\Support\Erp::DIVISIONS[$r['e']->division] ?? '' }}</small></td>
                <td>{{ $r['schedule']['off'] ? '–' : $r['schedule']['start'].'–'.$r['schedule']['end'] }}</td>
                <td>{{ $r['in'] ?? '–' }}@if ($r['att']?->in_method === 'koreksi') <small class="km-muted">(koreksi)</small>@elseif ($r['att']?->in_distance !== null) <small class="km-muted">(± {{ $r['att']->in_distance }} m)</small>@endif</td>
                <td>{{ $r['out'] ?? '–' }}@if ($r['att']?->out_distance !== null && $r['att']?->out_method !== 'koreksi') <small class="km-muted">(± {{ $r['att']->out_distance }} m)</small>@endif</td>
                <td><span class="km-badge {{ $badge($r['status']) }}">{{ $r['label'] }}</span></td>
                <td class="r">{{ ($this->correctAction)(['employee' => $r['e']->id]) }}</td>
            </tr>
        @endforeach
    </table>
    <p class="km-muted" style="margin-top:8px">Karyawan absen sendiri dari HP lewat menu "Absen saya" (akun login dihubungkan di Pengaturan → Akun login & peran). Jadwal mingguan diatur di menu Karyawan → tombol "Jadwal"; tukar shift / libur per tanggal paling mudah di menu "Buat jadwal kerja".</p>
</div>

<div class="km-card">
    <div class="km-bar" style="margin-bottom:10px">
        <p class="km-h" style="margin:0">Rekap kehadiran</p>
        <input type="date" wire:model.live="from" style="border:1px solid rgba(0,0,0,.15);border-radius:10px;padding:5px 8px;background:transparent">
        <span>s/d</span>
        <input type="date" wire:model.live="to" style="border:1px solid rgba(0,0,0,.15);border-radius:10px;padding:5px 8px;background:transparent">
    </div>
    <table class="km-t">
        <tr><th>Karyawan</th><th class="r">Hari kerja</th><th class="r">Hadir</th><th class="r">Terlambat</th><th class="r">Tidak hadir</th><th class="r">Cuti / izin / sakit</th></tr>
        @foreach ($this->recap() as $r)
            <tr>
                <td><b>{{ $r['e']->name }}</b></td>
                <td class="r">{{ $r['work_days'] }}</td>
                <td class="r">{{ $r['present'] }}</td>
                <td class="r">{{ $r['late'] }}@if ($r['late']) <small class="km-muted">({{ $r['late_min'] }} mnt)</small>@endif</td>
                <td class="r">@if ($r['absent'])<span class="km-badge bad">{{ $r['absent'] }}</span>@else 0 @endif</td>
                <td class="r">{{ $r['leave'] }}</td>
            </tr>
        @endforeach
    </table>
    <p class="km-muted" style="margin-top:8px">Terlambat tidak memotong gaji. "Tidak hadir" memotong gaji bulanan secara proporsional di menu Penggajian.</p>
</div>

@php($ov = $this->overrides())
<div class="km-card">
    <p class="km-h">Libur, cuti, izin & jam khusus</p>
    @if ($ov->isEmpty())
        <p class="km-muted">Belum ada. Klik "Libur / cuti / izin" di atas.</p>
    @else
    <table class="km-t">
        @foreach ($ov as $o)
            <tr>
                <td>{{ $o->date->translatedFormat('D, d M Y') }}</td>
                <td><b>{{ $o->employee?->name }}</b></td>
                <td>{{ \App\Models\ScheduleOverride::TYPES[$o->type] ?? $o->type }}{{ $o->type === 'masuk' ? ' '.$o->start_time.'–'.$o->end_time : '' }}</td>
                <td class="km-muted">{{ $o->notes }}</td>
                <td class="r">{{ ($this->deleteOverrideAction)(['id' => $o->id]) }}</td>
            </tr>
        @endforeach
    </table>
    @endif
</div>
</x-filament-panels::page>

<x-filament-panels::page>
@include('filament.pages.partials.erp-style')
@php($e = $this->employee())
@if (! $e)
    <div class="km-card"><p>Akun Anda belum dihubungkan ke data karyawan, jadi belum bisa absen.</p>
        <p class="km-muted">Owner menghubungkannya di menu <b>Pengaturan → Akun login & peran</b> (isi "Data karyawan").</p></div>
@else
    @php($t = $this->today())
    <div class="km-card" style="text-align:center">
        <p class="km-muted">{{ now()->translatedFormat('l, d F Y') }} · {{ $e->name }}</p>
        <p style="font-family:var(--mk-serif);font-size:1.6rem;margin:6px 0">
            @if ($t['schedule']['off']) Hari ini {{ strtolower($t['label']) }} @else Jadwal {{ $t['schedule']['start'] }}–{{ $t['schedule']['end'] }} @endif
        </p>
        <p><span class="km-badge {{ \App\Filament\Pages\MyAttendance::badge($t['status']) }}">{{ $t['label'] }}</span>
            @if ($t['in']) <span class="km-muted">Masuk {{ $t['in'] }}@if ($t['out']) · Pulang {{ $t['out'] }}@endif</span> @endif</p>
        <div style="margin-top:14px;display:flex;justify-content:center;gap:10px">
            @if (! $t['in']) {{ $this->clockInAction }} @elseif (! $t['out']) {{ $this->clockOutAction }} @else <span class="km-muted">Absen hari ini lengkap. Terima kasih!</span> @endif
        </div>
        <p class="km-muted" style="margin-top:10px">Toleransi terlambat {{ \App\Services\Erp\Attendance::TOLERANCE }} menit. Lupa absen? Minta admin koreksi.</p>
    </div>

    <div class="km-grid">
        <div class="km-card">
            <p class="km-h">Booking saya hari ini</p>
            @forelse ($this->bookings() as $b)
                <p>{{ $b->start_at->format('H:i') }}–{{ $b->end_at->format('H:i') }} · <b>{{ $b->service_name }}</b><br>
                    <span class="km-muted">{{ $b->booking->customer_name }}{{ $b->booking->location === 'home' ? ' · Home care' : '' }}</span></p>
            @empty
                <p class="km-muted">Belum ada booking.</p>
            @endforelse
        </div>
        <div class="km-card">
            <p class="km-h">Jadwal 7 hari ke depan</p>
            <table class="km-t" style="min-width:0">
                @foreach ($this->next() as $n)
                    <tr><td>{{ \App\Filament\Pages\MyAttendance::dateLabel($n['date']) }}</td>
                        <td class="r">{{ $n['sc']['off'] ? (\App\Models\ScheduleOverride::TYPES[$n['sc']['reason']] ?? 'Libur') : $n['sc']['start'].'–'.$n['sc']['end'] }}</td></tr>
                @endforeach
            </table>
        </div>
        <div class="km-card">
            @php($c = $this->commission())
            <p class="km-h">Komisi saya</p>
            <p class="km-muted">{{ $c['from']->translatedFormat('d M') }} – {{ $c['to']->translatedFormat('d M Y') }}</p>
            <p style="font-family:var(--mk-serif);font-size:1.6rem">{{ \App\Support\Erp::rp($c['amount']) }}</p>
            <p class="km-muted">{{ $c['count'] }} layanan</p>
            @if ($left = $this->loanLeft()) <p style="margin-top:10px">Sisa kasbon: <b>{{ \App\Support\Erp::rp($left) }}</b></p> @endif
        </div>
    </div>

    <div class="km-card">
        <p class="km-h">Riwayat 14 hari</p>
        <table class="km-t" style="min-width:0">
            @foreach ($this->history() as $h)
                <tr><td>{{ \App\Filament\Pages\MyAttendance::dateLabel($h['date']) }}</td>
                    <td>{{ $h['in'] ? $h['in'].($h['out'] ? '–'.$h['out'] : '') : '–' }}</td>
                    <td class="r"><span class="km-badge {{ \App\Filament\Pages\MyAttendance::badge($h['status']) }}">{{ $h['label'] }}</span></td></tr>
            @endforeach
        </table>
    </div>
@endif
</x-filament-panels::page>

<x-filament-panels::page>
@include('filament.pages.partials.erp-style')
<style>.mk-clock{min-width:220px;padding:14px 26px;border-radius:14px;font-size:1.05rem;font-weight:700;background:var(--primary-600,#5f7d5f);color:#fff}.mk-clock.out{background:transparent;color:inherit;border:1.5px solid rgba(127,127,127,.4)}.mk-clock:disabled{opacity:.6}</style>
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
            @if (! $t['in'] || ! $t['out'])
                @php($act = $t['in'] ? 'out' : 'in')
                <div x-data="{
                        busy: false, msg: '',
                        go() {
                            if (! confirm(@js($act === 'in' ? 'Absen masuk sekarang?' : 'Absen pulang sekarang?'))) return;
                            this.busy = true;
                            const send = (la, lo, ac) => $wire.clockAt(@js($act), la, lo, ac).finally(() => { this.busy = false; this.msg = ''; });
                            if (! @js($this->needsPlace())) return send(null, null, null);
                            if (! navigator.geolocation) return send(null, null, null);
                            this.msg = 'Membaca lokasi HP…';
                            navigator.geolocation.getCurrentPosition(p => send(p.coords.latitude, p.coords.longitude, p.coords.accuracy), () => send(null, null, null), { enableHighAccuracy: true, timeout: 15000, maximumAge: 0 });
                        },
                    }" style="display:flex;flex-direction:column;align-items:center;gap:8px">
                    <button type="button" x-on:click="go()" :disabled="busy" @class(['mk-clock', 'out' => $act === 'out'])>
                        <span x-show="! busy">{{ $act === 'in' ? 'Absen masuk' : 'Absen pulang' }}</span><span x-show="busy" x-cloak>Menyimpan…</span>
                    </button>
                    <small class="km-muted" x-text="msg"></small>
                </div>
            @else
                <span class="km-muted">Absen hari ini lengkap. Terima kasih!</span>
            @endif
        </div>
        @if ($this->needsPlace())<p class="km-muted" style="margin-top:6px">📍 Absen hanya bisa di salon: izinkan browser membaca lokasi HP.</p>@endif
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

    <div class="km-grid">
        @if ($k = $this->myKpi())
            @php($me = $k['me'])
            <div class="km-card">
                <p class="km-h">KPI saya · {{ now()->translatedFormat('F') }}</p>
                @if ($me && $me['grade'])
                    <p style="font-family:var(--mk-serif);font-size:1.6rem;margin:0">{{ number_format($me['avg'], 2, ',', '.') }} ★ <span class="km-badge {{ in_array($me['grade'][1], ['A', 'B'], true) ? 'ok' : ($me['grade'][1] === 'C' ? 'warn' : 'bad') }}">{{ $me['grade'][1] }} · {{ $me['grade'][2] }}</span></p>
                    <p class="km-muted">dari {{ $me['n'] }} penilaian · {{ $me['puas'] !== null ? $me['puas'].'% puas' : '' }}</p>
                @else
                    <p class="km-muted">Belum ada penilaian pelanggan bulan ini.</p>
                @endif
                @if ($k['div_avg'] !== null)<p class="km-muted">Rata-rata divisi {{ \App\Support\Erp::DIVISIONS[$e->division] ?? '' }}: {{ number_format($k['div_avg'], 2, ',', '.') }} ★</p>@endif
                <table class="km-t" style="min-width:0;margin-top:6px"><tr>
                    @foreach ($k['trend'] as $t)<td style="text-align:center"><small class="km-muted">{{ $t['label'] }}</small><br><b>{{ $t['avg'] !== null ? number_format($t['avg'], 1, ',', '.') : '–' }}</b></td>@endforeach
                </tr></table>
                @foreach (array_filter($me['comments'] ?? []) as $c)<p class="km-muted" style="margin-top:4px">“{{ $c }}”</p>@endforeach
            </div>
        @endif
        <div class="km-card">
            <p class="km-h">Slip gaji saya</p>
            @forelse ($this->slips() as $sl)
                <details style="margin-top:6px">
                    <summary style="cursor:pointer"><b>{{ $sl->run->label() }}</b> · diterima {{ \App\Support\Erp::rp($sl->net) }}</summary>
                    <pre style="white-space:pre-wrap;font:inherit;font-size:.85rem;margin:6px 0 0;padding:10px;border-radius:10px;background:rgba(127,127,127,.08)">{{ \App\Filament\Pages\PayrollPage::slipText($sl) }}</pre>
                </details>
            @empty
                <p class="km-muted">Belum ada slip gaji yang dibayar.</p>
            @endforelse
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

<x-filament-panels::page>
@include('filament.pages.partials.erp-style')
@php($d = $this->stats())
@php($rp = fn ($v) => \App\Support\Erp::rp($v))
@php($labels = ['transactions' => 'Nota', 'bookings' => 'Booking', 'customers' => 'Pelanggan', 'employees' => 'Karyawan', 'treatments' => 'Layanan', 'attendance' => 'Absensi', 'surveys' => 'Survei', 'shifts' => 'Buka/tutup kasir', 'cash_entries' => 'Uang keluar', 'wa_messages' => 'Pesan chat', 'fraud_events' => 'Kejadian anti-fraud', 'employee_loans' => 'Kasbon'])
@if (! empty($d['info']['error']))
    <div class="km-card"><span class="km-badge warn">Belum terisi otomatis</span> <span class="km-muted">{{ $d['info']['error'] }}</span></div>
@endif
<div class="km-card">
    @if ($d['total'])
        <p class="km-h">Data simulasi aktif <span class="km-badge ok">{{ $d['total'] }} baris</span></p>
        <p class="km-muted">Diisi {{ \Illuminate\Support\Carbon::parse($d['info']['at'] ?? now())->translatedFormat('d M Y H.i') }} · omzet simulasi {{ $rp($d['omzet']) }}</p>
        <table class="km-t" style="min-width:0;margin-top:8px">
            @foreach ($labels as $k => $l)
                @if (! empty($d['by'][$k]))<tr><td>{{ $l }}</td><td class="r"><b>{{ $d['by'][$k] }}</b></td></tr>@endif
            @endforeach
        </table>
        <p class="km-muted" style="margin-top:10px">Coba lihat: Booking, Riwayat nota, Siklus pelanggan, Analisa pelanggan, Kinerja terapis, Komisi, Absensi, Buat jadwal kerja, Keuangan, Rekonsiliasi, Anti-fraud, Chat WhatsApp, Laporan harian.
            Nomor WA pelanggan simulasi (0811-0000-00xx) diblok: tidak ada pesan yang terkirim.</p>
    @else
        <p class="km-muted" style="text-align:center;padding:14px">Belum ada data simulasi.</p>
    @endif
</div>
</x-filament-panels::page>

@include('filament.pages.partials.erp-style')
@php($list = $this->backups())
@php($r2 = $this->r2Status())
<div class="km-card">
    <p style="margin:0 0 8px"><b>Status</b></p>
    <p class="km-muted" style="margin:0 0 4px">Di server: {{ $list ? 'terakhir '.\Carbon\Carbon::createFromTimestamp($list[0]['at'])->timezone('Asia/Jakarta')->translatedFormat('d M Y H:i').' WIB' : 'belum ada' }} · disimpan {{ \App\Services\Backup::KEEP_DAYS }} hari.</p>
    <p class="km-muted" style="margin:0">
        Luar hosting (R2):
        @if (! \App\Services\Backup::r2Ready())
            <span class="km-badge warn">Belum diisi</span>
        @elseif (! $r2)
            <span class="km-badge warn">Menunggu kiriman pertama</span>
        @elseif ($r2['ok'] ?? false)
            <span class="km-badge ok">Aman</span> terakhir {{ \Carbon\Carbon::createFromTimestamp($r2['at'])->timezone('Asia/Jakarta')->translatedFormat('d M Y H:i') }} WIB · 2 hari terakhir semua, s/d 30 hari 1 per hari
        @else
            <span class="km-badge bad">Gagal</span> {{ $r2['error'] ?? '' }}
        @endif
    </p>
</div>
<div class="km-card">
    <p style="margin:0 0 8px"><b>File backup di server</b></p>
    @if (! $list)
        <p class="km-muted">Belum ada. Klik "Backup sekarang" di kanan atas, atau tunggu backup harian otomatis.</p>
    @else
        <table class="km-t">
            <tr><th>File</th><th class="r">Ukuran</th><th></th></tr>
            @foreach ($list as $b)
                <tr>
                    <td>{{ \Carbon\Carbon::createFromTimestamp($b['at'])->timezone('Asia/Jakarta')->translatedFormat('d M Y H:i') }} WIB<br><small class="km-muted">{{ $b['name'] }}</small></td>
                    <td class="r">{{ number_format($b['size'] / 1024, 0, ',', '.') }} KB</td>
                    <td class="r"><button type="button" class="km-badge berjalan" style="padding:6px 14px;cursor:pointer" wire:click="download('{{ $b['name'] }}')">Unduh</button></td>
                </tr>
            @endforeach
        </table>
    @endif
    <p class="km-muted" style="margin:10px 0 0;font-size:12px">Memulihkan data: unduh file, lalu di cPanel › phpMyAdmin › pilih database › Import › pilih file (.sql.gz). Semua data diganti dengan isi backup — lakukan hanya bila benar-benar perlu (boleh minta bantuan).</p>
</div>

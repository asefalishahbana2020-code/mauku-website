@include('filament.pages.partials.erp-style')
@php($st = $this->status())
<div class="km-card" style="display:flex;gap:20px;flex-wrap:wrap;align-items:flex-start">
    <div style="flex:1;min-width:260px">
        <p style="margin:0 0 8px"><b>Status</b></p>
        <p class="km-muted" style="margin:0 0 6px">API key Sendwia: <span class="km-badge {{ $st['key'] ? 'ok' : 'warn' }}">{{ $st['key'] ? 'Terisi' : 'Belum diisi' }}</span></p>
        <p class="km-muted" style="margin:0 0 6px">Nomor CS: @if ($st['phone'])<span class="km-badge ok">+{{ $st['phone'] }}</span>@else<span class="km-badge warn">Belum dipilih</span>@endif</p>
        <p class="km-muted" style="margin:0 0 6px">Webhook (pesan masuk ke website): <span class="km-badge {{ $st['webhook'] ? 'ok' : 'warn' }}">{{ $st['webhook'] ? 'Tersambung' : 'Belum' }}</span>
            @if ($st['last_in']) · pesan terakhir {{ \Carbon\Carbon::parse($st['last_in'])->timezone('Asia/Jakarta')->translatedFormat('d M H:i') }} WIB @endif</p>
        <p class="km-muted" style="margin:0 0 6px">CS AI: <span class="km-badge {{ $st['ai'] && $st['ai_key'] ? 'ok' : 'warn' }}">{{ $st['ai'] ? ($st['ai_key'] ? 'Menjawab otomatis' : 'Token AI belum diisi') : 'Mati — semua ke CS manusia' }}</span></p>
        <p class="km-muted" style="margin:10px 0 0;font-size:.85rem">Urutan pasang: tempel API key › Simpan › <b>Ambil daftar nomor</b> › pilih Nomor CS › Simpan › <b>Sambungkan webhook</b> › isi catatan › nyalakan CS AI › Simpan. Lalu coba kirim "harga" dari HP lain ke nomor CS.</p>
        <p class="km-muted" style="margin:6px 0 0;font-size:.85rem">Privasi: isi chat dikirim ke penyedia AI untuk dijawab, dan dihapus otomatis setelah 90 hari.</p>
    </div>
    @if ($st['qr'])
        <div style="text-align:center;width:180px">
            <div style="background:#fff;padding:6px;border-radius:10px;border:1px solid #e7e2d6">{!! $st['qr'] !!}</div>
            <p class="km-muted" style="margin:6px 0 4px;font-size:.8rem">Barcode chat CS (pasang di meja kasir / brosur)</p>
            <button type="button" wire:click="downloadQr" class="km-badge ok" style="cursor:pointer">Unduh barcode</button>
            <p style="margin:6px 0 0;font-size:.72rem;word-break:break-all" class="km-muted">{{ $st['link'] }}</p>
        </div>
    @endif
</div>

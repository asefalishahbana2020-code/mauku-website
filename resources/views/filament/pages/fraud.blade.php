<x-filament-panels::page>
@include('filament.pages.partials.erp-style')
@php($d = $this->data())
@php($rp = fn ($v) => \App\Support\Erp::rp($v))
<div class="km-bar" style="flex-wrap:wrap;gap:8px">
    <label class="km-muted">Dari <input type="date" wire:model.live="from" aria-label="Dari tanggal"></label>
    <label class="km-muted">sampai <input type="date" wire:model.live="to" aria-label="Sampai tanggal"></label>
    <label class="km-muted">Jenis
        <select wire:model.live="type" aria-label="Jenis kejadian">
            <option value="">Semua</option>
            @foreach (\App\Services\Erp\Fraud::TYPES as $k => [$l, $w])<option value="{{ $k }}">{{ $l }}</option>@endforeach
        </select>
    </label>
</div>
@if (isset($d['error']))
    <div class="km-card"><span class="km-badge bad">{{ $d['error'] }}</span></div>
@else
    @unless ($d['pin'])
        <div class="km-card"><span class="km-badge warn">PIN Owner belum dipasang</span>
            <span class="km-muted">Pasang PIN di Pengaturan anti-fraud agar batal nota, ubah harga, dan diskon besar wajib persetujuan Owner.</span></div>
    @endunless
    @if ($d['open']->isNotEmpty())
        <div class="km-card">
            <p class="km-h">⚠️ Pelanggan sudah datang tapi belum ada nota</p>
            <table class="km-t" style="min-width:0">
                @foreach ($d['open'] as $b)
                    <tr><td>{{ $b->date->translatedFormat('d M') }}</td><td><b>{{ $b->customer_name }}</b></td>
                        <td class="km-muted">{{ $b->items->map(fn ($i) => $i->treatment?->name)->filter()->implode(', ') }}</td></tr>
                @endforeach
            </table>
        </div>
    @endif
    <div class="km-card" style="overflow-x:auto">
        <p class="km-h">Skor risiko per akun</p>
        @if ($d['rows']->isEmpty())
            <p class="km-muted" style="text-align:center;padding:14px">Belum ada kejadian berisiko di rentang ini. 👍</p>
        @else
        <table class="km-t" style="min-width:860px">
            <tr><th>Akun</th><th>Risiko</th><th class="r">Batal nota</th><th class="r">Harga diubah</th><th class="r">Diskon besar</th><th class="r">Laci kurang</th><th class="r">Datang tanpa nota</th><th class="r">Layanan tak dinotakan</th><th class="r">Rekening lain</th><th class="r">PIN salah</th></tr>
            @foreach ($d['rows'] as $r)
                <tr><td><b>{{ $r['name'] }}</b></td>
                    <td><span class="km-badge {{ $r['level'][1] }}" style="white-space:nowrap">{{ $r['level'][0] }} · {{ $r['score'] }}</span></td>
                    <td class="r">{{ $r['batal'] ? $r['batal'].'x · '.$rp($r['batal_rp']) : '–' }}</td>
                    <td class="r">{{ $r['harga'] ? $r['harga'].'x · −'.$rp($r['harga_rp']) : '–' }}</td>
                    <td class="r">{{ $r['diskon'] ? $r['diskon'].'x · '.$rp($r['diskon_rp']) : '–' }}</td>
                    <td class="r">{{ $r['kurang_rp'] ? $rp($r['kurang_rp']) : ($r['selisih'] ? $r['selisih'].'x lebih' : '–') }}</td>
                    <td class="r">{{ $r['tanpa_nota'] ?: '–' }}</td>
                    <td class="r">{{ $r['kurang_layanan'] ?: '–' }}</td>
                    <td class="r">{!! $r['rekening'] ? '<b style="color:#b91c1c">'.$r['rekening'].'x</b>' : '–' !!}</td>
                    <td class="r">{{ $r['pin_salah'] ?: '–' }}</td></tr>
            @endforeach
        </table>
        <p class="km-muted" style="margin-top:8px">Skor: rekening lain 8, datang tanpa nota 5, laci kurang 4 (lebih 2), batal 3, layanan booking tak dinotakan 3, harga diubah 2, PIN salah 2, diskon besar 1. Aman &lt; 5 · Perhatikan 5–14 · Tinggi ≥ 15. Skor tinggi belum tentu curang — cek kejadiannya.</p>
        @endif
    </div>
    <div class="km-card" style="overflow-x:auto">
        <p class="km-h">Kejadian ({{ $d['events']->count() }})</p>
        @if ($d['events']->isEmpty())
            <p class="km-muted" style="text-align:center;padding:14px">Tidak ada.</p>
        @else
        <table class="km-t" style="min-width:720px">
            <tr><th>Waktu</th><th>Jenis</th><th>Akun</th><th class="r">Nominal</th><th>Keterangan</th></tr>
            @foreach ($d['events'] as $e)
                <tr><td style="white-space:nowrap">{{ $e->created_at?->timezone('Asia/Jakarta')->translatedFormat('d M H.i') }}</td>
                    <td><span class="km-badge {{ in_array($e->type, ['rekening', 'tanpa_nota', 'selisih'], true) ? 'bad' : 'warn' }}">{{ \App\Services\Erp\Fraud::TYPES[$e->type][0] ?? $e->type }}</span>
                        @if ($e->approved)<br><small class="km-muted">disetujui PIN Owner</small>@endif</td>
                    <td>{{ $e->user?->name ?? ($e->type === 'rekening' ? 'chat WA' : '–') }}</td>
                    <td class="r">{{ $e->amount ? $rp($e->amount) : '–' }}</td>
                    <td>{{ $e->note }}
                        @if ($e->conversation_id)<br><a class="km-muted" style="text-decoration:underline" href="{{ \App\Filament\Pages\WaInbox::getUrl(['c' => $e->conversation_id]) }}">Buka chat</a>@endif</td></tr>
            @endforeach
        </table>
        @endif
    </div>
@endif
</x-filament-panels::page>

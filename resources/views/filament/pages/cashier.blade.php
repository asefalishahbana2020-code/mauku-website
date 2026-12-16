<x-filament-panels::page>
@php($shift = $this->shift())
@php($last = $this->lastTransaction())
<style>
.ks{display:grid;gap:18px;grid-template-columns:minmax(0,1fr)}
@media (min-width:1100px){.ks{grid-template-columns:minmax(0,1fr) 330px}}
.ks-card{border-radius:18px;border:1px solid var(--mk-line,rgba(0,0,0,.1));background:rgba(255,255,255,.9);padding:18px}
.dark .ks-card{background:rgba(255,255,255,.04)}
.ks-side{position:sticky;top:80px;align-self:start;display:grid;gap:14px}
.ks-row{display:flex;justify-content:space-between;gap:10px;font-size:.9rem;padding:3px 0}
.ks-row.m{opacity:.7}
.ks-total{display:flex;justify-content:space-between;align-items:baseline;border-top:1px solid var(--mk-line,rgba(0,0,0,.1));margin-top:8px;padding-top:10px}
.ks-total b{font-family:var(--mk-serif);font-size:1.9rem}
.ks-pay{width:100%;margin-top:12px;border-radius:12px;padding:12px;font-weight:600;background:#5f6f3a;color:#fff}
.ks-pay[disabled]{opacity:.45;cursor:not-allowed}
.ks-pre{white-space:pre;font-family:ui-monospace,monospace;font-size:.78rem;line-height:1.35;overflow-x:auto;background:rgba(127,127,127,.07);border-radius:12px;padding:12px}
.ks-btns{display:flex;gap:8px;flex-wrap:wrap;margin-top:10px}
.ks-btns a,.ks-btns button{border-radius:10px;padding:8px 12px;font-size:.85rem;border:1px solid var(--mk-line,rgba(0,0,0,.15))}
.ks-btns .wa{background:#25d366;color:#fff;border-color:#25d366}
.ks-closed{text-align:center;padding:40px 18px}
</style>

@if (! $shift)
    <div class="ks-card ks-closed">
        <p style="font-family:var(--mk-serif);font-size:1.5rem;font-weight:600">Kasir belum dibuka</p>
        <p style="opacity:.7;margin-top:6px">Klik tombol <b>Buka kasir</b> di kanan atas, isi uang modal di laci, lalu mulai transaksi.</p>
    </div>
@else
<div class="ks">
    <div>{{ $this->form }}</div>
    <div class="ks-side">
        @php($t = $this->totals())
        <div class="ks-card">
            <div class="ks-row"><span>Subtotal</span><span>{{ \App\Support\Erp::rp($t['subtotal'] + $t['items_discount']) }}</span></div>
            @if ($t['items_discount'])<div class="ks-row m"><span>Diskon layanan</span><span>−{{ \App\Support\Erp::rp($t['items_discount']) }}</span></div>@endif
            @if ($t['discount'])<div class="ks-row m"><span>Diskon nota</span><span>−{{ \App\Support\Erp::rp($t['discount']) }}</span></div>@endif
            @foreach ($t['taxes'] as $x)
                <div class="ks-row m"><span>{{ $x['name'] }} {{ $x['rate'] }}%{{ $x['inclusive'] ? ' (termasuk)' : '' }}</span><span>{{ \App\Support\Erp::rp($x['amount']) }}</span></div>
            @endforeach
            <div class="ks-total"><span>Total</span><b>{{ \App\Support\Erp::rp($t['total']) }}</b></div>
            <div class="ks-row m"><span>Dibayar</span><span>{{ \App\Support\Erp::rp($t['paid']) }}</span></div>
            @if ($t['short'])<div class="ks-row" style="color:#b45309"><span>Kurang</span><span>{{ \App\Support\Erp::rp($t['short']) }}</span></div>@endif
            @if ($t['change'])<div class="ks-row" style="font-weight:600"><span>Kembalian</span><span>{{ \App\Support\Erp::rp($t['change']) }}</span></div>@endif
            <button type="button" class="ks-pay" wire:click="checkout" wire:loading.attr="disabled">Simpan &amp; lunas</button>
            <button type="button" wire:click="resetCart" style="width:100%;margin-top:6px;font-size:.82rem;opacity:.7">Kosongkan keranjang</button>
        </div>
        @if ($last)
            <div class="ks-card">
                <p style="font-weight:600;margin-bottom:8px">Struk {{ $last->number }}</p>
                <div class="ks-pre">{{ \App\Services\Erp\Pos::receiptText($last) }}</div>
                <div class="ks-btns">
                    @if ($wa = \App\Services\Erp\Pos::receiptWa($last))
                        <a class="wa" href="{{ $wa }}" target="_blank" rel="noopener">Kirim struk via WhatsApp</a>
                    @else
                        <span style="font-size:.8rem;opacity:.7">Nomor WA pelanggan belum ada.</span>
                    @endif
                    <button type="button" wire:click="$set('lastId', null)">Tutup</button>
                </div>
            </div>
        @endif
    </div>
</div>
@endif
</x-filament-panels::page>

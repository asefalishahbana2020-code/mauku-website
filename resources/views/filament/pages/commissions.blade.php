<x-filament-panels::page>
@php($cur = $this->current())
@php($rows = $this->rows())
@php($payouts = $this->payouts())
<style>
.km-card{border-radius:18px;border:1px solid var(--mk-line,rgba(0,0,0,.1));background:rgba(255,255,255,.9);padding:18px;overflow-x:auto}
.dark .km-card{background:rgba(255,255,255,.04)}
.km-bar{display:flex;flex-wrap:wrap;gap:10px;align-items:center}
.km-bar select{border:1px solid rgba(0,0,0,.15);border-radius:10px;padding:6px 10px;font-size:.9rem;background:transparent}
.km-badge{font-size:.75rem;padding:3px 9px;border-radius:99px;background:rgba(127,127,127,.12)}
.km-badge.ditutup{background:rgba(245,158,11,.15);color:#92400e}
.km-badge.berjalan{background:rgba(95,111,58,.15);color:#3f4a24}
.km-t{width:100%;border-collapse:collapse;font-size:.9rem;min-width:640px}
.km-t th{text-align:left;font-size:.72rem;letter-spacing:.06em;text-transform:uppercase;opacity:.6;padding:6px 8px}
.km-t td{padding:10px 8px;border-top:1px solid rgba(127,127,127,.15)}
.km-t .r{text-align:right}
.km-sum{display:flex;gap:28px;flex-wrap:wrap;margin-bottom:12px}
.km-sum b{display:block;font-family:var(--mk-serif);font-size:1.5rem}
.km-sum span{font-size:.8rem;opacity:.7}
</style>

<div class="km-bar">
    <select wire:model.live="p">
        @foreach ($this->periods() as $x)
            <option value="{{ $x['from']->toDateString() }}_{{ $x['to']->toDateString() }}" @selected($x['from']->eq($cur['from']))>
                {{ $x['from']->translatedFormat('d M') }} – {{ $x['to']->translatedFormat('d M Y') }}{{ $x['status'] === 'ditutup' ? ' (ditutup)' : ($x['status'] === 'berjalan' ? ' (berjalan)' : '') }}
            </option>
        @endforeach
    </select>
    <span class="km-badge {{ $cur['status'] }}">{{ ['ditutup' => 'Ditutup', 'berjalan' => 'Berjalan', 'selesai' => 'Selesai, belum ditutup'][$cur['status']] }}</span>
    @if ($cur['status'] === 'selesai') {{ $this->closeAction }} @endif
    @if ($cur['status'] === 'ditutup') {{ $this->reopenAction }} @endif
</div>
<p style="font-size:.85rem;opacity:.75">{{ $this->rateSummary() }}</p>

<div class="km-card">
    <div class="km-sum">
        <div><span>Total komisi</span><b>{{ \App\Support\Erp::rp(array_sum(array_column($rows, 'amount'))) }}</b></div>
        <div><span>Sudah dibayar</span><b>{{ \App\Support\Erp::rp(array_sum(array_column($rows, 'paid'))) }}</b></div>
        <div><span>Belum dibayar</span><b>{{ \App\Support\Erp::rp(array_sum(array_column($rows, 'unpaid'))) }}</b></div>
    </div>
    @if (! $rows)
        <p style="opacity:.7;padding:20px 0;text-align:center">Belum ada layanan dengan terapis di periode ini.</p>
    @else
    <table class="km-t">
        <tr><th>Terapis</th><th class="r">Layanan</th><th class="r">Dasar komisi</th><th class="r">Komisi</th><th class="r">Belum dibayar</th><th></th></tr>
        @foreach ($rows as $r)
            <tr>
                <td><b>{{ $r['employee']->name }}</b><br><small style="opacity:.6">{{ \App\Support\Erp::DIVISIONS[$r['employee']->division] ?? '' }}</small></td>
                <td class="r">{{ $r['qty'] }}</td>
                <td class="r">{{ \App\Support\Erp::rp($r['base']) }}</td>
                <td class="r"><b>{{ \App\Support\Erp::rp($r['amount']) }}</b></td>
                <td class="r">{{ $r['unpaid'] ? \App\Support\Erp::rp($r['unpaid']) : 'Lunas' }}</td>
                <td class="r" style="white-space:nowrap">
                    {{ ($this->detailAction)(['employee' => $r['employee']->id]) }}
                    @if ($r['unpaid'] > 0) {{ ($this->payAction)(['employee' => $r['employee']->id]) }} @endif
                </td>
            </tr>
        @endforeach
    </table>
    @endif
</div>

@if ($payouts->isNotEmpty())
<div class="km-card">
    <p style="font-weight:600;margin-bottom:6px">Pembayaran komisi</p>
    <table class="km-t">
        @foreach ($payouts as $po)
            <tr>
                <td>{{ \Carbon\Carbon::parse($po->created_at)->translatedFormat('d M Y H:i') }}</td>
                <td><b>{{ $po->name }}</b></td>
                <td class="r">{{ \App\Support\Erp::rp($po->amount) }}</td>
                <td>{{ $po->account === 'bank' ? 'Bank' : 'Kas' }} · {{ $po->items_count }} layanan</td>
                <td class="r">{{ ($this->cancelPayoutAction)(['payout' => $po->id]) }}</td>
            </tr>
        @endforeach
    </table>
</div>
@endif
</x-filament-panels::page>

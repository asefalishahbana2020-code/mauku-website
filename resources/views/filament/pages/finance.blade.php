<x-filament-panels::page>
@include('filament.pages.partials.erp-style')
@php([$from, $to] = $this->range())
@php($rp = fn ($v) => \App\Support\Erp::rp($v))
@php($bal = \App\Services\Erp\Finance::balances())
@php($pnl = \App\Services\Erp\Finance::pnl($from, $to))
@php($flows = \App\Services\Erp\Finance::flows($from, $to))
@php($sb = \App\Services\Erp\Finance::salesBreakdown($from, $to))
<div class="km-grid">
    <div class="km-card"><div class="km-sum" style="margin:0">
        <div><span>Saldo kas hari ini</span><b>{{ $rp($bal['kas']) }}</b></div>
        <div><span>Saldo bank hari ini</span><b>{{ $rp($bal['bank']) }}</b></div>
    </div>
    @if (! \App\Models\Setting::get('erp_fin_open_date'))
        <p class="km-muted" style="margin-top:6px">Saldo awal belum diisi — atur di <a href="{{ \App\Filament\Pages\Settings\FinanceSettings::getUrl() }}" style="text-decoration:underline">Pengaturan › Toko & kasir › Saldo awal keuangan</a>.</p>
    @endif
    </div>
</div>

<div class="km-bar">
    <select wire:model.live="m">
        @foreach ($this->months() as $k => $l)
            <option value="{{ $k }}" @selected(substr($from, 0, 7) === $k)>{{ $l }}</option>
        @endforeach
    </select>
    <span class="km-muted">{{ \Carbon\Carbon::parse($from)->translatedFormat('d M') }} – {{ \Carbon\Carbon::parse($to)->translatedFormat('d M Y') }}</span>
</div>

<div class="km-grid">
    <div class="km-card">
        <p class="km-h">Laba rugi</p>
        <table class="km-t" style="min-width:0">
            <tr><td>Penjualan ({{ $pnl['count'] }} nota)<br><small class="km-muted">tanpa top up, voucher hadiah & pajak</small></td><td class="r"><b>{{ $rp($pnl['sales']) }}</b></td></tr>
            @if ($pnl['other'])<tr><td>Pemasukan lain</td><td class="r">{{ $rp($pnl['other']) }}</td></tr>@endif
            @foreach ($pnl['costs'] as $k => $v)
                <tr><td style="padding-left:18px">{{ $k }}</td><td class="r">-{{ $rp($v) }}</td></tr>
            @endforeach
            <tr><td><b>{{ $pnl['profit'] >= 0 ? 'Laba' : 'Rugi' }}</b></td><td class="r"><b style="font-size:1.15rem;color:{{ $pnl['profit'] >= 0 ? '#3f4a24' : '#991b1b' }}">{{ $rp($pnl['profit']) }}</b></td></tr>
        </table>
        @if ($pnl['tax'])<p class="km-muted" style="margin-top:6px">Pajak terkumpul {{ $rp($pnl['tax']) }} (disetor, bukan pendapatan).</p>@endif
        <p class="km-muted" style="margin-top:6px">Gaji dihitung pada bulan periode gajinya berakhir (setelah dibayar).</p>
    </div>
    <div class="km-card">
        <p class="km-h">Uang masuk & keluar</p>
        @foreach (\App\Services\Erp\Finance::ACCOUNTS as $acc => $label)
            <p style="margin-top:8px;font-weight:600">{{ $label }}</p>
            <table class="km-t" style="min-width:0">
                @forelse ($flows[$acc] ?? [] as $k => $v)
                    <tr><td>{{ $k }}</td><td class="r" style="color:{{ $v < 0 ? '#991b1b' : 'inherit' }}">{{ $v < 0 ? '-'.$rp(-$v) : $rp($v) }}</td></tr>
                @empty
                    <tr><td class="km-muted">Belum ada.</td><td></td></tr>
                @endforelse
                <tr><td><b>Bersih</b></td><td class="r"><b>{{ $rp(array_sum($flows[$acc] ?? [])) }}</b></td></tr>
            </table>
        @endforeach
    </div>
    <div class="km-card">
        <p class="km-h">Penjualan</p>
        @php($tl = ['service' => 'Layanan', 'package' => 'Paket', 'membership' => 'Member', 'topup' => 'Top up saldo', 'gift' => 'Voucher hadiah'])
        <table class="km-t" style="min-width:0">
            @foreach ($sb['types'] as $k => $v)
                <tr><td>{{ $tl[$k] ?? $k }}</td><td class="r">{{ $rp($v) }}</td></tr>
            @endforeach
        </table>
        @if ($sb['top']->isNotEmpty())
            <p style="margin-top:12px;font-weight:600">Layanan terlaris</p>
            <table class="km-t" style="min-width:0">
                @foreach ($sb['top'] as $x)
                    <tr><td>{{ $x->name }}</td><td class="r">{{ (int) $x->q }}×</td></tr>
                @endforeach
            </table>
        @endif
    </div>
</div>

@php($rec = \App\Models\RecurringExpense::month())
<div class="km-card">
    <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap">
        <p class="km-h" style="margin:0">Pengeluaran rutin {{ now()->translatedFormat('F Y') }}</p>
        {{ $this->recurringAction }}
    </div>
    @if (! $rec)
        <p class="km-muted" style="margin-top:6px">Belum ada. Tambahkan sewa, listrik, internet, dll. — tiap bulan cukup klik "Catat".</p>
    @else
    <table class="km-t" style="min-width:0;margin-top:6px">
        @foreach ($rec as $x)
            <tr>
                <td><b>{{ $x['r']->name }}</b><br><small class="km-muted">{{ $x['r']->category?->name }} · tiap tgl {{ $x['r']->day }} · {{ \App\Services\Erp\Finance::ACCOUNTS[$x['r']->account] ?? '' }}</small></td>
                <td class="r">{{ $rp($x['entry']?->amount ?? $x['r']->amount) }}</td>
                <td class="r">@if ($x['entry'])<span class="km-badge ok">✓ Dicatat {{ $x['entry']->entry_date->translatedFormat('d M') }}</span>@elseif ($x['late'])<span class="km-badge warn">Jatuh tempo {{ $x['due']->translatedFormat('d M') }}</span>@else<span class="km-badge">{{ $x['due']->translatedFormat('d M') }}</span>@endif</td>
                <td class="r" style="white-space:nowrap">@unless ($x['entry']) {{ ($this->postRecurringAction)(['id' => $x['r']->id]) }} @endunless
                    {{ ($this->editRecurringAction)(['id' => $x['r']->id]) }} {{ ($this->stopRecurringAction)(['id' => $x['r']->id]) }}</td>
            </tr>
        @endforeach
    </table>
    @endif
</div>

@php($entries = $this->entries())
<div class="km-card">
    <p class="km-h">Catatan keuangan bulan ini</p>
    @if ($entries->isEmpty())
        <p class="km-muted">Belum ada catatan. Klik "Catat uang keluar / masuk" untuk sewa, listrik, iklan, dll.</p>
    @else
    <table class="km-t">
        @foreach ($entries as $e)
            <tr>
                <td>{{ $e->entry_date->translatedFormat('d M') }}</td>
                <td><b>{{ $e->stock_ref ? 'Beli bahan (stok)' : ($e->category?->name ?? \App\Models\CashEntry::TYPES[$e->type]) }}</b>@if ($e->description)<br><small class="km-muted">{{ $e->description }}</small>@endif</td>
                <td>{{ \App\Services\Erp\Finance::ACCOUNTS[$e->account] ?? $e->account }}{{ $e->type === 'setor' ? ' → '.(\App\Services\Erp\Finance::ACCOUNTS[$e->to_account] ?? '') : '' }}{{ $e->shift_id ? ' · laci kasir' : '' }}</td>
                <td class="r" style="color:{{ in_array($e->type, ['pemasukan', 'modal'], true) ? 'inherit' : '#991b1b' }}">{{ in_array($e->type, ['pemasukan', 'modal'], true) ? '' : '-' }}{{ $rp($e->amount) }}</td>
                <td class="r">@unless ($e->stock_ref) {{ ($this->deleteEntryAction)(['id' => $e->id]) }} @endunless</td>
            </tr>
        @endforeach
    </table>
    @endif
</div>
</x-filament-panels::page>

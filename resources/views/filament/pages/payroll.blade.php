<x-filament-panels::page>
@include('filament.pages.partials.erp-style')
@php($run = $this->current())
@php($rp = fn ($v) => \App\Support\Erp::rp($v))
@if (! $run)
    <div class="km-card" style="text-align:center;padding:30px">
        <p class="km-h">Belum ada data gaji</p>
        <p class="km-muted">Isi gaji pokok, tunjangan & uang makan di menu Karyawan, lalu klik "Buat draf gaji".</p>
    </div>
@else
    @php($slips = $this->slips())
    <div class="km-bar">
        <select wire:model.live="run">
            @foreach ($this->runs() as $r)
                <option value="{{ $r->id }}" @selected($r->id === $run->id)>{{ $r->label() }} · {{ $r->status === 'dibayar' ? 'dibayar' : 'draf' }}</option>
            @endforeach
        </select>
        <span class="km-badge {{ $run->status === 'dibayar' ? 'ok' : 'warn' }}">{{ $run->status === 'dibayar' ? 'Dibayar '.$run->paid_at?->translatedFormat('d M Y').' · '.($run->account === 'bank' ? 'Bank' : 'Kas') : 'Draf' }}</span>
        @if ($run->status === 'draft')
            {{ $this->refreshAction }} {{ $this->payAction }} {{ $this->deleteRunAction }}
        @else
            {{ $this->unpayAction }}
        @endif
    </div>

    <div class="km-card">
        <div class="km-sum">
            <div><span>Total diterima karyawan</span><b>{{ $rp($slips->sum('net')) }}</b></div>
            <div><span>Gaji + tunjangan + makan + bonus</span><b>{{ $rp($slips->sum(fn ($s) => $s->base_pay + $s->allowance + $s->meal_total + $s->bonus)) }}</b></div>
            <div><span>Komisi</span><b>{{ $rp($slips->sum('commission')) }}</b></div>
            <div><span>Potongan</span><b>{{ $rp($slips->sum(fn ($s) => $s->absence_deduction + $s->loan_deduction + $s->other_deduction)) }}</b></div>
        </div>
        @if ($slips->isEmpty())
            <p class="km-muted" style="text-align:center;padding:16px">Tidak ada karyawan bergaji, berkomisi, atau berkasbon di periode ini.</p>
        @else
        <table class="km-t" style="min-width:860px">
            <tr><th>Karyawan</th><th class="r">Hadir</th><th class="r">Gaji pokok</th><th class="r">Tunj. + makan</th><th class="r">Komisi</th><th class="r">Bonus</th><th class="r">Potongan</th><th class="r">Diterima</th><th></th></tr>
            @foreach ($slips as $s)
                <tr>
                    <td><b>{{ $s->employee_name }}</b><br><small style="opacity:.6">{{ $s->salary_type === 'persen' ? rtrim(rtrim(number_format((float) $s->salary_pct, 2, ',', ''), '0'), ',').'% × '.$rp($s->pct_omzet).($s->salary_pct_base === 'outlet' ? ' (outlet)' : '') : ($s->salary_type === 'harian' ? 'Harian '.$rp($s->base_rate) : 'Bulanan') }}</small></td>
                    <td class="r">{{ $s->days_present }}/{{ $s->work_days }}@if ($s->absent_days)<br><small style="color:#991b1b">{{ $s->absent_days }} tidak hadir</small>@endif</td>
                    <td class="r">{{ $rp($s->base_pay) }}</td>
                    <td class="r">{{ $rp($s->allowance + $s->meal_total) }}</td>
                    <td class="r">{{ $rp($s->commission) }}</td>
                    <td class="r">{{ $s->bonus ? $rp($s->bonus) : '–' }}</td>
                    <td class="r">{{ ($d = $s->absence_deduction + $s->loan_deduction + $s->other_deduction) ? '-'.$rp($d) : '–' }}
                        @if ($s->loan_deduction)<br><small class="km-muted">kasbon {{ $rp($s->loan_deduction) }}</small>@endif</td>
                    <td class="r"><b>{{ $rp($s->net) }}</b></td>
                    <td class="r" style="white-space:nowrap">
                        @if ($run->status === 'draft') {{ ($this->editSlipAction)(['slip' => $s->id]) }} @endif
                        {{ ($this->slipAction)(['slip' => $s->id]) }}
                    </td>
                </tr>
            @endforeach
        </table>
        @endif
        <p class="km-muted" style="margin-top:8px">Gaji bulanan dipotong proporsional bila tidak hadir tanpa keterangan; terlambat tidak dipotong. Gaji harian = tarif × hari hadir. Gaji persentase = persen × omzet layanan di periode (tidak dipotong absen). Komisi yang sudah dibayar terpisah di menu Komisi tidak ikut lagi.</p>
    </div>
@endif

@php($loans = $this->loans())
<div class="km-card">
    <p class="km-h">Kasbon karyawan</p>
    @if ($loans->isEmpty())
        <p class="km-muted">Belum ada kasbon.</p>
    @else
    <table class="km-t">
        <tr><th>Tanggal</th><th>Karyawan</th><th class="r">Jumlah</th><th class="r">Cicilan / gajian</th><th class="r">Sisa</th><th></th></tr>
        @foreach ($loans as $l)
            <tr>
                <td>{{ $l->date->translatedFormat('d M Y') }}</td>
                <td><b>{{ $l->employee?->name }}</b>@if ($l->notes)<br><small class="km-muted">{{ $l->notes }}</small>@endif</td>
                <td class="r">{{ $rp($l->amount) }}</td>
                <td class="r">{{ $rp($l->installment) }}</td>
                <td class="r">{!! $l->left ? '<b>'.e($rp($l->left)).'</b>' : '<span class="km-badge ok">Lunas</span>' !!}</td>
                <td class="r">@if ($l->left === (int) $l->amount) {{ ($this->deleteLoanAction)(['loan' => $l->id]) }} @endif</td>
            </tr>
        @endforeach
    </table>
    @endif
</div>
</x-filament-panels::page>

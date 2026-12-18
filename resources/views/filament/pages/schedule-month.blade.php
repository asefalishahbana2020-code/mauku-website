<x-filament-panels::page>
@include('filament.pages.partials.erp-style')
@php
    $dates = $this->dates();
    $rows = $this->rows();
    $days = \App\Filament\Pages\ScheduleMonth::DAYS;
    $next = today()->addMonthNoOverflow()->format('Y-m');
@endphp
<style>
.sm-nav{display:flex;align-items:center;justify-content:space-between;gap:8px;border:1px solid rgba(127,127,127,.2);border-radius:14px;padding:4px}
.sm-nav button{min-width:44px;min-height:44px;font-size:1.4rem;border-radius:10px}
.sm-nav b{font-size:1.1rem}
.sm-chip{border:1px solid rgba(127,127,127,.3);border-radius:99px;padding:8px 14px;font-size:.85rem;min-height:40px}
.sm-chip.on{background:rgba(124,92,255,.12);border-color:#7c5cff;color:#5b3df5;font-weight:600}
.sm-wrap{overflow-x:auto;border-radius:14px;border:1px solid rgba(127,127,127,.18)}
.sm-t{border-collapse:separate;border-spacing:0;font-size:.75rem}
.sm-t th{padding:6px 2px;text-align:center;font-weight:700;border-bottom:1px solid rgba(127,127,127,.15)}
.sm-t th small{display:block;font-weight:500;opacity:.6;font-size:.65rem}
.sm-t td{padding:2px;border-bottom:1px solid rgba(127,127,127,.12);text-align:center}
.sm-t .we{background:rgba(245,158,11,.07)}
.sm-t .today{color:#5b3df5}
.sm-t .nm{position:sticky;left:0;z-index:2;background:var(--sm-bg,#fff);text-align:left;padding:6px 10px;min-width:150px;max-width:170px}
.dark .sm-t .nm{--sm-bg:#18181b}
.sm-t .nm b{display:block;font-size:.85rem}
.sm-t .nm small{display:block;opacity:.6;font-size:.7rem}
.sm-t .nm select{margin-top:4px;width:100%;min-height:36px;font-size:.75rem;border:1px solid rgba(127,127,127,.3);border-radius:8px;background:transparent;padding:0 6px}
.sm-cell{position:relative;display:block}
.sm-cell select{appearance:none;-webkit-appearance:none;width:62px;min-height:44px;border:1px solid rgba(127,127,127,.25);border-radius:9px;text-align:center;text-align-last:center;font-size:.72rem;font-weight:700;background:transparent;padding:0 2px;cursor:pointer}
.sm-cell select.on{background:#dcfce7;border-color:#86efac;color:#15803d}
.sm-cell select.off{background:#fee2e2;border-color:#fca5a5;color:#b91c1c}
.dark .sm-cell select.on{background:rgba(34,197,94,.18);color:#86efac}
.dark .sm-cell select.off{background:rgba(239,68,68,.18);color:#fca5a5}
.sm-cell select.chg{outline:2px solid #7c5cff;outline-offset:-1px}
.sm-cell i{position:absolute;right:4px;top:4px;width:6px;height:6px;border-radius:99px;background:#7c5cff;pointer-events:none}
.sm-save{position:sticky;bottom:12px;display:flex;gap:10px;align-items:center;flex-wrap:wrap;z-index:5}
.sm-save button{min-height:48px;padding:0 22px;border-radius:14px;background:linear-gradient(90deg,#5b3df5,#7c5cff);color:#fff;font-weight:700;box-shadow:0 6px 18px rgba(91,61,245,.3)}
.sm-save button:disabled{opacity:.45;box-shadow:none}
.sm-save span{background:rgba(255,255,255,.95);border-radius:99px;padding:6px 12px;font-size:.8rem;box-shadow:0 2px 8px rgba(0,0,0,.08)}
.dark .sm-save span{background:#27272a}
</style>

<div class="km-card" style="display:flex;flex-direction:column;gap:10px">
    <div class="km-bar" style="justify-content:space-between">
        <span class="km-bar">
            <button type="button" wire:click="pick(0)" @class(['sm-chip', 'on' => $this->month()->isSameMonth(today())])>Bulan ini</button>
            <button type="button" wire:click="pick(1)" @class(['sm-chip', 'on' => $this->month()->format('Y-m') === $next])>Siapkan bulan depan</button>
        </span>
        {{ $this->shiftsAction }}
    </div>
    <div class="sm-nav">
        <button type="button" wire:click="go(-1)" aria-label="Bulan sebelumnya">‹</button>
        <b>{{ $this->monthLabel() }}</b>
        <button type="button" wire:click="go(1)" aria-label="Bulan berikutnya">›</button>
    </div>
    <p class="km-muted">Isi awal mengikuti <b>jadwal mingguan</b> tiap karyawan. Ketuk kolom tanggal, pilih <b>Masuk</b>, <b>Off</b>, atau <b>Cuti</b> (juga Izin, Sakit, shift Pagi/Siang) — lalu tekan <b>Simpan jadwal</b>. <span style="color:#15803d;font-weight:700">Hijau</span> = masuk, <span style="color:#b91c1c;font-weight:700">merah</span> = off / cuti / izin / sakit. Titik ungu <span style="display:inline-block;width:7px;height:7px;border-radius:99px;background:#7c5cff"></span> = beda dari jadwal mingguan. Pakai <b>Isi semua…</b> untuk mengisi sebulan sekaligus.</p>
</div>

@if (! $rows)
    <div class="km-card km-muted">Belum ada karyawan aktif. Tambahkan di menu Karyawan.</div>
@else
<div wire:key="sm-{{ $this->bulan }}-{{ $this->version }}"
     x-data="{
        rows: @js(collect($rows)->mapWithKeys(fn ($r) => [$r['e']->id => ['cells' => $r['cells'], 'base' => $r['base']]])),
        orig: @js(collect($rows)->mapWithKeys(fn ($r) => [$r['e']->id => $r['cells']])),
        busy: false,
        changes() { const out = {}; let n = 0; for (const id in this.rows) for (const k in this.rows[id].cells) if (this.rows[id].cells[k] !== this.orig[id][k]) { (out[id] ??= {})[k] = this.rows[id].cells[k]; n++ } return { out, n } },
        fill(id, v) { if (!v) return; const r = this.rows[id]; for (const k in r.cells) { if (['cuti','izin','sakit'].includes(r.cells[k])) continue; r.cells[k] = v === 'pola' ? r.base[k] : v } },
        cls(v) { return ['libur','cuti','izin','sakit'].includes(v) ? 'off' : 'on' },
        async save() { this.busy = true; await $wire.save(this.changes().out); this.busy = false },
     }" style="display:flex;flex-direction:column;gap:10px">
    <div class="sm-wrap">
        <table class="sm-t">
            <thead><tr>
                <th class="nm">Karyawan</th>
                @foreach ($dates as $d)
                    <th @class(['we' => $d->isWeekend(), 'today' => $d->isToday()])><small>{{ $days[$d->dayOfWeek] }}</small>{{ $d->day }}</th>
                @endforeach
            </tr></thead>
            <tbody>
            @foreach ($rows as $r)
                @php($id = $r['e']->id)
                <tr>
                    <td class="nm">
                        <b>{{ $r['e']->name }}</b>
                        <small>{{ $r['sum']['kerja'] }} masuk · {{ $r['sum']['libur'] }} off{{ $r['sum']['lain'] ? ' · '.$r['sum']['lain'].' cuti/izin' : '' }}</small>
                        <select x-on:change="fill({{ $id }}, $event.target.value); $event.target.value = ''" aria-label="Isi semua tanggal {{ $r['e']->name }}">
                            <option value="">Isi semua…</option>
                            <option value="pola">Ikuti jadwal mingguan</option>
                            @foreach ($this->shiftOptions() as $v => $name)<option value="{{ $v }}">{{ $name }} sebulan</option>@endforeach
                            <option value="libur">Off sebulan</option>
                        </select>
                    </td>
                    @foreach ($dates as $d)
                        @php($k = $d->toDateString())
                        <td @class(['we' => $d->isWeekend()])>
                            <span class="sm-cell">
                                <select x-model="rows[{{ $id }}].cells['{{ $k }}']"
                                        x-bind:class="[cls(rows[{{ $id }}].cells['{{ $k }}']), rows[{{ $id }}].cells['{{ $k }}'] !== orig[{{ $id }}]['{{ $k }}'] ? 'chg' : '']"
                                        aria-label="{{ $r['e']->name }} {{ $d->translatedFormat('d M') }}">
                                    @foreach ($r['options'] as $v => $name)<option value="{{ $v }}">{{ $name }}</option>@endforeach
                                </select>
                                <i x-show="rows[{{ $id }}].cells['{{ $k }}'] !== rows[{{ $id }}].base['{{ $k }}']"></i>
                            </span>
                        </td>
                    @endforeach
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    <div class="sm-save">
        <button type="button" x-on:click="save()" x-bind:disabled="busy || changes().n === 0">
            <span x-show="!busy" style="all:unset">Simpan jadwal {{ $this->monthLabel() }}</span><span x-show="busy" style="all:unset">Menyimpan…</span>
        </button>
        <span x-show="changes().n > 0" x-text="changes().n + ' tanggal diubah, belum disimpan'"></span>
    </div>
</div>
<div class="km-card km-bar" style="justify-content:space-between">
    <span class="km-bar" style="font-size:.85rem"><b>Jam shift:</b>
        @foreach (\App\Services\Erp\Schedule::shifts() as $s)<span class="km-badge">{{ $s['name'] }} {{ $s['start'] }}–{{ $s['end'] }}</span>@endforeach
    </span>
    {{ $this->resetAction }}
</div>
@endif
</x-filament-panels::page>

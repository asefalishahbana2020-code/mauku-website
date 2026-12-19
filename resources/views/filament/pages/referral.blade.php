<x-filament-panels::page>
<style>
.rf-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:12px}
.rf-card{background:rgba(255,255,255,.92);border:1px solid var(--mk-line);border-radius:18px;box-shadow:var(--mk-shadow);padding:14px 16px}
.dark .rf-card{background:rgba(255,255,255,.04)}
.rf-k{font-size:.72rem;letter-spacing:.12em;text-transform:uppercase;font-weight:700;color:var(--mk-gold2)}
.rf-v{font-size:1.5rem;font-weight:900;margin-top:4px}
.rf-s{font-size:.78rem;opacity:.7}
.rf-flow{display:flex;flex-wrap:wrap;gap:8px;align-items:center;font-size:.85rem;font-weight:700}
.rf-flow span{border:1.5px solid var(--mk-gold2);border-radius:999px;padding:5px 12px}
.rf-flow b{color:var(--mk-gold2)}
.rf-off{border:1.5px solid #c0392b;background:#fdf0ee;border-radius:14px;padding:10px 14px;font-weight:700;color:#8f2b20}
.rf-t{width:100%;font-size:.85rem;border-collapse:collapse}
.rf-t th{text-align:left;font-size:.72rem;opacity:.7;padding:6px 8px;border-bottom:1px solid var(--mk-line)}
.rf-t td{padding:7px 8px;border-bottom:1px solid var(--mk-line)}
.rf-wrap{overflow-x:auto}
</style>
@php($rp = fn ($v) => 'Rp '.number_format((int) $v, 0, ',', '.'))
@php($short = fn ($n) => \App\Services\Erp\Referral::shortName($n))

@unless ($on)
    <div class="rf-off">Program Ajak Teman belum aktif. Nyalakan di tombol "Atur hadiah &amp; komisi".</div>
@endunless
@if ($camp = \App\Services\Erp\Referral::campaign())
    <div class="rf-card" style="border-color:var(--mk-gold2)"><b>🎉 {{ $camp['name'] }}</b> berjalan {{ \Illuminate\Support\Carbon::parse($camp['from'])->translatedFormat('j M') }} – {{ \Illuminate\Support\Carbon::parse($camp['to'])->translatedFormat('j M Y') }}: diskon teman {{ \App\Services\Erp\Referral::label('friend') }}, komisi pengajak {{ \App\Services\Erp\Referral::label('reward') }}.</div>
@endif

<div class="rf-card">
    <div class="rf-k">Cara kerja</div>
    <div class="rf-flow" style="margin-top:8px">
        <span>1. Pelanggan dapat kode di struk WA</span><b>→</b>
        <span>2. Teman baru sebut kode di kasir</span><b>→</b>
        <span>3. Teman diskon {{ $cfg('erp_ref_friend_type') === 'persen' ? $cfg('erp_ref_friend_value').'%' : $rp($cfg('erp_ref_friend_value')) }}</span><b>→</b>
        <span>4. Pengajak dapat saldo {{ $cfg('erp_ref_reward_type') === 'persen' ? $cfg('erp_ref_reward_value').'% nota teman' : $rp($cfg('erp_ref_reward_value')) }}</span>
    </div>
    <div class="rf-s" style="margin-top:8px">Minimal belanja teman {{ $rp($cfg('erp_ref_min_spend')) }} · maks. {{ (int) $cfg('erp_ref_month_max') ?: 'tanpa batas' }} teman berkomisi per pengajak per bulan · hanya pelanggan baru · saldo tidak bisa dicairkan jadi uang.</div>
</div>

<div class="rf-grid">
    <div class="rf-card"><div class="rf-k">Teman baru bulan ini</div><div class="rf-v">{{ $stats['teman_baru'] }}</div><div class="rf-s">total sejak awal {{ $all['teman_baru'] }}</div></div>
    <div class="rf-card"><div class="rf-k">Omzet dari teman</div><div class="rf-v">{{ $rp($stats['omzet_teman']) }}</div><div class="rf-s">kunjungan pertama</div></div>
    <div class="rf-card"><div class="rf-k">Saldo ke pengajak</div><div class="rf-v">{{ $rp($stats['saldo_pengajak']) }}</div><div class="rf-s">{{ $stats['pengajak_aktif'] }} pengajak aktif</div></div>
    <div class="rf-card"><div class="rf-k">Diskon ke teman</div><div class="rf-v">{{ $rp($stats['diskon_teman']) }}</div><div class="rf-s">biaya program = diskon + saldo</div></div>
</div>

<div class="rf-card">
    <div class="rf-k">Pengajak teratas bulan ini</div>
    @if ($top->isEmpty())
        <p class="rf-s" style="margin-top:6px">Belum ada teman yang datang lewat kode bulan ini.</p>
    @else
        <div class="rf-wrap"><table class="rf-t"><thead><tr><th>Pengajak</th><th>Teman</th><th>Omzet teman</th><th>Saldo didapat</th></tr></thead><tbody>
            @foreach ($top as $r)<tr><td>{{ $short($r['name']) }}</td><td>{{ $r['n'] }}</td><td>{{ $rp($r['omzet']) }}</td><td>{{ $rp($r['saldo']) }}</td></tr>@endforeach
        </tbody></table></div>
    @endif
</div>

<div class="rf-card">
    <div class="rf-k">Riwayat terbaru</div>
    @if ($recent->isEmpty())
        <p class="rf-s" style="margin-top:6px">Belum ada.</p>
    @else
        <div class="rf-wrap"><table class="rf-t"><thead><tr><th>Tanggal</th><th>Teman</th><th>Pengajak</th><th>Nota</th><th>Saldo</th><th>Status</th></tr></thead><tbody>
            @foreach ($recent as $t)
                <tr><td>{{ $t->trx_date?->translatedFormat('d M') }}</td><td>{{ $short($t->customer_name) }}</td><td>{{ $short($t->referrer?->name) }}</td><td>{{ $t->number }}</td>
                    <td>{{ $t->referral_reward ? $rp($t->referral_reward) : 'kuota habis' }}</td><td>{{ $t->status === 'batal' ? 'Batal (saldo ditarik)' : 'Lunas' }}</td></tr>
            @endforeach
        </tbody></table></div>
    @endif
</div>
</x-filament-panels::page>

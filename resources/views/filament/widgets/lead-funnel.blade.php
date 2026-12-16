<x-filament-widgets::widget>
<style>
.lf{background:rgba(255,255,255,.9);border-radius:20px;border:1px solid var(--mk-line);box-shadow:var(--mk-shadow);padding:20px}
.dark .lf{background:rgba(255,255,255,.04)}
.lf-eye{font-size:.68rem;letter-spacing:.16em;text-transform:uppercase;font-weight:700;color:var(--mk-gold2)}
.lf-h{font-family:var(--mk-serif);font-size:1.35rem;font-weight:600;margin:2px 0 14px}
.lf-steps{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:10px}
.lf-s{border-radius:14px;padding:12px 14px;border:1px solid var(--mk-line)}
.lf-s b{display:block;font-size:1.6rem;font-family:var(--mk-serif);line-height:1.1}
.lf-s span{font-size:.8rem;opacity:.75}
.lf-s em{display:block;font-style:normal;font-size:.75rem;margin-top:4px;color:var(--mk-olive);font-weight:600}
.lf-s:nth-child(1){background:rgba(127,127,127,.05)}.lf-s:nth-child(2){background:rgba(83,94,51,.07)}.lf-s:nth-child(3){background:rgba(59,130,246,.07)}.lf-s:nth-child(4){background:rgba(34,197,94,.09)}
.lf-t{width:100%;margin-top:14px;font-size:.85rem;border-collapse:collapse}
.lf-t th{text-align:left;font-weight:600;opacity:.6;font-size:.72rem;text-transform:uppercase;letter-spacing:.06em;padding:6px 4px}
.lf-t td{padding:7px 4px;border-top:1px solid var(--mk-line)}
.lf-t td.n,.lf-t th.n{text-align:right;white-space:nowrap}
.lf-note{font-size:.78rem;opacity:.65;margin-top:10px}
@media(max-width:640px){.lf-steps{grid-template-columns:repeat(2,minmax(0,1fr))}.lf-s b{font-size:1.25rem}.lf-s{padding:10px}.lf-t .hide{display:none}}
</style>
<div class="lf">
    <div class="lf-eye">30 hari terakhir</div>
    <div class="lf-h">Corong: Kunjungan → Klik WA → Qualified → Booking</div>
    <div class="lf-steps">
        <div class="lf-s"><span>Kunjungan</span><b>{{ $total['visits'] }}</b><em>buka halaman</em></div>
        <div class="lf-s"><span>Klik WA</span><b>{{ $total['chats'] }}</b><em>{{ $cPct }}% dari kunjungan</em></div>
        <div class="lf-s"><span>Qualified</span><b>{{ $total['qualified'] }}</b><em>{{ $qPct }}% dari chat</em></div>
        <div class="lf-s"><span>Booking</span><b>{{ $total['booked'] }}</b><em>{{ $bPct }}% dari Qualified</em></div>
    </div>
    @if (count($rows))
        <table class="lf-t">
            <thead><tr><th>Sumber</th><th class="n hide">Kunjungan</th><th class="n">Klik WA</th><th class="n">Qualified</th><th class="n">Booking</th><th class="n hide">Kunjungan → WA</th></tr></thead>
            <tbody>
            @foreach ($rows as $r)
                <tr><td>{{ $r['label'] }}</td><td class="n hide">{{ $r['visits'] }}</td><td class="n">{{ $r['chats'] }}</td><td class="n">{{ $r['qualified'] }}</td><td class="n">{{ $r['booked'] }}</td><td class="n hide">{{ $r['rate'] }}%</td></tr>
            @endforeach
            </tbody>
        </table>
    @endif
    <p class="lf-note">Qualified = chat sudah serius (lebih dari {{ \App\Support\ChatReader::rules()['min'] }} chat atau ada kata kunci, lihat Pengaturan iklan › Aturan chat WA). Booking otomatis dihitung Qualified juga. Kunjungan tidak termasuk bot.</p>
</div>
</x-filament-widgets::widget>

<x-filament-widgets::widget>
<style>
.to-hi{margin:0 0 12px}
.to-hi small{display:block;font-size:.82rem;color:var(--gray-500)}
.to-hi h2{margin:2px 0 2px;font-size:1.5rem;font-weight:700;line-height:1.2;color:var(--gray-950)}
.dark .to-hi h2{color:#fff}
.to-hi p{margin:0;font-size:.92rem;color:var(--gray-600)}
.dark .to-hi p{color:var(--gray-400)}
.to-grid{display:grid;gap:12px;grid-template-columns:repeat(4,minmax(0,1fr))}
.to-t{display:flex;flex-direction:column;gap:4px;padding:14px 16px;border-radius:var(--to-r,16px);background:var(--to-bg,#fff);border:1px solid var(--to-line,rgba(0,0,0,.07));color:var(--gray-950);text-decoration:none;min-height:96px;transition:transform .2s cubic-bezier(.34,1.56,.64,1),box-shadow .2s}
.dark .to-t{--to-bg:rgba(255,255,255,.05);--to-line:rgba(255,255,255,.1);color:#fff}
a.to-t:hover{transform:translateY(-2px);box-shadow:0 10px 24px -14px rgba(0,0,0,.35)}
.to-t span{font-size:.8rem;font-weight:600;color:var(--gray-600)}
.dark .to-t span{color:var(--gray-400)}
.to-t b{font-size:1.7rem;font-weight:700;line-height:1.1}
.to-t em{font-style:normal;font-size:.78rem;color:var(--gray-500)}
.to-big{grid-row:span 2;background:var(--primary-700);border-color:transparent;color:#fff}
.dark .to-big{background:var(--primary-800);color:#fff;border-color:rgba(255,255,255,.18)}
.to-big span,.to-big em,.dark .to-big span{color:rgba(255,255,255,.85)}
.to-big b{font-size:2.6rem}
.to-bars{display:flex;align-items:flex-end;gap:6px;height:64px;margin-top:auto}
.to-bars i{flex:1;border-radius:6px 6px 2px 2px;background:rgba(255,255,255,.3);min-height:4px;position:relative}
.to-bars i.on{background:#fff}
.to-days{display:flex;gap:6px;font-size:.68rem;color:rgba(255,255,255,.8)}
.to-days s{flex:1;text-align:center;text-decoration:none}
.to-warn b{color:var(--danger-600)}
.dark .to-warn b{color:var(--danger-400)}
.to-next{grid-column:2/-1;padding:14px 16px}
.to-next h3{margin:0 0 6px;font-size:.95rem;font-weight:700;display:flex;justify-content:space-between;align-items:baseline}
.to-next h3 a{font-size:.8rem;font-weight:600;color:var(--primary-700);text-decoration:underline}
.dark .to-next h3 a{color:var(--primary-300)}
.to-row{display:flex;gap:12px;align-items:center;padding:8px 0;border-top:1px solid var(--to-line,rgba(0,0,0,.07));color:inherit;text-decoration:none}
.to-row:first-of-type{border-top:0}
.to-time{font-weight:700;font-variant-numeric:tabular-nums;min-width:48px}
.to-who{flex:1;min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.to-loc{font-size:.72rem;font-weight:700;padding:2px 8px;border-radius:99px;background:var(--primary-50);color:var(--primary-800)}
.dark .to-loc{background:rgba(255,255,255,.1);color:var(--primary-200)}
.to-empty{color:var(--gray-500);font-size:.9rem;margin:4px 0}
@media (max-width:1023px){
 .to-grid{grid-template-columns:repeat(2,minmax(0,1fr))}
 .to-big{grid-column:1/-1;grid-row:auto}
 .to-next{grid-column:1/-1}
}
@media (prefers-reduced-motion:reduce){.to-t{transition:none}a.to-t:hover{transform:none}}
</style>
<div class="to-hi">
    <small>{{ $dateLabel }}</small>
    <h2>{{ $greet }}{{ $name ? ', '.$name : '' }}</h2>
    <p>{{ $count }} booking hari ini{{ $home ? ', '.$home.' home care' : '' }}.</p>
</div>
<div class="to-grid">
    <a class="to-t to-big" href="{{ $bookingUrl }}">
        <span>Booking hari ini</span>
        <b>{{ $count }}</b>
        <em>7 hari terakhir</em>
        <div class="to-bars" role="img" aria-label="Booking 7 hari terakhir: {{ $week->pluck('n')->implode(', ') }}">
            @foreach ($week as $d)<i class="{{ $d['today'] ? 'on' : '' }}" style="height:{{ max(6, round($d['n'] / $max * 100)) }}%"></i>@endforeach
        </div>
        <div class="to-days" aria-hidden="true">@foreach ($week as $d)<s>{{ $d['label'] }}</s>@endforeach</div>
    </a>
    @if (! is_null($omzet))
        <div class="to-t"><span>Omzet hari ini</span><b>Rp{{ number_format($omzet, 0, ',', '.') }}</b><em>nota lunas</em></div>
    @endif
    @if (! is_null($chat))
        <a class="to-t {{ $chat ? 'to-warn' : '' }}" href="{{ $inboxUrl }}"><span>Chat perlu CS</span><b>{{ $chat }}</b><em>{{ $chat ? 'buka Inbox' : 'semua terjawab' }}</em></a>
    @endif
    @if (! is_null($low))
        <a class="to-t {{ $low ? 'to-warn' : '' }}" href="{{ $lowUrl }}"><span>Bahan menipis</span><b>{{ $low }}</b><em>{{ $low ? 'perlu belanja' : 'stok aman' }}</em></a>
    @endif
    <div class="to-t to-next">
        <h3>Berikutnya <a href="{{ $bookingUrl }}">Lihat semua</a></h3>
        @forelse ($next as $b)
            <a class="to-row" href="{{ $bookingUrl }}">
                <span class="to-time">{{ $b->items->min('start_at')?->format('H:i') ?? '–' }}</span>
                <span class="to-who">{{ $b->customer_name }}</span>
                <span class="to-loc">{{ $b->location === 'home' ? 'Home care' : 'Di outlet' }}</span>
            </a>
        @empty
            <p class="to-empty">Belum ada booking lagi hari ini.</p>
        @endforelse
    </div>
</div>
</x-filament-widgets::widget>

<x-filament-panels::page>
<style>
.tu-tabs{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:6px}
.tu-tab{border:1.5px solid var(--mk-line);border-radius:999px;padding:6px 14px;font-size:.85rem;font-weight:700;background:rgba(255,255,255,.7)}
.dark .tu-tab{background:rgba(255,255,255,.04)}
.tu-tab.on{background:var(--mk-gold2);border-color:var(--mk-gold2);color:#fff}
.tu-tab small{font-weight:600;opacity:.75;margin-left:4px}
.tu-card{background:rgba(255,255,255,.92);border:1px solid var(--mk-line);border-radius:20px;box-shadow:var(--mk-shadow);padding:16px 18px}
.dark .tu-card{background:rgba(255,255,255,.04)}
.tu-intro{font-size:.95rem;line-height:1.5}
.tu-intro b{color:var(--mk-gold2)}
.tu-steps{display:grid;gap:14px;margin-top:14px}
.tu-step{display:grid;grid-template-columns:44px minmax(0,1fr);gap:12px}
.tu-num{width:40px;height:40px;border-radius:50%;background:var(--mk-gold2);color:#fff;font-weight:900;display:flex;align-items:center;justify-content:center;font-size:1rem}
.tu-step h3{font-weight:800;font-size:1rem;margin:2px 0 4px}
.tu-step p{font-size:.9rem;line-height:1.55;margin:0}
.tu-img{margin-top:10px;max-width:320px;max-height:460px;object-fit:cover;object-position:top;border-radius:14px;border:1px solid var(--mk-line);box-shadow:0 6px 18px rgba(0,0,0,.08);display:block}
.tu-btn{display:inline-flex;align-items:center;gap:6px;margin-top:8px;border-radius:999px;padding:6px 14px;font-size:.82rem;font-weight:800;border:1.5px solid var(--mk-gold2);color:var(--mk-gold2)}
.tu-btn:hover{background:var(--mk-gold2);color:#fff}
.tu-btn.solid{background:var(--mk-gold2);color:#fff}
.tu-bar{height:10px;border-radius:999px;background:rgba(0,0,0,.08);overflow:hidden;margin:8px 0 4px}
.tu-bar i{display:block;height:100%;background:linear-gradient(90deg,#3f7d4e,#79a85c)}
.tu-map{display:grid;grid-template-columns:repeat(auto-fill,minmax(150px,1fr));gap:8px;margin-top:12px}
.tu-tile{display:flex;gap:8px;align-items:center;border:1px solid var(--mk-line);border-radius:12px;padding:8px 10px;font-size:.8rem;font-weight:700;line-height:1.25}
.tu-tile .st{flex:none;width:22px;height:22px;border-radius:50%;display:flex;align-items:center;justify-content:center;color:#fff;font-size:.75rem;font-weight:900}
.st.ok{background:#3f7d4e}.st.no{background:#b8432f}.st.opt{background:#9a8a6a}
.tu-setup{margin-top:14px}
.tu-head{display:flex;flex-wrap:wrap;gap:8px;align-items:center}
.tu-head h3{font-weight:900;font-size:1.05rem;margin:0;flex:1;min-width:200px}
.tu-pill{border-radius:999px;padding:2px 10px;font-size:.72rem;font-weight:800}
.tu-pill.ok{background:#e4f1e6;color:#2f6a3c}.tu-pill.no{background:#fbe7e3;color:#a1382a}
.tu-pill.wajib{background:#2f2a22;color:#fff}.tu-pill.sebaiknya{background:#f3e7cc;color:#7a5a17}.tu-pill.opsional{background:rgba(0,0,0,.06)}
.tu-meta{font-size:.78rem;opacity:.75;margin-top:4px}
.tu-why{font-size:.9rem;margin-top:6px}
.tu-flow{display:flex;flex-wrap:wrap;align-items:stretch;gap:0;margin-top:12px}
.tu-node{display:flex;flex-direction:column;align-items:center;text-align:center;width:120px;padding:0 4px}
.tu-node .c{width:38px;height:38px;border-radius:50%;background:#fff;border:2.5px solid var(--mk-gold2);color:var(--mk-gold2);font-weight:900;display:flex;align-items:center;justify-content:center}
.dark .tu-node .c{background:transparent}
.tu-node.first .c{background:var(--mk-gold2);color:#fff}
.tu-node.last .c{background:#3f7d4e;border-color:#3f7d4e;color:#fff}
.tu-node span{font-size:.76rem;line-height:1.3;margin-top:6px;font-weight:600}
.tu-arrow{align-self:flex-start;margin-top:11px;color:var(--mk-gold2);font-weight:900;font-size:1.1rem}
.tu-noteline{font-size:.78rem;margin-top:8px;opacity:.8}
@media (max-width:640px){
  .tu-flow{flex-direction:column}
  .tu-node{flex-direction:row;width:auto;text-align:left;gap:10px}
  .tu-node span{margin-top:0}
  .tu-arrow{margin:0 0 0 12px;transform:rotate(90deg);line-height:1}
  .tu-img{max-width:100%}
}
</style>

<div class="tu-tabs">
    @foreach ($pages as $k => $p)
        <button type="button" wire:click="$set('page','{{ $k }}')" class="tu-tab {{ $page === $k ? 'on' : '' }}">{{ $p['title'] }}<small>{{ $p['for'] }}</small></button>
    @endforeach
</div>

@if ($current)
<div class="tu-card">
    <div class="tu-intro"><b>{{ $current['title'] }}</b> · {{ $current['intro'] }}</div>

    @if ($page === 'setup')
        @php($total = count(\App\Support\Tutorial::SETUPS))
        <div class="tu-bar"><i style="width:{{ round($setupDone / max($total, 1) * 100) }}%"></i></div>
        <div class="tu-meta">{{ $setupDone }} dari {{ $total }} setup tersambung · {{ $setupMust ? $setupMust.' setup wajib belum selesai' : 'semua setup wajib selesai' }}</div>
        <div class="tu-map">
            @foreach ($setups as $k => $s)
                <a href="#setup-{{ $k }}" class="tu-tile"><span class="st {{ $s['done'] ? 'ok' : ($s['need'] === 'opsional' ? 'opt' : 'no') }}">{{ $s['done'] ? '✓' : '✗' }}</span>{{ $s['title'] }}</a>
            @endforeach
        </div>
    @else
        <div class="tu-steps">
            @foreach ($current['steps'] as $i => [$t, $text, $path, $img])
                <div class="tu-step">
                    <div class="tu-num">{{ $i + 1 }}</div>
                    <div>
                        <h3>{{ $t }}</h3>
                        <p>{{ $text }}</p>
                        @if ($img && file_exists(public_path('img/tutorial/'.$img.'.jpg')))
                            <img class="tu-img" src="{{ asset('img/tutorial/'.$img.'.jpg') }}" alt="Contoh layar: {{ $t }}" loading="lazy">
                        @endif
                        @if ($path)<a class="tu-btn" href="{{ url($path) }}">Buka menu →</a>@endif
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>

@if ($page === 'setup')
    @foreach ($setups as $k => $s)
        <div class="tu-card tu-setup" id="setup-{{ $k }}">
            <div class="tu-head">
                <h3>{{ $s['title'] }}</h3>
                <span class="tu-pill {{ $s['need'] }}">{{ ucfirst($s['need']) }}</span>
                <span class="tu-pill {{ $s['done'] ? 'ok' : 'no' }}">{{ $s['done'] ? '✓ Tersambung' : '✗ Belum' }}</span>
            </div>
            <div class="tu-meta">⏱ {{ $s['time'] }} · 💰 {{ $s['cost'] }}</div>
            <div class="tu-why">{{ $s['why'] }}</div>
            <div class="tu-flow">
                @foreach ($s['flow'] as $i => $f)
                    @if ($i)<div class="tu-arrow">→</div>@endif
                    <div class="tu-node {{ $i === 0 ? 'first' : '' }} {{ $i === count($s['flow']) - 1 ? 'last' : '' }}">
                        <div class="c">{{ $i === count($s['flow']) - 1 ? '✓' : $i + 1 }}</div>
                        <span>{{ $f }}</span>
                    </div>
                @endforeach
            </div>
            <div>
                @if ($s['start'])<a class="tu-btn solid" href="{{ $s['start'][1] }}" target="_blank" rel="noopener">Mulai: {{ $s['start'][0] }} ↗</a>@endif
                <a class="tu-btn" href="{{ url($s['menu'][1]) }}">Tempel di menu {{ $s['menu'][0] }} →</a>
            </div>
            @if ($s['note'])<div class="tu-noteline">ⓘ {{ $s['note'] }}</div>@endif
        </div>
    @endforeach
@endif
@endif
</x-filament-panels::page>

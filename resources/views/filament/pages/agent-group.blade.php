<x-filament-panels::page>
<style>
.ag{display:grid;grid-template-columns:250px minmax(0,1fr);gap:18px;align-items:start}
.ag-card{background:rgba(255,255,255,.9);border-radius:20px;box-shadow:var(--mk-shadow);border:1px solid var(--mk-line);padding:16px}
.dark .ag-card{background:rgba(255,255,255,.04)}
.ag-eye{font-size:.68rem;letter-spacing:.16em;text-transform:uppercase;font-weight:700;color:var(--mk-gold2);margin-bottom:8px}
.ag-av{width:34px;height:34px;border-radius:50%;background:var(--c);color:#fff;display:flex;align-items:center;justify-content:center;font-size:.72rem;font-weight:800;flex:none}
.ag-mem{display:flex;gap:10px;align-items:center;padding:7px 8px;border-radius:12px;cursor:pointer;width:100%;text-align:left}
.ag-mem:hover,.ag-mem.on{background:rgba(0,0,0,.05)}
.dark .ag-mem:hover,.dark .ag-mem.on{background:rgba(255,255,255,.07)}
.ag-mem b{display:block;font-size:.85rem;line-height:1.2}
.ag-mem small{display:block;font-size:.72rem;opacity:.7}
.ag-feed{display:flex;flex-direction:column;gap:12px;max-height:62vh;overflow-y:auto;padding:4px 4px 8px}
.ag-msg{display:flex;gap:10px;align-items:flex-start;max-width:860px}
.ag-msg.me{flex-direction:row-reverse;margin-left:auto}
.ag-bub{border:1px solid var(--mk-line);border-radius:16px;padding:10px 13px;background:#fff;min-width:0}
.dark .ag-bub{background:rgba(255,255,255,.05)}
.ag-msg.me .ag-bub{background:#f6efe2}
.dark .ag-msg.me .ag-bub{background:rgba(201,169,110,.15)}
.ag-bub.alert{border-left:4px solid #c27a10}
.ag-bub.report{border-left:4px solid var(--c)}
.ag-head{display:flex;gap:8px;align-items:baseline;flex-wrap:wrap;font-size:.75rem;margin-bottom:3px}
.ag-head b{font-size:.84rem;color:var(--c)}
.ag-kind{border-radius:999px;padding:1px 8px;font-weight:800;font-size:.68rem;background:rgba(0,0,0,.06)}
.ag-body{font-size:.88rem;line-height:1.5;overflow-wrap:anywhere}
.ag-body h2{font-weight:800;font-size:.9rem;margin:8px 0 2px}
.ag-body ul{list-style:disc;padding-left:18px}.ag-body ol{list-style:decimal;padding-left:18px}
.ag-body p{margin:3px 0}.ag-body a{text-decoration:underline}
.ag-go{display:inline-block;margin-top:6px;font-size:.78rem;font-weight:800;color:var(--mk-gold2)}
.ag-comp{display:flex;gap:8px;margin-top:10px}
.ag-comp textarea{flex:1;border:1px solid var(--mk-line);border-radius:14px;padding:9px 12px;font-size:.9rem;min-height:46px;background:transparent}
.ag-chips{display:flex;gap:6px;flex-wrap:wrap;margin-top:8px}
.ag-chip{border:1.5px solid var(--c);color:var(--c);border-radius:999px;padding:2px 10px;font-size:.76rem;font-weight:800}
.ag-chip:hover{background:var(--c);color:#fff}
.ag-note{font-size:.78rem;opacity:.75;margin-top:8px}
@media (max-width:900px){.ag{grid-template-columns:1fr}.ag-side{order:2}.ag-feed{max-height:70vh}}
</style>

<div class="ag">
    <div class="ag-card ag-side">
        <div class="ag-eye">Anggota grup</div>
        <button type="button" wire:click="$set('filter','all')" class="ag-mem {{ $filter === 'all' ? 'on' : '' }}">
            <span class="ag-av" style="--c:#555">ALL</span><span><b>Semua pesan</b><small>Agen & tim</small></span>
        </button>
        @foreach($agents as $k => $a)
            <button type="button" wire:click="$set('filter','{{ $k }}')" class="ag-mem {{ $filter === $k ? 'on' : '' }}">
                <span class="ag-av" style="--c:{{ $a['color'] }}">{{ $a['initial'] }}</span>
                <span><b>{{ $a['name'] }}</b><small>{{ $a['desc'] }} · {{ '@'.$k }}</small></span>
            </button>
        @endforeach
        <button type="button" wire:click="$set('filter','team')" class="ag-mem {{ $filter === 'team' ? 'on' : '' }}">
            <span class="ag-av" style="--c:#9a8a6a">TIM</span><span><b>Pesan tim</b><small>Owner, admin</small></span>
        </button>
        <div class="ag-note">
            Notifikasi baru: tiap hari mulai 08.00.<br>Laporan mingguan: tiap Senin mulai 08.00, satu per satu; Manajer Marketing merangkum paling akhir.
            @if($lastReport)<br>Laporan terakhir: {{ $lastReport->timezone('Asia/Jakarta')->translatedFormat('d M H.i') }}.@endif
            @unless($aiOn)<br><b>AI belum aktif:</b> laporan hanya berisi angka. Aktifkan di Pengaturan › AI.@endunless
        </div>
    </div>

    <div class="ag-card">
        <div class="ag-feed" wire:poll.20s id="ag-feed" x-data x-init="$el.scrollTop=$el.scrollHeight">
            @if($hasMore)
                <button type="button" wire:click="more" class="ag-note" style="align-self:center;text-decoration:underline">Tampilkan pesan lebih lama</button>
            @endif
            @forelse($messages as $m)
                @php($c = $m['cfg']['color'] ?? '#9a8a6a')
                <div class="ag-msg {{ $m['mine'] ? 'me' : '' }}" wire:key="m{{ $m['id'] }}" style="--c:{{ $c }}">
                    <span class="ag-av">{{ $m['cfg']['initial'] ?? Str::upper(Str::substr($m['author'], 0, 2)) }}</span>
                    <div class="ag-bub {{ $m['kind'] }}">
                        <div class="ag-head">
                            <b>{{ $m['author'] }}</b>
                            @if($m['kind'] !== 'chat')<span class="ag-kind">{{ $m['kindLabel'] }}</span>@endif
                            <span style="opacity:.6">{{ $m['at']?->translatedFormat('d M H.i') }}</span>
                        </div>
                        <div class="ag-body">{!! $m['html'] !!}</div>
                        @if($m['url'])<a class="ag-go" href="{{ $m['url'] }}">Buka →</a>@endif
                    </div>
                </div>
            @empty
                <div class="ag-note" style="text-align:center;padding:30px 0">
                    Belum ada pesan. Agen mulai melapor otomatis besok pagi.<br>Atau klik <b>Minta laporan sekarang</b>, atau sapa agen di bawah.
                </div>
            @endforelse
        </div>

        <form wire:submit="send">
            <div class="ag-comp">
                <textarea wire:model="body" rows="2" placeholder="Tulis pesan… sapa agen dengan @iklan, @keuangan, dll."
                    x-on:keydown.enter="if(!$event.shiftKey){$event.preventDefault();$wire.send()}"></textarea>
                <x-filament::button type="submit" wire:loading.attr="disabled" wire:target="send">
                    <span wire:loading.remove wire:target="send">Kirim</span>
                    <span wire:loading wire:target="send">Agen mengetik…</span>
                </x-filament::button>
            </div>
            <div class="ag-chips">
                @foreach($agents as $k => $a)
                    <button type="button" class="ag-chip" style="--c:{{ $a['color'] }}" wire:click="mention('{{ $k }}')">{{ '@'.$k }}</button>
                @endforeach
            </div>
        </form>
    </div>
</div>
</x-filament-panels::page>

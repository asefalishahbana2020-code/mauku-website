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
.ag-av svg{width:19px;height:19px}
.ag-av img{width:100%;height:100%;border-radius:50%;display:block}
.ag-msg .ag-av,.ag-mem .ag-av{width:38px;height:38px}
.ag-ai{font-size:.6rem;font-weight:900;letter-spacing:.06em;border-radius:5px;padding:0 4px;background:var(--c);color:#fff;margin-left:4px;vertical-align:1px}
.ag-wait{border:1.5px solid #c0392b;background:#fdf0ee;border-radius:16px;padding:12px 14px;margin-bottom:12px}
.dark .ag-wait{background:rgba(192,57,43,.12)}
.ag-wait h3{font-weight:800;color:#a93226;font-size:.9rem;margin-bottom:6px}
.ag-wrow{display:flex;gap:10px;align-items:flex-start;padding:6px 0;border-top:1px dashed rgba(192,57,43,.25);font-size:.84rem}
.ag-wrow:first-of-type{border-top:0}
.ag-done{margin-left:auto;flex:none;border:1.5px solid #2f8f5b;color:#2f8f5b;border-radius:999px;padding:2px 10px;font-size:.74rem;font-weight:800}
.ag-done:hover{background:#2f8f5b;color:#fff}
.ag-bub.owner{border:1.5px solid #c0392b}
.ag-own{border-radius:999px;padding:1px 8px;font-weight:800;font-size:.68rem;background:#c0392b;color:#fff}
.ag-own.ok{background:#dcf1e4;color:#1d6b41}
.ag-jd{border:1px solid var(--mk-line);border-left:4px solid var(--c);border-radius:16px;padding:12px 14px;margin-bottom:12px;display:flex;gap:12px}
.ag-jd .ag-av{width:48px;height:48px}
.ag-jd .ag-body ul{margin-bottom:4px}
@media (max-width:900px){.ag{grid-template-columns:1fr}.ag-side{order:2}.ag-feed{max-height:70vh}}
</style>

<div class="ag">
    <div class="ag-card ag-side">
        <div class="ag-eye">Anggota grup</div>
        <button type="button" wire:click="$set('filter','all')" class="ag-mem {{ $filter === 'all' ? 'on' : '' }}">
            <span class="ag-av" style="--c:#555"><x-filament::icon icon="heroicon-o-chat-bubble-left-right" /></span><span><b>Semua pesan</b><small>Agen & tim</small></span>
        </button>
        @foreach($agents as $k => $a)
            <button type="button" wire:click="$set('filter','{{ $k }}')" class="ag-mem {{ $filter === $k ? 'on' : '' }}">
                <span class="ag-av" style="--c:{{ $a['color'] }}"><img src="{{ asset('img/agents/'.Str::lower($a['person']).'.svg') }}" alt="{{ $a['person'] }}"></span>
                <span><b>{{ $a['person'] }} <span class="ag-ai" style="--c:{{ $a['color'] }}">AI</span></b><small>{{ $a['name'] }} · {{ '@'.Str::lower($a['person']) }}</small></span>
            </button>
        @endforeach
        <button type="button" wire:click="$set('filter','owner')" class="ag-mem {{ $filter === 'owner' ? 'on' : '' }}">
            <span class="ag-av" style="--c:#c0392b"><x-filament::icon icon="heroicon-o-bell-alert" /></span><span><b>Butuh Bapak</b><small>Semua panggilan @owner</small></span>
        </button>
        <button type="button" wire:click="$set('filter','team')" class="ag-mem {{ $filter === 'team' ? 'on' : '' }}">
            <span class="ag-av" style="--c:#9a8a6a"><x-filament::icon icon="heroicon-o-user-group" /></span><span><b>Pesan tim</b><small>Owner, admin</small></span>
        </button>
        <div class="ag-note">
            Laporan kerja: seminggu sekali (Senin mulai 08.00); Dimas menyertakan prioritas marketing.<br><b>Dikerjakan</b> = tim manusia (kasir, terapis, CS, admin, Bapak). <b>Dipantau</b> = agen AI: memantau, mengingatkan & melapor. Insiden penting (fraud, keluhan, backup) langsung masuk. Agen boleh saling minta bantuan dan memanggil Bapak dengan @owner.
            @if($lastReport)<br>Laporan terakhir: {{ $lastReport->timezone('Asia/Jakarta')->translatedFormat('d M H.i') }}.@endif
            @unless($aiOn)<br><b>AI belum aktif:</b> laporan hanya berisi angka. Aktifkan di Pengaturan › AI.@endunless
        </div>
    </div>

    <div class="ag-card">
        @if($waitingN)
            <div class="ag-wait">
                <h3>Menunggu Bapak ({{ $waitingN }})</h3>
                @foreach($waiting as $w)
                    <div class="ag-wrow" wire:key="w{{ $w['id'] }}" style="--c:{{ $w['cfg']['color'] ?? '#555' }}">
                        <span class="ag-av" style="width:28px;height:28px">@if($w['cfg'])<img src="{{ asset('img/agents/'.Str::lower($w['cfg']['person']).'.svg') }}" alt="{{ $w['cfg']['person'] }}">@endif</span>
                        <div><b>{{ $w['cfg']['person'] ?? '' }}</b> · <span style="opacity:.6">{{ $w['at']?->translatedFormat('d M H.i') }}</span><br>{{ $w['text'] }}</div>
                        <button type="button" class="ag-done" wire:click="resolve({{ $w['id'] }})">Selesai</button>
                    </div>
                @endforeach
            </div>
        @endif
        @if($jobdesk)
            @php($ja = $agents[$filter])
            <div class="ag-jd" style="--c:{{ $ja['color'] }}">
                <span class="ag-av"><img src="{{ asset('img/agents/'.Str::lower($ja['person']).'.svg') }}" alt="{{ $ja['person'] }}"></span>
                <div class="ag-body"><b style="color:var(--c)">Job desk {{ $ja['person'] }} · {{ $ja['name'] }}</b>{!! $jobdesk !!}</div>
            </div>
        @endif
        <div class="ag-feed" wire:poll.20s id="ag-feed" x-data x-init="$el.scrollTop=$el.scrollHeight">
            @if($hasMore)
                <button type="button" wire:click="more" class="ag-note" style="align-self:center;text-decoration:underline">Tampilkan pesan lebih lama</button>
            @endif
            @forelse($messages as $m)
                @php($c = $m['cfg']['color'] ?? '#9a8a6a')
                <div class="ag-msg {{ $m['mine'] ? 'me' : '' }}" wire:key="m{{ $m['id'] }}" style="--c:{{ $c }}">
                    <span class="ag-av">@if($m['cfg'])<img src="{{ asset('img/agents/'.Str::lower($m['cfg']['person']).'.svg') }}" alt="{{ $m['cfg']['person'] }}">@else{{ Str::upper(Str::substr($m['author'], 0, 2)) }}@endif</span>
                    <div class="ag-bub {{ $m['kind'] }} {{ $m['owner'] && ! $m['resolved'] ? 'owner' : '' }}">
                        <div class="ag-head">
                            <b>{{ $m['cfg']['person'] ?? $m['author'] }}</b>@if($m['cfg'])<span class="ag-ai">AI</span><span style="opacity:.7">{{ $m['cfg']['name'] }}</span>@endif
                            @if($m['owner'])<span class="ag-own {{ $m['resolved'] ? 'ok' : '' }}">{{ $m['resolved'] ? 'Sudah ditangani' : 'Butuh Bapak' }}</span>@endif
                            @if($m['kind'] !== 'chat')<span class="ag-kind">{{ $m['kindLabel'] }}</span>@endif
                            <span style="opacity:.6">{{ $m['at']?->translatedFormat('d M H.i') }}</span>
                        </div>
                        <div class="ag-body">{!! $m['html'] !!}</div>
                        @if($m['url'])<a class="ag-go" href="{{ $m['url'] }}">Buka →</a>@endif
                        @if($m['owner'] && ! $m['resolved'])<button type="button" class="ag-done" style="margin-top:6px;margin-left:8px" wire:click="resolve({{ $m['id'] }})">Tandai selesai</button>@endif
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
                <textarea wire:model="body" rows="2" placeholder="Tulis pesan… agen yang sesuai job desk otomatis menjawab (boleh juga @budi, @sinta)"
                    x-on:keydown.enter="if(!$event.shiftKey){$event.preventDefault();$wire.send()}"></textarea>
                <x-filament::button type="submit" wire:loading.attr="disabled" wire:target="send">
                    <span wire:loading.remove wire:target="send">Kirim</span>
                    <span wire:loading wire:target="send">Agen mengetik…</span>
                </x-filament::button>
            </div>
            <div class="ag-chips">
                @foreach($agents as $k => $a)
                    <button type="button" class="ag-chip" style="--c:{{ $a['color'] }}" wire:click="mention('{{ $k }}')">{{ '@'.Str::lower($a['person']) }}</button>
                @endforeach
            </div>
        </form>
    </div>
</div>
</x-filament-panels::page>

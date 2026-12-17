<x-filament-panels::page>
@include('filament.pages.partials.erp-style')
<style>
.wi{display:grid;grid-template-columns:300px 1fr;gap:14px}
@media (max-width:900px){.wi{grid-template-columns:1fr}.wi.has-c .wi-list{display:none}}
.wi-list{padding:8px;max-height:72vh;overflow-y:auto}
.wi-item{display:block;width:100%;text-align:left;padding:10px 12px;border-radius:12px;border:0;background:transparent;cursor:pointer}
.wi-item:hover{background:rgba(127,127,127,.08)}.wi-item.on{background:rgba(95,111,58,.14)}
.wi-msgs{max-height:58vh;overflow-y:auto;display:flex;flex-direction:column;gap:6px;padding:4px}
.wi-b{max-width:78%;padding:8px 12px;border-radius:14px;font-size:.92rem;line-height:1.5;word-break:break-word}
.wi-t{white-space:pre-wrap}
.wi-b.in{background:rgba(127,127,127,.1);align-self:flex-start}
.wi-b.out{background:rgba(95,111,58,.15);align-self:flex-end}
.wi-b.ai{background:rgba(59,130,246,.1)}
.wi-meta{font-size:.7rem;opacity:.6;margin-top:3px}
</style>
@php($list = $this->conversations())
@php($cur = $this->current())
@if (! $this->aiGlobal())
    <div class="km-card" style="padding:10px 16px"><span class="km-badge warn">CS AI mati</span> <span class="km-muted">Semua chat masuk ke sini. Nyalakan di <a href="{{ \App\Filament\Pages\CsSettings::getUrl() }}" style="text-decoration:underline">Pengaturan › WhatsApp otomatis</a>.</span></div>
@endif
<div class="wi {{ $cur ? 'has-c' : '' }}" wire:poll.10s>
    <div class="km-card wi-list">
        <div style="display:flex;gap:6px;margin-bottom:8px">
            <x-filament::button size="xs" :color="$tab === 'perlu' ? 'primary' : 'gray'" wire:click="$set('tab','perlu')">Perlu CS</x-filament::button>
            <x-filament::button size="xs" :color="$tab === 'semua' ? 'primary' : 'gray'" wire:click="$set('tab','semua')">Semua chat</x-filament::button>
        </div>
        @forelse ($list as $x)
            <button type="button" class="wi-item {{ $cur?->id === $x->id ? 'on' : '' }}" wire:click="open({{ $x->id }})">
                <div style="display:flex;justify-content:space-between;gap:6px">
                    <b style="font-size:.9rem">{{ $x->label() }}</b>
                    <span class="km-muted" style="font-size:.72rem">{{ $x->last_msg_at?->timezone('Asia/Jakarta')->translatedFormat('d M H:i') }}</span>
                </div>
                <div style="margin-top:3px">
                    @if ($x->needs_human)<span class="km-badge bad">Perlu CS · {{ $x->human_reason }}</span>
                    @elseif ($x->ai_paused)<span class="km-badge warn">Dipegang CS</span>
                    @else<span class="km-badge ok">CS AI</span>@endif
                </div>
            </button>
        @empty
            <p class="km-muted" style="padding:10px">{{ $tab === 'perlu' ? 'Tidak ada chat yang menunggu CS 🎉' : 'Belum ada chat.' }}</p>
        @endforelse
    </div>
    <div class="km-card">
        @if (! $cur)
            <p class="km-muted">Pilih chat di kiri.</p>
        @else
            <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap;margin-bottom:10px">
                <div>
                    <button type="button" class="km-muted" wire:click="$set('c', null)" style="margin-right:6px">←</button>
                    <b>{{ $cur->label() }}</b> <span class="km-muted">+{{ $cur->phone }}</span>
                    <a href="https://wa.me/{{ $cur->phone }}" target="_blank" rel="noopener" class="km-muted" style="text-decoration:underline;margin-left:6px">buka di HP</a>
                </div>
                <div style="display:flex;gap:6px">
                    @if ($cur->needs_human)<x-filament::button size="xs" color="success" wire:click="done">Selesai ditangani</x-filament::button>@endif
                    <x-filament::button size="xs" color="gray" wire:click="toggleAi">{{ $cur->ai_paused ? 'Kembalikan ke CS AI' : 'Ambil alih (AI berhenti)' }}</x-filament::button>
                </div>
            </div>
            <div class="wi-msgs" x-data x-init="$el.scrollTop = $el.scrollHeight">
                @foreach ($this->messages() as $m)
                    <div class="wi-b {{ $m->direction }} {{ $m->sender === 'ai' ? 'ai' : '' }}">
                        <div class="wi-t">{{ $m->text }}</div>
                        <div class="wi-meta">{{ \App\Models\WaMessage::SENDERS[$m->sender] ?? $m->sender }}{{ $m->user ? ' ('.$m->user->name.')' : '' }} · {{ $m->created_at?->timezone('Asia/Jakarta')->format('d/m H:i') }}{{ $m->status === 'gagal' ? ' · ❌ gagal: '.$m->error : ($m->status && $m->direction === 'out' ? ' · '.$m->status : '') }}</div>
                    </div>
                @endforeach
            </div>
            <form wire:submit="send" style="display:flex;gap:8px;align-items:flex-end;margin-top:10px">
                <textarea wire:model="reply" rows="2" maxlength="4000" placeholder="Tulis balasan… (Enter kirim, Shift+Enter baris baru)" style="flex:1;border-radius:14px;border:1px solid rgba(0,0,0,.15);padding:10px 14px;background:transparent"
                    x-on:keydown.enter="if (! $event.shiftKey) { $event.preventDefault(); $wire.send() }"></textarea>
                <x-filament::button type="submit" wire:loading.attr="disabled" wire:target="send">Kirim</x-filament::button>
            </form>
            <p class="km-muted" style="font-size:12px;margin-top:4px">Membalas dari sini = CS AI berhenti di chat ini. Klik "Kembalikan ke CS AI" bila urusan booking sudah selesai.</p>
        @endif
    </div>
</div>
</x-filament-panels::page>

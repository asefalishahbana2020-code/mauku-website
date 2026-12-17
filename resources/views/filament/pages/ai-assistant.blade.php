<x-filament-panels::page>
@include('filament.pages.partials.erp-style')
<style>
.ai-msg{border-radius:16px;padding:12px 16px;margin:8px 0;max-width:820px;line-height:1.6;font-size:.95rem}
.ai-msg.user{background:rgba(95,111,58,.12);margin-left:auto;max-width:620px}
.ai-msg.ai{background:rgba(255,255,255,.9);border:1px solid rgba(0,0,0,.08)}
.dark .ai-msg.ai{background:rgba(255,255,255,.04)}
.ai-msg.error{background:rgba(220,38,38,.08);color:#991b1b}
.ai-msg ul,.ai-msg ol{padding-left:1.2rem;margin:.3rem 0}.ai-msg ul{list-style:disc}.ai-msg ol{list-style:decimal}
.ai-msg p{margin:.35rem 0}.ai-msg h1,.ai-msg h2,.ai-msg h3{font-weight:700;margin:.5rem 0 .2rem}
.ai-chip{border:1px solid rgba(95,111,58,.35);border-radius:999px;padding:6px 12px;font-size:.85rem;background:transparent;cursor:pointer;text-align:left}
.ai-chip:hover{background:rgba(95,111,58,.1)}
</style>
@if (! $this->enabled())
    <div class="km-card">
        <p>Asisten AI butuh kunci AI (DeepSeek atau Gemini). Isi di menu <a href="{{ \App\Filament\Pages\TechSettings::getUrl() }}" style="text-decoration:underline;font-weight:600">Pengaturan › WhatsApp & AI › Token AI</a>, lalu kembali ke sini.</p>
    </div>
@else
    <div class="km-card" style="min-height:240px">
        @if (! $messages)
            <p class="km-muted" style="margin-bottom:10px">Contoh pertanyaan — klik untuk bertanya:</p>
            <div style="display:flex;flex-wrap:wrap;gap:8px">
                @foreach (\App\Services\Erp\ManagerAssistant::SUGGESTIONS as $s)
                    <button type="button" class="ai-chip" wire:click="send(@js($s))" wire:loading.attr="disabled">{{ $s }}</button>
                @endforeach
            </div>
        @endif
        @foreach ($messages as $m)
            <div class="ai-msg {{ $m['role'] }}">{!! $m['role'] === 'ai' ? $this->html($m['text']) : nl2br(e($m['text'])) !!}</div>
        @endforeach
        <div wire:loading wire:target="send" class="ai-msg ai km-muted">Asisten sedang membaca angka bisnis & menyusun jawaban… (± 10–30 detik)</div>
    </div>
    <form wire:submit="send" style="display:flex;gap:8px;align-items:flex-end">
        <textarea wire:model="q" rows="2" maxlength="1000" placeholder="Tulis pertanyaan, mis. kenapa omzet minggu ini turun?" style="flex:1;border-radius:14px;border:1px solid rgba(0,0,0,.15);padding:10px 14px;background:transparent"
            x-on:keydown.enter="if (! $event.shiftKey) { $event.preventDefault(); $wire.send() }"></textarea>
        <x-filament::button type="submit" wire:loading.attr="disabled" wire:target="send">Tanya</x-filament::button>
        @if ($messages)
            <x-filament::button color="gray" wire:click="clear" type="button">Mulai baru</x-filament::button>
        @endif
    </form>
    <p class="km-muted" style="font-size:12px">Jawaban AI bisa keliru — cek angka penting di menu Keuangan / Laporan harian sebelum mengambil keputusan. Percakapan tidak disimpan.</p>
@endif
</x-filament-panels::page>

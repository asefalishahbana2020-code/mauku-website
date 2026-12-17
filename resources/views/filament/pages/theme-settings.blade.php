<x-filament-panels::page>
@php($mine = $this->mine())
@php($chosen = $this->chosen())
@php($def = $this->defaultTheme())
<style>
.th-grid{display:grid;gap:16px;grid-template-columns:repeat(auto-fill,minmax(260px,1fr))}
.th-card{border:1px solid var(--mk-line,rgba(0,0,0,.12));border-radius:18px;padding:14px;display:flex;flex-direction:column;gap:10px;background:rgba(255,255,255,.75)}
.dark .th-card{background:rgba(255,255,255,.04)}
.th-card.on{outline:3px solid var(--primary-600);outline-offset:2px}
.th-prev{height:96px;border-radius:12px;display:grid;grid-template-columns:30% 1fr;overflow:hidden;border:1px solid rgba(0,0,0,.08)}
.th-prev i{display:block;border-radius:6px}
.th-name{font-weight:700;font-size:1.05rem;display:flex;gap:8px;align-items:center;flex-wrap:wrap}
.th-desc{font-size:.9rem;opacity:.8;margin:0;line-height:1.5}
.th-tag{font-size:.72rem;font-weight:700;padding:2px 8px;border-radius:99px;background:rgba(127,127,127,.14)}
.th-acts{display:flex;gap:8px;flex-wrap:wrap;margin-top:auto}
</style>
<div class="th-grid">
@foreach (\App\Support\AdminTheme::THEMES as $key => [$name, $desc, $font, $c])
    <div class="th-card {{ $mine === $key ? 'on' : '' }}">
        <div class="th-prev" aria-hidden="true" style="background:{{ $c[0] }}">
            <div style="background:{{ $key === 'mauku' || $key === 'swiss' ? $c[1] : '#ffffff' }};padding:10px 8px;display:flex;flex-direction:column;gap:6px">
                <i style="height:6px;width:70%;background:{{ $key === 'mauku' || $key === 'swiss' ? '#ffffff' : $c[3] }};opacity:.8"></i>
                <i style="height:6px;width:55%;background:{{ $c[2] }}"></i>
                <i style="height:6px;width:60%;background:{{ $key === 'mauku' || $key === 'swiss' ? '#ffffff' : $c[3] }};opacity:.4"></i>
            </div>
            <div style="padding:10px;display:flex;flex-direction:column;gap:8px">
                <i style="height:10px;width:50%;background:{{ $c[3] }}"></i>
                <div style="display:flex;gap:6px"><i style="height:30px;flex:1;background:{{ $key === 'mauku' ? '#ffffff' : $c[1] }};border:1px solid rgba(0,0,0,.06)"></i><i style="height:30px;flex:1;background:{{ $c[2] }}"></i></div>
                <i style="height:12px;width:38%;background:{{ $c[2] }};border-radius:99px"></i>
            </div>
        </div>
        <div class="th-name">{{ $name }}
            @if ($mine === $key)<span class="th-tag">Dipakai</span>@endif
            @if ($def === $key)<span class="th-tag">Bawaan</span>@endif
        </div>
        <p class="th-desc">{{ $desc }}</p>
        <div class="th-acts">
            @if ($mine !== $key)
                <x-filament::button size="sm" wire:click="choose('{{ $key }}')" wire:loading.attr="disabled">Pakai tema ini</x-filament::button>
            @endif
            @if ($this->canSetDefault() && $def !== $key)
                <x-filament::button size="sm" color="gray" wire:click="setDefault('{{ $key }}')" wire:loading.attr="disabled">Jadikan bawaan</x-filament::button>
            @endif
        </div>
    </div>
@endforeach
</div>
@if ($chosen)
    <p style="font-size:.9rem;opacity:.8">Anda memakai pilihan sendiri. <button type="button" wire:click="followDefault" style="text-decoration:underline;font-weight:600">Ikuti tema bawaan ({{ \App\Support\AdminTheme::THEMES[$def][0] }})</button></p>
@endif
@if ($this->canSetDefault())
    <p style="font-size:.85rem;opacity:.7">"Jadikan bawaan" berlaku untuk akun yang belum memilih tema sendiri dan untuk halaman login.</p>
@endif
</x-filament-panels::page>

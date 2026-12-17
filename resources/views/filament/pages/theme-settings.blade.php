<x-filament-panels::page>
@include('filament.partials.theme-tabs', ['active' => 'admin'])
@php($mine = $this->mine())
@php($chosen = $this->chosen())
@php($def = $this->defaultTheme())
{{-- Semua huruf tema dimuat di halaman ini supaya tiap contoh tampil dengan hurufnya sendiri --}}
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@600;700&family=Inter:wght@400;600;700&family=Roboto+Flex:opsz,wght@8..144,500;8..144,700&family=Manrope:wght@600;800&family=Inter+Tight:wght@700;900&family=Nunito:wght@700;900&family=Space+Grotesk:wght@500;700&display=swap">
<style>
.th-grid{display:grid;gap:16px;grid-template-columns:repeat(auto-fill,minmax(270px,1fr))}
.th-card{border:1px solid var(--mk-line,rgba(0,0,0,.12));border-radius:18px;padding:14px;display:flex;flex-direction:column;gap:10px;background:rgba(255,255,255,.75)}
.dark .th-card{background:rgba(255,255,255,.04)}
.th-card.on{outline:3px solid var(--primary-600);outline-offset:2px}
.th-name{font-weight:700;font-size:1.15rem;display:flex;gap:8px;align-items:center;flex-wrap:wrap}
.th-desc{font-size:.9rem;opacity:.8;margin:0;line-height:1.5}
.th-tag{font:700 .72rem/1.4 Inter,sans-serif;padding:2px 8px;border-radius:99px;background:rgba(127,127,127,.14)}
.th-acts{display:flex;gap:8px;flex-wrap:wrap;margin-top:auto}

/* Contoh mini: tiap tema memakai warna, huruf dan bentuknya sendiri */
.pv{height:150px;border-radius:12px;overflow:hidden;display:grid;grid-template-columns:34% 1fr;border:1px solid rgba(0,0,0,.08);font:600 9px/1.3 Inter,sans-serif;color:var(--t);background:var(--bg)}
.pv-side{background:var(--sd);padding:10px 7px;display:flex;flex-direction:column;gap:4px;color:var(--st)}
.pv-logo{font:700 13px/1 var(--hf);margin:0 0 6px 4px;color:var(--lg,var(--st))}.pv-logo i{font-style:normal;color:var(--ac)}
.pv-nav{padding:4px 6px;border-radius:var(--nr)}
.pv-nav.on{background:var(--na);color:var(--nt);opacity:1;font-weight:700;box-shadow:var(--ns,none)}
.pv-main{padding:10px;display:flex;flex-direction:column;gap:7px;min-width:0}
.pv-h{font:var(--hw,700) 19px/1 var(--hf);letter-spacing:var(--hl,0);color:var(--t)}
.pv-tiles{display:grid;grid-template-columns:1fr 1fr;gap:6px}
.pv-tile{background:var(--tb);color:var(--tt,var(--t));border-radius:var(--tr);padding:6px 7px;box-shadow:var(--tsh,none);border:var(--tbd,0)}
.pv-tile b{display:block;font:var(--hw,700) 16px/1.1 var(--hf)}.pv-tile span{font-size:8px}
.pv-tile.b{background:var(--tb2);color:var(--tt2)}
.pv-btn{align-self:flex-start;background:var(--bb);color:var(--bt);border-radius:var(--br);padding:5px 11px;font-weight:700;box-shadow:var(--bsh,none)}

.pv-mauku{--bg:#F6F3EC;--sd:linear-gradient(180deg,#283021,#1c2116);--st:#E9E4D8;--lg:#F6F3EC;--ac:#C9A86A;--hf:'Cormorant Garamond',serif;--nr:7px;--na:rgba(201,168,106,.22);--nt:#fff;--ns:inset 2px 0 #C9A86A;--t:#1c2116;--tb:#fff;--tr:9px;--tsh:0 6px 14px -8px rgba(28,33,22,.35);--tb2:#fff;--tt2:#535E33;--bb:linear-gradient(135deg,#5f6b3a,#3f4826);--bt:#fff;--br:7px}
.pv-salonspa{--bg:radial-gradient(120px 60px at 90% 0,rgba(201,168,106,.2),transparent),#F7F3EC;--sd:#EEF0E6;--st:#4a5040;--ac:#A8823F;--hf:'Cormorant Garamond',serif;--hw:600;--nr:99px;--na:#DFE5CF;--nt:#3f4826;--t:#1c2116;--tb:#fff;--tr:12px;--tsh:0 6px 16px -10px rgba(28,33,22,.4);--tb2:linear-gradient(160deg,#535E33,#2f3720);--tt2:#F7F3EC;--bb:linear-gradient(135deg,#5f6b3a,#3f4826);--bt:#fff;--br:9px}
.pv-minimal{--bg:#fff;--sd:#fff;--st:#52525b;--ac:#18181b;--hf:Inter,sans-serif;--hw:600;--hl:-.02em;--nr:6px;--na:#f4f4f5;--nt:#18181b;--t:#18181b;--tb:#fff;--tr:6px;--tbd:1px solid #e4e4e7;--tb2:#fff;--tt2:#18181b;--bb:#18181b;--bt:#fff;--br:99px}
.pv-minimal .pv-side{border-right:1px solid #eee}
.pv-material{--bg:#fef7ff;--sd:#f3edf7;--st:#49454f;--ac:#6750a4;--hf:'Roboto Flex',sans-serif;--hw:500;--nr:99px;--na:#e8def8;--nt:#1d192b;--t:#1d1b20;--tb:#f7f2fa;--tr:14px;--tb2:#eaddff;--tt2:#21005d;--bb:#6750a4;--bt:#fff;--br:99px}
.pv-bento{--bg:#eceae4;--sd:#fff;--st:#3f3f46;--ac:#c2361a;--hf:Manrope,sans-serif;--hw:800;--hl:-.02em;--nr:10px;--na:#18181b;--nt:#fff;--t:#18181b;--tb:#fff;--tr:14px;--tb2:#c2361a;--tt2:#fff;--bb:#c2361a;--bt:#fff;--br:10px}
.pv-swiss{--bg:#fff;--sd:#000;--st:#e5e5e5;--lg:#fff;--ac:#ff2d37;--hf:'Inter Tight',sans-serif;--hw:900;--hl:-.04em;--nr:0;--na:#111;--nt:#fff;--ns:inset 3px 0 #ff2d37;--t:#000;--tb:#fff;--tr:0;--tbd:2px solid #000;--tb2:#000;--tt2:#fff;--bb:#d10512;--bt:#fff;--br:0}
.pv-clay{--bg:#f1eaff;--sd:#fff;--st:#4b3f75;--ac:#6d4fd6;--hf:Nunito,sans-serif;--hw:900;--nr:99px;--na:#e6dcff;--nt:#34295a;--ns:inset -2px -2px 5px rgba(60,30,120,.12),inset 2px 2px 4px #fff;--t:#34295a;--tb:#ffd3e6;--tr:16px;--tsh:inset -3px -3px 6px rgba(120,40,90,.12),inset 3px 3px 6px rgba(255,255,255,.8),0 6px 12px -6px rgba(60,30,120,.3);--tb2:#fff;--tt2:#6d4fd6;--bb:#6d4fd6;--bt:#fff;--br:99px;--bsh:0 5px 10px -4px rgba(109,79,214,.6)}
.pv-neo{--bg:#ffe27a;--sd:#fff;--st:#000;--ac:#ff5c35;--hf:'Space Grotesk',sans-serif;--nr:5px;--na:#000;--nt:#fff;--t:#000;--tb:#7de2ff;--tr:7px;--tbd:2px solid #000;--tsh:3px 3px 0 #000;--tb2:#ff90e8;--tt2:#000;--bb:#000;--bt:#fff;--br:6px;--bsh:3px 3px 0 #ff5c35;border:2px solid #000}
.pv-neo .pv-side{border-right:2px solid #000}
.th-name.f-neo{font-family:'Space Grotesk',sans-serif}
.th-name.f-mauku,.th-name.f-salonspa{font-family:'Cormorant Garamond',serif;font-size:1.45rem}
.th-name.f-material{font-family:'Roboto Flex',sans-serif}.th-name.f-bento{font-family:Manrope,sans-serif;font-weight:800}
.th-name.f-swiss{font-family:'Inter Tight',sans-serif;font-weight:900;letter-spacing:-.02em}.th-name.f-clay{font-family:Nunito,sans-serif;font-weight:900}
</style>
<div class="th-grid">
@foreach (\App\Support\AdminTheme::THEMES as $key => [$name, $desc])
    <div class="th-card {{ $mine === $key ? 'on' : '' }}">
        <div class="pv pv-{{ $key }}" aria-hidden="true">
            <div class="pv-side">
                <div class="pv-logo">Mauku<i>.</i></div>
                <div class="pv-nav on">Dasbor</div><div class="pv-nav">Booking</div><div class="pv-nav">Kasir</div><div class="pv-nav">Inbox</div>
            </div>
            <div class="pv-main">
                <div class="pv-h">Dasbor</div>
                <div class="pv-tiles"><div class="pv-tile b"><b>6</b><span>Booking hari ini</span></div><div class="pv-tile"><b>2,4 jt</b><span>Omzet</span></div></div>
                <span class="pv-btn">Simpan</span>
            </div>
        </div>
        <div class="th-name f-{{ $key }}">{{ $name }}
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

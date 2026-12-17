<x-filament-panels::page>
<style>
.mt-fun{display:grid;gap:8px;justify-items:center;margin-bottom:6px}
.mt-fun div{border-radius:14px;padding:12px 16px;text-align:center;color:#fff;font-size:.85rem;line-height:1.35}
.mt-fun b{display:block;font-size:1rem}
.mt-fun .a{width:100%;background:linear-gradient(135deg,#8E9A6B,#6f7a4f)}
.mt-fun .i{width:72%;background:linear-gradient(135deg,#5f6b3a,#4a5530)}
.mt-fun .p{width:44%;background:linear-gradient(135deg,#3f4826,#283021)}
.mt-ev{background:rgba(255,255,255,.9);border-radius:20px;box-shadow:var(--mk-shadow);border:1px solid var(--mk-line);padding:20px}
.dark .mt-ev{background:rgba(255,255,255,.04)}
.mt-eye{font-size:.68rem;letter-spacing:.16em;text-transform:uppercase;font-weight:700;color:var(--mk-gold2)}
.mt-h{font-family:var(--mk-serif);font-size:1.3rem;font-weight:600;margin:2px 0 8px}
.mt-g{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:12px}
.mt-g div{border:1px solid var(--mk-line);border-radius:14px;padding:12px;font-size:.85rem}
.mt-g small{display:block;opacity:.65;font-size:.72rem;text-transform:uppercase;letter-spacing:.08em;margin-bottom:4px}
.mt-g strong{font-size:1.4rem}
@media (max-width:640px){.mt-fun .i{width:86%}.mt-fun .p{width:70%}}
</style>
<div class="mt-fun">
  <div class="a"><b>1. Target Audience</b>Siapa yang dijangkau iklan & konten</div>
  <div class="i"><b>2. ICP</b>Yang paling cocok & menguntungkan</div>
  <div class="p"><b>3. Persona</b>1 orang contoh</div>
</div>

<div class="mt-ev">
  <div class="mt-eye">Bukti dari data (180 hari, dari menu Leads)</div>
  <div class="mt-h">Siapa yang benar-benar booking?</div>
  @if ($ev['bookings'] === 0)
    <p style="opacity:.7;font-size:.9rem">Belum ada booking yang ditandai. Tandai "Jadi booking" di menu Asal Pelanggan agar ICP bisa dicek dengan data nyata, bukan tebakan.</p>
  @endif
  <div class="mt-g">
    <div><small>Booking</small><strong>{{ $ev['bookings'] }}</strong> dari {{ $ev['chats'] }} chat</div>
    <div><small>Sumber booking terbanyak</small>{!! collect($ev['channels'])->map(fn ($n, $k) => e($k).' <b>'.$n.'</b>')->implode('<br>') ?: '–' !!}</div>
    <div><small>Area booking terbanyak</small>{!! collect($ev['cities'])->map(fn ($n, $k) => e($k).' <b>'.$n.'</b>')->implode('<br>') ?: '–' !!}</div>
    <div><small>Rata-rata nilai booking</small>{{ $ev['avg'] ? 'Rp '.number_format($ev['avg'], 0, ',', '.') : '–' }}</div>
  </div>
</div>

<form wire:submit="save">
  {{ $this->form }}
  <div style="margin-top:16px"><x-filament::button type="submit">Simpan target pasar</x-filament::button></div>
</form>
</x-filament-panels::page>

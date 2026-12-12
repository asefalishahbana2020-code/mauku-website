<x-filament-panels::page>
<style>
.rv{display:grid;gap:18px}
.rv-card{background:rgba(255,255,255,.9);border-radius:20px;box-shadow:var(--mk-shadow);border:1px solid var(--mk-line);padding:22px}
.dark .rv-card{background:rgba(255,255,255,.04)}
.rv-eye{font-size:.68rem;letter-spacing:.16em;text-transform:uppercase;font-weight:700;color:var(--mk-gold2)}
.rv-h{font-family:var(--mk-serif);font-size:1.35rem;font-weight:600;margin:2px 0 6px}
.rv-sub{opacity:.72;font-size:.9rem}
.rv-warn{border:1px solid rgba(201,168,106,.45);background:rgba(201,168,106,.12)}
.rv-copy{display:flex;gap:8px;align-items:center;flex-wrap:wrap;margin-top:12px}
.rv-copy code{padding:10px 14px;border-radius:12px;background:rgba(83,94,51,.08);font-size:.95rem;font-weight:600;cursor:pointer}
.rv-btn{display:inline-flex;align-items:center;gap:6px;padding:9px 14px;border-radius:12px;font-size:.85rem;font-weight:600;background:var(--mk-olive);color:#fff}
.rv-btn.g{background:transparent;color:inherit;border:1px solid var(--mk-line)}
.rv-qrs{display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:16px;margin-top:12px}
.rv-qr{border:1px solid var(--mk-line);border-radius:16px;padding:16px;text-align:center}
.rv-qr svg{width:170px;height:170px;margin:6px auto 10px;display:block;background:#fff;border-radius:10px}
.rv-msg{white-space:pre-wrap;background:rgba(83,94,51,.06);border-radius:14px;padding:14px;font-size:.9rem;margin-top:10px;line-height:1.5}
.rv-stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(130px,1fr));gap:10px;margin-top:12px}
.rv-stat{border:1px solid var(--mk-line);border-radius:14px;padding:12px}
.rv-stat b{display:block;font-size:1.5rem;font-weight:700;line-height:1.2}
.rv-stat small{opacity:.7;font-size:.78rem}
.rv ul.rules{margin:10px 0 0;padding-left:18px;list-style:disc;display:grid;gap:6px;font-size:.88rem}
</style>
<div class="rv" x-data="{ copy(t) { navigator.clipboard.writeText(t); $tooltip('Disalin', { timeout: 1200 }) } }">

  @unless ($target)
    <div class="rv-card rv-warn">
      <div class="rv-eye">Langkah pertama</div>
      <div class="rv-h">Isi link ulasan Google Mauku</div>
      <ol style="padding-left:18px;list-style:decimal;display:grid;gap:6px;font-size:.92rem">
        <li>Buka <b>Google Maps</b> di HP dengan akun pemilik bisnis → ketuk <b>Bisnis Anda</b>.</li>
        <li>Ketuk <b>Minta ulasan</b> (atau "Dapatkan ulasan lainnya") → <b>Salin link</b>.</li>
        <li>Klik tombol <b>Isi link ulasan Google</b> di kanan atas halaman ini, tempel, simpan.</li>
      </ol>
      <p class="rv-sub" style="margin-top:8px">Sebelum diisi, link & QR di bawah sementara membuka profil Google Maps Mauku.</p>
    </div>
  @endunless

  <div class="rv-card">
    <div class="rv-eye">Link pendek</div>
    <div class="rv-h">Satu link untuk minta ulasan</div>
    <div class="rv-sub">Pakai di mana saja: bio, pesan WA, struk. Pelanggan langsung masuk ke form bintang Google.</div>
    <div class="rv-copy">
      <code x-on:click="copy(@js($short))">{{ preg_replace('#^https?://#', '', $short) }}</code>
      <a class="rv-btn g" href="{{ $short }}" target="_blank" rel="noopener">Tes link ↗</a>
    </div>
  </div>

  <div class="rv-card">
    <div class="rv-eye">QR siap cetak</div>
    <div class="rv-h">Taruh di kasir & bawa saat home care</div>
    <div class="rv-sub">Tiap QR dihitung terpisah, jadi kelihatan mana yang paling sering dipindai.</div>
    <div class="rv-qrs">
      @foreach ($qrs as $q)
        <div class="rv-qr">
          <b>{{ $q['label'] }}</b>
          {!! $q['svg'] !!}
          <div style="display:flex;gap:8px;justify-content:center;flex-wrap:wrap">
            <a class="rv-btn" href="{{ $q['print'] }}" target="_blank" rel="noopener">Cetak kartu</a>
            <a class="rv-btn g" href="{{ $q['download'] }}">Unduh QR</a>
          </div>
        </div>
      @endforeach
    </div>
  </div>

  <div class="rv-card">
    <div class="rv-eye">Pesan WhatsApp</div>
    <div class="rv-h">Kirim setelah treatment selesai</div>
    <div class="rv-sub">Klik "Kirim lewat WhatsApp", lalu pilih chat pelanggan. Nomor pelanggan tidak disimpan di admin. Di menu Leads, booking yang sudah selesai juga punya tombol "Minta ulasan".</div>
    <div class="rv-msg">{{ $message }}</div>
    <div class="rv-copy">
      <a class="rv-btn" href="{{ $waShare }}" target="_blank" rel="noopener">Kirim lewat WhatsApp ↗</a>
      <button type="button" class="rv-btn g" x-on:click="copy(@js($message))">Salin pesan</button>
    </div>
  </div>

  <div class="rv-card">
    <div class="rv-eye">30 hari terakhir</div>
    <div class="rv-h">{{ $total }} kali link ulasan dibuka</div>
    <div class="rv-stats">
      @foreach ($clicks as $c)
        <div class="rv-stat"><b>{{ $c['n'] }}</b><small>{{ $c['label'] }}</small></div>
      @endforeach
    </div>
    <p class="rv-sub" style="margin-top:10px">Jumlah ulasan yang benar-benar masuk terlihat di profil Google Maps, dan bisa dicatat di menu Posisi Google Maps.</p>
  </div>

  <div class="rv-card">
    <div class="rv-eye">Aturan Google (penting)</div>
    <div class="rv-h">Agar ulasan tidak dihapus & profil aman</div>
    <ul class="rules">
      <li>Minta ke <b>semua</b> pelanggan, bukan hanya yang puas.</li>
      <li><b>Jangan</b> memberi hadiah, diskon, atau voucher sebagai imbalan ulasan.</li>
      <li><b>Jangan</b> minta "bintang 5", cukup minta ulasan jujur.</li>
      <li><b>Jangan</b> menulis ulasan sendiri, dari karyawan, keluarga, atau akun palsu.</li>
      <li>Balas setiap ulasan (baik maupun kurang baik) dengan sopan.</li>
    </ul>
  </div>
</div>
</x-filament-panels::page>

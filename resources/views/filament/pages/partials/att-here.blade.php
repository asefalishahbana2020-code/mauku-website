<div x-data="{ msg: '' }">
    <button type="button" class="fi-btn fi-size-sm fi-color fi-color-gray fi-btn-color-gray" style="border:1px solid rgba(127,127,127,.35);border-radius:10px;padding:6px 12px;font-weight:600;font-size:13px"
        x-on:click="msg = 'Mencari lokasi…'; navigator.geolocation ? navigator.geolocation.getCurrentPosition(
            p => { $wire.set('data.erp_att_lat', p.coords.latitude.toFixed(6)); $wire.set('data.erp_att_lng', p.coords.longitude.toFixed(6)); msg = 'Lokasi terisi (ketepatan ± ' + Math.round(p.coords.accuracy) + ' m). Klik Simpan.' },
            e => { msg = 'Lokasi tidak bisa dibaca: izinkan akses lokasi di browser, lalu coba lagi.' },
            { enableHighAccuracy: true, timeout: 15000 }) : (msg = 'Browser ini tidak mendukung lokasi.')">
        📍 Pakai lokasi saya sekarang
    </button>
    <span class="km-muted" style="font-size:12.5px;margin-left:8px;opacity:.75" x-text="msg">Tekan saat Anda berada di dalam salon.</span>
</div>

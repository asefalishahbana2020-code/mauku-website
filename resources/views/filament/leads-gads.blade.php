<div style="font-size:14px;line-height:1.6">
    <p>Google Ads mengambil link di bawah ini <b>setiap hari</b>. Booking dari klik iklan Google otomatis tercatat sebagai konversi, jadi tidak perlu unggah apa pun.</p>
    <div style="margin:12px 0;padding:10px 12px;border:1px solid rgba(127,127,127,.3);border-radius:10px;word-break:break-all;font-family:ui-monospace,monospace;font-size:12px"
        x-data x-on:click="navigator.clipboard.writeText(@js($url)); $tooltip('Link disalin')" title="Klik untuk menyalin" role="button">{{ $url }}</div>
    <p style="font-size:12px;opacity:.7">Klik link untuk menyalin. Rahasiakan link ini. Saat ini berisi {{ $count }} booking dan {{ $qcount }} chat Qualified.</p>
    <p style="margin-top:14px"><b>Cara pasang (sekali saja):</b></p>
    <ol style="list-style:decimal;padding-left:20px">
        <li>Google Ads › <b>Sasaran</b> › <b>Konversi</b> › <b>Ringkasan</b> › <b>+ Buat tindakan konversi</b> › <b>Impor</b> › <b>Impor manual menggunakan API atau upload</b> › <b>Konversi dari klik</b>.</li>
        <li>Beri nama persis: <b>{{ $name }}</b>, kategori <b>Pembelian</b>, nilai: gunakan nilai berbeda untuk tiap konversi.</li>
        <li>Buka <b>Sasaran</b> › <b>Upload</b> › <b>Jadwal</b> › <b>+</b> › sumber <b>HTTPS</b>, tempel link di atas, frekuensi <b>Setiap hari</b>.</li>
        <li>Opsional: ulangi langkah 1–2 untuk chat serius dengan nama persis <b>{{ $qname }}</b>, kategori <b>Prospek berkualitas</b>, tanpa nilai, dan jadikan <b>sekunder</b> agar iklan tetap mengejar booking. Link-nya sama.</li>
        <li>Selesai. Di Google Ads, pastikan <b>Penandaan otomatis (auto-tagging)</b> aktif agar klik membawa GCLID.</li>
    </ol>
</div>

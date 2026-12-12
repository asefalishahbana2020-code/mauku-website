<!DOCTYPE html>
<html lang="id"><head><meta charset="utf-8"><title>Kartu ulasan {{ $brand }}</title>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@500;600&family=Inter:wght@400;600&display=swap">
<style>
@page{size:A6;margin:0}
*{box-sizing:border-box}body{margin:0;font-family:Inter,sans-serif;background:#eee}
.card{width:105mm;height:148mm;margin:10px auto;background:#F6F3EC;color:#1c2116;padding:12mm 10mm;display:flex;flex-direction:column;align-items:center;text-align:center;justify-content:center;gap:4mm}
.eye{font-size:8pt;letter-spacing:.3em;text-transform:uppercase;color:#A8823F;font-weight:600}
h1{font-family:'Cormorant Garamond',serif;font-weight:600;font-size:24pt;line-height:1.05;margin:0}
p{margin:0;font-size:10pt;line-height:1.45;opacity:.8}
.qr{background:#fff;padding:3mm;border-radius:4mm}.qr svg{width:48mm;height:48mm;display:block}
.stars{color:#C9A86A;font-size:16pt;letter-spacing:2px}
.url{font-weight:600;font-size:10pt}
.brand{font-family:'Cormorant Garamond',serif;font-size:16pt;font-weight:600}
.tip{font-family:Inter;max-width:105mm;margin:8px auto;font-size:12px;color:#555;text-align:center}
@media print{body{background:#fff}.tip{display:none}.card{margin:0}}
</style></head>
<body>
<div class="tip">Tekan Ctrl+P / Cetak. Ukuran A6 (setengah A5). Bisa juga disimpan sebagai PDF.</div>
<div class="card">
  <div class="eye">{{ $tagline }}</div>
  <h1>Bagaimana me time<br>Anda hari ini?</h1>
  <p>Ceritakan pengalaman Anda lewat ulasan jujur di Google.<br>Cukup 1 menit, sangat berarti untuk kami.</p>
  <div class="qr">{!! $svg !!}</div>
  <p>Pindai dengan kamera HP</p>
  <div class="url">{{ $short }}</div>
  <div class="brand">{{ $brand }}.</div>
</div>
</body></html>

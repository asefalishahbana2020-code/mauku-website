<div style="font-size:14px;line-height:1.6">
<style>
.kres h4{font-family:'Cormorant Garamond',Georgia,serif;font-size:21px;font-weight:600;margin:16px 0 4px}.kres h4:first-child{margin-top:0}
.kres ol{list-style:decimal;padding-left:20px;margin:0}.kres li{margin:4px 0}
.kres .grp{margin:10px 0 2px;font-size:10.5px;letter-spacing:.16em;text-transform:uppercase;font-weight:700;color:#A8823F}
.kres .tags{display:flex;flex-wrap:wrap;gap:6px}
.kres .tag{display:inline-flex;align-items:center;gap:6px;padding:4px 6px 4px 11px;border-radius:999px;border:1px solid rgba(83,94,51,.2);font-size:13px;font-weight:600}
.kres .tag a{font-size:10.5px;font-weight:700;padding:2px 7px;border-radius:999px;background:rgba(83,94,51,.1);text-decoration:none}
.kres .tag a:hover{background:#535E33;color:#fff}
.kres small{opacity:.65}
.kres .box{margin-top:14px;padding:12px 14px;border-radius:14px;background:rgba(201,168,106,.12)}
</style>
<div class="kres">
<h4>Langkah riset (metode lokal akuisisi)</h4>
<ol>
<li><b>Cari hashtag daerah</b> di Instagram/TikTok (klik tombol IG / TT di bawah). Pilih hashtag yang kirimannya banyak.</li>
<li>Buka <b>Postingan teratas</b>, lalu cari akun yang views, like, dan komentarnya banyak.</li>
<li><b>Masukkan ke daftar</b> (Tambah manual / Cari KOL AI). Isi "Ditemukan dari" dengan hashtag-nya.</li>
<li><b>DM untuk cek ratecard</b> (tombol Draft ajakan): harga review visit/home care, transport, isi paket. Isi di kolom Ratecard.</li>
<li><b>Sebelum deal, tanya izin</b>: video boleh dipakai iklan & diupload ulang di akun Mauku.</li>
<li><b>Pilih sesuai budget</b> (tombol "Pilih sesuai budget"), undang <b>visit & shooting</b>, lalu catat posting.</li>
<li><b>Paid promote media lokal</b>: video review yang sudah jadi di-repost oleh akun info/berita lokal. Catat posting media dengan format "Paid promote" dan pilih konten dari KOL mana.</li>
</ol>
@foreach ($sets as $branch => $groups)
  <h4>Hashtag {{ $branch }}</h4>
  @foreach ($groups as $g)
    <div class="grp">{{ $g['label'] }}</div>
    <div class="tags">
      @foreach ($g['tags'] as $t)
        <span class="tag">#{{ $t }} <a href="https://www.instagram.com/explore/tags/{{ $t }}/" target="_blank" rel="noopener">IG</a><a href="https://www.tiktok.com/tag/{{ $t }}" target="_blank" rel="noopener">TT</a></span>
      @endforeach
    </div>
  @endforeach
@endforeach
<div class="box"><small>Tips: untuk spa, reviewer yang paling cocok adalah kreator wanita lokal yang biasa review tempat (visit) atau ibu muda. Hashtag kuliner tetap berguna karena banyak kreator lokal Bekasi berawal dari konten kuliner dan audiensnya warga sekitar. Tingkatan: Nano &lt;10 rb, Mini 10–50 rb, Menengah 50–100 rb, Besar &gt;100 rb followers.</small></div>
</div></div>

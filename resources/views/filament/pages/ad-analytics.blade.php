@php
    $pct = fn ($a, $b) => $b > 0 ? round($a / $b * 100, 1) : 0;
    $n = fn ($v) => number_format((float) $v, 0, ',', '.');
    $dur = function ($s) { $s = (int) round($s); return $s >= 60 ? intdiv($s, 60).'m '.($s % 60).'d' : $s.' dtk'; };
    $V = (int) ($t->visits ?? 0);
    // Perubahan vs tahun lalu: +12% / −5% / "baru"
    $yoy = function ($now, $prev) {
        $now = (float) $now; $prev = (float) $prev;
        if ($prev <= 0) return $now > 0 ? '<span style="color:#535E33">baru</span>' : '<span style="opacity:.5">–</span>';
        $c = round(($now - $prev) / $prev * 100);
        return '<span style="font-weight:700;color:'.($c >= 0 ? '#3f7a3a' : '#b4472e').'">'.($c >= 0 ? '▲ +' : '▼ ').$c.'%</span>';
    };
@endphp
<x-filament-panels::page>
<style>
.mk{--g:#535E33;--gold:#A8823F;--line:rgba(0,0,0,.08);font-size:14px}
.dark .mk{--line:rgba(255,255,255,.1)}
.mk-tabs{display:flex;gap:6px;flex-wrap:wrap}
.mk-tabs button{padding:7px 14px;border-radius:999px;border:1px solid var(--line);background:transparent;font-weight:600;font-size:13px;cursor:pointer}
.mk-tabs button.on{background:var(--g);color:#fff;border-color:var(--g)}
.mk-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:12px}
.mk-card{border:1px solid var(--line);border-radius:16px;padding:16px;background:rgba(255,255,255,.6)}
.dark .mk-card{background:rgba(255,255,255,.03)}
.mk-card small{display:block;font-size:12px;opacity:.65;margin-bottom:6px}
.mk-card>b{font-size:26px;line-height:1.1}
.mk-card em{display:block;font-style:normal;font-size:12px;opacity:.65;margin-top:4px}
.mk h3{font-size:16px;font-weight:700;margin:0 0 4px}
.mk p.d{margin:0 0 12px;font-size:12.5px;opacity:.65}
.mk-tw{overflow-x:auto}
.mk table{width:100%;border-collapse:collapse;font-size:13px}
.mk th{text-align:left;font-weight:600;font-size:12px;opacity:.7;padding:8px 10px;border-bottom:1px solid var(--line);white-space:nowrap}
.mk td{padding:9px 10px;border-bottom:1px solid var(--line);white-space:nowrap}
.mk td.r,.mk th.r{text-align:right}
.mk-bar{position:relative;height:30px;border-radius:8px;background:rgba(83,94,51,.08);overflow:hidden;margin-bottom:8px}
.mk-bar i{position:absolute;inset:0 auto 0 0;background:linear-gradient(90deg,rgba(83,94,51,.42),rgba(142,154,107,.32));border-radius:8px}
.mk-bar span{position:relative;display:flex;justify-content:space-between;align-items:center;height:100%;padding:0 12px;font-size:12.5px;font-weight:600;color:inherit}
.mk-bar span b{font-weight:700}
.mk-bar.lt span{color:inherit}
.mk-2{display:grid;grid-template-columns:repeat(auto-fit,minmax(340px,1fr));gap:16px}
.mk-tip{font-size:12.5px;line-height:1.6;opacity:.8}
.mk-tip li{margin-bottom:4px}
.mk-hr{display:flex;align-items:flex-end;gap:3px;height:110px}
.mk-hr div{flex:1;background:#8E9A6B;border-radius:4px 4px 0 0;min-height:2px;position:relative}
.mk-hr-l{display:flex;gap:3px;font-size:10px;opacity:.6;margin-top:4px}.mk-hr-l span{flex:1;text-align:center}
</style>
<div class="mk" style="display:flex;flex-direction:column;gap:20px">

  <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap">
    <div class="mk-tabs">
      @foreach ($ranges as $k => $l)
        <button type="button" wire:click="$set('range', '{{ $k }}')" class="{{ $range === (string) $k ? 'on' : '' }}">{{ $l }}</button>
      @endforeach
    </div>
    <span style="font-size:12px;opacity:.6">Data tanpa bot. IP disimpan maks. 90 hari, lokasi hanya perkiraan.</span>
  </div>

  <div class="mk-grid">
    <div class="mk-card"><small>Kunjungan</small><b>{{ $n($V) }}</b><em>{{ $n($t->visitors ?? 0) }} pengunjung unik · {{ $pct($t->ret_n ?? 0, $V) }}% kembali</em><em>vs tahun lalu {!! $yoy($V, $ly->visits ?? 0) !!}</em></div>
    <div class="mk-card"><small>Klik WhatsApp (konversi)</small><b>{{ $n($t->wa ?? 0) }}</b><em>Tingkat konversi {{ $pct($t->wa ?? 0, $V) }}%</em><em>vs tahun lalu {!! $yoy($t->wa ?? 0, $ly->wa ?? 0) !!}</em></div>
    <div class="mk-card"><small>Jadi booking</small><b>{{ $n($t->bk ?? 0) }}</b><em>{{ $pct($t->bk ?? 0, $t->wa ?? 0) }}% dari chat · Rp {{ $n($t->bk_val ?? 0) }}</em><em>vs tahun lalu {!! $yoy($t->bk ?? 0, $ly->bk ?? 0) !!}</em></div>
    <div class="mk-card"><small>Kunjungan berkualitas</small><b>{{ $pct($t->quality ?? 0, $V) }}%</b><em>{{ $n($t->quality ?? 0) }} kunjungan · gulir ≥50% &amp; aktif ≥30 dtk</em></div>
    <div class="mk-card"><small>Rata-rata waktu aktif</small><b>{{ $dur($t->avg_sec ?? 0) }}</b><em>Rata-rata gulir {{ round($t->avg_scroll ?? 0) }}%</em></div>
    <div class="mk-card"><small>Langsung pergi (bounce)</small><b>{{ $pct($t->bounce ?? 0, $V) }}%</b><em>Gulir &lt;25% dan &lt;10 dtk</em></div>
  </div>

  <div class="mk-2">
    <div class="mk-card">
      <h3>Corong pengunjung</h3>
      <p class="d">Berapa banyak pengunjung yang sampai di setiap kedalaman halaman, sampai klik WhatsApp.</p>
      @foreach ([['Masuk halaman', $V], ['Gulir 25%', $t->s25 ?? 0], ['Gulir 50%', $t->s50 ?? 0], ['Gulir 75%', $t->s75 ?? 0], ['Gulir 100%', $t->s100 ?? 0], ['Kunjungan berkualitas', $t->quality ?? 0], ['Klik WhatsApp', $t->wa ?? 0], ['Jadi booking', $t->bk ?? 0]] as [$l, $v])
        @php $w = $pct($v, $V); @endphp
        <div class="mk-bar {{ $w < 35 ? 'lt' : '' }}"><i style="width:{{ max($w, 0.5) }}%"></i><span><span>{{ $l }}</span><b>{{ $n($v) }} · {{ $w }}%</b></span></div>
      @endforeach
    </div>
    <div class="mk-card">
      <h3>Interaksi penting</h3>
      <p class="d">Sinyal minat selain WhatsApp.</p>
      <table>
        <tr><td>Klik telepon</td><td class="r"><b>{{ $n($t->phone ?? 0) }}</b></td></tr>
        <tr><td>Klik petunjuk arah (Maps)</td><td class="r"><b>{{ $n($t->dir ?? 0) }}</b></td></tr>
        <tr><td>Klik Instagram / TikTok</td><td class="r"><b>{{ $n($t->social ?? 0) }}</b></td></tr>
        <tr><td>Buka pertanyaan FAQ</td><td class="r"><b>{{ $n($t->faq ?? 0) }}</b></td></tr>
        <tr><td>Buka menu</td><td class="r"><b>{{ $n($t->menu ?? 0) }}</b></td></tr>
        <tr><td>Sapaan admin tampil</td><td class="r"><b>{{ $n($t->hi ?? 0) }}</b></td></tr>
        <tr><td>Sapaan ditutup</td><td class="r"><b>{{ $n($t->hix ?? 0) }}</b></td></tr>
        <tr><td>Klik WhatsApp setelah melihat sapaan</td><td class="r"><b>{{ $n($t->hi_wa ?? 0) }}</b> <span style="opacity:.6">({{ $pct($t->hi_wa ?? 0, $t->hi ?? 0) }}%)</span></td></tr>
      </table>
    </div>
  </div>


  <div class="mk-card">
    <h3>Chat WhatsApp masuk dari mana?</h3>
    <p class="d">Pembagian klik WhatsApp berdasarkan asal pengunjung.</p>
    <div class="mk-grid">
      @foreach ($chat as $l => $v)
        <div class="mk-card" style="background:transparent"><small>{{ $l }}</small><b>{{ $n($v) }}</b><em>{{ $pct($v, $t->wa ?? 0) }}% dari semua chat · konversi {{ $pct($v, $chatVisits[$l]) }}% dari {{ $n($chatVisits[$l]) }} kunjungan</em></div>
      @endforeach
    </div>
  </div>

  <div class="mk-card">
    <h3>Corong per sumber trafik</h3>
    <p class="d">Dari mana pengunjung datang, sejauh mana mereka membaca, dan berapa yang chat.</p>
    @if ($channels->isEmpty())<p class="d" style="margin:0">Belum ada data.</p>@else
    <div class="mk-tw"><table>
      <tr><th>Sumber</th><th class="r">Kunjungan</th><th class="r">Gulir 25%</th><th class="r">50%</th><th class="r">75%</th><th class="r">100%</th><th class="r">Berkualitas</th><th class="r">Waktu aktif</th><th class="r">Bounce</th><th class="r">Chat WA</th><th class="r">Konversi</th><th class="r">Booking</th><th class="r">Nilai</th></tr>
      @foreach ($channels as $r)
        <tr><td><b>{{ $r->label }}</b></td><td class="r">{{ $n($r->visits) }}</td><td class="r">{{ $pct($r->s25, $r->visits) }}%</td><td class="r">{{ $pct($r->s50, $r->visits) }}%</td><td class="r">{{ $pct($r->s75, $r->visits) }}%</td><td class="r">{{ $pct($r->s100, $r->visits) }}%</td><td class="r">{{ $pct($r->quality, $r->visits) }}%</td><td class="r">{{ $dur($r->avg_sec) }}</td><td class="r">{{ $pct($r->bounce, $r->visits) }}%</td><td class="r"><b>{{ $n($r->wa) }}</b></td><td class="r"><b style="color:#535E33">{{ $pct($r->wa, $r->visits) }}%</b></td><td class="r"><b>{{ $n($r->bk) }}</b></td><td class="r">{{ $r->bk_val ? 'Rp '.$n($r->bk_val) : '–' }}</td></tr>
      @endforeach
    </table></div>
    @endif
  </div>

  @foreach ([['Per kampanye iklan', 'Nama kampanye dari parameter utm_campaign di link iklan (lihat cara pasang di bawah).', $campaigns, 'Kampanye'], ['Per ad set / kata kunci', 'Meta: nama ad set. Google: kata kunci yang dicari (utm_term).', $terms, 'Ad set / kata kunci'], ['Per iklan / materi', 'Nama iklan atau materi (utm_content), untuk membandingkan video/foto/teks iklan.', $contents, 'Iklan / materi'], ['Perangkat', '', $devices, 'Perangkat']] as [$title, $desc, $rows, $col])
  <div class="mk-card">
    <h3>{{ $title }}</h3>
    @if ($desc)<p class="d">{{ $desc }}</p>@endif
    @if ($rows->isEmpty())
      <p class="d" style="margin:0">Belum ada data.</p>
    @else
    <div class="mk-tw"><table>
      <tr>@if (isset($rows->first()->src))<th>Sumber</th>@endif<th>{{ $col }}</th><th class="r">Kunjungan</th><th class="r">Gulir 50%</th><th class="r">Gulir 75%</th><th class="r">Berkualitas</th><th class="r">Waktu aktif</th><th class="r">Bounce</th><th class="r">Chat WA</th><th class="r">Konversi</th><th class="r">Booking</th><th class="r">Nilai</th></tr>
      @foreach ($rows as $r)
        <tr>
          @if (isset($r->src))<td>{{ $r->src }}</td>@endif
          <td><b>{{ $r->label ?? $r->k }}</b></td>
          <td class="r">{{ $n($r->visits) }}</td>
          <td class="r">{{ $pct($r->s50, $r->visits) }}%</td>
          <td class="r">{{ $pct($r->s75, $r->visits) }}%</td>
          <td class="r">{{ $pct($r->quality, $r->visits) }}%</td>
          <td class="r">{{ $dur($r->avg_sec) }}</td>
          <td class="r">{{ $pct($r->bounce, $r->visits) }}%</td>
          <td class="r"><b>{{ $n($r->wa) }}</b></td>
          <td class="r"><b style="color:#535E33">{{ $pct($r->wa, $r->visits) }}%</b></td>
          <td class="r"><b>{{ $n($r->bk) }}</b></td>
          <td class="r">{{ $r->bk_val ? 'Rp '.$n($r->bk_val) : '–' }}</td>
        </tr>
      @endforeach
    </table></div>
    @endif
  </div>
  @endforeach

  <div class="mk-card">
    <h3>Perkiraan lokasi pengunjung</h3>
    <p class="d">Dari alamat IP. Internet HP sering tercatat di kota pusat operator (mis. Jakarta), jadi anggap sebagai perkiraan. Pakai untuk menyetel target lokasi iklan.</p>
    @if ($locations->isEmpty())<p class="d" style="margin:0">Belum ada data.</p>@else
    <div class="mk-tw"><table>
      <tr><th>Lokasi</th><th class="r">Kunjungan</th><th class="r">Berkualitas</th><th class="r">Chat WA</th><th class="r">Konversi</th><th class="r">Booking</th></tr>
      @foreach ($locations as $r)
        <tr><td><b>{{ $r->label }}</b></td><td class="r">{{ $n($r->visits) }}</td><td class="r">{{ $pct($r->quality, $r->visits) }}%</td><td class="r"><b>{{ $n($r->wa) }}</b></td><td class="r"><b style="color:#535E33">{{ $pct($r->wa, $r->visits) }}%</b></td><td class="r">{{ $n($r->bk) }}</td></tr>
      @endforeach
    </table></div>
    @endif
  </div>

  <div class="mk-card">
    <h3>IP mencurigakan (klik iklan berulang tanpa chat)</h3>
    <p class="d">IP yang datang dari iklan 3 kali atau lebih tanpa pernah klik WhatsApp, bisa pesaing atau klik palsu. Salin daftar IP lalu masukkan ke Google Ads: <i>Setelan kampanye › Pengecualian IP</i>. Hati-hati: satu IP internet HP bisa dipakai banyak orang.</p>
    @if ($suspicious->isEmpty())<p class="d" style="margin:0">Tidak ada. Bagus.</p>@else
    <div class="mk-tw"><table>
      <tr><th>IP</th><th class="r">Klik iklan</th><th>Sumber</th><th>Perkiraan lokasi</th><th class="r">Rata-rata waktu</th><th>Terakhir</th></tr>
      @foreach ($suspicious as $r)
        <tr><td><b style="user-select:all">{{ $r->ip }}</b></td><td class="r"><b>{{ $n($r->n) }}</b></td><td>{{ \App\Models\Visit::CHANNELS[$r->channel] ?? $r->channel }}</td><td>{{ $r->city ?: '–' }}</td><td class="r">{{ $dur($r->avg_sec) }}</td><td>{{ \Illuminate\Support\Carbon::parse($r->last_at)->translatedFormat('d M, H:i') }}</td></tr>
      @endforeach
    </table></div>
    <p style="margin:10px 0 4px;font-size:12px;opacity:.7">Semua IP (klik untuk pilih, lalu salin):</p>
    <code style="display:block;padding:10px 12px;border-radius:10px;background:rgba(83,94,51,.08);word-break:break-all;user-select:all;white-space:pre-wrap">{{ $suspicious->pluck('ip')->implode("\n") }}</code>
    @endif
  </div>

  <div class="mk-2">
    <div class="mk-card">
      <h3>Bagian yang dilihat</h3>
      <p class="d">Persentase kunjungan yang melihat tiap bagian halaman.</p>
      @foreach ($sections as $l => $v)
        @php $w = $pct($v, $V); @endphp
        <div class="mk-bar {{ $w < 35 ? 'lt' : '' }}"><i style="width:{{ max($w, 0.5) }}%"></i><span><span>{{ $l }}</span><b>{{ $w }}%</b></span></div>
      @endforeach
    </div>
    <div class="mk-card">
      <h3>Jam klik WhatsApp</h3>
      <p class="d">Jam paling ramai calon pelanggan menghubungi. Pakai untuk jadwal iklan & jam jaga admin.</p>
      @php $mx = max(1, $hours->max() ?? 1); @endphp
      <div class="mk-hr">@for ($h = 0; $h < 24; $h++)<div title="{{ $h }}:00 · {{ $hours[$h] ?? 0 }} klik" style="height:{{ round(($hours[$h] ?? 0) / $mx * 100) }}%"></div>@endfor</div>
      <div class="mk-hr-l">@for ($h = 0; $h < 24; $h++)<span>{{ $h % 3 === 0 ? $h : '' }}</span>@endfor</div>
    </div>
  </div>

  <div class="mk-card">
    <h3>Per bulan: tahun ini vs tahun lalu</h3>
    <p class="d">12 bulan terakhir dibandingkan dengan bulan yang sama tahun sebelumnya. Data disimpan ±2 tahun.</p>
    <div class="mk-tw"><table>
      <tr><th>Bulan</th><th class="r">Kunjungan</th><th class="r">Tahun lalu</th><th class="r">Perubahan</th><th class="r">Chat WA</th><th class="r">Tahun lalu</th><th class="r">Perubahan</th><th class="r">Booking</th><th class="r">Tahun lalu</th><th class="r">Nilai booking</th></tr>
      @foreach ($months as $m)
        <tr>
          <td><b>{{ $m->date->translatedFormat('M Y') }}</b></td>
          <td class="r">{{ $n($m->now->visits ?? 0) }}</td><td class="r" style="opacity:.6">{{ $n($m->prev->visits ?? 0) }}</td><td class="r">{!! $yoy($m->now->visits ?? 0, $m->prev->visits ?? 0) !!}</td>
          <td class="r"><b>{{ $n($m->now->wa ?? 0) }}</b></td><td class="r" style="opacity:.6">{{ $n($m->prev->wa ?? 0) }}</td><td class="r">{!! $yoy($m->now->wa ?? 0, $m->prev->wa ?? 0) !!}</td>
          <td class="r"><b>{{ $n($m->now->bk ?? 0) }}</b></td><td class="r" style="opacity:.6">{{ $n($m->prev->bk ?? 0) }}</td>
          <td class="r">{{ ($m->now->bk_val ?? 0) ? 'Rp '.$n($m->now->bk_val) : '–' }}</td>
        </tr>
      @endforeach
    </table></div>
  </div>

  <div class="mk-card">
    <h3>Per hari</h3>
    @if ($daily->isEmpty())<p class="d" style="margin:0">Belum ada data.</p>@else
    <div class="mk-tw"><table>
      <tr><th>Tanggal</th><th class="r">Kunjungan</th><th class="r">Pengunjung</th><th class="r">Gulir 50%</th><th class="r">Berkualitas</th><th class="r">Klik WA</th><th class="r">Konversi</th></tr>
      @foreach ($daily as $r)
        <tr><td>{{ \Illuminate\Support\Carbon::parse($r->k)->translatedFormat('D, d M Y') }}</td><td class="r">{{ $n($r->visits) }}</td><td class="r">{{ $n($r->visitors) }}</td><td class="r">{{ $pct($r->s50, $r->visits) }}%</td><td class="r">{{ $pct($r->quality, $r->visits) }}%</td><td class="r"><b>{{ $n($r->wa) }}</b></td><td class="r">{{ $pct($r->wa, $r->visits) }}%</td></tr>
      @endforeach
    </table></div>
    @endif
  </div>

  <div class="mk-card mk-tip">
    <h3>Cara pasang supaya nama kampanye tercatat</h3>
    <p class="d">Tempel sekali di pengaturan iklan. Nama kampanye, ad set, dan iklan akan terisi otomatis.</p>
    <p style="margin:10px 0 4px"><b>Meta Ads</b> (Facebook/Instagram) → di level iklan, bagian <i>Tracking → URL parameters</i>:</p>
    <code style="display:block;padding:10px 12px;border-radius:10px;background:rgba(83,94,51,.08);word-break:break-all;user-select:all">utm_source=facebook&amp;utm_medium=paid&amp;utm_campaign={{ '{' }}{campaign.name}}&amp;utm_term={{ '{' }}{adset.name}}&amp;utm_content={{ '{' }}{ad.name}}</code>
    <p style="margin:12px 0 4px"><b>Google Ads</b> → <i>Setelan akun → Pelacakan → Akhiran URL final</i> (Final URL suffix):</p>
    <code style="display:block;padding:10px 12px;border-radius:10px;background:rgba(83,94,51,.08);word-break:break-all;user-select:all">utm_source=google&amp;utm_medium=cpc&amp;utm_campaign={_campaign}&amp;utm_term={keyword}&amp;utm_content={creative}</code>
    <p style="margin:8px 0 0">Untuk Google, buat <i>parameter khusus</i> <code>_campaign</code> berisi nama kampanye di setiap kampanye (Setelan kampanye → Opsi URL kampanye). Tanpa itu, Google Ads tetap terdeteksi lewat gclid, tapi nama kampanyenya tampil "(tanpa nama)".</p>
  </div>

  <div class="mk-card mk-tip">
    <h3>Event yang dikirim ke platform iklan (otomatis, jika ID diisi di Pengaturan situs → Tracking)</h3>
    <ul style="margin:8px 0 0;padding-left:18px">
      <li><b>Konversi utama:</b> klik WhatsApp → Meta <code>Contact</code> (+ server API), Google <code>generate_lead</code> + konversi Google Ads. Pesan WhatsApp membawa <b>kode web</b> (mis. MK-7F3K2) untuk dicocokkan di menu Leads WhatsApp.</li>
      <li><b>Booking</b> (ditandai di menu Leads WhatsApp) → Meta <code>Purchase</code> + nilai rupiah lewat server API, dan Google Ads lewat link upload otomatis harian (konversi offline dari GCLID).</li>
      <li><b>Kunjungan berkualitas</b> (gulir ≥50% &amp; aktif ≥30 dtk) → Meta <code>QualityVisit</code>, GA4 <code>quality_visit</code>. Cocok sebagai konversi sekunder / audiens saat iklan masih sedikit konversi.</li>
      <li><b>Kedalaman gulir</b> 25/50/75/100% → Meta <code>ScrollDepth25…100</code>, GA4 <code>scroll_depth</code>.</li>
      <li><b>Waktu aktif</b> 30/60/120/300 dtk → Meta <code>TimeOnPage30…</code>, GA4 <code>engaged_time</code>.</li>
      <li><b>Lihat layanan</b> → Meta <code>ViewContent</code>; lihat lokasi/ulasan → <code>ViewLocation</code>/<code>ViewReviews</code>.</li>
      <li><b>Klik petunjuk arah</b> → Meta <code>FindLocation</code>; klik telepon → <code>ClickPhone</code>; juga FAQ, menu, sapaan → GA4/GTM.</li>
    </ul>
  </div>
</div>
</x-filament-panels::page>

@php
    $pct = fn ($a, $b) => $b > 0 ? round($a / $b * 100, 1) : 0;
    $n = fn ($v) => number_format((float) $v, 0, ',', '.');
    $rp = function ($v) { $v = (float) $v; return $v >= 1e9 ? 'Rp '.number_format($v / 1e9, 1, ',', '.').' M' : ($v >= 1e6 ? 'Rp '.number_format($v / 1e6, 1, ',', '.').' jt' : 'Rp '.number_format($v, 0, ',', '.')); };
    $dur = function ($s) { $s = (int) round($s); return $s >= 60 ? intdiv($s, 60).'m '.($s % 60).'d' : $s.' dtk'; };
    $V = (int) ($t->visits ?? 0);
    $yoy = function ($now, $prev) {
        $now = (float) $now; $prev = (float) $prev;
        if ($prev <= 0) return $now > 0 ? '<span class="mk-chip up">baru</span>' : '<span class="mk-chip">–</span>';
        $c = round(($now - $prev) / $prev * 100);
        return '<span class="mk-chip '.($c >= 0 ? 'up' : 'down').'">'.($c >= 0 ? '▲ ' : '▼ ').abs($c).'%</span>';
    };
    // Grafik tren (SVG)
    $W = 1000; $H = 200; $cnt = max(1, count($trend) - 1);
    $mv = max(1, collect($trend)->max('visits')); $mw = max(1, collect($trend)->max('wa'));
    $pt = fn ($i, $v, $m) => round($i / $cnt * $W, 1).','.round($H - 8 - ($v / $m) * ($H - 30), 1);
    $lineV = collect($trend)->values()->map(fn ($r, $i) => $pt($i, $r['visits'], $mv))->implode(' ');
    $lineW = collect($trend)->values()->map(fn ($r, $i) => $pt($i, $r['wa'], $mw))->implode(' ');
    // Donat asal chat
    $chatTotal = array_sum($chat); $C = 2 * M_PI * 70; $off = 0;
    $donutColors = ['Iklan' => '#A8823F', 'Organik' => '#8E9A6B', 'Langsung / tidak diketahui' => '#D9D2C1'];
    $ring = function ($p, $color = '#535E33') { $c = 2 * M_PI * 26; $d = max(0, min(100, $p)) / 100 * $c;
        return '<svg viewBox="0 0 64 64" class="mk-ring"><circle cx="32" cy="32" r="26" fill="none" stroke="rgba(83,94,51,.12)" stroke-width="7"/><circle cx="32" cy="32" r="26" fill="none" stroke="'.$color.'" stroke-width="7" stroke-linecap="round" stroke-dasharray="'.round($d, 1).' '.round($c, 1).'" transform="rotate(-90 32 32)"/></svg>'; };
    $chColors = ['google-ads' => '#4C7BD9', 'meta-ads' => '#7B61C9', 'tiktok-ads' => '#1c2116', 'google' => '#3F9A6B', 'instagram' => '#C85A8E', 'facebook' => '#4867AA', 'tiktok' => '#444', 'whatsapp' => '#25A35A', 'maps' => '#D08A2E', 'campaign' => '#A8823F', 'referral' => '#8E9A6B', 'direct' => '#B7AE9A'];
    $rangeLabel = $ranges[$range] ?? '';
@endphp
<x-filament-panels::page>
@include('filament.partials-mk-style')
<div class="mk" style="display:flex;flex-direction:column;gap:22px">

  <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap">
    <div class="mk-tabs">
      @foreach ($ranges as $k => $l)
        <button type="button" wire:click="$set('range', '{{ $k }}')" class="{{ $range === (string) $k ? 'on' : '' }}">{{ $l }}</button>
      @endforeach
    </div>
    <span style="font-size:12px;opacity:.55">Tanpa bot · IP disimpan maks. 90 hari · data ±2 tahun</span>
  </div>

  {{-- HERO --}}
  <section class="mk-hero">
    <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:12px;flex-wrap:wrap;position:relative;z-index:1">
      <div>
        <div class="mk-eye" style="color:#C9A86A">Ringkasan · {{ $rangeLabel }}</div>
        <div class="mk-serif" style="font-size:30px;font-weight:600;line-height:1.15;margin-top:4px">Performa website &amp; iklan</div>
      </div>
      <div class="mk-legend" style="margin-top:8px"><span><i style="background:#8E9A6B"></i>Kunjungan</span><span><i style="background:#C9A86A"></i>Chat WhatsApp</span></div>
    </div>
    <div class="mk-kpis" style="position:relative;z-index:1">
      <div class="mk-kpi"><small>Kunjungan</small><b>{{ $n($V) }}</b><em>{!! $yoy($V, $ly->visits ?? 0) !!} vs tahun lalu</em></div>
      <div class="mk-kpi"><small>Chat WhatsApp</small><b>{{ $n($t->wa ?? 0) }}</b><em>{!! $yoy($t->wa ?? 0, $ly->wa ?? 0) !!} · konversi {{ $pct($t->wa ?? 0, $V) }}%</em></div>
      <div class="mk-kpi"><small>Jadi booking</small><b>{{ $n($t->bk ?? 0) }}</b><em>{!! $yoy($t->bk ?? 0, $ly->bk ?? 0) !!} · {{ $pct($t->bk ?? 0, $t->wa ?? 0) }}% dari chat</em></div>
      <div class="mk-kpi"><small>Nilai booking</small><b class="gold">{{ $rp($t->bk_val ?? 0) }}</b><em>{!! $yoy($t->bk_val ?? 0, $ly->bk_val ?? 0) !!} vs tahun lalu</em></div>
    </div>
    <div class="mk-trend" style="z-index:1">
      <svg viewBox="0 0 {{ $W }} {{ $H }}" preserveAspectRatio="none" aria-label="Grafik tren kunjungan dan chat">
        <defs>
          <linearGradient id="mkA" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#8E9A6B" stop-opacity=".55"/><stop offset="1" stop-color="#8E9A6B" stop-opacity="0"/></linearGradient>
          <linearGradient id="mkB" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#C9A86A" stop-opacity=".35"/><stop offset="1" stop-color="#C9A86A" stop-opacity="0"/></linearGradient>
        </defs>
        @for ($g = 1; $g <= 3; $g++)<line x1="0" x2="{{ $W }}" y1="{{ $H - 8 - $g * ($H - 30) / 3 }}" y2="{{ $H - 8 - $g * ($H - 30) / 3 }}" stroke="rgba(255,255,255,.07)" stroke-dasharray="4 6"/>@endfor
        <polygon points="0,{{ $H }} {{ $lineV }} {{ $W }},{{ $H }}" fill="url(#mkA)"/>
        <polyline points="{{ $lineV }}" fill="none" stroke="#B5C08F" stroke-width="2.5" vector-effect="non-scaling-stroke" stroke-linejoin="round"/>
        <polygon points="0,{{ $H }} {{ $lineW }} {{ $W }},{{ $H }}" fill="url(#mkB)"/>
        <polyline points="{{ $lineW }}" fill="none" stroke="#C9A86A" stroke-width="2.5" vector-effect="non-scaling-stroke" stroke-linejoin="round"/>
      </svg>
      @php $tl = collect($trend)->values(); $every = max(1, (int) ceil($tl->count() / 8)); @endphp
      <div class="mk-trend-l">@foreach ($tl as $i => $r)@if ($i % $every === 0 || $i === $tl->count() - 1)<span>{{ $r['label'] }}</span>@endif @endforeach</div>
    </div>
  </section>

  {{-- KPI cincin --}}
  <div class="mk-minis">
    <div class="mk-card mk-mini">{!! $ring($pct($t->quality ?? 0, $V)) !!}<div><small>Berkualitas</small><b>{{ $pct($t->quality ?? 0, $V) }}%</b><em>gulir ≥50% &amp; aktif ≥30 dtk</em></div></div>
    <div class="mk-card mk-mini">{!! $ring($pct($t->wa ?? 0, $V) * 5, '#A8823F') !!}<div><small>Konversi chat</small><b>{{ $pct($t->wa ?? 0, $V) }}%</b><em>kunjungan → chat WhatsApp</em></div></div>
    <div class="mk-card mk-mini">{!! $ring($pct($t->bk ?? 0, $t->wa ?? 0), '#3F9A6B') !!}<div><small>Chat → booking</small><b>{{ $pct($t->bk ?? 0, $t->wa ?? 0) }}%</b><em>ditandai di menu Asal Pelanggan</em></div></div>
    <div class="mk-card mk-mini">{!! $ring($pct($t->bounce ?? 0, $V), '#B4472E') !!}<div><small>Bounce</small><b>{{ $pct($t->bounce ?? 0, $V) }}%</b><em>gulir &lt;25% &amp; &lt;10 dtk</em></div></div>
    <div class="mk-card mk-mini">{!! $ring(min(100, ($t->avg_sec ?? 0) / 120 * 100), '#8E9A6B') !!}<div><small>Waktu aktif</small><b>{{ $dur($t->avg_sec ?? 0) }}</b><em>rata-rata gulir {{ round($t->avg_scroll ?? 0) }}% · {{ $pct($t->ret_n ?? 0, $V) }}% kembali</em></div></div>
  </div>

  {{-- Corong + Donat --}}
  <div class="mk-2">
    <div class="mk-card">
      <div class="mk-eye">Corong</div>
      <h3>Dari kunjungan sampai booking</h3>
      <p class="d">Setiap tahap menunjukkan berapa yang lanjut ke tahap berikutnya.</p>
      @php
        $steps = [['Masuk halaman', $V, '#8E9A6B'], ['Gulir 50%', $t->s50 ?? 0, '#76824f'], ['Berkualitas (≥30 dtk)', $t->quality ?? 0, '#535E33'], ['Chat WhatsApp', $t->wa ?? 0, '#A8823F'], ['Jadi booking', $t->bk ?? 0, '#2f7d52']];
        $prev = null;
      @endphp
      <div class="mk-fun">
        @foreach ($steps as [$l, $v, $c])
          @if ($prev !== null)<div class="mk-fun-d">↓ {{ min(100, $pct($v, $prev)) }}% lanjut</div>@endif
          <div class="mk-fun-s" style="width:{{ max(40, 100 - $loop->index * 14) }}%;height:52px;background:linear-gradient(135deg,{{ $c }},{{ $c }}dd)"><span>{{ $l }}</span><b>{{ $n($v) }}</b></div>
          @php $prev = $v; @endphp
        @endforeach
      </div>
    </div>
    <div style="display:flex;flex-direction:column;gap:18px">
      <div class="mk-card">
        <div class="mk-eye">Asal chat</div>
        <h3>Chat WhatsApp masuk dari mana?</h3>
        <p class="d">Iklan berbayar, organik (Google, Instagram, Maps), atau langsung.</p>
        <div class="mk-donut">
          <svg viewBox="0 0 180 180">
            <circle cx="90" cy="90" r="70" fill="none" stroke="rgba(83,94,51,.08)" stroke-width="22"/>
            @foreach ($chat as $l => $v)
              @php $len = $chatTotal ? $v / $chatTotal * $C : 0; @endphp
              @if ($len > 0)<circle cx="90" cy="90" r="70" fill="none" stroke="{{ $donutColors[$l] }}" stroke-width="22" stroke-dasharray="{{ round($len, 2) }} {{ round($C, 2) }}" stroke-dashoffset="{{ round(-$off, 2) }}" transform="rotate(-90 90 90)"/>@endif
              @php $off += $len; @endphp
            @endforeach
            <text x="90" y="88" text-anchor="middle" style="font:600 34px 'Cormorant Garamond',Georgia,serif;fill:currentColor">{{ $n($chatTotal) }}</text>
            <text x="90" y="110" text-anchor="middle" style="font:600 10px Inter,sans-serif;letter-spacing:.15em;fill:currentColor;opacity:.5">CHAT</text>
          </svg>
          <div class="mk-lg">
            @foreach ($chat as $l => $v)
              <div><i style="background:{{ $donutColors[$l] }}"></i><span>{{ $l }}<br><small style="opacity:.55">konversi {{ $pct($v, $chatVisits[$l]) }}% dari {{ $n($chatVisits[$l]) }} kunjungan</small></span><b>{{ $pct($v, $chatTotal) }}%</b></div>
            @endforeach
          </div>
        </div>
      </div>
      <div class="mk-card">
        <div class="mk-eye">Sinyal minat</div>
        <h3>Interaksi penting</h3>
        @php
          $ic = [
            'phone' => '<path d="M3 5a2 2 0 012-2h2.3a1 1 0 01.95.68l1.1 3.3a1 1 0 01-.5 1.2l-1.6.8a11 11 0 005.5 5.5l.8-1.6a1 1 0 011.2-.5l3.3 1.1a1 1 0 01.68.95V19a2 2 0 01-2 2h-1C9.7 21 3 14.3 3 6V5z"/>',
            'pin' => '<path d="M12 21s-7-6.2-7-11a7 7 0 1114 0c0 4.8-7 11-7 11z"/><circle cx="12" cy="10" r="2.5"/>',
            'heart' => '<path d="M12 20s-7-4.4-7-10a4 4 0 017-2.6A4 4 0 0119 10c0 5.6-7 10-7 10z"/>',
            'q' => '<circle cx="12" cy="12" r="9"/><path d="M9.5 9.5a2.5 2.5 0 114 2c-.9.6-1.5 1.1-1.5 2.2M12 17h.01"/>',
            'chat' => '<path d="M4 5h16v11H8l-4 4V5z"/>',
            'tap' => '<path d="M9 11V5a2 2 0 114 0v5l4.5.9a2 2 0 011.6 2.3L18 19a2 2 0 01-2 1.6H11a2 2 0 01-1.6-.8L5.6 15a1.5 1.5 0 012.3-1.9L9 14"/>',
          ];
          $tiles = [['phone', 'Klik telepon', $t->phone ?? 0], ['pin', 'Petunjuk arah', $t->dir ?? 0], ['heart', 'Klik IG / TikTok', $t->social ?? 0], ['q', 'Buka FAQ', $t->faq ?? 0], ['chat', 'Sapaan admin tampil', $t->hi ?? 0], ['tap', 'Chat setelah sapaan', ($t->hi_wa ?? 0)]];
        @endphp
        <div class="mk-tiles" style="margin-top:12px">
          @foreach ($tiles as [$k, $l, $v])
            <div class="mk-tile"><div class="ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">{!! $ic[$k] !!}</svg></div><div><span>{{ $l }}</span><b>{{ $n($v) }}</b></div></div>
          @endforeach
        </div>
      </div>
    </div>
  </div>

  {{-- Biaya iklan → hasil (Meta API + Google Script) --}}
  <div class="mk-card">
    <div class="mk-eye">Biaya iklan</div>
    <h3>Biaya iklan dan hasilnya</h3>
    @if (empty($spend['platforms']))
      <p class="d" style="margin:0">Belum ada data biaya. Sambungkan di <a href="{{ \App\Filament\Pages\AdSettings::getUrl() }}" style="text-decoration:underline;font-weight:600">Setup Iklan</a> › tab Meta Ads / Google Ads › bagian 4. Setelah itu biaya per chat, per booking, dan ROAS dihitung otomatis.</p>
    @else
    <p class="d">Biaya dari Meta & Google, hasil dari sistem. Chat = klik WA di website + chat dari iklan WhatsApp. ROAS = omzet ÷ biaya.</p>
    @php $cols = fn ($r) => [$rp($r['biaya_rp']), $n($r['klik']), $n($r['chat_wa_web'] + $r['chat_dari_iklan_wa']), $n($r['booking']), $r['omzet_rp'] ? $rp($r['omzet_rp']) : '–', $r['biaya_per_chat_rp'] !== null ? $rp($r['biaya_per_chat_rp']) : '–', $r['biaya_per_booking_rp'] !== null ? $rp($r['biaya_per_booking_rp']) : '–', $r['roas'] !== null ? number_format($r['roas'], 1, ',', '.').'×' : '–']; @endphp
    <div class="mk-tw"><table>
      <tr><th>Platform</th><th class="r">Biaya</th><th class="r">Klik</th><th class="r">Chat</th><th class="r">Booking</th><th class="r">Omzet</th><th class="r">Biaya/chat</th><th class="r">Biaya/booking</th><th class="r">ROAS</th></tr>
      @foreach ($spend['platforms'] as $r)
        <tr><td><b>{{ $r['nama'] }}</b></td>@foreach ($cols($r) as $i => $c)<td class="r">{!! $i === 7 && $r['roas'] !== null ? '<b style="color:'.($r['roas'] >= 1 ? '#3F9A6B' : '#B4472E').'">'.e($c).'</b>' : e($c) !!}</td>@endforeach</tr>
      @endforeach
    </table></div>
    <details style="margin-top:14px"><summary style="cursor:pointer;font-size:12.5px;font-weight:600;opacity:.7">Per kampanye ({{ count($spend['campaigns']) }})</summary>
    <div class="mk-tw" style="margin-top:10px"><table>
      <tr><th>Kampanye</th><th class="r">Biaya</th><th class="r">Klik</th><th class="r">Chat</th><th class="r">Booking</th><th class="r">Omzet</th><th class="r">Biaya/chat</th><th class="r">Biaya/booking</th><th class="r">ROAS</th></tr>
      @foreach ($spend['campaigns'] as $r)
        <tr><td><b>{{ $r['nama'] }}</b><br><small style="opacity:.6">{{ $r['platform'] }}{{ $r['cocok_utm'] ? '' : ' · UTM belum cocok' }}</small></td>@foreach ($cols($r) as $c)<td class="r">{{ $c }}</td>@endforeach</tr>
      @endforeach
    </table></div>
    <p class="d" style="margin-top:8px">"UTM belum cocok" = kunjungan dari kampanye ini belum terbaca. Pakai parameter link dari Panduan iklan agar nama kampanye ikut terbawa.</p>
    </details>
    @endif
  </div>

  {{-- Peringkat sumber --}}
  <div class="mk-card">
    <div class="mk-eye">Sumber trafik</div>
    <h3>Sumber mana yang paling menghasilkan?</h3>
    <p class="d">Panjang batang = jumlah kunjungan. Bandingkan konversi dan nilai booking antar sumber.</p>
    @if ($channels->isEmpty())<p class="d" style="margin:0">Belum ada data.</p>@else
    @php $mxv = max(1, $channels->max('visits')); @endphp
    <div class="mk-rank">
      <div class="mk-rank-r mk-rank-h"><span>Sumber</span><span>Kunjungan</span><span style="text-align:right">Chat</span><span style="text-align:right">Konversi</span><span style="text-align:right">Booking</span></div>
      @foreach ($channels as $r)
        @php $col = $chColors[$r->k] ?? '#8E9A6B'; @endphp
        <div class="mk-rank-r">
          <span><i class="dot" style="background:{{ $col }}"></i><b>{{ $r->label }}</b></span>
          <span style="display:flex;align-items:center;gap:10px"><span class="bar" style="flex:1"><i style="width:{{ max(2, $r->visits / $mxv * 100) }}%;background:linear-gradient(90deg,{{ $col }},{{ $col }}99)"></i></span><span style="min-width:44px;text-align:right;opacity:.7">{{ $n($r->visits) }}</span></span>
          <span style="text-align:right"><b>{{ $n($r->wa) }}</b></span>
          <span style="text-align:right"><span class="mk-chip {{ $pct($r->wa, $r->visits) >= $pct($t->wa ?? 0, $V) ? 'up' : '' }}">{{ $pct($r->wa, $r->visits) }}%</span></span>
          <span style="text-align:right">{{ $r->bk ? $n($r->bk).' · '.$rp($r->bk_val) : '–' }}</span>
        </div>
      @endforeach
    </div>
    <details style="margin-top:16px"><summary style="cursor:pointer;font-size:12.5px;font-weight:600;opacity:.7">Lihat corong lengkap per sumber</summary>
    <div class="mk-tw" style="margin-top:10px"><table>
      <tr><th>Sumber</th><th class="r">Kunjungan</th><th class="r">Gulir 25%</th><th class="r">50%</th><th class="r">75%</th><th class="r">100%</th><th class="r">Berkualitas</th><th class="r">Waktu aktif</th><th class="r">Bounce</th><th class="r">Chat WA</th><th class="r">Konversi</th><th class="r">Booking</th><th class="r">Nilai</th></tr>
      @foreach ($channels as $r)
        <tr><td><b>{{ $r->label }}</b></td><td class="r">{{ $n($r->visits) }}</td><td class="r">{{ $pct($r->s25, $r->visits) }}%</td><td class="r">{{ $pct($r->s50, $r->visits) }}%</td><td class="r">{{ $pct($r->s75, $r->visits) }}%</td><td class="r">{{ $pct($r->s100, $r->visits) }}%</td><td class="r">{{ $pct($r->quality, $r->visits) }}%</td><td class="r">{{ $dur($r->avg_sec) }}</td><td class="r">{{ $pct($r->bounce, $r->visits) }}%</td><td class="r"><b>{{ $n($r->wa) }}</b></td><td class="r"><b style="color:#535E33">{{ $pct($r->wa, $r->visits) }}%</b></td><td class="r"><b>{{ $n($r->bk) }}</b></td><td class="r">{{ $r->bk_val ? 'Rp '.$n($r->bk_val) : '–' }}</td></tr>
      @endforeach
    </table></div>
    </details>
    @endif
  </div>

  <details class="mk-more"><summary>Lihat detail lengkap (kampanye, perangkat, lokasi, jam, per bulan)</summary>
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
    <div class="mk-eye">Lokasi</div>
    <h3>Perkiraan lokasi pengunjung</h3>
    <p class="d">Dari alamat IP. Internet HP sering tercatat di kota pusat operator (mis. Jakarta), jadi anggap sebagai perkiraan. Pakai untuk menyetel target lokasi iklan.</p>
    @if ($locations->isEmpty())<p class="d" style="margin:0">Belum ada data.</p>@else
    <div class="mk-tw"><table>
      <tr><th>Lokasi</th><th class="r">Kunjungan</th><th class="r">Berkualitas</th><th class="r">Chat WA</th><th class="r">Konversi</th><th class="r">Booking</th></tr>
      @php $mxl = max(1, $locations->max('visits')); @endphp
      @foreach ($locations as $r)
        <tr><td style="min-width:260px"><b>{{ $r->label }}</b><div class="mk-rank-r" style="display:block;margin-top:6px"><span class="bar" style="display:block;max-width:260px"><i style="width:{{ max(2, $r->visits / $mxl * 100) }}%;background:linear-gradient(90deg,#535E33,#8E9A6B)"></i></span></div></td><td class="r">{{ $n($r->visits) }}</td><td class="r">{{ $pct($r->quality, $r->visits) }}%</td><td class="r"><b>{{ $n($r->wa) }}</b></td><td class="r"><b style="color:#535E33">{{ $pct($r->wa, $r->visits) }}%</b></td><td class="r">{{ $n($r->bk) }}</td></tr>
      @endforeach
    </table></div>
    @endif
  </div>

  <div class="mk-card">
    <div class="mk-eye" style="color:#b4472e">Keamanan iklan</div>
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
      <div class="mk-eye">Konten</div>
      <h3>Bagian yang dilihat</h3>
      <p class="d">Persentase kunjungan yang melihat tiap bagian halaman.</p>
      @foreach ($sections as $l => $v)
        @php $w = $pct($v, $V); @endphp
        <div class="mk-bar {{ $w < 35 ? 'lt' : '' }}"><i style="width:{{ max($w, 0.5) }}%"></i><span><span>{{ $l }}</span><b>{{ $w }}%</b></span></div>
      @endforeach
    </div>
    <div class="mk-card">
      <div class="mk-eye">Waktu</div>
      <h3>Jam klik WhatsApp</h3>
      <p class="d">Jam paling ramai calon pelanggan menghubungi. Pakai untuk jadwal iklan & jam jaga admin.</p>
      @php $mx = max(1, $hours->max() ?? 1); @endphp
      <div class="mk-hr">@for ($h = 0; $h < 24; $h++)<div class="{{ ($hours[$h] ?? 0) === $mx && $mx > 1 ? 'pk' : '' }}" title="{{ $h }}:00 · {{ $hours[$h] ?? 0 }} klik" style="height:{{ round(($hours[$h] ?? 0) / $mx * 100) }}%"></div>@endfor</div>
      <div class="mk-hr-l">@for ($h = 0; $h < 24; $h++)<span>{{ $h % 3 === 0 ? $h : '' }}</span>@endfor</div>
    </div>
  </div>

  <div class="mk-card">
    <div class="mk-eye">Tahun ke tahun</div>
    <h3>Per bulan: tahun ini vs tahun lalu</h3>
    <p class="d">Chat WhatsApp 12 bulan terakhir dibandingkan bulan yang sama tahun sebelumnya. Data disimpan ±2 tahun.</p>
    @php $mm = max(1, $months->max(fn ($m) => max((int) ($m->now->wa ?? 0), (int) ($m->prev->wa ?? 0)))); @endphp
    <div class="mk-legend" style="margin-bottom:4px"><span><i style="background:#D9D2C1"></i>Tahun lalu</span><span><i style="background:#535E33"></i>Tahun ini</span></div>
    <div class="mk-yoy">
      @foreach ($months->reverse() as $m)
        <div title="{{ $m->date->translatedFormat('M Y') }}: {{ (int) ($m->now->wa ?? 0) }} chat (tahun lalu {{ (int) ($m->prev->wa ?? 0) }})">
          <div class="bs"><i style="height:{{ round(($m->prev->wa ?? 0) / $mm * 100) }}%;background:#D9D2C1"></i><i style="height:{{ round(($m->now->wa ?? 0) / $mm * 100) }}%;background:linear-gradient(180deg,#8E9A6B,#535E33)"></i></div>
          <span>{{ $m->date->translatedFormat('M') }}</span>
        </div>
      @endforeach
    </div>
    <details style="margin-top:14px"><summary style="cursor:pointer;font-size:12.5px;font-weight:600;opacity:.7">Lihat tabel per bulan</summary>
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
    </details>
  </div>

  <div class="mk-card">
    <div class="mk-eye">Harian</div>
    <h3>Per hari</h3>
    @if ($daily->isEmpty())<p class="d" style="margin:0">Belum ada data.</p>@else
    <details><summary style="cursor:pointer;font-size:12.5px;font-weight:600;opacity:.7">Lihat tabel per hari (31 hari terakhir dalam periode)</summary>
    <div class="mk-tw"><table>
      <tr><th>Tanggal</th><th class="r">Kunjungan</th><th class="r">Pengunjung</th><th class="r">Gulir 50%</th><th class="r">Berkualitas</th><th class="r">Klik WA</th><th class="r">Konversi</th></tr>
      @foreach ($daily as $r)
        <tr><td>{{ \Illuminate\Support\Carbon::parse($r->k)->translatedFormat('D, d M Y') }}</td><td class="r">{{ $n($r->visits) }}</td><td class="r">{{ $n($r->visitors) }}</td><td class="r">{{ $pct($r->s50, $r->visits) }}%</td><td class="r">{{ $pct($r->quality, $r->visits) }}%</td><td class="r"><b>{{ $n($r->wa) }}</b></td><td class="r">{{ $pct($r->wa, $r->visits) }}%</td></tr>
      @endforeach
    </table></div></details>
    @endif
  </div>

  <div class="mk-card">
    <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:12px;flex-wrap:wrap">
      <div><div class="mk-eye">Bulanan</div><h3>Per bulan: Januari – Desember {{ $year }}</h3>
      <p class="d">Semua bulan dalam satu tahun. Tidak terpengaruh pilihan periode di atas.</p></div>
      @if (count($years) > 1)
        <select wire:model.live="year" style="border:1px solid rgba(83,94,51,.25);border-radius:10px;padding:6px 30px 6px 12px;font-size:13px;background-color:transparent">
          @foreach ($years as $y)<option value="{{ $y }}">{{ $y }}</option>@endforeach
        </select>
      @endif
    </div>
    <div class="mk-tw"><table>
      <tr><th>Bulan</th><th class="r">Kunjungan</th><th class="r">Pengunjung</th><th class="r">Gulir 50%</th><th class="r">Berkualitas</th><th class="r">Klik WA</th><th class="r">Konversi</th><th class="r">Booking</th><th class="r">Nilai booking</th></tr>
      @foreach ($yearMonths as $m)
        @php $r = $m->r; @endphp
        <tr style="{{ $m->future ? 'opacity:.4' : '' }}">
          <td><b>{{ $m->date->translatedFormat('F') }}</b></td>
          @if ($m->future)<td class="r" colspan="8" style="text-align:right">belum berjalan</td>
          @else
          <td class="r">{{ $n($r->visits ?? 0) }}</td><td class="r">{{ $n($r->visitors ?? 0) }}</td>
          <td class="r">{{ ($r->visits ?? 0) ? $pct($r->s50, $r->visits).'%' : '–' }}</td><td class="r">{{ ($r->visits ?? 0) ? $pct($r->quality, $r->visits).'%' : '–' }}</td>
          <td class="r"><b>{{ $n($r->wa ?? 0) }}</b></td><td class="r">{{ ($r->visits ?? 0) ? $pct($r->wa, $r->visits).'%' : '–' }}</td>
          <td class="r"><b>{{ $n($r->bk ?? 0) }}</b></td><td class="r">{{ ($r->bk_val ?? 0) ? 'Rp '.$n($r->bk_val) : '–' }}</td>
          @endif
        </tr>
      @endforeach
      <tr style="border-top:2px solid rgba(83,94,51,.3)">
        <td><b>Total {{ $year }}</b></td><td class="r"><b>{{ $n($yearTotal->visits ?? 0) }}</b></td><td class="r"><b>{{ $n($yearTotal->visitors ?? 0) }}</b></td>
        <td class="r">{{ ($yearTotal->visits ?? 0) ? $pct($yearTotal->s50, $yearTotal->visits).'%' : '–' }}</td><td class="r">{{ ($yearTotal->visits ?? 0) ? $pct($yearTotal->quality, $yearTotal->visits).'%' : '–' }}</td>
        <td class="r"><b>{{ $n($yearTotal->wa ?? 0) }}</b></td><td class="r">{{ ($yearTotal->visits ?? 0) ? $pct($yearTotal->wa, $yearTotal->visits).'%' : '–' }}</td>
        <td class="r"><b>{{ $n($yearTotal->bk ?? 0) }}</b></td><td class="r"><b>{{ ($yearTotal->bk_val ?? 0) ? 'Rp '.$n($yearTotal->bk_val) : '–' }}</b></td>
      </tr>
    </table></div>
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
    <h3>Event yang dikirim ke platform iklan (otomatis, jika ID diisi di Iklan › Setup Iklan)</h3>
    <ul style="margin:8px 0 0;padding-left:18px">
      <li><b>Konversi utama:</b> klik WhatsApp → Meta <code>Contact</code> (+ server API), Google <code>generate_lead</code> + konversi Google Ads. Pesan WhatsApp membawa <b>kode web</b> (mis. MK-7F3K2) untuk dicocokkan di menu Asal Pelanggan.</li>
      <li><b>Booking</b> (ditandai di menu Asal Pelanggan) → Meta <code>Purchase</code> + nilai rupiah lewat server API, dan Google Ads lewat link upload otomatis harian (konversi offline dari GCLID).</li>
      <li><b>Kunjungan berkualitas</b> (gulir ≥50% &amp; aktif ≥30 dtk) → Meta <code>QualityVisit</code>, GA4 <code>quality_visit</code>. Cocok sebagai konversi sekunder / audiens saat iklan masih sedikit konversi.</li>
      <li><b>Kedalaman gulir</b> 25/50/75/100% → Meta <code>ScrollDepth25…100</code>, GA4 <code>scroll_depth</code>.</li>
      <li><b>Waktu aktif</b> 30/60/120/300 dtk → Meta <code>TimeOnPage30…</code>, GA4 <code>engaged_time</code>.</li>
      <li><b>Lihat layanan</b> → Meta <code>ViewContent</code>; lihat lokasi/ulasan → <code>ViewLocation</code>/<code>ViewReviews</code>.</li>
      <li><b>Klik petunjuk arah</b> → Meta <code>FindLocation</code>; klik telepon → <code>ClickPhone</code>; juga FAQ, menu, sapaan → GA4/GTM.</li>
    </ul>
  </div>
  </details>
</div>
</x-filament-panels::page>

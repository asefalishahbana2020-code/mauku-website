<x-filament-panels::page>
<style>
.fn{display:grid;gap:18px}
.fn-card{background:rgba(255,255,255,.9);border-radius:20px;box-shadow:var(--mk-shadow);border:1px solid var(--mk-line);padding:20px}
.dark .fn-card{background:rgba(255,255,255,.04)}
.fn-eye{font-size:.68rem;letter-spacing:.16em;text-transform:uppercase;font-weight:700;color:var(--mk-gold2)}
.fn-h{font-family:var(--mk-serif);font-size:1.3rem;font-weight:600;margin:2px 0 4px}
.fn-sub{opacity:.75;font-size:.88rem}
.fn-row{display:grid;grid-template-columns:minmax(0,1fr) 340px minmax(0,1.3fr);gap:16px;align-items:center}
.fn-chips{display:flex;flex-wrap:wrap;gap:6px;justify-content:flex-end}
.fn-chip{border:1.5px solid var(--c);color:var(--c);border-radius:999px;padding:4px 11px;font-size:.8rem;font-weight:700;background:#fff}
a.fn-chip:hover{background:var(--c);color:#fff}
.fn-shape{background:var(--c);color:#fff;min-height:132px;display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center;padding:10px 26px}
.fn-shape b{font-family:var(--mk-serif);font-size:1.9rem;line-height:1}
.fn-shape small{font-size:.72rem;font-weight:800;letter-spacing:.14em}
.fn-shape span{font-size:.8rem;opacity:.9;margin-top:4px}
.fn-mets{display:grid;grid-template-columns:repeat(auto-fit,minmax(130px,1fr));gap:8px}
.fn-met{border:1px solid var(--mk-line);border-radius:14px;padding:10px 12px;background:rgba(255,255,255,.7)}
.dark .fn-met{background:rgba(255,255,255,.03)}
.fn-met small{display:block;opacity:.75;font-size:.74rem;line-height:1.3}
.fn-met b{display:block;font-size:1.3rem;line-height:1.2;color:var(--c)}
.fn-bar{height:5px;border-radius:5px;background:rgba(0,0,0,.08);overflow:hidden;margin:5px 0 3px}
.fn-bar i{display:block;height:100%;background:var(--c)}
.fn-ok{color:#2f8f5b;font-weight:700}
.fn-rule{font-size:.8rem;margin-top:6px;opacity:.85}
.fn-mix{display:grid;grid-template-columns:130px 1fr;gap:6px 12px;align-items:center;margin-top:10px;font-size:.84rem}
.fn-stack{display:flex;height:26px;border-radius:8px;overflow:hidden;font-size:.74rem;font-weight:800;color:#fff;background:rgba(0,0,0,.06)}
.fn-stack div{display:flex;align-items:center;padding-left:8px;white-space:nowrap;overflow:hidden}
.fn-warn{border-color:rgba(201,168,106,.55);background:rgba(201,168,106,.1)}
@media (max-width:900px){.fn-row{grid-template-columns:1fr}.fn-chips{justify-content:flex-start}.fn-shape{clip-path:none!important;border-radius:16px;min-height:96px;order:-1}}
</style>
<div class="fn">
  <div class="fn-card {{ $localPct !== null && $localPct < 60 ? 'fn-warn' : '' }}">
    <div class="fn-eye">Orientasi</div>
    <div class="fn-h">Akuisisi pelanggan lokal {{ $city }}</div>
    <div class="fn-sub">
      Semua konten, KOL, artikel dan iklan diarahkan ke calon pelanggan di {{ $city }} dan sekitarnya. AI menulis sesuai tahap funnel masing-masing.
      @if ($localPct !== null)
        <b>{{ $localPct }}%</b> pengunjung website 30 hari ini dari {{ $city }} ({{ number_format($visitors, 0, ',', '.') }} pengunjung).
        @if ($localPct < 60) Masih banyak dari luar kota: perketat lokasi iklan & pilih KOL lokal. @endif
      @endif
      @unless ($custom) Target memakai angka awal 1 Outlet; ubah lewat "Atur target". @endunless
    </div>
  </div>

  <div class="fn-card">
    <div class="fn-eye">30 hari terakhir · aktual vs target</div>
    <div class="fn-h">Corong pelanggan</div>
    <div style="display:grid;gap:10px;margin-top:12px">
      @php $clip = ['tofu' => 'polygon(0 0,100% 0,94% 100%,6% 100%)', 'mofu' => 'polygon(6% 0,94% 0,88% 100%,12% 100%)', 'bofu' => 'polygon(12% 0,88% 0,82% 100%,18% 100%)', 'loyal' => 'polygon(18% 0,82% 0,76% 100%,24% 100%)']; $i = 0; @endphp
      @foreach ($stages as $key => $s)
        @php $i++; @endphp
        <div class="fn-row" style="--c:{{ $s['color'] }}">
          <div class="fn-chips">
            @foreach ($s['channels'] as $ch)
              @if ($ch['url'])<a class="fn-chip" href="{{ $ch['url'] }}">{{ $ch['label'] }}</a>@else<span class="fn-chip">{{ $ch['label'] }}</span>@endif
            @endforeach
          </div>
          <div class="fn-shape" style="clip-path:{{ $clip[$key] }}">
            <small>{{ $i }} · {{ strtoupper($key) }}</small>
            <b>{{ $s['short'] }}</b>
            <span>{{ $s['goal'] }}</span>
          </div>
          <div>
            <div class="fn-mets">
              @foreach ($s['metrics'] as $mt)
                <div class="fn-met">
                  <small>{{ $mt['label'] }}</small>
                  <b>{{ $mt['value'] }}</b>
                  @if ($mt['target'])
                    <div class="fn-bar"><i style="width:{{ $mt['pct'] ?? 0 }}%"></i></div>
                    <small>Target {{ $mt['target'] }}@if($mt['pct'] !== null) · @if($mt['done'])<span class="fn-ok">tercapai ✓</span>@else{{ $mt['pct'] }}%@endif @endif</small>
                  @endif
                  @if ($mt['note'])<small style="color:#b45309">{{ $mt['note'] }}</small>@endif
                </div>
              @endforeach
            </div>
            <div class="fn-rule"><b style="color:{{ $s['color'] }}">Isi konten:</b> {{ $s['rule'] }}@if($s['content'] !== null) · {{ $s['content'] }} konten bulan ini @endif</div>
          </div>
        </div>
      @endforeach
    </div>
  </div>

  <div class="fn-card">
    <div class="fn-eye">Anggaran per bulan</div>
    <div class="fn-h">Rencana biaya per tahap: Rp {{ number_format($budgetTotal, 0, ',', '.') }}</div>
    <div class="fn-sub">Perkiraan ideal 1 Outlet, bisa diubah di "Atur anggaran". Aktual = belanja iklan + biaya KOL 30 hari terakhir.
      @if ($perBooking) Rencana ini setara ±Rp {{ number_format($perBooking, 0, ',', '.') }} per booking target dan ±Rp {{ number_format($perChat, 0, ',', '.') }} per chat target. @endif</div>
    <div style="overflow-x:auto;margin-top:12px">
      <table style="width:100%;border-collapse:collapse;font-size:.85rem">
        <thead><tr style="text-align:left;opacity:.75"><th style="padding:6px 8px">Tahap</th><th style="padding:6px 8px">Kanal</th><th style="padding:6px 8px;text-align:right">Rencana / bulan</th><th style="padding:6px 8px">Keterangan</th></tr></thead>
        <tbody>
        @foreach ($budget as $key => $b)
          @foreach ($b['items'] as $it)
            <tr style="border-top:1px solid var(--mk-line)">
              <td style="padding:6px 8px;font-weight:800;color:{{ $stages[$key]['color'] }}">@if($loop->first){{ strtoupper($key) }}@endif</td>
              <td style="padding:6px 8px">{{ $it['label'] }}</td>
              <td style="padding:6px 8px;text-align:right;white-space:nowrap">
                @if ($it['amount'] === null)<span style="color:#b45309">belum diisi</span>
                @elseif ($it['free'])<span class="fn-ok">Gratis</span>
                @else Rp {{ number_format($it['amount'], 0, ',', '.') }}@endif
              </td>
              <td style="padding:6px 8px;opacity:.75">{{ $it['note'] }}</td>
            </tr>
          @endforeach
          <tr style="background:rgba(0,0,0,.03)">
            <td></td><td style="padding:6px 8px;font-weight:700">Subtotal {{ strtoupper($key) }}</td>
            <td style="padding:6px 8px;text-align:right;font-weight:800;white-space:nowrap">{{ $b['total'] ? 'Rp '.number_format($b['total'], 0, ',', '.') : 'Gratis' }}</td>
            <td style="padding:6px 8px">@if($b['actual'] !== null)Aktual 30 hari: <b>Rp {{ number_format($b['actual'], 0, ',', '.') }}</b>@if($b['total'] && $b['actual'] > $b['total']) <span style="color:#b45309">· melebihi rencana</span>@endif @endif</td>
          </tr>
        @endforeach
        </tbody>
      </table>
    </div>
  </div>

  <div class="fn-card">
    <div class="fn-eye">Pembagian 30 hari terakhir</div>
    <div class="fn-h">Semua tahap harus terisi</div>
    <div class="fn-sub">Konten = artikel + posting KOL + postingan Google Maps. Jadwal artikel otomatis mengisi tahap yang paling kurang.</div>
    @php $col = ['tofu' => '#2E5A7A', 'mofu' => '#8A5A12', 'bofu' => '#2F4A3A']; @endphp
    <div class="fn-mix">
      <b>Konten ideal</b>
      <div class="fn-stack">@foreach ($idealContent as $k => $v)<div style="width:{{ $v }}%;background:{{ $col[$k] }}">{{ strtoupper($k) }} {{ $v }}%</div>@endforeach</div>
      <b>Konten aktual</b>
      <div class="fn-stack">@forelse (array_filter($contentPct) as $k => $v)<div style="width:{{ $v }}%;background:{{ $col[$k] }}">{{ strtoupper($k) }} {{ $v }}%</div>@empty<div style="color:#555">Belum ada konten 30 hari ini</div>@endforelse</div>
      <b>Iklan ideal</b>
      <div class="fn-stack">@foreach (array_filter($idealAds) as $k => $v)<div style="width:{{ $v }}%;background:{{ $col[$k] }}">{{ strtoupper($k) }} {{ $v }}%</div>@endforeach</div>
      <b>Iklan aktual</b>
      <div class="fn-stack">@forelse (array_filter($adPct) as $k => $v)<div style="width:{{ $v }}%;background:{{ $col[$k] }}">{{ strtoupper($k) }} {{ $v }}%</div>@empty<div style="color:#555">{{ $adTotal ? 'Kampanye belum berlabel' : 'Belum ada data belanja iklan' }}</div>@endforelse</div>
    </div>
    <p class="fn-sub" style="margin-top:10px">
      Rincian: artikel TOFU {{ $detail['artikel']['tofu'] }} · MOFU {{ $detail['artikel']['mofu'] }} · BOFU {{ $detail['artikel']['bofu'] }};
      KOL TOFU {{ $detail['kol']['tofu'] }} · MOFU {{ $detail['kol']['mofu'] }} · BOFU {{ $detail['kol']['bofu'] }};
      Maps (MOFU) {{ $detail['maps']['mofu'] }}.
    </p>
    @if ($unlabeled)
      <p style="margin-top:8px;color:#b45309;font-size:.86rem">⚠ Kampanye iklan belum ada tahapnya: {{ implode(', ', array_slice($unlabeled, 0, 5)) }}. Tambahkan kata <b>TOFU</b>, <b>MOFU</b>, atau <b>BOFU</b> di nama kampanye (di Meta/Google Ads), sistem membacanya otomatis.</p>
    @endif
  </div>
</div>
</x-filament-panels::page>

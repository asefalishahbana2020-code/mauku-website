<x-filament-widgets::widget>
<style>
.sh{display:grid;gap:18px}
.sh-card{background:rgba(255,255,255,.9);border-radius:20px;box-shadow:var(--mk-shadow);border:1px solid var(--mk-line);padding:22px}
.dark .sh-card{background:rgba(255,255,255,.04)}
.dark .sh-eye,.dark .sh-opt{color:#e2c98f}
.sh-hi{font-family:var(--mk-serif);font-size:1.7rem;font-weight:600;line-height:1.15}
.sh-sub{opacity:.7;font-size:.92rem;margin-top:4px}
.sh-eye{font-size:.68rem;letter-spacing:.16em;text-transform:uppercase;font-weight:700;color:var(--mk-gold2)}
.sh-h{font-family:var(--mk-serif);font-size:1.35rem;font-weight:600;margin:2px 0 4px}
.sh-bar{height:8px;border-radius:9px;background:rgba(83,94,51,.12);overflow:hidden;margin:12px 0 6px}
.sh-bar i{display:block;height:100%;background:linear-gradient(90deg,var(--mk-sage),var(--mk-olive));border-radius:9px}
.sh-steps{list-style:none;margin:14px 0 0;padding:0;display:grid;gap:10px}
.sh-step{display:flex;gap:12px;align-items:flex-start;padding:12px;border-radius:14px;border:1px solid var(--mk-line)}
.sh-step.ok{background:rgba(47,143,91,.06)}
.sh-dot{flex:none;width:26px;height:26px;border-radius:50%;display:grid;place-items:center;font-size:.8rem;font-weight:700;background:rgba(83,94,51,.1);color:var(--mk-olive)}
.sh-step.ok .sh-dot{background:#2f8f5b;color:#fff}
.sh-step b{display:block;font-size:.95rem}
.sh-step small{display:block;opacity:.7;font-size:.83rem;margin-top:2px}
.sh-step .sh-go{margin-left:auto;flex:none;align-self:center;font-size:.82rem;font-weight:600;padding:7px 12px;border-radius:10px;background:var(--mk-olive);color:#fff;white-space:nowrap}
.sh-opt{font-size:.68rem;font-weight:600;padding:1px 7px;border-radius:9px;background:rgba(201,168,106,.2);color:var(--mk-gold2);margin-left:6px}
.sh-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:12px;margin-top:12px}
.sh-task{display:flex;gap:12px;padding:14px;border-radius:16px;border:1px solid var(--mk-line);transition:.2s;background:rgba(246,243,236,.5)}
.dark .sh-task{background:rgba(255,255,255,.03)}
.sh-task:hover{border-color:var(--mk-gold);transform:translateY(-1px)}
.sh-task .ic{flex:none;width:38px;height:38px;border-radius:12px;display:grid;place-items:center;background:rgba(83,94,51,.1);color:var(--mk-olive)}
.sh-task b{display:block;font-size:.93rem}
.sh-task small{display:block;opacity:.7;font-size:.8rem;margin-top:2px;line-height:1.35}
.sh details summary{cursor:pointer;list-style:none;display:flex;justify-content:space-between;align-items:center;gap:10px}
.sh details summary::-webkit-details-marker{display:none}
.sh details summary:after{content:"+";font-size:1.4rem;color:var(--mk-olive)}
.sh details[open] summary:after{content:"–"}
.sh-gl{display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:4px 22px;margin-top:12px}
.sh-gl div{padding:9px 0;border-bottom:1px solid var(--mk-line);font-size:.86rem}
.sh-gl dt{font-weight:700}
.sh-gl dd{margin:2px 0 0;opacity:.75}
.sh-step>div{flex:1;min-width:0}
@media (max-width:640px){.sh-card{padding:16px}.sh-step{display:grid;grid-template-columns:26px 1fr;column-gap:12px}.sh-step .sh-go{grid-column:2;justify-self:start;margin:10px 0 0}}
</style>
<div class="sh">
  <div class="sh-card">
    <div class="sh-hi">Halo, {{ $name }} 👋</div>
    <div class="sh-sub">Ini ruang kendali website Mauku. Pilih apa yang ingin Bapak lakukan di bawah, atau pilih dari menu (di HP: tombol ☰ kiri atas).</div>

    @if ($done < $total)
      <div style="margin-top:18px">
        <div class="sh-eye">Mulai di sini</div>
        <div class="sh-h">Persiapan website: {{ $done }} dari {{ $total }} selesai</div>
        <div class="sh-bar"><i style="width:{{ round($done / max($total,1) * 100) }}%"></i></div>
        <ol class="sh-steps">
          @foreach ($steps as $i => $s)
            <li class="sh-step {{ $s['done'] ? 'ok' : '' }}">
              <span class="sh-dot">{!! $s['done'] ? '✓' : $i + 1 !!}</span>
              <div><b>{{ $s['title'] }}@if(!empty($s['optional']))<span class="sh-opt">opsional</span>@endif</b><small>{{ $s['why'] }}</small></div>
              @unless ($s['done'])<a class="sh-go" href="{{ $s['url'] }}">{{ $s['btn'] }} →</a>@endunless
            </li>
          @endforeach
        </ol>
      </div>
    @else
      <details style="margin-top:14px">
        <summary><span class="sh-eye" style="color:#2f8f5b">✓ Persiapan website lengkap</span></summary>
        <ol class="sh-steps">
          @foreach ($steps as $i => $s)
            <li class="sh-step {{ $s['done'] ? 'ok' : '' }}"><span class="sh-dot">{!! $s['done'] ? '✓' : $i + 1 !!}</span>
              <div><b>{{ $s['title'] }}</b><small>{{ $s['why'] }}</small></div>
              @unless ($s['done'])<a class="sh-go" href="{{ $s['url'] }}">{{ $s['btn'] }} →</a>@endunless</li>
          @endforeach
        </ol>
      </details>
    @endif
  </div>

  <div class="sh-card">
    <div class="sh-eye">Jalan pintas</div>
    <div class="sh-h">Mau apa hari ini?</div>
    <div class="sh-grid">
      @foreach ($tasks as $t)
        <a class="sh-task" href="{{ $t['url'] }}">
          <span class="ic"><x-filament::icon :icon="$t['icon']" class="h-5 w-5" /></span>
          <span><b>{{ $t['title'] }}</b><small>{{ $t['text'] }}</small></span>
        </a>
      @endforeach
    </div>
  </div>

  <div class="sh-card">
    <details>
      <summary><span><span class="sh-eye">Bantuan</span><span class="sh-h" style="display:block">Kamus istilah</span><span class="sh-sub" style="display:block">Arti singkat kata-kata yang muncul di admin.</span></span></summary>
      <dl class="sh-gl">
        @foreach ($glossary as $k => $v)
          <div><dt>{{ $k }}</dt><dd>{{ $v }}</dd></div>
        @endforeach
      </dl>
    </details>
  </div>
</div>
</x-filament-widgets::widget>

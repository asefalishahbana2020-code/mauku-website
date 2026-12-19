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
.sh-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(190px,1fr));gap:10px;margin-top:12px}
.sh-task{display:flex;align-items:center;gap:12px;padding:10px 12px;border-radius:16px;border:1px solid var(--mk-line);transition:.2s;background:rgba(246,243,236,.5)}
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
.sh-setup .ic{position:relative}
.sh-badge{position:absolute;top:-6px;right:-6px;min-width:18px;height:18px;padding:0 4px;border-radius:9px;display:grid;place-items:center;font-size:.66rem;font-weight:700;background:#fff;color:var(--mk-olive);border:1px solid var(--mk-line)}
.sh-setup.ok{background:rgba(47,143,91,.07);border-color:rgba(47,143,91,.25)}
.sh-setup.ok .ic{background:rgba(47,143,91,.14);color:#2f8f5b}
.sh-setup.ok .sh-badge{background:#2f8f5b;color:#fff;border-color:#2f8f5b}
.sh-setup.ok small{color:#2f8f5b;opacity:1}
.sh-setup.todo{border-color:rgba(201,168,106,.55)}
.sh-setup.todo small{color:var(--mk-gold2);opacity:1;font-weight:600}
.dark .sh-badge{background:#222}
@media (max-width:640px){.sh-grid{grid-template-columns:1fr 1fr;gap:8px}.sh-task{flex-direction:column;align-items:flex-start;gap:8px;padding:10px}.sh-task .ic{width:34px;height:34px}.sh-task b{font-size:.84rem;line-height:1.25}.sh-task small{font-size:.74rem}}
</style>
<div class="sh">
  <div class="sh-card">
    <div class="sh-eye" @if($done >= $total) style="color:#2f8f5b" @endif>{{ $done >= $total ? '✓ Persiapan lengkap' : 'Mulai di sini' }}</div>
    <div class="sh-h">Persiapan website: {{ $done }} dari {{ $total }} selesai</div>
    <div class="sh-bar"><i style="width:{{ round($done / max($total,1) * 100) }}%"></i></div>
    <div class="sh-grid">
      @foreach ($steps as $i => $s)
        <a class="sh-task sh-setup {{ $s['done'] ? 'ok' : 'todo' }}" href="{{ $s['url'] }}" title="{{ $s['why'] }}">
          <span class="ic"><x-filament::icon :icon="$s['icon']" class="h-5 w-5" /><span class="sh-badge">{!! $s['done'] ? '✓' : $i + 1 !!}</span></span>
          <span><b>{{ $s['title'] }}</b><small>{{ $s['done'] ? 'Selesai' : (!empty($s['optional']) ? 'Opsional · '.$s['btn'].' →' : 'Belum · '.$s['btn'].' →') }}</small></span>
        </a>
      @endforeach
    </div>
  </div>

  <div class="sh-card">
    <div class="sh-eye">Jalan pintas</div>
    <div class="sh-h">Mau apa hari ini?</div>
    <div class="sh-grid">
      @foreach ($tasks as $t)
        <a class="sh-task" href="{{ $t['url'] }}">
          <span class="ic"><x-filament::icon :icon="$t['icon']" class="h-5 w-5" /></span>
          <span title="{{ $t['text'] }}"><b>{{ $t['title'] }}</b></span>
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

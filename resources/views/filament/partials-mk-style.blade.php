<style>
.mk{--g:#535E33;--sage:#8E9A6B;--gold:#A8823F;--gold2:#C9A86A;--ink:#1c2116;--line:rgba(83,94,51,.12);font-size:14px;color:var(--ink)}
.dark .mk{--line:rgba(255,255,255,.1);color:#ECE8DD}
.mk-serif{font-family:'Cormorant Garamond',Georgia,serif}
.mk-tabs{display:inline-flex;gap:4px;padding:5px;border-radius:999px;background:rgba(255,255,255,.75);box-shadow:0 1px 2px rgba(0,0,0,.04),inset 0 0 0 1px var(--line)}
.dark .mk-tabs{background:rgba(255,255,255,.04)}
.mk-tabs{max-width:100%;overflow-x:auto;scrollbar-width:none}
.mk-tabs button{white-space:nowrap;flex:none;padding:8px 16px;border-radius:999px;border:0;background:transparent;font-weight:600;font-size:13px;cursor:pointer;color:inherit;opacity:.7;transition:.2s}
.mk-tabs button:hover{opacity:1}
.mk-tabs button.on{background:linear-gradient(135deg,#2b3322,#1c2116);color:#F6F3EC;opacity:1;box-shadow:0 6px 16px -8px rgba(0,0,0,.6)}
.mk-card{border:1px solid var(--line);border-radius:22px;padding:22px;background:rgba(255,255,255,.88);box-shadow:0 1px 2px rgba(28,33,22,.04),0 14px 36px -18px rgba(28,33,22,.18)}
.dark .mk-card{background:rgba(255,255,255,.03)}
.mk h3{font-family:'Cormorant Garamond',Georgia,serif;font-size:22px;font-weight:600;margin:0 0 2px;letter-spacing:-.005em}
.mk p.d{margin:0 0 16px;font-size:12.5px;opacity:.6}
.mk-eye{font-size:10.5px;letter-spacing:.2em;text-transform:uppercase;font-weight:700;color:var(--gold)}
.mk-chip{display:inline-flex;align-items:center;gap:3px;padding:2px 8px;border-radius:999px;font-size:11px;font-weight:700;background:rgba(127,127,127,.12);opacity:.85}
.mk-chip.up{background:rgba(63,154,107,.14);color:#2f7d52}.mk-chip.down{background:rgba(180,71,46,.12);color:#b4472e}
/* Hero */
.mk-hero{position:relative;overflow:hidden;border-radius:26px;padding:28px 30px 18px;color:#F6F3EC;background:radial-gradient(700px 300px at 100% 0%,rgba(201,168,106,.28),transparent 60%),radial-gradient(500px 300px at 0% 100%,rgba(142,154,107,.25),transparent 60%),linear-gradient(135deg,#2e3724,#1a1f14);box-shadow:0 30px 60px -30px rgba(28,33,22,.7)}
.mk-hero::after{content:"";position:absolute;inset:0;background:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='40' height='40'%3E%3Cpath d='M0 40L40 0' stroke='rgba(255,255,255,.025)'/%3E%3C/svg%3E");pointer-events:none}
.mk-hero .mk-chip{background:rgba(255,255,255,.1);color:#F6F3EC}.mk-hero .mk-chip.up{background:rgba(120,200,150,.18);color:#a8e6c0}.mk-hero .mk-chip.down{background:rgba(240,120,90,.2);color:#ffb7a3}
.mk-kpis{display:grid;grid-template-columns:repeat(4,1fr);gap:0;margin-top:18px}
.mk-kpi{padding:4px 22px;border-left:1px solid rgba(255,255,255,.1)}.mk-kpi:first-child{padding-left:0;border-left:0}
.mk-kpi small{display:block;font-size:11px;letter-spacing:.14em;text-transform:uppercase;opacity:.6;font-weight:600}
.mk-kpi b{display:block;font-family:'Cormorant Garamond',Georgia,serif;font-size:46px;line-height:1.05;font-weight:600;margin:6px 0 6px;letter-spacing:-.01em}
.mk-kpi b.gold{color:var(--gold2)}
.mk-kpi em{font-style:normal;font-size:12px;opacity:.65}
.mk-trend{margin-top:18px;position:relative}
.mk-trend svg{width:100%;height:190px;display:block;overflow:visible}
.mk-trend-l{display:flex;justify-content:space-between;font-size:10.5px;opacity:.45;margin-top:6px}
.mk-legend{display:flex;gap:16px;font-size:12px;opacity:.8}.mk-legend i{display:inline-block;width:10px;height:10px;border-radius:3px;margin-right:6px;vertical-align:-1px}
@media(max-width:600px){.mk-hero{padding:22px 20px 14px;border-radius:22px}.mk-kpi{padding:4px 14px}.mk-kpi b{font-size:32px}.mk-kpi small{font-size:10px}.mk-trend svg{height:140px}}
@media(max-width:900px){.mk-kpis{grid-template-columns:repeat(2,1fr);row-gap:18px}.mk-kpi:nth-child(3){padding-left:0;border-left:0}}
/* Mini KPI */
.mk-minis{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:12px}
.mk-mini{display:flex;align-items:center;gap:12px;padding:16px}
.mk-ring{width:50px;height:50px;flex:none}
.mk-mini small{display:block;font-size:10px;letter-spacing:.08em;text-transform:uppercase;opacity:.55;font-weight:700;white-space:nowrap}
.mk-mini em{display:block;line-height:1.35}
.mk-mini b{display:block;font-family:'Cormorant Garamond',Georgia,serif;font-size:30px;font-weight:600;line-height:1.1}
.mk-mini em{font-style:normal;font-size:11.5px;opacity:.6}
/* Corong */
.mk-fun{display:flex;flex-direction:column;align-items:center;gap:4px}
.mk-fun-s{position:relative;height:46px;border-radius:12px;display:flex;align-items:center;justify-content:space-between;padding:0 16px;color:#fff;font-weight:600;font-size:13px;min-width:220px;transition:width .6s}
.mk-fun-s b{font-family:'Cormorant Garamond',Georgia,serif;font-size:22px;font-weight:600}
.mk-fun-d{font-size:11px;opacity:.55;font-weight:600}
/* Donat */
.mk-donut{display:flex;align-items:center;gap:22px;flex-wrap:wrap}
.mk-donut svg{width:170px;height:170px;flex:none}
.mk-lg{flex:1;min-width:180px;display:flex;flex-direction:column;gap:12px}
.mk-lg div{display:flex;align-items:center;gap:10px}.mk-lg i{width:12px;height:12px;border-radius:4px;flex:none}
.mk-lg span{flex:1;font-size:13px}.mk-lg b{font-family:'Cormorant Garamond',Georgia,serif;font-size:22px}
/* Peringkat sumber */
.mk-rank{display:flex;flex-direction:column;gap:12px}
.mk-rank-r{display:grid;grid-template-columns:170px 1fr 70px 80px 100px;gap:14px;align-items:center;font-size:13px}
.mk-rank-r .bar{height:10px;border-radius:999px;background:rgba(83,94,51,.08);overflow:hidden}.mk-rank-r .bar i{display:block;height:100%;border-radius:999px}
.mk-rank-r .dot{display:inline-block;width:9px;height:9px;border-radius:50%;margin-right:8px}
.mk-rank-h{font-size:10.5px;letter-spacing:.12em;text-transform:uppercase;opacity:.5;font-weight:700}
@media(max-width:800px){.mk-rank-r{grid-template-columns:120px 1fr 60px}.mk-rank-r>:nth-child(4),.mk-rank-r>:nth-child(5){display:none}}
/* Interaksi */
.mk-tiles{display:grid;grid-template-columns:repeat(2,1fr);gap:10px}
.mk-tile{display:flex;align-items:center;gap:12px;padding:12px 14px;border-radius:16px;background:rgba(246,243,236,.8);border:1px solid var(--line)}
.dark .mk-tile{background:rgba(255,255,255,.03)}
.mk-tile .ic{width:36px;height:36px;border-radius:11px;display:grid;place-items:center;background:linear-gradient(135deg,#535E33,#3f4826);color:#F6F3EC;flex:none}
.mk-tile .ic svg{width:18px;height:18px}
.mk-tile span{display:block;font-size:11.5px;opacity:.6;line-height:1.3}.mk-tile b{font-family:'Cormorant Garamond',Georgia,serif;font-size:24px;line-height:1}
/* Umum */
.mk-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:12px}
.mk-tw{overflow-x:auto}
.mk table{width:100%;border-collapse:collapse;font-size:13px}
.mk th{text-align:left;font-weight:700;font-size:10.5px;letter-spacing:.1em;text-transform:uppercase;opacity:.55;padding:10px;border-bottom:1px solid var(--line);white-space:nowrap}
.mk td{padding:11px 10px;border-bottom:1px solid var(--line);white-space:nowrap}
.mk tr:last-child td{border-bottom:0}
.mk tbody tr:hover td,.mk tr:hover td{background:rgba(201,168,106,.05)}
.mk td.r,.mk th.r{text-align:right}
.mk-bar{position:relative;height:34px;border-radius:10px;background:rgba(83,94,51,.06);overflow:hidden;margin-bottom:8px}
.mk-bar i{position:absolute;inset:0 auto 0 0;background:linear-gradient(90deg,rgba(83,94,51,.55),rgba(142,154,107,.35));border-radius:10px}
.mk-bar span{position:relative;display:flex;justify-content:space-between;align-items:center;height:100%;padding:0 14px;font-size:12.5px;font-weight:600}
.mk-2{display:grid;grid-template-columns:repeat(auto-fit,minmax(360px,1fr));gap:18px}
.mk-tip{font-size:12.5px;line-height:1.65}
.mk-tip li{margin-bottom:4px}
.mk-hr{display:flex;align-items:flex-end;gap:4px;height:150px}
.mk-hr div{flex:1;background:linear-gradient(180deg,#8E9A6B,#535E33);border-radius:6px 6px 2px 2px;min-height:3px;position:relative;opacity:.85}
.mk-hr div.pk{background:linear-gradient(180deg,#C9A86A,#A8823F);opacity:1}
.mk-hr-l{display:flex;gap:4px;font-size:10px;opacity:.5;margin-top:6px}.mk-hr-l span{flex:1;text-align:center}
.mk-yoy{display:flex;align-items:flex-end;gap:10px;height:170px;padding-top:10px}
.mk-yoy>div{flex:1;display:flex;flex-direction:column;align-items:center;gap:6px;height:100%;justify-content:flex-end}
.mk-yoy .bs{display:flex;align-items:flex-end;gap:3px;height:100%;width:100%;justify-content:center}
.mk-yoy .bs i{width:40%;max-width:16px;border-radius:5px 5px 2px 2px;min-height:2px}
.mk-yoy span{font-size:10px;opacity:.55;white-space:nowrap}
</style>

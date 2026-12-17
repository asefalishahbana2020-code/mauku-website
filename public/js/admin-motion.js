/* Gerak halus admin: isi muncul bergiliran, angka berhitung naik, garis proses saat menyimpan.
   Mati otomatis bila pengguna memilih "kurangi gerak". */
(function () {
  var reduce = window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches;

  function stagger(root) {
    var sel = '.fi-wi-stats-overview-stat, .to-hi, .to-t, .fi-section, .fi-ta-ctn, .fi-wi-chart, .th-card, .sh-step';
    var all = Array.prototype.slice.call((root || document).querySelectorAll('.fi-page-content ' + sel.split(', ').join(', .fi-page-content ')));
    var items = all.filter(function (el) { return !el.querySelector(sel); });
    if (!items.length) return;
    var i = 0;
    items.forEach(function (el) {
      if (el.dataset.lx) return;
      el.dataset.lx = '1';
      el.style.setProperty('--lx-i', Math.min(i++, 10));
      el.classList.add('lx-stag');
    });
  }

  function countUp(root) {
    (root || document).querySelectorAll('.fi-wi-stats-overview-stat-value, .to-t b').forEach(function (el) {
      if (el.dataset.lxn || el.children.length) return;
      el.dataset.lxn = '1';
      var txt = el.textContent.trim();
      var m = txt.match(/^(\D*?)(\d{1,3}(?:\.\d{3})+|\d+)(\D*)$/);
      if (!m) return;
      var end = parseInt(m[2].replace(/\./g, ''), 10);
      if (!end || end > 1e12) return;
      var t0 = null, dur = 700;
      function fmt(n) { return m[1] + (m[2].indexOf('.') > -1 || n >= 1000 ? n.toLocaleString('id-ID') : String(n)) + m[3]; }
      function step(ts) {
        if (!t0) t0 = ts;
        var k = Math.min(1, (ts - t0) / dur), e = 1 - Math.pow(1 - k, 3);
        el.textContent = fmt(Math.round(end * e));
        if (k < 1) requestAnimationFrame(step);
      }
      el.textContent = fmt(0);
      requestAnimationFrame(step);
    });
  }

  function bar() {
    var b = document.getElementById('lx-bar');
    if (!b) { b = document.createElement('div'); b.id = 'lx-bar'; b.setAttribute('aria-hidden', 'true'); document.body.appendChild(b); }
    return b;
  }

  function run() {
    if (reduce) return;
    stagger();
    countUp();
  }

  function watch() {
    run();
    // Widget dasbor dimuat belakangan (lazy): ikut animasikan yang baru muncul selama 5 detik pertama
    if (reduce || !window.MutationObserver) return;
    var t, mo = new MutationObserver(function () { clearTimeout(t); t = setTimeout(run, 30); });
    mo.observe(document.body, { childList: true, subtree: true });
    setTimeout(function () { mo.disconnect(); }, 5000);
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', watch); else watch();

  function hookLivewire() {
    if (reduce || hookLivewire.done || !window.Livewire || !Livewire.hook) return;
    hookLivewire.done = true;
    var busy = 0, timer;
    Livewire.hook('request', function (o) {
      var b = bar(); busy++;
      clearTimeout(timer);
      timer = setTimeout(function () { if (busy) { b.classList.remove('done'); b.classList.add('on'); } }, 150);
      var end = function () {
        busy = Math.max(0, busy - 1);
        if (!busy) { clearTimeout(timer); if (b.classList.contains('on')) { b.classList.remove('on'); b.classList.add('done'); } }
      };
      if (o && o.succeed) o.succeed(end);
      if (o && o.fail) o.fail(end);
    });
  }
  if (window.Livewire) hookLivewire();
  document.addEventListener('livewire:init', hookLivewire);
  document.addEventListener('DOMContentLoaded', hookLivewire);
})();

/* Gerak muncul saat digulir untuk tema website selain Premium.
   Tanpa JS atau bila "kurangi gerakan" aktif, semua isi langsung terlihat. */
(function () {
  if (!('IntersectionObserver' in window) || matchMedia('(prefers-reduced-motion: reduce)').matches) return;
  var sel = '.sec__head,.perk,.care__card,.svc,.gal__item,.stat,.booking,.faq__head,.faq__item,.loc__card,.loc__map,.rv,.ar-hero .wrap>*,.ar-body>*';
  // Angka pencapaian berhitung naik (mis. 500+ -> 0..500+), format Indonesia tetap
  function countUp(el) {
    var m = el.textContent.trim().match(/^(\D*?)(\d{1,3}(?:\.\d{3})+|\d+)(\D*)$/);
    if (!m) return;
    var end = parseInt(m[2].replace(/\./g, ''), 10), t0 = null, dot = m[2].indexOf('.') > -1;
    if (!end) return;
    function f(n) { return m[1] + (dot ? n.toLocaleString('id-ID') : n) + m[3]; }
    (function step(ts) {
      if (ts) { if (!t0) t0 = ts; var k = Math.min(1, (ts - t0) / 1400); el.textContent = f(Math.round(end * (1 - Math.pow(1 - k, 3)))); if (k >= 1) return; }
      requestAnimationFrame(step);
    })();
  }
  var els = [].slice.call(document.querySelectorAll(sel));
  var io = new IntersectionObserver(function (es) {
    es.forEach(function (e) {
      if (!e.isIntersecting) return;
      var t = e.target;
      t.classList.add('tv-in');
      io.unobserve(t);
      setTimeout(function () { t.style.setProperty('--tv-d', '0ms'); }, 1100); // sentuhan berikutnya tanpa jeda
      var v = t.querySelector && t.querySelector('.stat__v');
      if (v) countUp(v);
    });
  }, { threshold: 0.12, rootMargin: '0px 0px -40px 0px' });
  els.forEach(function (el) {
    var r = el.getBoundingClientRect();
    if (r.top < innerHeight && r.bottom > 0) return; // yang sudah terlihat tidak disembunyikan
    var sib = el.parentElement ? [].indexOf.call(el.parentElement.children, el) : 0;
    el.style.setProperty('--tv-d', (Math.min(sib, 4) * 70) + 'ms');
    el.classList.add('tv');
    io.observe(el);
  });
})();

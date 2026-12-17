/* Gerak muncul saat digulir untuk tema website selain Premium.
   Tanpa JS atau bila "kurangi gerakan" aktif, semua isi langsung terlihat. */
(function () {
  if (!('IntersectionObserver' in window) || matchMedia('(prefers-reduced-motion: reduce)').matches) return;
  var sel = '.sec__head,.perk,.care__card,.svc,.gal__item,.stat,.booking,.faq__head,.faq__item,.loc__card,.loc__map,.rv,.ar-hero .wrap>*,.ar-body>*';
  var els = [].slice.call(document.querySelectorAll(sel));
  var io = new IntersectionObserver(function (es) {
    es.forEach(function (e) {
      if (!e.isIntersecting) return;
      e.target.classList.add('tv-in');
      io.unobserve(e.target);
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

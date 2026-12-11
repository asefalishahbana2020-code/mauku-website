/* Mauku — interaksi kecil + tracking klik WhatsApp (GA4, Google Ads, GTM, Meta Pixel, server). */
(function () {
  'use strict';

  // Menu HP
  var btn = document.querySelector('[data-menu]');
  var menu = document.getElementById('mmenu');
  if (btn && menu) {
    var setOpen = function (open) {
      btn.setAttribute('aria-expanded', open ? 'true' : 'false');
      btn.setAttribute('aria-label', open ? 'Tutup menu' : 'Buka menu');
      if (open) {
        var h = document.getElementById('hdr');
        if (h) menu.style.setProperty('--mtop', Math.max(0, h.getBoundingClientRect().bottom) + 'px');
      }
      menu.hidden = !open;
      document.body.classList.toggle('menu-open', open);
    };
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !menu.hidden) setOpen(false); });
    btn.addEventListener('click', function () { setOpen(menu.hidden); });
    menu.querySelectorAll('[data-close]').forEach(function (a) { a.addEventListener('click', function () { setOpen(false); }); });
  }

  // Video latar: jeda/putar
  var vid = document.querySelector('[data-video]');
  var vbtn = document.querySelector('[data-vidbtn]');
  if (vid) {
    vid.muted = true;
    var vs = +vid.getAttribute('data-start') || 0, ve = +vid.getAttribute('data-end') || 0;
    if (vs || ve) {
      vid.loop = false;
      vid.addEventListener('loadedmetadata', function () { vid.currentTime = vs; });
      vid.addEventListener('timeupdate', function () { if (ve && vid.currentTime >= ve) vid.currentTime = vs; });
      vid.addEventListener('ended', function () { vid.currentTime = vs; vid.play(); });
    }
    // Video gagal dimuat (mis. diblokir server): sembunyikan, tampilkan foto latar
    vid.addEventListener('error', function () { vid.style.display = 'none'; if (vbtn) vbtn.style.display = 'none'; });
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) vid.pause();
    else { var pr = vid.play(); if (pr && pr.catch) pr.catch(function () {}); }
  }
  // Video latar dari YouTube (header & bagian lain): tampil begitu berputar, ulang dari detik mulai, tanpa layar akhir YouTube
  var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var players = [];
  document.querySelectorAll('[data-yt]').forEach(function (f) {
    var p = { f: f, box: f.parentNode, start: +f.getAttribute('data-start') || 0, end: +f.getAttribute('data-end') || 0, dur: 0, shown: false, wait: 0, hold: false };
    p.vert = p.box.classList.contains('ytbg--v');
    p.cmd = function (fn, a) { f.contentWindow && f.contentWindow.postMessage(JSON.stringify({ event: 'command', func: fn, args: a || [] }), '*'); };
    f.addEventListener('load', function () {
      f.contentWindow.postMessage(JSON.stringify({ event: 'listening', id: 'mauku' }), '*');
      if (reduce) p.cmd('pauseVideo');
    });
    players.push(p);
  });
  window.addEventListener('message', function (e) {
    if (!/youtube(-nocookie)?\.com$/.test(String(e.origin).replace(/^https?:\/\/(www\.)?/, ''))) return;
    var p = players.filter(function (x) { return x.f.contentWindow === e.source; })[0];
    if (!p) return;
    var d; try { d = JSON.parse(e.data); } catch (x) { return; }
    var st = d && (typeof d.info === 'number' ? d.info : d.info && d.info.playerState);
    // Tampil 1 detik setelah benar-benar berputar (judul/logo YouTube di awal sudah hilang).
    // Kalau berhenti/terjeda sendiri (ikon play YouTube), sembunyikan lagi supaya yang terlihat foto latar.
    if (st === 1) { clearTimeout(p.t); p.t = setTimeout(function () { p.box.classList.add('is-on'); }, p.shown ? 0 : 1000); p.shown = true; }
    else if ((st === 2 && !p.hold) || st === -1 || st === 5) { clearTimeout(p.t); p.box.classList.remove('is-on'); }
    var info = d && typeof d.info === 'object' ? d.info : {};
    if (info.duration) p.dur = info.duration;
    var stop = p.end || (p.dur ? p.dur - 0.8 : 0);
    if ((st === 0 || (stop && info.currentTime >= stop)) && Date.now() > p.wait) {
      p.wait = Date.now() + 2000;   // tunggu laporan waktu baru, supaya perintah tidak dikirim berulang
      p.cmd('seekTo', [p.start, true]);
      if (st === 0 && !p.hold) p.cmd('playVideo');
    }
  });
  // Video di luar layar dijeda supaya HP tetap ringan
  if ('IntersectionObserver' in window && !reduce) {
    var io = new IntersectionObserver(function (es) {
      es.forEach(function (en) {
        var p = players.filter(function (x) { return x.box === en.target; })[0];
        if (!p || p.hold) return;
        p.cmd(en.isIntersecting ? 'playVideo' : 'pauseVideo');
      });
    });
    players.forEach(function (p) { if (!p.box.classList.contains('hero__yt')) io.observe(p.box); });
  }
  // Tombol jeda/putar di header
  var heroP = players.filter(function (x) { return x.box.classList.contains('hero__yt'); })[0];
  if (heroP && vbtn) {
    if (reduce) { heroP.hold = true; vbtn.classList.add('is-paused'); }
    vbtn.addEventListener('click', function () {
      heroP.hold = vbtn.classList.toggle('is-paused');
      heroP.cmd(heroP.hold ? 'pauseVideo' : 'playVideo');
      vbtn.setAttribute('aria-label', heroP.hold ? 'Putar video latar' : 'Jeda video latar');
    });
  }
  if (vid && vbtn) {
    vbtn.addEventListener('click', function () {
      if (vid.paused) { vid.play(); vbtn.classList.remove('is-paused'); vbtn.setAttribute('aria-label', 'Jeda video latar'); }
      else { vid.pause(); vbtn.classList.add('is-paused'); vbtn.setAttribute('aria-label', 'Putar video latar'); }
    });
  }

  // Header mengecil saat digulir + menu aktif sesuai bagian yang sedang dilihat
  var hdr = document.getElementById('hdr');
  var spyLinks = [].slice.call(document.querySelectorAll('.nav [data-spy]'));
  var spySecs = spyLinks.map(function (a) { return document.getElementById(a.getAttribute('data-spy')); });
  var spy = function () {
    if (hdr) hdr.classList.toggle('is-scrolled', window.scrollY > 40);
    var line = window.innerHeight * 0.35, cur = -1;
    var best = -Infinity;
    spySecs.forEach(function (s, i) { if (!s) return; var r = s.getBoundingClientRect(); if (r.top <= line && r.bottom > line && r.top > best) { best = r.top; cur = i; } });
    spyLinks.forEach(function (a, i) { a.classList.toggle('is-active', i === cur); });
  };
  window.addEventListener('scroll', spy, { passive: true });
  window.addEventListener('resize', spy);
  spy();

  // Tombol WhatsApp menyapa: bergoyang di 50% halaman, muncul sapaan di 90%
  var waBtn = document.querySelector('.bar .btn-wa');
  var hi = document.querySelector('.wa-hi');
  var ss = function (k, v) { try { if (v === undefined) return sessionStorage.getItem(k); sessionStorage.setItem(k, v); } catch (e) { return null; } };
  var waved = false, greeted = ss('mauku_hi') === '1';
  var closeHi = function () {
    if (!hi || hi.hidden) return;
    hi.classList.add('is-out');
    setTimeout(function () { hi.hidden = true; hi.classList.remove('is-out'); }, 300);
  };
  if (hi) {
    hi.querySelector('.wa-hi__x').addEventListener('click', function () { ss('mauku_hi', '1'); closeHi(); });
    hi.addEventListener('click', function (e) { if (!e.target.closest('.wa-hi__x') && waBtn) waBtn.click(); });
    hi.style.cursor = 'pointer';
  }
  if (waBtn) waBtn.addEventListener('click', function () { ss('mauku_hi', '1'); closeHi(); });
  // Bunyi "ting" lembut (dibuat browser, tanpa file). Hanya bisa bunyi setelah pengunjung pernah mengetuk halaman.
  var actx = null;
  var unlock = function () {
    try {
      var AC = window.AudioContext || window.webkitAudioContext;
      if (!AC) return;
      if (!actx) actx = new AC();
      if (actx.state === 'suspended') actx.resume();
    } catch (e) {}
  };
  ['pointerdown', 'keydown', 'touchend'].forEach(function (ev) { window.addEventListener(ev, unlock, { passive: true }); });
  var ting = function () {
    if (!actx || actx.state !== 'running') return;
    try {
      var t = actx.currentTime;
      [[1318.5, 0], [1760, 0.12]].forEach(function (n) {
        var o = actx.createOscillator(), g = actx.createGain();
        o.type = 'sine'; o.frequency.value = n[0];
        g.gain.setValueAtTime(0.0001, t + n[1]);
        g.gain.exponentialRampToValueAtTime(0.18, t + n[1] + 0.015);
        g.gain.exponentialRampToValueAtTime(0.0001, t + n[1] + 0.55);
        o.connect(g); g.connect(actx.destination);
        o.start(t + n[1]); o.stop(t + n[1] + 0.6);
      });
    } catch (e) {}
  };
  var greet = function () {
    var max = document.documentElement.scrollHeight - window.innerHeight;
    if (max <= 0 || !waBtn) return;
    var r = window.scrollY / max;
    if (!waved && r >= 0.5) {
      waved = true;
      waBtn.classList.add('is-wave');
      setTimeout(function () { waBtn.classList.remove('is-wave'); }, 3400);
    }
    if (!greeted && hi && r >= 0.9) {
      greeted = true;
      hi.hidden = false;
      hi.classList.add('is-typing');
      setTimeout(function () { hi.classList.remove('is-typing'); ting(); }, reduce ? 0 : 1300);
      waBtn.classList.remove('is-wave', 'is-tap'); void waBtn.offsetWidth; waBtn.classList.add('is-tap');
      setTimeout(function () { waBtn.classList.remove('is-tap'); }, 3200);
    }
  };
  window.addEventListener('scroll', greet, { passive: true });

  // Tombol kembali ke atas: muncul setelah halaman digulir 50%
  var top = document.querySelector('.to-top');
  if (top) {
    var onScroll = function () {
      var max = document.documentElement.scrollHeight - window.innerHeight;
      top.classList.toggle('is-on', max > 0 && window.scrollY / max >= 0.5);
    };
    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();
  }

  // Tracking klik WhatsApp
  var T = window.MAUKU_TRACK || {};
  var params = new URLSearchParams(location.search);
  var getCookie = function (n) { var m = document.cookie.match('(?:^|; )' + n + '=([^;]*)'); return m ? decodeURIComponent(m[1]) : ''; };
  var uid = function () { return 'wa-' + Date.now().toString(36) + '-' + Math.random().toString(36).slice(2, 10); };

  document.querySelectorAll('[data-wa]').forEach(function (a) {
    a.addEventListener('click', function () {
      var source = a.getAttribute('data-wa') || 'lainnya';
      var eventId = uid();

      // 1. Google Tag Manager / dataLayer
      window.dataLayer = window.dataLayer || [];
      window.dataLayer.push({ event: 'whatsapp_click', wa_source: source, event_id: eventId });

      // 2. GA4 + Google Ads (gtag)
      if (typeof window.gtag === 'function') {
        if (T.ga4) window.gtag('event', 'whatsapp_click', { wa_source: source, method: 'WhatsApp' });
        if (T.ga4) window.gtag('event', 'generate_lead', { method: 'WhatsApp' });
        if (T.gads && T.gadsLabel) window.gtag('event', 'conversion', { send_to: T.gads + '/' + T.gadsLabel });
      }

      // 3. Meta Pixel (event standar Contact, event_id sama dengan server untuk deduplikasi)
      if (typeof window.fbq === 'function') {
        window.fbq('track', 'Contact', { content_name: 'WhatsApp', content_category: source }, { eventID: eventId });
      }

      // 4. Statistik di dashboard + Meta Conversions API (server)
      if (T.endpoint && navigator.sendBeacon) {
        var fd = new FormData();
        fd.append('source', source);
        fd.append('event_id', eventId);
        fd.append('page', location.href);
        fd.append('ref', document.referrer);
        fd.append('utm_source', params.get('utm_source') || (params.get('gclid') ? 'google-ads' : (params.get('fbclid') ? 'meta-ads' : '')));
        fd.append('utm_campaign', params.get('utm_campaign') || '');
        fd.append('fbp', getCookie('_fbp'));
        fd.append('fbc', getCookie('_fbc') || (params.get('fbclid') ? 'fb.1.' + Date.now() + '.' + params.get('fbclid') : ''));
        navigator.sendBeacon(T.endpoint, fd);
      }
    });
  });
})();

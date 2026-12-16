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
    var info = d && d.info && typeof d.info === 'object' ? d.info : {};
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
  var waved = false, greeted = false;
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
      var V = window.MAUKU_VISIT;
      var eventId = V ? 'ct-' + V.pv : uid();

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

      // 3b. TikTok Pixel (event standar Contact, event_id sama dengan server)
      if (window.ttq && typeof window.ttq.track === 'function') {
        window.ttq.track('Contact', { content_name: 'WhatsApp', description: source }, { event_id: eventId });
      }

      // 4. Statistik di dashboard + Meta Conversions API (server)
      if (T.endpoint && navigator.sendBeacon) {
        var fd = new FormData();
        fd.append('source', source);
        fd.append('event_id', eventId);
        if (V) fd.append('pv', V.pv);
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

  // ===== Metrik kunjungan untuk optimasi iklan =====
  // Kedalaman gulir 25/50/75/100%, waktu aktif, bagian yang dilihat, kunjungan berkualitas, klik telepon/arah/sosmed, FAQ, menu, sapaan.
  // Dikirim ke dashboard admin (server) + GTM/GA4/Google Ads + Meta Pixel (jika ID diisi).
  (function () {
    var EP = (window.MAUKU_TRACK || {}).visit;
    if (!EP || !navigator.sendBeacon) return;
    var rnd = function () { return Date.now().toString(36) + Math.random().toString(36).slice(2, 10); };
    var store = function (k, v) { try { if (v === undefined) return localStorage.getItem(k); localStorage.setItem(k, v); } catch (e) { return null; } };
    var vid = store('mk_vid'), ret = !!vid;
    if (!vid) { vid = 'v' + rnd(); store('mk_vid', vid); }
    var pv = window.MAUKU_PV || ('p' + rnd());
    var q = new URLSearchParams(location.search);
    var cookie = function (n) { var m = document.cookie.match('(?:^|; )' + n + '=([^;]*)'); return m ? decodeURIComponent(m[1]) : ''; };
    window.MAUKU_VISIT = { pv: pv, vid: vid };

    // Kode lead: ikut di pesan WhatsApp agar chat bisa dicocokkan dengan iklan asalnya (menu Leads WhatsApp di admin)
    var code = '';
    var leadCode = function () {
      if (code) return code;
      var abc = '23456789ABCDEFGHJKMNPQRSTUVWXYZ', r = '';
      var buf = (window.crypto && crypto.getRandomValues) ? crypto.getRandomValues(new Uint8Array(5)) : null;
      for (var i = 0; i < 5; i++) r += abc[(buf ? buf[i] : Math.floor(Math.random() * 256)) % abc.length];
      return (code = 'MK-' + r);
    };
    var withCode = function (a) {
      try {
        var orig = a.getAttribute('data-href0') || a.getAttribute('href');
        a.setAttribute('data-href0', orig);
        var u = new URL(orig, location.href);
        if (!/(^|\.)wa\.me$|whatsapp\.com$/.test(u.hostname)) return;
        var t = u.searchParams.get('text') || '';
        u.search = '?text=' + encodeURIComponent((t ? t + '\n\n' : '') + 'Kode web: ' + leadCode());
        a.setAttribute('href', u.toString());
      } catch (e) {}
    };
    var M = { scroll: 0, sec: 0, faq: 0, menu: 0, phone: 0, dir: 0, social: 0, hi: 0, hix: 0, wa: 0, seen: {} };
    var first = true, lastSent = 0, timer = null;

    var send = function () {
      clearTimeout(timer); timer = null; lastSent = Date.now();
      var fd = new FormData();
      fd.append('pv', pv); fd.append('vid', vid);
      if (first) {
        fd.append('ret', ret ? 1 : 0); fd.append('page', location.href); fd.append('ref', document.referrer);
        ['utm_source', 'utm_medium', 'utm_campaign', 'utm_content', 'utm_term', 'gclid', 'gbraid', 'wbraid', 'fbclid', 'ttclid'].forEach(function (k) { if (q.get(k)) fd.append(k, q.get(k)); });
        first = false;
      }
      ['scroll', 'sec', 'faq', 'menu', 'phone', 'dir', 'social', 'hi', 'hix', 'wa'].forEach(function (k) { fd.append(k, M[k]); });
      fd.append('sec_seen', Object.keys(M.seen).join(','));
      if (code) fd.append('code', code);
      fd.append('fbp', cookie('_fbp')); fd.append('fbc', cookie('_fbc')); fd.append('ttp', cookie('_ttp'));
      navigator.sendBeacon(EP, fd);
    };
    var soon = function () { if (!timer) timer = setTimeout(send, Math.max(0, 2500 - (Date.now() - lastSent))); };

    // Kirim ke platform iklan
    var ad = function (name, params, meta) {
      window.dataLayer = window.dataLayer || [];
      var o = { event: name }; for (var k in params) o[k] = params[k];
      window.dataLayer.push(o);
      if (typeof window.gtag === 'function') window.gtag('event', name, params);
      if (meta && typeof window.fbq === 'function') {
        var opt = meta.id ? { eventID: meta.id } : undefined;
        if (meta.std) window.fbq('track', meta.std, meta.p || {}, opt); else window.fbq('trackCustom', meta.c, meta.p || params, opt);
      }
      // TikTok: hanya event standar (ViewContent, FindLocation)
      if (meta && meta.std && window.ttq && typeof window.ttq.track === 'function') {
        window.ttq.track(meta.std, {}, meta.id ? { event_id: meta.id } : undefined);
      }
    };

    var quality = false;
    var checkQuality = function () {
      if (!quality && M.scroll >= 50 && M.sec >= 30) { quality = true; ad('quality_visit', { scroll_percent: M.scroll, engaged_seconds: M.sec }, { c: 'QualityVisit', id: 'qv-' + pv }); }
    };

    // Kedalaman gulir
    var marks = [25, 50, 75, 100];
    var onScroll = function () {
      var max = document.documentElement.scrollHeight - window.innerHeight;
      var pct = max > 0 ? Math.min(100, Math.round(window.scrollY / max * 100)) : 100;
      if (pct >= 98) pct = 100;
      if (pct <= M.scroll) return;
      var before = M.scroll; M.scroll = pct;
      marks.forEach(function (m) {
        if (before < m && pct >= m) { ad('scroll_depth', { percent_scrolled: m }, { c: 'ScrollDepth' + m, p: { percent: m } }); soon(); }
      });
      checkQuality();
    };
    window.addEventListener('scroll', onScroll, { passive: true });

    // Waktu aktif (hanya saat tab terlihat)
    var tmarks = [15, 30, 60, 120, 300];
    setInterval(function () {
      if (document.visibilityState !== 'visible') return;
      M.sec++;
      if (tmarks.indexOf(M.sec) > -1) { ad('engaged_time', { seconds: M.sec }, M.sec >= 30 ? { c: 'TimeOnPage' + M.sec } : null); soon(); }
      checkQuality();
    }, 1000);

    // Bagian yang dilihat (minimal 40% terlihat)
    if ('IntersectionObserver' in window) {
      var so = new IntersectionObserver(function (es) {
        es.forEach(function (en) {
          var id = en.target.id;
          // Terlihat = 40% bagian tampil, atau bagian (yang lebih tinggi dari layar) menutupi separuh layar
          if (!en.isIntersecting || M.seen[id] || (en.intersectionRatio < 0.4 && en.intersectionRect.height < window.innerHeight * 0.5)) return;
          M.seen[id] = 1;
          var meta = id === 'services' ? { std: 'ViewContent', p: { content_name: 'Layanan', content_category: 'spa' } }
            : id === 'location' ? { c: 'ViewLocation' } : id === 'reviews' ? { c: 'ViewReviews' } : null;
          ad('view_section', { section: id }, meta);
          soon();
        });
      }, { threshold: [0, 0.1, 0.2, 0.3, 0.4, 0.6] });
      ['care', 'services', 'gallery', 'stats', 'booking', 'faq', 'reviews', 'location'].forEach(function (id) {
        var el = document.getElementById(id) || document.querySelector('[aria-label="Dalam angka"]');
        if (el) { if (!el.id) el.id = id; so.observe(el); }
      });
    }

    // Klik & interaksi
    document.addEventListener('click', function (e) {
      var a = e.target.closest('a, button');
      if (!a) return;
      var href = a.getAttribute('href') || '';
      if (a.hasAttribute('data-wa')) { withCode(a); M.wa = 1; send(); return; }
      if (href.indexOf('tel:') === 0) { M.phone++; ad('click_phone', {}, { c: 'ClickPhone' }); send(); return; }
      if (a.getAttribute('data-ev') === 'dir' || /google\.[^/]+\/maps|maps\.app\.goo|goo\.gl\/maps|maps\.google|g\.page/.test(href)) { M.dir++; ad('click_directions', {}, { std: 'FindLocation' }); send(); return; }
      if (/instagram\.com|tiktok\.com|facebook\.com/.test(href)) { M.social++; ad('click_social', { network: (href.match(/instagram|tiktok|facebook/) || [''])[0] }, null); send(); return; }
      if (a.hasAttribute('data-menu') && a.getAttribute('aria-expanded') !== 'true') { M.menu++; ad('menu_open', {}, null); soon(); return; }
      if (a.classList.contains('wa-hi__x')) { M.hix = 1; ad('greeting_close', {}, null); soon(); }
    }, true);
    document.querySelectorAll('details.faq__item').forEach(function (d) {
      d.addEventListener('toggle', function () {
        if (!d.open) return;
        M.faq++;
        var qn = d.querySelector('summary span'); ad('faq_open', { question: qn ? qn.textContent.trim().slice(0, 90) : '' }, null); soon();
      });
    });
    var hiEl = document.querySelector('.wa-hi');
    if (hiEl && 'MutationObserver' in window) {
      new MutationObserver(function () {
        if (!hiEl.hidden && !M.hi) { M.hi = 1; ad('greeting_shown', {}, null); soon(); }
      }).observe(hiEl, { attributes: true, attributeFilter: ['hidden'] });
    }

    // Kirim saat halaman ditinggalkan / disembunyikan
    document.addEventListener('visibilitychange', function () { if (document.visibilityState === 'hidden') send(); });
    window.addEventListener('pagehide', send);
    send();
  })();
})();

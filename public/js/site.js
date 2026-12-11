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
      menu.hidden = !open;
    };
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
  // Video latar dari YouTube: muncul pelan setelah siap (foto tetap tampil sambil menunggu), tombol jeda lewat API
  var yt = document.querySelector('[data-yt]');
  if (yt) {
    var ytCmd = function (f, a) { yt.contentWindow && yt.contentWindow.postMessage(JSON.stringify({ event: 'command', func: f, args: a || [] }), '*'); };
    var ytStart = +yt.getAttribute('data-start') || 0, ytEnd = +yt.getAttribute('data-end') || 0, ytDur = 0, ytShown = false, ytWait = 0, ytVert = yt.parentNode.classList.contains('hero__yt--v');
    // Tampilkan hanya setelah YouTube benar-benar memutar (playerState 1); kalau gagal, foto tetap tampil
    window.addEventListener('message', function (e) {
      if (!/youtube(-nocookie)?\.com$/.test(String(e.origin).replace(/^https?:\/\/(www\.)?/, ''))) return;
      var d; try { d = JSON.parse(e.data); } catch (x) { return; }
      var st = d && (typeof d.info === 'number' ? d.info : d.info && d.info.playerState);
      // Horizontal: tampil 1 detik setelah berputar supaya judul/logo YouTube di awal tidak terlihat
      // Vertikal: judul/logo YouTube di bagian atas sudah terpotong, jadi langsung tampil
      if (st === 1 && !ytShown) { ytShown = true; setTimeout(function () { yt.parentNode.classList.add('is-on'); }, ytVert ? 0 : 1000); }
      var info = d && typeof d.info === 'object' ? d.info : {};
      if (info.duration) ytDur = info.duration;
      // Ulang dari detik mulai sebelum detik berhenti / sebelum video habis (layar akhir YouTube tidak sempat muncul)
      var stop = ytEnd || (ytDur ? ytDur - 0.8 : 0);
      if ((st === 0 || (stop && info.currentTime >= stop)) && Date.now() > ytWait) {
        ytWait = Date.now() + 2000;   // tunggu laporan waktu baru, supaya perintah tidak dikirim berulang
        ytCmd('seekTo', [ytStart, true]);
        if (st === 0) ytCmd('playVideo');
      }
    });
    yt.addEventListener('load', function () {
      yt.contentWindow.postMessage(JSON.stringify({ event: 'listening', id: 'mauku-hero' }), '*');
      if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) { ytCmd('pauseVideo'); if (vbtn) vbtn.classList.add('is-paused'); }
    });
    if (vbtn) vbtn.addEventListener('click', function () {
      var paused = vbtn.classList.toggle('is-paused');
      ytCmd(paused ? 'pauseVideo' : 'playVideo');
      vbtn.setAttribute('aria-label', paused ? 'Putar video latar' : 'Jeda video latar');
    });
  }
  if (vid && vbtn) {
    vbtn.addEventListener('click', function () {
      if (vid.paused) { vid.play(); vbtn.classList.remove('is-paused'); vbtn.setAttribute('aria-label', 'Jeda video latar'); }
      else { vid.pause(); vbtn.classList.add('is-paused'); vbtn.setAttribute('aria-label', 'Putar video latar'); }
    });
  }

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

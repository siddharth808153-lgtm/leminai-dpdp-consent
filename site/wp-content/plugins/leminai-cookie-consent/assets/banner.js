(function () {
  'use strict';

  var C = window.LCC_CONFIG || {};
  var NAME = C.cookie || 'lcc_consent';
  var doc = document;
  var loaded = { gtag: false, ga: false, ads: false, px: false };
  var lastOpener = null;

  window.dataLayer = window.dataLayer || [];
  if (typeof window.gtag !== 'function') {
    window.gtag = function () { window.dataLayer.push(arguments); };
  }

  /* ---------- cookies ---------- */
  function getCookie(n) {
    var m = doc.cookie.match(new RegExp('(?:^|; )' + n.replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + '=([^;]*)'));
    return m ? m[1] : null;
  }
  function setCookie(n, v, days) {
    var exp = new Date(Date.now() + days * 864e5).toUTCString();
    doc.cookie = n + '=' + v + '; expires=' + exp + '; path=/; SameSite=Lax' + (location.protocol === 'https:' ? '; Secure' : '');
  }
  function delCookie(n) {
    var parts = location.hostname.split('.');
    var domains = [null, location.hostname];
    for (var i = 2; i <= parts.length; i++) { domains.push('.' + parts.slice(-i).join('.')); }
    domains.forEach(function (d) {
      doc.cookie = n + '=; expires=Thu, 01 Jan 1970 00:00:00 GMT; path=/' + (d ? '; domain=' + d : '');
    });
  }
  function clearTrackerCookies(re) {
    doc.cookie.split('; ').forEach(function (c) {
      var n = c.split('=')[0];
      if (re.test(n)) { delCookie(n); }
    });
  }
  function uuid() {
    var c = window.crypto || window.msCrypto;
    if (c && c.randomUUID) { return c.randomUUID(); }
    var b = new Uint8Array(16);
    if (c && c.getRandomValues) { c.getRandomValues(b); } else { for (var i = 0; i < 16; i++) { b[i] = Math.floor(Math.random() * 256); } }
    b[6] = (b[6] & 15) | 64; b[8] = (b[8] & 63) | 128;
    var h = Array.prototype.map.call(b, function (x) { return ('0' + x.toString(16)).slice(-2); }).join('');
    return h.replace(/^(.{8})(.{4})(.{4})(.{4})(.{12})$/, '$1-$2-$3-$4-$5');
  }

  /* ---------- consent state ---------- */
  function readRaw() {
    try {
      var raw = getCookie(NAME);
      return raw ? JSON.parse(decodeURIComponent(raw)) : null;
    } catch (e) { return null; }
  }
  function read() {
    var o = readRaw();
    if (!o || o.v !== C.version) { return null; }                 // banner version changed: ask again
    if (Date.now() - o.t > (C.days || 365) * 864e5) { return null; } // 12 months: ask again
    return o;
  }

  /* ---------- trackers (only ever called after consent) ---------- */
  function ensureGtag(id) {
    if (loaded.gtag) { return; }
    loaded.gtag = true;
    var s = doc.createElement('script');
    s.async = true;
    s.src = 'https://www.googletagmanager.com/gtag/js?id=' + encodeURIComponent(id);
    doc.head.appendChild(s);
    gtag('js', new Date());
  }
  function loadGA() {
    if (loaded.ga || !C.ga4) { return; }
    loaded.ga = true;
    ensureGtag(C.ga4);
    gtag('config', C.ga4);
  }
  function loadAds() {
    if (loaded.ads || !C.ads) { return; }
    loaded.ads = true;
    ensureGtag(C.ads);
    gtag('config', C.ads);
  }
  function loadPixel() {
    if (loaded.px || !C.pixel) { return; }
    loaded.px = true;
    /* eslint-disable */
    !function (f, b, e, v, n, t, s) { if (f.fbq) return; n = f.fbq = function () { n.callMethod ? n.callMethod.apply(n, arguments) : n.queue.push(arguments); }; if (!f._fbq) f._fbq = n; n.push = n; n.loaded = !0; n.version = '2.0'; n.queue = []; t = b.createElement(e); t.async = !0; t.src = v; s = b.getElementsByTagName(e)[0]; s.parentNode.insertBefore(t, s); }(window, doc, 'script', 'https://connect.facebook.net/en_US/fbevents.js');
    /* eslint-enable */
    window.fbq('init', C.pixel);
    window.fbq('track', 'PageView');
  }

  /** Release any <script type="text/plain" data-lcc-category> / <iframe data-lcc-category data-src> for allowed categories. */
  function release(o) {
    var allowed = { analytics: !!o.a, marketing: !!o.m };
    Array.prototype.forEach.call(doc.querySelectorAll('script[type="text/plain"][data-lcc-category]'), function (el) {
      if (!allowed[el.getAttribute('data-lcc-category')]) { return; }
      var s = doc.createElement('script');
      Array.prototype.forEach.call(el.attributes, function (a) {
        if (a.name !== 'type' && a.name !== 'data-lcc-category') { s.setAttribute(a.name, a.value); }
      });
      s.text = el.text;
      el.parentNode.replaceChild(s, el);
    });
    Array.prototype.forEach.call(doc.querySelectorAll('iframe[data-lcc-category][data-src]'), function (el) {
      if (allowed[el.getAttribute('data-lcc-category')]) {
        el.setAttribute('src', el.getAttribute('data-src'));
        el.removeAttribute('data-src');
      }
    });
  }

  function apply(o) {
    gtag('consent', 'update', {
      analytics_storage: o.a ? 'granted' : 'denied',
      ad_storage: o.m ? 'granted' : 'denied',
      ad_user_data: o.m ? 'granted' : 'denied',
      ad_personalization: o.m ? 'granted' : 'denied'
    });
    if (o.a) { loadGA(); }
    if (o.m) { loadAds(); loadPixel(); }
    release(o);
    try {
      doc.dispatchEvent(new CustomEvent('lcc:consent', { detail: { analytics: !!o.a, marketing: !!o.m } }));
    } catch (e) { /* old browsers */ }
  }

  /* ---------- log ---------- */
  function log(o, action) {
    if (!C.log) { return; }
    var body = JSON.stringify({
      id: o.id, action: action, analytics: !!o.a, marketing: !!o.m,
      version: o.v, path: location.pathname
    });
    try {
      if (navigator.sendBeacon && navigator.sendBeacon(C.log, new Blob([body], { type: 'application/json' }))) { return; }
    } catch (e) { /* fall through */ }
    try { fetch(C.log, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: body, keepalive: true }); } catch (e) { /* ignore */ }
  }

  /* ---------- save ---------- */
  function save(a, m, action) {
    var prev = read();
    var old = readRaw();
    var o = { v: C.version, id: (old && old.id) || uuid(), a: a ? 1 : 0, m: m ? 1 : 0, t: Date.now() };
    setCookie(NAME, encodeURIComponent(JSON.stringify(o)), C.days || 365);
    log(o, action);

    var withdrawA = (prev && prev.a && !o.a) || (loaded.ga && !o.a);
    var withdrawM = (prev && prev.m && !o.m) || ((loaded.px || loaded.ads) && !o.m);
    if (withdrawA) { clearTrackerCookies(/^(_ga|_gid|_gat)/); }
    if (withdrawM) { clearTrackerCookies(/^(_fbp|_fbc|_gcl_)/); }

    apply(o);
    hideBanner();
    closeModal(true);

    if (withdrawA || withdrawM) {
      // Trackers already running on this page cannot be unloaded; reload so they stop.
      setTimeout(function () { location.reload(); }, 200);
    }
  }

  /* ---------- UI ---------- */
  var banner, modal, dialog;

  function hideBanner() { if (banner) { banner.hidden = true; } }

  function openModal(opener) {
    if (!modal) { return; }
    lastOpener = opener || doc.activeElement;
    var o = read();
    Array.prototype.forEach.call(modal.querySelectorAll('input[data-cat]'), function (i) {
      i.checked = !!(o && ((i.dataset.cat === 'analytics' && o.a) || (i.dataset.cat === 'marketing' && o.m)));
    });
    modal.hidden = false;
    doc.documentElement.classList.add('lcc-lock');
    dialog.focus();
  }
  function closeModal(silent) {
    if (!modal || modal.hidden) { return; }
    modal.hidden = true;
    doc.documentElement.classList.remove('lcc-lock');
    if (!silent && lastOpener && lastOpener.focus) { try { lastOpener.focus(); } catch (e) { /* ignore */ } }
  }
  function trap(e) {
    if (!modal || modal.hidden) { return; }
    if (e.key === 'Escape') { e.preventDefault(); closeModal(); return; }
    if (e.key !== 'Tab') { return; }
    var f = dialog.querySelectorAll('button:not([disabled]), input:not([disabled]), a[href]');
    if (!f.length) { return; }
    var first = f[0], last = f[f.length - 1];
    if (e.shiftKey && (doc.activeElement === first || doc.activeElement === dialog)) { e.preventDefault(); last.focus(); }
    else if (!e.shiftKey && doc.activeElement === last) { e.preventDefault(); first.focus(); }
  }

  function onClick(e) {
    var opener = e.target.closest ? e.target.closest('.lcc-open-settings, a[href="#cookie-settings"]') : null;
    if (opener) {
      e.preventDefault();
      openModal(opener);
      return;
    }
    var btn = e.target.closest ? e.target.closest('[data-lcc]') : null;
    if (!btn) { return; }
    switch (btn.getAttribute('data-lcc')) {
      case 'accept': save(true, true, 'accept_all'); break;
      case 'reject': save(false, false, 'reject_all'); break;
      case 'customise': openModal(btn); break;
      case 'close': closeModal(); break;
      case 'save':
        var a = modal.querySelector('[data-cat="analytics"]').checked;
        var m = modal.querySelector('[data-cat="marketing"]').checked;
        save(a, m, a && m ? 'accept_all' : (!a && !m ? 'reject_all' : 'custom'));
        break;
    }
  }

  function init() {
    banner = doc.getElementById('lcc-banner');
    modal = doc.getElementById('lcc-modal');
    dialog = modal && modal.querySelector('.lcc-dialog');
    doc.addEventListener('click', onClick);
    doc.addEventListener('keydown', trap);

    var o = read();
    if (o) { apply(o); } else if (banner) { banner.hidden = false; }
  }

  // Small public API for developers: LCC.open(), LCC.has('analytics')
  window.LCC = {
    open: function () { openModal(doc.activeElement); },
    has: function (cat) { var o = read(); return !!(o && (cat === 'analytics' ? o.a : cat === 'marketing' ? o.m : cat === 'essential')); }
  };

  if (doc.readyState === 'loading') { doc.addEventListener('DOMContentLoaded', init); } else { init(); }
})();

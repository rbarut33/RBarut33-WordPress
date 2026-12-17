/* rb-actions.js (tema 1.163)
 * 1) Yorum / yönetici düğmeleri yalnızca simge gösterir; adı basılı tutunca (fare veya parmak) balon olarak çıkar.
 * 2) "PDF Olarak Kaydet / Yazdır" paylaş düğmesi: yazı sayfasında doğrudan yazdırır,
 *    listelerde yazıyı yeni sekmede açıp yazdırma penceresini orada açar. */
(function () {
  'use strict';

  var HOLD_MS = 450;              /* basılı tutma süresi */
  var SHOW_MS = 2200;             /* balonun ekranda kalma süresi */
  var IMG_SEL = '.post-body img, .entry-content img, .wp-block-gallery img, .gallery img';
  var HOLD_SEL = '.rb-ico, .rb-hold, ' + IMG_SEL;
  /* sitedeki bütün gerçek bağlantılar (menüler, kartlar, başlıklar, etiketler, alt bilgi, yazı içi...) */
  var LINK_SEL = 'a[href]:not([href^="#"]):not([href^="javascript"]):not([role="button"]):not([data-go]):not(.social-button):not(.rb-opts a)';
  /* adı olan simge/menü öğeleri: basılı tutunca isim çıksın */
  var NAMED_SEL = 'a[title], a[aria-label], button[title], button[aria-label], [role="button"][title], [role="button"][aria-label], [role="option"], [role="menuitem"], .bookmark-tab, .share-trigger, .rb-tb-menu li, .search-clear-btn';
  var SEL = '.comment-actions button, .comment-actions a, .rb-warn, .rb-mod, .rb-cv, .rb-reply, .rb-quote, .cmt-copy-link, .rb-rx-add';

  /* ---------- 1) simge düğmeleri ---------- */
  function prep(b) {
    if (b.__rbIco) return;
    b.__rbIco = 1;
    var label = (b.getAttribute('data-rb-tip') || b.getAttribute('aria-label') || b.textContent || '').replace(/\s+/g, ' ').trim();
    if (!label) return;
    var n = label.match(/^(\d+)\s+(.+)$/);           /* "2 Cevap" -> sayı görünür kalır */
    b.classList.add('rb-ico');
    b.setAttribute('data-rb-tip', label);
    b.setAttribute('aria-label', label);
    b.removeAttribute('title');
    if (n && !b.querySelector('.rb-cnt')) {
      var c = document.createElement('b');
      c.className = 'rb-cnt';
      c.textContent = n[1];
      b.appendChild(c);
    }
  }
  function scan(root) {
    (root.querySelectorAll ? root.querySelectorAll(SEL) : []).forEach(prep);
    if (root.matches && root.matches(SEL)) prep(root);
  }

  /* ---------- 2) basılı tutunca isim balonu ---------- */
  var tip = null, tipT = 0, holdT = 0, sx = 0, sy = 0, fired = 0, target = null;
  function hideTip() {
    clearTimeout(tipT);
    if (tip) { tip.remove(); tip = null; }
  }
  function showTip(el, custom) {
    hideTip();
    var text = custom || el.getAttribute('data-rb-tip');
    if (!text) return;
    tip = document.createElement('div');
    tip.className = 'rb-ltip';
    tip.setAttribute('role', 'tooltip');
    tip.textContent = text;
    document.body.appendChild(tip);
    var r = el.getBoundingClientRect(), w = tip.offsetWidth, h = tip.offsetHeight;
    var left = Math.min(Math.max(8, r.left + r.width / 2 - w / 2), window.innerWidth - w - 8);
    var top = r.top - h - 8;
    if (top < 8) top = r.bottom + 8;
    tip.style.left = left + 'px';
    tip.style.top = top + 'px';
    tipT = setTimeout(hideTip, SHOW_MS);
  }
  function cancelHold() { clearTimeout(holdT); holdT = 0; }

  var lastPT = 'mouse';
  document.addEventListener('pointerdown', function (e) {
    lastPT = e.pointerType || 'mouse';
    var el = e.target.closest && e.target.closest(HOLD_SEL);
    hideTip();
    if (!el || e.button) return;
    if (el.matches(IMG_SEL) && !el.closest('#rb-lb')) { var it = capOf(el) || el.getAttribute('alt') || ''; if (it) el.setAttribute('data-rb-tip', it); }
    if (!el.getAttribute('data-rb-tip')) { var tt = el.getAttribute('aria-label') || el.getAttribute('title') || (el.textContent || '').replace(/\s+/g, ' ').trim(); if (tt) el.setAttribute('data-rb-tip', tt); }
    fired = 0; target = el; sx = e.clientX; sy = e.clientY;
    cancelHold();
    holdT = setTimeout(function () { if (!el.getAttribute('data-rb-tip')) return; fired = 1; showTip(el); if (navigator.vibrate) { try { navigator.vibrate(12); } catch (x) {} } }, HOLD_MS);
  }, true);
  document.addEventListener('pointermove', function (e) {
    if (holdT && (Math.abs(e.clientX - sx) > 10 || Math.abs(e.clientY - sy) > 10)) cancelHold();
  }, true);
  ['pointerup', 'pointercancel', 'dragstart'].forEach(function (t) { document.addEventListener(t, cancelHold, true); });
  window.addEventListener('scroll', function () { cancelHold(); hideTip(); }, { passive: true, capture: true });

  /* uzun basış bittiğinde oluşan tıklama işlemi çalıştırmasın (ör. yanlışlıkla "Sil" olmasın) */
  document.addEventListener('click', function (e) {
    if (!fired) return;
    var el = e.target.closest && e.target.closest(HOLD_SEL);
    fired = 0;
    if (el && el === target) { e.preventDefault(); e.stopImmediatePropagation(); }
  }, true);
  /* mobilde uzun basışta çıkan sistem menüsünü engelle */
  document.addEventListener('contextmenu', function (e) {
    if (lastPT === 'mouse') return;                                   /* fare/sağ tık: tarayıcı menüsü açılır */
    if (e.target.closest && e.target.closest(HOLD_SEL)) e.preventDefault();   /* dokunmatik basılı tutma: isim gösterilir */
  }, true);




  /* ---------- 2a) görsel büyütme: tam ekran, yön görsele göre, konu başlığı + açıklama ---------- */
  var lb = null, lbKeys = null;
  function bigSrc(img) {
    var a = img.closest('a[href]'), h = a && a.getAttribute('href') || '';
    if (/\.(jpe?g|png|gif|webp|avif)(\?|#|$)/i.test(h)) return a.href;
    var o = img.getAttribute('data-orig-file') || img.getAttribute('data-large-file');
    if (o) return o;
    var src = img.currentSrc || img.src || '';
    if (/files\.wordpress\.com|\.wp\.com\//.test(src)) src = src.split('?')[0];
    return src;
  }
  function capOf(img) {
    var fig = img.closest('figure'), fc = fig && fig.querySelector('figcaption');
    var t = fc && fc.textContent.trim();
    if (!t) { var a = img.closest('a'); t = (img.getAttribute('data-image-description') || img.getAttribute('title') || (a && a.getAttribute('title')) || img.getAttribute('alt') || '').replace(/<[^>]*>/g, '').trim(); }
    return t;
  }
  function closeLb() {
    if (!lb) return;
    var el = lb; lb = null;
    document.removeEventListener('keydown', lbKeys, true);
    try { if (screen.orientation && screen.orientation.unlock) screen.orientation.unlock(); } catch (x) {}
    try { if (document.fullscreenElement && document.exitFullscreen) document.exitFullscreen(); } catch (x) {}
    el.remove();
    document.documentElement.classList.remove('rb-lb-open');
  }
  function openLb(img) {
    closeLb();
    hideTip();
    var h1 = document.querySelector('.post-title-container .entry-title, h1.entry-title, .entry-title');
    var title = (h1 && h1.textContent || document.title || '').replace(/\s+/g, ' ').trim();
    var cap = capOf(img);
    lb = document.createElement('div');
    lb.id = 'rb-lb'; lb.setAttribute('role', 'dialog'); lb.setAttribute('aria-modal', 'true'); lb.setAttribute('aria-label', title || 'Görsel');
    var stage = document.createElement('div'); stage.className = 'rb-lb-stage';
    var big = document.createElement('img'); big.alt = img.alt || title; big.decoding = 'async';
    big.src = img.currentSrc || img.src;                       /* önce eldeki görsel anında görünsün */
    stage.appendChild(big);
    var x = document.createElement('button'); x.type = 'button'; x.className = 'rb-lb-x'; x.setAttribute('aria-label', 'Kapat'); x.innerHTML = '<i class="fa-solid fa-xmark" aria-hidden="true"></i>';
    var capEl = document.createElement('div'); capEl.className = 'rb-lb-cap';
    if (title) { var t = document.createElement('div'); t.className = 'rb-lb-t'; t.textContent = title; capEl.appendChild(t); }
    if (cap && cap !== title) { var d = document.createElement('div'); d.className = 'rb-lb-d'; d.textContent = cap; capEl.appendChild(d); }
    lb.appendChild(stage); lb.appendChild(x); if (capEl.childNodes.length) lb.appendChild(capEl);
    document.body.appendChild(lb);
    document.documentElement.classList.add('rb-lb-open');

    var hi = bigSrc(img);
    if (hi && hi !== big.src) { var pre = new Image(); pre.onload = function () { if (lb && lb.contains(big)) big.src = hi; fit(pre); }; pre.src = hi; }
    function fit(im) {                                           /* yatay görsel → yatay, dikey görsel → dikey */
      var w = im.naturalWidth || big.naturalWidth, h = im.naturalHeight || big.naturalHeight;
      if (!w || !h) return;
      var mode = w >= h ? 'landscape' : 'portrait';
      lb.setAttribute('data-o', mode);
      try { if (screen.orientation && screen.orientation.lock) screen.orientation.lock(mode).catch(function () {}); } catch (x) {}
    }
    if (big.complete) fit(big); else big.addEventListener('load', function () { fit(big); }, { once: true });
    try { if (lb.requestFullscreen) { var pr = lb.requestFullscreen(); if (pr && pr.then) pr.then(function () { if (big.naturalWidth) fit(big); }).catch(function () {}); } } catch (x) {}

    lb.addEventListener('click', function (e) { if (e.target === big && e.detail > 1) return; closeLb(); });
    x.addEventListener('click', function (e) { e.stopPropagation(); closeLb(); });
    lbKeys = function (e) { if (e.key === 'Escape') { e.stopPropagation(); closeLb(); } };
    document.addEventListener('keydown', lbKeys, true);
    document.addEventListener('fullscreenchange', function f() { if (!document.fullscreenElement) { document.removeEventListener('fullscreenchange', f); if (lb) closeLb(); } });
  }
  document.addEventListener('click', function (e) {
    var img = e.target.closest && e.target.closest(IMG_SEL);
    if (!img || img.closest('#rb-lb, .avatar-image-container, #yorum-drawer, .comment-block')) return;
    if (img.classList.contains('emoji') || img.classList.contains('wp-smiley')) return;
    if ((img.naturalWidth && img.naturalWidth < 64) || (img.width && img.width < 40)) return;
    if (e.button || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey) return;
    tapGate(img, e, openLb, function (im) {
      var u = bigSrc(im);
      openOpts(im, capOf(im) || im.getAttribute('alt') || '', [
        ['fa-link', 'Görsel adresini kopyala', function () { copyText(u); }],
        ['fa-clone', 'Görseli yeni sekmede aç', function () { window.open(u, '_blank'); }]
      ]);
    });
  }, true);

  /* ---------- 2b) tek dokunuş = aç/işlem, hızlı 2-3 dokunuş = seçenekler ---------- */
  var MULTI_MS = 300, st = { el: null, n: 0, t: 0 }, passing = null, opts = null;
  function copyText(t) { try { if (navigator.clipboard) navigator.clipboard.writeText(t); } catch (x) {} }
  function tapGate(el, e, single, multi) {
    e.preventDefault(); e.stopImmediatePropagation();
    if (st.el === el) { st.n++; } else { st.el = el; st.n = 1; }
    clearTimeout(st.t);
    st.t = setTimeout(function () {
      var n = st.n, t = st.el; st.el = null; st.n = 0;
      if (n >= 2) multi(t); else single(t);
    }, MULTI_MS);
  }
  function closeOpts() { if (opts) { opts.remove(); opts = null; } }
  function openOpts(anchor, name, items) {
    closeOpts(); hideTip();
    opts = document.createElement('div');
    opts.className = 'rb-opts'; opts.setAttribute('role', 'menu');
    if (name) { var h = document.createElement('div'); h.className = 'rb-opts-h'; h.textContent = name; opts.appendChild(h); }
    items.forEach(function (it) {
      var b = document.createElement('button');
      b.type = 'button'; b.setAttribute('role', 'menuitem');
      b.innerHTML = '<i class="fa-solid ' + it[0] + '" aria-hidden="true"></i><span>' + it[1] + '</span>';
      b.addEventListener('click', function (ev) { ev.stopPropagation(); closeOpts(); it[2](); });
      opts.appendChild(b);
    });
    document.body.appendChild(opts);
    var r = anchor.getBoundingClientRect(), w = opts.offsetWidth, hh = opts.offsetHeight;
    var left = Math.min(Math.max(8, r.left + r.width / 2 - w / 2), window.innerWidth - w - 8);
    var top = r.bottom + 8; if (top + hh > window.innerHeight - 8) top = Math.max(8, r.top + Math.min(r.height, window.innerHeight) / 2 - hh / 2);
    opts.style.left = left + 'px'; opts.style.top = top + 'px';
  }
  document.addEventListener('pointerdown', function (e) { if (opts && !e.target.closest('.rb-opts')) closeOpts(); }, true);
  window.addEventListener('scroll', closeOpts, { passive: true, capture: true });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') closeOpts(); });

  document.addEventListener('click', function (e) {
    var a = e.target.closest && e.target.closest(LINK_SEL);
    if (!a || passing === a) return;
    if (e.button || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey || e.detail === 0) return;   /* klavye ve özel tıklamalar olduğu gibi */
    tapGate(a, e, function (el) { passing = el; try { el.click(); } finally { passing = null; } }, function (el) {
      var href = el.href, nm = el.getAttribute('title') || el.getAttribute('aria-label') || (el.textContent || '').replace(/\s+/g, ' ').trim();
      openOpts(el, nm, [
        ['fa-arrow-up-right-from-square', 'Aç', function () { location.href = href; }],
        ['fa-clone', 'Yeni sekmede aç', function () { var w = window.open(href, '_blank'); if (!w) location.href = href; }],
        ['fa-link', 'Bağlantıyı kopyala', function () { copyText(href); }]
      ]);
    });
  }, true);

  /* ---------- 3) PDF olarak kaydet / yazdır ---------- */
  function postUrlFor(btn) {
    var card = btn.closest('[data-post-url]');
    if (card) return card.getAttribute('data-post-url');
    var sb = btn.closest('.share-container');
    var cp = sb && sb.querySelector('.copy-link[data-url], .social-button.copy-link');
    return (cp && cp.getAttribute('data-url')) || location.href.split('#')[0];
  }
  document.addEventListener('click', function (e) {
    var b = e.target.closest && e.target.closest('.social-button.print-post');
    if (!b) return;
    e.preventDefault();
    e.stopPropagation();
    var sc = b.closest('.share-container');
    if (sc) sc.classList.remove('active');
    var url = postUrlFor(b), here = location.href.split('#')[0].split('?')[0];
    var clean = url.split('#')[0].split('?')[0];
    if (document.querySelector('.post-body.entry-content') && (clean === here || !b.closest('[data-post-url]'))) {
      printNow();
    } else {
      var u = url.split('#')[0] + (url.indexOf('?') > -1 ? '&' : '?') + 'rb_print=1';
      var w = window.open(u, '_blank');
      if (!w) location.href = u;
    }
  }, true);

  function printNow() {
    var imgs = Array.prototype.slice.call(document.querySelectorAll('.post-body img')).filter(function (i) { return !i.complete; });
    var wait = imgs.map(function (i) { return new Promise(function (r) { i.addEventListener('load', r); i.addEventListener('error', r); }); });
    if (document.fonts && document.fonts.ready) wait.push(document.fonts.ready);
    Promise.race([Promise.all(wait), new Promise(function (r) { setTimeout(r, 4000); })]).then(function () {
      setTimeout(function () { window.print(); }, 150);
    });
  }
  /* ?rb_print=1 ile açılan sayfa yüklenince yazdırma penceresini kendisi açar */
  if (/[?&]rb_print=1\b/.test(location.search)) {
    var go = function () {
      try { history.replaceState(null, '', location.href.replace(/([?&])rb_print=1&?/, '$1').replace(/[?&]$/, '')); } catch (x) {}
      printNow();
    };
    if (document.readyState === 'complete') go(); else window.addEventListener('load', go);
  }

  /* ---------- başlat ---------- */
  function holdOne(el) {
    if (el.querySelector && el.querySelector('img') && !(el.textContent || '').trim()) return;
    if (el.classList.contains('rb-hold') || el.classList.contains('rb-ico') || (el.closest && el.closest('.rb-opts, .rb-ltip'))) return;
    var lbl = el.getAttribute('aria-label') || el.getAttribute('title') || '';
    var txt = (el.textContent || '').replace(/\s+/g, ' ').trim();
    if (!el.matches(LINK_SEL) && !lbl && !txt) return;
    if (!el.matches(LINK_SEL) && txt.length > 3 && !lbl) return;       /* yazısı görünen düğmeler isim istemez */
    el.classList.add('rb-hold');
  }
  function hold(root) {
    if (root.matches && (root.matches(LINK_SEL) || root.matches(NAMED_SEL))) holdOne(root);
    if (!root.querySelectorAll) return;
    root.querySelectorAll(LINK_SEL + ', ' + NAMED_SEL).forEach(holdOne);
  }
  function init() {
    scan(document); hold(document);
    new MutationObserver(function (list) {
      list.forEach(function (m) { m.addedNodes.forEach(function (n) { if (n.nodeType === 1) { scan(n); hold(n); } }); });
    }).observe(document.body, { childList: true, subtree: true });
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init); else init();
})();

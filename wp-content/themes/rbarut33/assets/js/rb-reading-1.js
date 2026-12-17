
//<![CDATA[
(function () {
  var steps = [16, 18, 20, 22, 24], def = 2, cur = def;
  function ok() { return document.querySelector('.post-title-container.item-page') && document.querySelector('.post-body'); }
  function apply() {
    var r = document.documentElement;
    r.setAttribute('data-rb-fs', '1');
    r.style.setProperty('--rb-fs', steps[cur] + 'px');
    var m = document.getElementById('rb-fs-minus'), p = document.getElementById('rb-fs-plus');
    if (m) m.disabled = cur <= 0;
    if (p) p.disabled = cur >= steps.length - 1;
    try { window.dispatchEvent(new Event('resize')); } catch (e) {}
  }
  function init() {
    if (!ok()) return;
    try { var s = parseInt(localStorage.getItem('rbFs'), 10); if (s >= 0 && s < steps.length) cur = s; } catch (e) {}
    var ts = document.querySelector('.post-timestamp-container');
    if (ts && !document.querySelector('.rb-fs')) {
      var w = document.createElement('span'); w.className = 'rb-fs';
      w.innerHTML = '<button type="button" id="rb-fs-minus" aria-label="Yaz\u0131y\u0131 k\u00fc\u00e7\u00fclt">A\u2212</button><button type="button" id="rb-fs-plus" aria-label="Yaz\u0131y\u0131 b\u00fcy\u00fct">A+</button>';
      ts.appendChild(w);
      w.addEventListener('click', function (e) {
        var b = e.target.closest('button'); if (!b || b.disabled) return;
        cur += b.id === 'rb-fs-plus' ? 1 : -1;
        cur = Math.max(0, Math.min(steps.length - 1, cur));
        try { localStorage.setItem('rbFs', String(cur)); } catch (er) {}
        apply();
      });
    }
    if (cur !== def) apply(); else { var m = document.getElementById('rb-fs-minus'); if (m) m.disabled = false; }
    /* okuma oranı: yalnızca yazı sayfalarında; ulaşılan en yüksek oran "rbarut33" kaydında (pct) saklanır */
    if (document.body.getAttribute('data-page-type') !== 'item') return;
    var KEY = 'rbarut33', cu = document.querySelector('link[rel=canonical]'), me = '', best = 0, saved = 0, tmr = 0, raf = 0, ready = false, completedShown = false, doneTimer = 0;
    try { me = new URL(cu ? cu.href : location.href, location.href).pathname; } catch (e) {}
    try { var o0 = JSON.parse(localStorage.getItem(KEY) || 'null'); if (o0 && o0.pct && o0.pct[me] > 0) best = saved = Math.min(100, o0.pct[me] | 0); } catch (e) {}
    completedShown = best >= 100;
    window.rbPctNow = function () { return best; };
    var hold = null; /* listeye (yeniden) eklenince oran sıfırlanır; yeniden kaydırılana kadar sayılmaz */
    window.rbPctReset = function () {
      best = 0; saved = 0; completedShown = false; hold = window.pageYOffset || 0;
      clearTimeout(tmr); clearTimeout(doneTimer);
      var tg = document.getElementById('rb-pct'); if (tg) tg.classList.remove('done', 'on');
      try { show(); } catch (e) {}
    };
    var tag = document.getElementById('rb-pct');
    if (!tag) { tag = document.createElement('div'); tag.id = 'rb-pct'; document.body.appendChild(tag); }
    tag.setAttribute('role', 'status'); tag.setAttribute('aria-live', 'polite'); tag.removeAttribute('aria-hidden');
    function show() {
      if (best >= 100) {
        if (!completedShown) {
          completedShown = true;
          tag.textContent = '✓ %100 tamamlandı';
          tag.classList.add('done', 'on');
          try { window.dispatchEvent(new Event('rbpctdone')); } catch (e) {}
          doneTimer = setTimeout(function () { tag.classList.remove('on'); }, 1700);
        }
        return;
      }
      clearTimeout(doneTimer);
      tag.classList.remove('done');
      tag.textContent = '%' + best + ' okundu';
      tag.classList.toggle('on', best > 0);
    }
    function persist() {
      tmr = 0;
      if (!me || best <= saved) return;
      try {
        var o = JSON.parse(localStorage.getItem(KEY) || 'null');
        if (!o || typeof o !== 'object') return;
        if (!o.pct || typeof o.pct !== 'object') o.pct = {};
        if ((o.pct[me] | 0) < best) o.pct[me] = best;
        var ks = Object.keys(o.pct);
        if (ks.length > 1500) ks.slice(0, ks.length - 1200).forEach(function (k) { delete o.pct[k]; });
        localStorage.setItem(KEY, JSON.stringify(o));
        saved = best;
      } catch (e) {}
    }
    function upd() {
      raf = 0;
      if (hold !== null) { if (Math.abs((window.pageYOffset || 0) - hold) < 8) return; hold = null; }
      var b = document.querySelector('.post-body'); if (!b) return;
      var r = b.getBoundingClientRect(), vh = window.innerHeight || 700;
      var p = r.height > 0 ? Math.round((vh - r.top) / r.height * 100) : 0;
      p = Math.max(0, Math.min(100, p));
      if (p > best) { best = p; clearTimeout(tmr); tmr = setTimeout(persist, 800); try { window.dispatchEvent(new Event('rbpct')); } catch (e) {} }
      show();
    }
    function sched() { if (ready && !raf) raf = requestAnimationFrame(upd); }
    window.addEventListener('scroll', sched, { passive: true, capture: true });
    window.addEventListener('resize', sched);
    window.addEventListener('pagehide', persist);
    document.addEventListener('visibilitychange', function () { if (document.hidden) persist(); });
    if (document.readyState === 'complete') { ready = true; sched(); }
    else window.addEventListener('load', function () { setTimeout(function () { ready = true; sched(); }, 600); });
    show();
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init); else init();
})();
//]]>

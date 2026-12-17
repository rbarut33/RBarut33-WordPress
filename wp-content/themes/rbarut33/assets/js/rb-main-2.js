//<![CDATA[
window.rbBlogId = 'rbarut33';
/* s295: en son açılan her zaman en önde. Açılan her panel katman sayacıyla öne alınır, açık kalan diğerleri kapanmaz.
   Yan düğmeler (dock) ve yüzen düğmeler hiçbir zaman açık panelin önüne geçmez, yerlerinden oynamaz. */
(function () {
  var z = 10100;
  window.rbFront = function (el) { if (!el) return; if (window.rbRaise) window.rbRaise(el); else el.style.zIndex = String(++z); };
  var SEL = '#yorum-drawer-wrap,#translateFloatPanel,#notifPanel,#followFloatPanel,.rb-pf-panel,#rb-mail-overlay';
  function isOpen(el) { var c = el.classList; return c.contains('open') || c.contains('on') || c.contains('show') || c.contains('active'); }
  /* Sayfa içinde açılan paneller (paylaş, bayrak/tarih menüsü) ana kapsayıcının katmanında kalır;
     üstüne binen sabit düğmeler panelin arkasına alınır. */
  var INP = '.share-container.active .social-buttons, .rb-tb-menu.open';
  var fx = null, under = [], rf = 0;
  function fixedList() {
    var out = [], all = document.body.getElementsByTagName('*');
    for (var i = 0; i < all.length; i++) {
      var e = all[i];
      if (e.offsetParent !== null) continue;
      var cs = getComputedStyle(e);
      if (cs.position !== 'fixed' || cs.display === 'none') continue;
      if (e.matches(SEL) || e.matches('#rb-lb,#rb-qr,#rb-yd-canvas,#rb-ny-canvas,#rb-tip,#rb-rl-toast,#yorum-drawer,#yorum-drawer-overlay,#cookieChoiceInfo,.cookie-choices-info')) continue;
      var r = e.getBoundingClientRect();
      if (r.width > 160 || r.height > 160 || !r.width) continue;
      out.push(e);
    }
    return out;
  }
  function hit(a, b) { return a.left < b.right && a.right > b.left && a.top < b.bottom && a.bottom > b.top; }
  function refresh() {
    rf = 0;
    var ps = document.querySelectorAll(INP);
    if (!ps.length) { under.forEach(function (e) { e.classList.remove('rb-under'); }); under = []; fx = null; return; }
    if (!fx) fx = fixedList();
    var rs = [];
    for (var i = 0; i < ps.length; i++) rs.push(ps[i].getBoundingClientRect());
    var now = [];
    fx.forEach(function (e) {
      var r = e.getBoundingClientRect(), h = false;
      for (var k = 0; k < rs.length; k++) if (hit(r, rs[k])) { h = true; break; }
      if (h) { e.classList.add('rb-under'); now.push(e); } else e.classList.remove('rb-under');
    });
    under = now;
  }
  /* s312: açık paylaş panelinin üst katmanlarını öne al, kapanınca eski hâline getir */
  var lifted = [];
  function lift() {
    lifted.forEach(function (e) { e.classList.remove('rb-sh-lift'); if (e._rbPos) { e.style.position = ''; e._rbPos = 0; } });
    lifted = [];
    var act = document.querySelectorAll('.share-container.active');
    for (var i = 0; i < act.length; i++) {
      var e = act[i].parentElement;
      while (e && e !== document.body && !e.classList.contains('main-container')) {
        var cs = getComputedStyle(e);
        var ctx = cs.zIndex !== 'auto' || cs.transform !== 'none' || cs.filter !== 'none' || parseFloat(cs.opacity) < 1 || cs.isolation === 'isolate' || /paint|layout|strict|content/.test(cs.contain || '') || cs.willChange.indexOf('transform') > -1;
        if (ctx) {
          if (cs.position === 'static') { var pd = e.parentElement ? getComputedStyle(e.parentElement).display : ''; if (!/flex|grid/.test(pd)) { e.style.position = 'relative'; e._rbPos = 1; } }
          e.classList.add('rb-sh-lift'); lifted.push(e);
        }
        e = e.parentElement;
      }
    }
  }
  function sched() { if (!rf) rf = requestAnimationFrame(refresh); }
  function init() {
    try {
      new MutationObserver(function (ms) {
        var any = false;
        ms.forEach(function (m) {
          var t = m.target; if (!t.matches) return;
          if (t.matches(SEL)) { var o = isOpen(t); if (o && !t._rbo) window.rbFront(t); t._rbo = o; }
          if (t.matches('.share-container, .rb-tb-menu')) any = true;
        });
        if (any) { lift(); fx = null; sched(); setTimeout(sched, 120); }
      }).observe(document.body, { attributes: true, attributeFilter: ['class'], subtree: true });
    } catch (e) {}
    window.addEventListener('scroll', function () { if (under.length || document.querySelector(INP)) sched(); }, { passive: true });
    window.addEventListener('resize', function () { fx = null; sched(); });
    document.addEventListener('pointerdown', function (e) {
      var p = e.target.closest && e.target.closest(SEL);
      if (p && isOpen(p)) window.rbFront(p);
    }, true);
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init); else init();
})();
//]]>

/* Çerez / izin tercihleri: istatistik (a) ve gömülü içerik (e). Seçim 6 ay saklanır. */
(function () {
  'use strict';
  var KEY = 'rb_consent', DAYS = 183, V = 1;
  function read() {
    var m = null;
    try { m = (document.cookie.match(/(?:^|;\s*)rb_consent=([^;]+)/) || [])[1]; } catch (e) {}
    if (!m) { try { m = localStorage.getItem(KEY); } catch (e) {} }
    if (!m) return null;
    var p = decodeURIComponent(m).split('.');
    if (+p[0] !== V) return null;
    var t = +p[3] || 0;
    if (!t || Date.now() - t > DAYS * 864e5) return null;
    return { a: p[1] === '1', e: p[2] === '1', t: t };
  }
  function write(a, e) {
    var v = V + '.' + (a ? 1 : 0) + '.' + (e ? 1 : 0) + '.' + Date.now();
    try { document.cookie = KEY + '=' + encodeURIComponent(v) + '; path=/; max-age=' + (DAYS * 86400) + '; SameSite=Lax' + (location.protocol === 'https:' ? '; Secure' : ''); } catch (x) {}
    try { localStorage.setItem(KEY, v); } catch (x) {}
  }
  var cur = read(), ui = null;

  function runScripts() {
    var l = document.querySelectorAll('script[type="text/plain"][data-rb-consent="a"]');
    [].forEach.call(l, function (o) {
      var s = document.createElement('script');
      [].forEach.call(o.attributes, function (at) { if (at.name !== 'type' && at.name !== 'data-rb-consent') s.setAttribute(at.name, at.value); });
      s.text = o.text;
      o.parentNode.replaceChild(s, o);
    });
  }
  function runEmbeds() {
    [].forEach.call(document.querySelectorAll('iframe[data-rb-src]'), function (f) {
      var h = f.previousElementSibling; if (h && h.hasAttribute('data-rb-hold')) h.remove();
      f.src = f.getAttribute('data-rb-src'); f.removeAttribute('data-rb-src'); f.hidden = false;
    });
  }
  function apply() { if (cur && cur.a) runScripts(); if (cur && cur.e) runEmbeds(); }

  function el(t, c, h) { var x = document.createElement(t); if (c) x.className = c; if (h != null) x.innerHTML = h; return x; }
  function build() {
    if (ui) return ui;
    ui = el('div', 'rb-ck', '');
    ui.setAttribute('role', 'dialog'); ui.setAttribute('aria-label', 'Çerez tercihleri'); ui.hidden = true;
    ui.innerHTML =
      '<div class="rb-ck-in">' +
      '<b class="rb-ck-t"><i class="fa-solid fa-cookie-bite" aria-hidden="true"></i> Çerez tercihlerin</b>' +
      '<p class="rb-ck-p">Sitenin çalışması için gerekli çerezler her zaman açıktır. İstatistik ve üçüncü taraf içerikleri (YouTube, Twitch, Kick, Facebook) ancak sen izin verirsen çalışır. Dilediğin zaman değiştirebilirsin.</p>' +
      '<div class="rb-ck-opts" hidden>' +
      '<label class="rb-ck-o"><input type="checkbox" checked disabled> <span><b>Gerekli</b> Giriş, üyelik ve tercihlerin saklanması. Kapatılamaz.</span></label>' +
      '<label class="rb-ck-o"><input type="checkbox" id="rbCkA"> <span><b>İstatistik</b> Google Analytics ile siteyi kaç kişinin, hangi yazıları okuduğunu anonim ölçer.</span></label>' +
      '<label class="rb-ck-o"><input type="checkbox" id="rbCkE"> <span><b>Gömülü içerik</b> Yan panellerdeki ve yazılardaki YouTube, Twitch, Kick, Facebook oynatıcıları.</span></label>' +
      '</div>' +
      '<div class="rb-ck-b"><button type="button" class="rb-ck-ok" data-ck="all">Kabul et</button><button type="button" class="rb-ck-no" data-ck="none">Reddet</button><button type="button" class="rb-ck-mg" data-ck="manage">Yönet</button></div>' +
      '</div>';
    document.body.appendChild(ui);
    ui.addEventListener('click', function (ev) {
      var b = ev.target.closest && ev.target.closest('[data-ck]'); if (!b) return;
      var k = b.getAttribute('data-ck'), opts = ui.querySelector('.rb-ck-opts');
      if (k === 'all') save(true, true);
      else if (k === 'none') save(false, false);
      else if (k === 'manage') {
        if (opts.hidden) { opts.hidden = false; b.textContent = 'Seçimi kaydet'; b.setAttribute('data-ck', 'save'); }
      } else if (k === 'save') save(ui.querySelector('#rbCkA').checked, ui.querySelector('#rbCkE').checked);
    });
    return ui;
  }
  function open() {
    var u = build();
    u.querySelector('#rbCkA').checked = !!(cur && cur.a);
    u.querySelector('#rbCkE').checked = !!(cur && cur.e);
    u.hidden = false; document.documentElement.classList.add('rb-ck-open');
  }
  function close() { if (ui) ui.hidden = true; document.documentElement.classList.remove('rb-ck-open'); }
  function save(a, e) {
    var was = cur; write(a, e); cur = read(); close(); btn();
    if ((was && ((was.a && !a) || (was.e && !e)))) { location.reload(); return; } /* verilmiş izin geri alındıysa yüklenmiş kodu temizlemek için yenile */
    apply();
    try { window.dispatchEvent(new CustomEvent('rbconsent', { detail: cur })); } catch (x) {}
  }
  function btn() {
    var b = document.getElementById('rbCkBtn');
    if (b) return;
    b = el('button', 'rb-ck-fab', '<i class="fa-solid fa-cookie-bite" aria-hidden="true"></i>');
    b.id = 'rbCkBtn'; b.type = 'button'; b.title = 'Çerez tercihleri'; b.setAttribute('aria-label', 'Çerez tercihleri');
    b.addEventListener('click', open);
    document.body.appendChild(b);
  }
  function holder(msg, cb) {
    var d = el('div', 'rb-embed-hold', ''); d.textContent = msg + ' ';
    var k = el('button', 'rb-embed-ok', 'İzin ver ve göster'); k.type = 'button';
    k.addEventListener('click', function () { write(cur ? cur.a : false, true); cur = read(); runEmbeds(); if (cb) cb(); try { window.dispatchEvent(new CustomEvent('rbconsent', { detail: cur })); } catch (x) {} });
    d.appendChild(k); return d;
  }
  window.rbConsent = { has: function (c) { return !!(cur && cur[c]); }, open: open, holder: holder };

  document.addEventListener('click', function (ev) {
    var k = ev.target.closest && ev.target.closest('.rb-embed-ok'); if (!k || k.closest('.rb-embed-hold[data-rb-hold]') === null) return;
    write(cur ? cur.a : false, true); cur = read(); runEmbeds();
  });
  function init() { btn(); if (!cur) open(); apply(); }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init); else init();
})();

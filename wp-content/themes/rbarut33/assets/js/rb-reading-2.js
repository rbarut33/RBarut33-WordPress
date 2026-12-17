
//<![CDATA[
(function () {
  var KEY = 'rbarut33'; /* tek kayıt: {list:[{u,t}...], seen:{yol:zaman} = GÖRÜLDÜ (kartlardaki göz, otomatik), read:{yol:zaman} = OKUNDU (listedeki tik, elle açılıp kapanır), hideL:0|1} */
  function db() {
    try {
      var o = JSON.parse(localStorage.getItem(KEY) || 'null');
      if (!o || typeof o !== 'object') {
        o = { list: [], seen: {}, pct: {}, hideL: 0 };
        var old = JSON.parse(localStorage.getItem('rbList') || '[]');
        if (Array.isArray(old)) o.list = old;
        if (localStorage.getItem('rbHideL') === '1') o.hideL = 1;
        if (old.length || o.hideL) localStorage.setItem(KEY, JSON.stringify(o));
        localStorage.removeItem('rbList'); localStorage.removeItem('rbHideL');
      }
      if (!Array.isArray(o.list)) o.list = [];
      if (!o.seen || typeof o.seen !== 'object') o.seen = {};
      if (!o.pct || typeof o.pct !== 'object') o.pct = {};
      if (!o.read || typeof o.read !== 'object') o.read = {};
      if (o._rbReadV2 !== 1) { o.read = {}; o._rbReadV2 = 1; try { localStorage.setItem(KEY, JSON.stringify(o)); } catch (e2) {} }
      o.list.forEach(function (e) { if (e && e.r) { if (!o.seen[e.u]) o.seen[e.u] = Date.now(); delete e.r; } });
      return o;
    } catch (e) { return { list: [], seen: {}, read: {}, pct: {}, hideL: 0 }; }
  }
  function dbSave(o) { try { localStorage.setItem(KEY, JSON.stringify(o)); } catch (e) {} }
  function load() { return db().list.filter(function (e) { return e && e.u; }); }
  function save(a) { var o = db(); o.list = a; dbSave(o); }
  function seenMap() { return db().seen; }
  function readMap() { return db().read; }
  /* okundu (liste tiki): görüldü işaretinden bağımsızdır; tiki kaldırmak gözü etkilemez */
  function setRead(u, v) {
    var o = db();
    if (v) o.read[u] = Date.now(); else delete o.read[u];
    dbSave(o);
  }
  /* görüldü işareti: her yazı sayfası açıldığında kaydolur (listede olsun olmasın); en çok 1500 kayıt tutulur */
  function setSeen(u, v) {
    var o = db();
    if (v) {
      o.seen[u] = Date.now();
      var ks = Object.keys(o.seen);
      if (ks.length > 1500) { ks.sort(function (x, y) { return o.seen[x] - o.seen[y]; }).slice(0, ks.length - 1200).forEach(function (k) { delete o.seen[k]; }); }
    } else delete o.seen[u];
    dbSave(o);
  }
  function path(u) { try { return new URL(u, location.href).pathname; } catch (e) { return ''; } }
  function idx(a, u) { for (var i = 0; i < a.length; i++) if (a[i].u === u) return i; return -1; }
  function clean(s) { return String(s || '').replace(/\s+/g, ' ').trim(); }
  function isItem() { return document.body.getAttribute('data-page-type') === 'item'; }
  function curInfo() {
    var h = document.querySelector('.post-title-container .entry-title');
    var cu = document.querySelector('link[rel=canonical]');
    return { u: path(cu ? cu.href : location.href), t: clean(h ? h.textContent : document.title) };
  }
  function cardInfo(card) {
    var a = card.querySelector('.toc-item-title a');
    return { u: path(card.getAttribute('data-post-url') || (a && a.href) || ''), t: clean(card.getAttribute('data-post-title') || (a && a.textContent)) };
  }
  function toast(m, el) {
    var t = document.getElementById('rb-rl-toast');
    if (!t) { t = document.createElement('div'); t.id = 'rb-rl-toast'; document.body.appendChild(t); }
    t.className = ''; t.onclick = null; t.style.removeProperty('--rb-ay'); t._rbPlace = null;
    t.textContent = m;
    var vw = window.innerWidth, vh = window.innerHeight, w = t.offsetWidth, h = t.offsetHeight, x, y;
    if (el && el.getBoundingClientRect) {
      var r = el.getBoundingClientRect();
      x = r.right + 6; y = r.top + r.height / 2 - h / 2;
      if (x + w > vw - 8) x = Math.max(8, r.left - w - 6);
    } else { x = (vw - w) / 2; y = vh - 90; }
    t.style.left = Math.round(Math.max(8, x)) + 'px'; t.style.top = Math.round(Math.min(Math.max(8, y), vh - h - 8)) + 'px';
    t.classList.add('on');
    clearTimeout(t._h); t._h = setTimeout(function () { t.classList.remove('on'); }, 1800);
  }
  function askNextTopic(next) {
    var t = document.getElementById('rb-rl-toast');
    if (!t) { t = document.createElement('div'); t.id = 'rb-rl-toast'; document.body.appendChild(t); }
    clearTimeout(t._h);
    t.className = 'rb-next-question on';
    t.innerHTML = '<span>Bu konu %100 tamamlandı. Sonraki konuya geçmek ister misiniz?</span><span class="rb-next-actions"><button type="button" data-rb-next="go">Sonraki konuya geç</button><button type="button" data-rb-next="stay">Burada kal</button></span>';
    function yerles() {
      var vw = window.innerWidth, vh = window.innerHeight, p = document.getElementById('rb-lp'), r = p ? p.getBoundingClientRect() : null;
      var yanda = !!(r && r.width > 0 && r.height > 0 && r.right > 0);
      t.style.left = '0px'; t.style.top = '0px';
      var x, y, w, h;
      if (yanda) {
        x = Math.round(r.right + 14);
        t.style.maxWidth = Math.min(300, vw - x - 8) + 'px';
        w = t.offsetWidth; h = t.offsetHeight;
        yanda = (vw - x - 8) >= 190;
      }
      if (yanda) {
        y = Math.round(Math.min(Math.max(8, r.top + r.height / 2 - h / 2), vh - h - 8));
        t.style.setProperty('--rb-ay', Math.round(Math.min(Math.max(18, r.top + r.height / 2 - y), h - 18)) + 'px');
        t.classList.remove('rb-no-arrow');
      } else {
        t.style.maxWidth = Math.min(300, vw - 16) + 'px';
        w = t.offsetWidth; h = t.offsetHeight;
        x = Math.round((vw - w) / 2); y = Math.round((vh - h) / 2);
        t.classList.add('rb-no-arrow');
      }
      t.style.left = Math.max(8, x) + 'px'; t.style.top = y + 'px';
    }
    yerles();
    t._rbPlace = yerles;
    if (!window._rbNextRs) { window._rbNextRs = 1; window.addEventListener('resize', function () { var q = document.getElementById('rb-rl-toast'); if (q && q._rbPlace && q.classList.contains('on')) q._rbPlace(); }); }
    t.onclick = function (e) {
      var b = e.target.closest('[data-rb-next]'); if (!b) return;
      t.classList.remove('on'); t.onclick = null;
      if (b.getAttribute('data-rb-next') === 'go' && next && next.u) { setHide(true, true); location.href = next.u; }
    };
  }
  function setHide(h) {
    document.documentElement.classList.toggle('rb-hide-l', h);
  }
  /* listedeki yazıların okundu / görüldü / okuma oranı kayıtlarını siler: yazı hiç okunmamış gibi baştan başlar */
  function forgetStates(us) {
    var o = db();
    us.forEach(function (u) { delete o.read[u]; delete o.seen[u]; delete o.pct[u]; });
    dbSave(o);
    try { if (isItem() && us.indexOf(curInfo().u) > -1 && window.rbPctReset) window.rbPctReset(); } catch (e) {}
  }
  function toggle(u, t, el) {
    var a = load(), i = idx(a, u);
    if (i > -1) { a.splice(i, 1); save(a); toast('Listeden çıkarıldı', el); }
    else { a.push({ u: u, t: t }); forgetStates([u]); save(a); toast('Listeye eklendi', el); } /* daha önce okunmuş olsa bile okunmamış başlar */
    refresh();
  }
  function starHtml(on) { return '<i class="fa-regular fa-bookmark rb-bk-o" aria-hidden="true"></i><i class="fa-solid fa-bookmark rb-bk-f" aria-hidden="true"></i>'; }
  function mkStar() { var b = document.createElement('button'); b.type = 'button'; b.className = 'rb-star'; b.setAttribute('aria-label', 'Listeye ekle'); return b; }

  function injectStars() {
    document.querySelectorAll('.toc-item').forEach(function (c) {
      if (c.querySelector(':scope > .rb-inline-cm')) { c.style.setProperty('padding-bottom', '0px', 'important'); c.style.setProperty('--rb-hb', '0px'); return; }
      var row = c.querySelector('.toc-title-row');
      if (!row) return;
      var title = row.querySelector('.toc-item-title');
      if (!title) return;
      if (!row.querySelector('.rb-star')) {
        var st = mkStar();
        st.className = 'rb-star rb-star-inline';
        title.parentNode.insertBefore(st, title);
      }
    });
    var f = document.querySelector('.post-footer-meta');
    if (f && !isItem()) { var os = f.querySelector('.rb-star'); if (os) os.remove(); }
    if (f && isItem()) {
      var titleBox = document.querySelector('main .post-title-container.item-page');
      if (titleBox) {
        var h = titleBox.querySelector('.entry-title');
        if (h && !titleBox.querySelector('.rb-star')) {
          var st = mkStar();
          st.className = 'rb-star rb-star-inline';
          h.parentNode.insertBefore(st, h);
        }
      }
    }
  }

  /* sol kayan liste */
  var panel;
  function ensureUI() {
    if (panel) return;
    panel = document.createElement('div'); panel.id = 'rb-lp'; panel.setAttribute('role', 'complementary'); panel.setAttribute('aria-label', 'Liste');
    document.body.appendChild(panel);
    document.documentElement.classList.add('rb-hide-l'); /* kendiliğinden açılmaz; şeride basınca açılır */
  }
  function buildPanel() {
    var a = load(), n = a.length, sm = readMap(), me = isItem() ? curInfo().u : '', mi = me ? idx(a, me) : -1;
    var h = '<div class="rb-lp-head"><button type="button" class="rb-lp-ib rb-lp-clear" aria-label="Listeyi temizle" title="Listeyi temizle"><i class="fa-solid fa-xmark"></i></button>';
    h += '<button type="button" class="rb-lp-ib rb-lp-prev" aria-label="Önceki" title="Önceki"' + (mi > -1 && mi === 0 ? ' disabled' : '') + '><i class="fa-solid fa-chevron-left"></i></button>';
    h += '<span>Liste (' + n + ')</span>';
    h += '<button type="button" class="rb-lp-ib rb-lp-next" aria-label="Sonraki" title="Sonraki"' + (mi > -1 && mi === n - 1 ? ' disabled' : '') + '><i class="fa-solid fa-chevron-right"></i></button>';
    h += '<button type="button" class="rb-lp-ib rb-lp-start" aria-label="Listeyi başlat" title="Listeyi başlat"><i class="fa-solid fa-play"></i></button></div><div class="rb-lp-body"><ol class="rb-lp-ol">';
    a.forEach(function () { h += '<li><button type="button" class="rb-lp-x" aria-label="Listeden çıkar" title="Listeden çıkar"><i class="fa-solid fa-trash-can"></i></button><span class="rb-lp-grip" aria-label="Sürükleyerek sırayı değiştir"><i class="fa-solid fa-grip-vertical"></i></span><span class="rb-lp-n"></span><span class="rb-lp-t"><a href=""></a></span><button type="button" class="rb-lp-ok"><i class="fa-regular fa-square"></i></button></li>'; });
    h += '</ol></div><span class="rb-x" role="button" aria-label="Listeyi gizle / göster"><svg viewBox="0 0 7 11" aria-hidden="true"><path d="M6 1L1.5 5.5 6 10" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg></span>';
    var sc = panel.querySelector('.rb-lp-body'), top = sc ? sc.scrollTop : 0;
    panel.innerHTML = h;
    var lis = panel.querySelectorAll('.rb-lp-ol li');
    for (var k = 0; k < lis.length; k++) {
      var li = lis[k], e = a[k], ln = li.querySelector('a'), ok = li.querySelector('.rb-lp-ok'), r = !!sm[e.u];
      li.setAttribute('data-u', e.u); if (e.u === me) li.className = 'cur';
      ln.href = e.u; ln.textContent = e.t || e.u; ln.title = e.t || '';
      ok.classList.toggle('on', r); ok.innerHTML = '<i class="' + (r ? 'fa-solid fa-square-check' : 'fa-regular fa-square') + '"></i>';
      ok.setAttribute('aria-label', r ? 'Okundu işaretini kaldır' : 'Okundu olarak işaretle'); ok.setAttribute('title', r ? 'Okundu' : 'Henüz okunmadı');
    }
    var nb = panel.querySelector('.rb-lp-body'); if (nb) nb.scrollTop = top;
    fitPanel(); marq();
  }
  /* panelin en büyük yüksekliği = o an görünen ekran - panelin üstü - alt pay (adres çubuğu/klavye dahil) */
  function fitPanel() {
    if (!panel) return;
    var vv = window.visualViewport, vh = Math.min(window.innerHeight || 99999, vv ? vv.height : 99999);
    var top = parseFloat(getComputedStyle(panel).top) || 0;
    panel.style.maxHeight = Math.max(96, Math.floor(vh - top - 12)) + 'px';
  }
  function marq() {
    if (!panel) return;
    panel.querySelectorAll('.rb-lp-t').forEach(function (t) {
      var a = t.firstChild; if (!a) return;
      a.classList.remove('mq'); a.style.removeProperty('--sh');
      var d = a.offsetWidth - t.clientWidth;
      if (d > 2) { a.style.setProperty('--sh', (-d) + 'px'); a.style.setProperty('--d', Math.max(6, Math.round(d / 18)) + 's'); a.classList.add('mq'); }
    });
  }
  var lastSig = '', listDoneShown = false;
  function refresh() {
    var a = load(), sm = seenMap(), pm = db().pct || {};
    document.querySelectorAll('.rb-star').forEach(function (b) {
      var c = b.closest('.toc-item'), u = c ? cardInfo(c).u : curInfo().u, on = idx(a, u) > -1, st = on ? '1' : '0';
      if (b.getAttribute('data-on') === st) return;
      b.setAttribute('data-on', st); b.classList.toggle('on', on); b.innerHTML = starHtml(on);
      b.setAttribute('aria-label', on ? 'Listeden çıkar' : 'Listeye ekle');
    });
    document.querySelectorAll('.toc-item').forEach(function (c) {
      var u = cardInfo(c).u, on = !!(u && sm[u]), box = c.querySelector('.toc-item-thumbnail-container'), meta = c.querySelector('.toc-meta-row'), eye, bar, pb;
      c.classList.toggle('rb-seen', on);
      if (!meta) return;
      var oldBar = box && box.querySelector('.rb-bdg'); if (oldBar) oldBar.remove();
      bar = meta.querySelector('.rb-card-progress');
      if (!bar) { bar = document.createElement('span'); bar.className = 'rb-card-progress rb-bdg'; meta.insertBefore(bar, meta.firstChild); }
      var pv = Math.max(0, Math.min(100, pm[u] | 0));
      /* 1) görüldü rozeti: yalnızca bakılmış konularda, yeşil */
      eye = bar.querySelector('.rb-eye');
      if (!eye) {
        eye = document.createElement('span'); eye.className = 'rb-eye'; eye.setAttribute('role', 'img');
        eye.innerHTML = '<i class="fa-solid fa-eye"></i><span class="rb-eye-t"></span><span class="rb-eye-p"></span>'; bar.insertBefore(eye, bar.firstChild);
      }
      var el = on ? 'Görüldü' : 'Görülmedi', ei = eye.querySelector('i'), et = eye.querySelector('.rb-eye-t'), ic2 = on ? 'fa-solid fa-eye' : 'fa-solid fa-eye-slash';
      eye.classList.toggle('rb-eye-0', !on);
      if (ei && ei.className !== ic2) ei.className = ic2;
      if (et && et.textContent !== el) et.textContent = el;
      if (eye.getAttribute('title') !== el) { eye.setAttribute('title', el); eye.setAttribute('aria-label', el); }
      /* 2) yüzde rozeti: her kartta; 0 = gri, yarım = kehribar, %100 = yeşil */
      pb = bar.querySelector('.rb-pcb');
      if (!pb) { pb = document.createElement('span'); pb.className = 'rb-pcb'; pb.setAttribute('role', 'img'); bar.appendChild(pb); }
      /* iki rozet aynı renkteyse tek rozet: hiç bakılmamış (gri+gri) ya da görülmüş ve %100 (yeşil+yeşil) */
      var merged = !on || pv >= 100, ep = eye.querySelector('.rb-eye-p');
      if (ep && ep.textContent !== (merged ? '%' + pv : '')) ep.textContent = merged ? '%' + pv : '';
      pb.classList.toggle('rb-hide', merged);
      var tx = '%' + pv, st = pv >= 100 ? 'full' : (pv > 0 ? 'part' : 'zero'),
          tt = pv > 0 ? '%' + pv + ' okundu, %' + (100 - pv) + ' kaldı' : (on ? 'Okuma oranı %0' : 'Hiç bakılmadı · %0');
      if (pb.textContent !== tx) pb.textContent = tx;
      if (pb.getAttribute('data-st') !== st) pb.setAttribute('data-st', st);
      /* oran arttıkça renk gri -> kehribar -> yeşil arasında kayar */
      var c0 = [120, 120, 120], c1 = [176, 110, 0], c2 = [0, 100, 0], ca, cb, tt2;
      if (pv <= 50) { ca = c0; cb = c1; tt2 = pv / 50; } else { ca = c1; cb = c2; tt2 = (pv - 50) / 50; }
      pb.style.backgroundColor = 'rgb(' + [0, 1, 2].map(function (i) { return Math.round(ca[i] + (cb[i] - ca[i]) * tt2); }).join(',') + ')';
      if (pb.getAttribute('title') !== tt) { pb.setAttribute('title', tt); pb.setAttribute('aria-label', tt); }
    });
    ensureUI();
    var rm = readMap();
    var allDone = a.length > 0 && a.every(function (e) { return !!rm[e.u]; });
    if (allDone && !listDoneShown) { toast('Listedekiler bitti'); listDoneShown = true; }
    if (!allDone) listDoneShown = false;
    var sig = JSON.stringify(a) + '|' + a.map(function (e) { return rm[e.u] ? 1 : 0; }).join('') + '|' + (isItem() ? curInfo().u : '');
    if (sig !== lastSig && !drag && !press) { lastSig = sig; if (a.length) buildPanel(); }
    panel.classList.toggle('has', a.length > 0);
  }

  /* sıralama: ⋮⋮ simgesinden hemen, yazının/numaranın üzerinde ise basılı tutarak (yaklaşık 0,4 sn) sürükle */
  var drag = null, press = null, dragStamp = 0;
  function beginDrag(li, pid, target) {
    drag = { li: li, ol: li.parentNode }; li.classList.add('drag');
    try { target.setPointerCapture(pid); } catch (x) {}
    try { if (navigator.vibrate) navigator.vibrate(15); } catch (x) {}
  }
  document.addEventListener('pointerdown', function (e) {
    var t = e.target; if (!t.closest) return;
    var li = t.closest('#rb-lp .rb-lp-ol li'); if (!li) return;
    if (t.closest('.rb-lp-x, .rb-lp-ok')) return;
    if (t.closest('.rb-lp-grip')) { beginDrag(li, e.pointerId, t); e.preventDefault(); return; }
    press = { li: li, x: e.clientX, y: e.clientY, id: e.pointerId, t: t };
    press.tm = setTimeout(function () { var p = press; press = null; if (p) beginDrag(p.li, p.id, p.t); }, 400);
  }, true);
  document.addEventListener('pointermove', function (e) {
    if (press && (Math.abs(e.clientX - press.x) > 10 || Math.abs(e.clientY - press.y) > 10)) { clearTimeout(press.tm); press = null; }
    if (!drag) return;
    var rows = [].slice.call(drag.ol.children).filter(function (x) { return x !== drag.li; }), y = e.clientY, before = null;
    for (var i = 0; i < rows.length; i++) { var r = rows[i].getBoundingClientRect(); if (y < r.top + r.height / 2) { before = rows[i]; break; } }
    if (before !== drag.li.nextSibling) drag.ol.insertBefore(drag.li, before);
    var body = drag.ol.parentNode, br = body.getBoundingClientRect();
    if (y < br.top + 24) body.scrollTop -= 8; else if (y > br.bottom - 24) body.scrollTop += 8;
  }, true);
  document.addEventListener('touchmove', function (e) { if (drag && e.cancelable) e.preventDefault(); }, { passive: false, capture: true });
  document.addEventListener('contextmenu', function (e) { if (e.target.closest && e.target.closest('#rb-lp .rb-lp-ol')) e.preventDefault(); }, true);
  function dragEnd() {
    if (press) { clearTimeout(press.tm); press = null; }
    if (!drag) return;
    var d = drag; drag = null; d.li.classList.remove('drag'); dragStamp = Date.now();
    var a = load(), map = {}, na = [];
    a.forEach(function (e) { map[e.u] = e; });
    [].forEach.call(d.ol.children, function (li) { var e = map[li.getAttribute('data-u')]; if (e) na.push(e); });
    if (na.length === a.length) save(na);
    lastSig = ''; refresh();
  }
  document.addEventListener('pointerup', dragEnd, true);
  document.addEventListener('pointercancel', dragEnd, true);

  /* çizgili defter hizası */
  function align() {
    var pc = document.querySelector('.page-scrollable-content'); if (!pc) return;
    var special = /^\/p\/(kategoriler|etiketler)\.html/.test(location.pathname);
    if (!special) pc.style.removeProperty('background-position-y');
    document.querySelectorAll('.blog-posts.hfeed').forEach(function (el) {
      if (!el.offsetParent) return;
      el.style.marginTop = '0px';
      var rel = Math.round(el.getBoundingClientRect().top - pc.getBoundingClientRect().top);
      if (!el.querySelector('.toc-item')) {
        /* kart listesi değil: başlık ve içerik hiç kaydırılmaz. Kategoriler/Etiketler'de yalnızca arka plandaki çizgilerin başlangıcı ayarlanır */
        if (special) pc.style.setProperty('background-position-y', ((((rel - 6) % 32) + 32) % 32) + 'px');
        return;
      }
      var m = (((6 - rel) % 32) + 32) % 32; if (m < 8) m += 32;
      el.style.marginTop = m + 'px';
    });
  }
  function fitThumbs() {
    if (window.innerWidth <= 768) {
      document.querySelectorAll('.toc-item-thumbnail').forEach(function (t) { t.style.removeProperty('max-height'); });
      return;
    }
    document.querySelectorAll('.toc-item').forEach(function (c) {
      var th = c.querySelector('.toc-item-thumbnail'), right = c.querySelector('.toc-right-wrapper');
      if (!th || !right || !c.offsetParent) return;
      th.style.removeProperty('max-height');
      var h = right.getBoundingClientRect().height;
      if (!h) return;
      th.style.setProperty('max-height', Math.max(132, Math.min(288, Math.round(h))) + 'px', 'important');
    });
  }
  function grid() {
    fitThumbs();
    document.querySelectorAll('.toc-item').forEach(function (c) {
      if (!c.offsetParent) return;
      c.style.setProperty('padding-bottom', '0px', 'important');
      var h = c.getBoundingClientRect().height, pad = 32 * Math.ceil((h + 16) / 32) - h;
      c.style.setProperty('padding-bottom', pad + 'px', 'important'); c.style.setProperty('--rb-hb', Math.floor(pad / 2) + 'px');
    });
    document.querySelectorAll('.post-body .separator, .post-body figure, .post-body .tr-caption-container').forEach(function (el) {
      el.style.paddingBottom = '0px';
      var h = el.getBoundingClientRect().height; if (!h) return;
      el.style.paddingBottom = (32 * Math.ceil((h + 8) / 32) - h) + 'px';
    });
  }
  function cookieNote() {
    var t = document.querySelector('#cookieChoiceInfo .cookie-choices-text, .cookie-choices-info .cookie-choices-text');
    if (!t || t.querySelector('.rb-ck-note')) return;
    var n = document.createElement('div'); n.className = 'rb-ck-note'; n.style.marginTop = '6px';
    n.textContent = 'Ayrıca Liste, okuduğunuz yazıların işareti, okuma oranı ve panel tercihiniz yalnızca bu cihazın tarayıcısında, "rbarut33" adlı tek bir kayıtta saklanır; sunucuya gönderilmez.';
    t.appendChild(n);
  }

  var eyeStamp = 0, eyeTm = 0;
  document.addEventListener('pointerdown', function (e) {
    var y = e.target.closest && e.target.closest('.rb-eye'); if (!y) return;
    clearTimeout(eyeTm); eyeTm = setTimeout(function () { y.classList.add('show'); eyeStamp = Date.now(); setTimeout(function () { y.classList.remove('show'); }, 1800); }, 350);
  }, true);
  ['pointerup', 'pointercancel', 'pointermove'].forEach(function (n) { document.addEventListener(n, function () { clearTimeout(eyeTm); }, true); });
  document.addEventListener('contextmenu', function (e) { if (e.target.closest && e.target.closest('.rb-eye')) e.preventDefault(); }, true);
  document.addEventListener('click', function (e) {
    var t = e.target; if (!t || !t.closest) return;
    if (t.closest('.rb-eye') && Date.now() - eyeStamp < 900) { e.preventDefault(); e.stopPropagation(); return; }
    var s = t.closest('.rb-star');
    if (s) { e.preventDefault(); e.stopPropagation(); var c = s.closest('.toc-item'), f = c ? cardInfo(c) : curInfo(); if (f.u) toggle(f.u, f.t, s); return; }
    if (panel && !document.documentElement.classList.contains('rb-hide-l') && !t.closest('#rb-lp')) { setHide(true); return; }
    if (!t.closest('#rb-lp')) return;
    if (Date.now() - dragStamp < 600) { e.preventDefault(); e.stopPropagation(); return; }
    if (t.closest('.rb-x')) { e.stopPropagation(); setHide(!document.documentElement.classList.contains('rb-hide-l')); return; }
    var li = t.closest('li'), u = li ? li.getAttribute('data-u') : '';
    if (t.closest('.rb-lp-x') && u) { save(load().filter(function (e2) { return e2.u !== u; })); lastSig = ''; refresh(); return; }
    if (t.closest('.rb-lp-ok') && u) { setRead(u, !readMap()[u]); lastSig = ''; refresh(); return; }
    if (t.closest('.rb-lp-clear')) { if (confirm('Listedeki tüm yazılar silinsin mi?')) { var gone = load().map(function (e2) { return e2.u; }); save([]); forgetStates(gone); lastSig = ''; refresh(); } return; }
    if (t.closest('.rb-lp-start')) {
      var la = load(), lr = readMap(), target = la.filter(function (e2) { return !lr[e2.u]; })[0] || la[0];
      if (target) { setHide(true); setSeen(target.u, true); location.href = target.u; }
      return;
    }
    var pv = t.closest('.rb-lp-prev, .rb-lp-next');
    if (pv) { if (!pv.disabled) { var a = load(), i = idx(a, curInfo().u), nxt = pv.classList.contains('rb-lp-next'), j = i > -1 ? (nxt ? i + 1 : i - 1) : (nxt ? 0 : a.length - 1); if (a[j]) { setSeen(a[j].u, true); location.href = a[j].u; } } return; }
    if (t.closest('.rb-lp-t a') && u) { setSeen(u, true); }
  }, true);

  function start() {
    window.addEventListener('rbpctdone', function () {
      if (!isItem()) return;
      var la = load(), ci = idx(la, curInfo().u), nx = ci > -1 ? la[ci + 1] : null;
      if (ci < 0) return; /* yazı listede değilse liste bildirimi çıkmaz */
      setRead(la[ci].u, true); lastSig = ''; refresh(); /* %100 okununca listede tik atılır */
      if (nx) askNextTopic(nx); else toast('Listedekiler bitti');
    });
    ensureUI(); injectStars(); if (isItem()) { setSeen(curInfo().u, true); } refresh(); align(); grid(); cookieNote();
    window.rbCards = function () { injectStars(); refresh(); align(); grid(); };
    var host = document.body, tm = 0;
    function again() { clearTimeout(tm); tm = setTimeout(function () { injectStars(); refresh(); align(); grid(); cookieNote(); }, 120); }
    try { new MutationObserver(again).observe(host, { childList: true, subtree: true }); } catch (e) {}
    window.addEventListener('load', function () { align(); grid(); marq(); setTimeout(function () { align(); grid(); marq(); }, 600); setTimeout(function () { align(); grid(); cookieNote(); }, 1800); });
    document.addEventListener('load', function (ev) { if (ev.target && ev.target.tagName === 'IMG') { clearTimeout(tm); tm = setTimeout(function () { align(); grid(); }, 150); } }, true);
    window.addEventListener('resize', function () { align(); grid(); fitPanel(); marq(); });
    try { if (window.visualViewport) window.visualViewport.addEventListener('resize', fitPanel); } catch (e) {}
    try { if (document.fonts && document.fonts.ready) document.fonts.ready.then(function () { align(); grid(); marq(); }); } catch (e) {}
  }
  /* yorum çekmecesi (liste kartları): herkes yorumları görür; yazmak için yazı sayfasında %100 okuma gerekir */
  function cmText(h) {
    try {
      var d = new DOMParser().parseFromString('<body>' + String(h || '').replace(/<br\s*\/?>/gi, '\n').replace(/<\/p>/gi, '\n') + '</body>', 'text/html');
      return (d.body.textContent || '').replace(/\n{3,}/g, '\n\n').trim();
    } catch (x) { return ''; }
  }
  function cmDate(s) { try { return new Date(s).toLocaleDateString('tr-TR', { day: 'numeric', month: 'long', year: 'numeric' }); } catch (x) { return ''; } }
  function cmAvatar(e) {
    var g = e.author && e.author[0] && e.author[0]['gd$image'], s = (g && g.src) || '';
    if (s.indexOf('//') === 0) s = 'https:' + s;
    if (!s) return 'https://resources.blogblog.com/img/blank.gif';
    return s.replace(/\/s\d+(-c)?\//, '/s96-c/').replace(/=s\d+(-c)?$/, '=s96-c');
  }
  function mk(tag, cls, txt) { var x = document.createElement(tag); if (cls) x.className = cls; if (txt != null) x.textContent = txt; return x; }
  /* yorumlar: yazı sayfasındaki yorum tasarımının aynısı (li.comment > avatar + comment-block) */
  function cmRender(holder, es) {
    var map = {}, kids = {}, roots = [], n = 0;
    es.forEach(function (e) {
      var m = /(\d+)\D*$/.exec((e.id && e.id.$t) || ''), par = '';
      (e.link || []).forEach(function (l) { if (l.rel === 'related') { var pm = /(\d+)\D*$/.exec(l.href || ''); if (pm) par = pm[1]; } });
      e._k = m ? m[1] : ''; e._p = par; if (e._k) map[e._k] = 1;
    });
    es.forEach(function (e) { if (e._p && map[e._p] && e._p !== e._k) (kids[e._p] = kids[e._p] || []).push(e); else roots.push(e); });
    holder.textContent = '';
    var top = mk('ol', 'comment-thread'); holder.appendChild(top);
    function desc(k) { var r = []; (kids[k] || []).forEach(function (c) { r.push(c); r = r.concat(desc(c._k)); }); return r; }
    function add(e, ol, flat) {
      var li = mk('li', 'comment'), au = e.author && e.author[0], nm = (au && au.name && au.name.$t) || 'Ziyaretçi', uri = (au && au.uri && au.uri.$t) || '';
      if (e._k) li.id = 'c' + e._k;
      var av = mk('div', 'avatar-image-container'), im = document.createElement('img');
      im.className = 'comment-avatar-img'; im.alt = nm; im.loading = 'lazy'; im.decoding = 'async'; im.src = cmAvatar(e); av.appendChild(im);
      var bl = mk('div', 'comment-block'), hd = mk('div', 'comment-header'), ci = mk('cite', 'user'), dt = mk('span', 'datetime', cmDate(e.published && e.published.$t));
      if (/^https?:\/\//.test(uri)) { var a = mk('a', '', nm); a.href = uri; a.rel = 'nofollow noopener'; a.target = '_blank'; ci.appendChild(a); } else ci.textContent = nm;
      hd.appendChild(ci); hd.appendChild(dt);
      bl.appendChild(hd); bl.appendChild(mk('p', 'comment-content', cmText(e.content && e.content.$t)));
      li.appendChild(av); li.appendChild(bl); ol.appendChild(li); n++;
      var ch = flat ? null : desc(e._k).sort(function (a, b) { return String((a.published && a.published.$t) || '').localeCompare(String((b.published && b.published.$t) || '')); });
      if (ch && ch.length) {
        var rp = mk('div', 'comment-replies'), ro = mk('ol', 'thread-chrome'); rp.appendChild(ro); li.appendChild(rp);
        ch.forEach(function (k) { add(k, ro, true); });
      }
    }
    roots.forEach(function (e) { add(e, top); });
    return n;
  }
  function cmFormSrc(btn, id) {
    var cf = (btn.getAttribute('data-cf') || '').trim();
    if (/^(https?:)?\/\/www\.blogger\.com\/comment\/frame\//.test(cf)) return cf.indexOf('//') === 0 ? 'https:' + cf : cf;
    var b = window.rbBlogId || ''; if (!b || !id) return '';
    return 'https://www.blogger.com/comment/frame/' + b + '?po=' + encodeURIComponent(id) + '&hl=tr&saa=85391&origin=' + encodeURIComponent(location.origin);
  }
  /* yüzde her zaman görünür; Blogger yorum formu yalnızca %100 okunduysa oluşturulur */
  function cmAjax() { return (window.rbWpUi && window.rbWpUi.ajaxUrl) || '/wp-admin/admin-ajax.php'; }
  /* v1.224: liste kartındaki yorum paneli HER KONUNUN KENDİ KARTININ içinde açılır.
     - Panel, tıklanan düğmenin ait olduğu .toc-item kartına eklenir (data-owner = yazı no); başka karta ya da gövdeye geçmez.
     - Aynı anda tek panel açıktır; yenisi açılınca önceki kendi kartında kapanır (kimlikler çakışmaz).
     - Yanıtlar panelin içinde, yorumun altında açılır (yüzen balon yok). Yazmak için yazının yorum bölümüne gidilir. */
  function esc(t) { return String(t).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  function cmCloseAll(except) {
    document.querySelectorAll('.toc-item > .rb-inline-cm').forEach(function (bx) {
      if (bx === except) return;
      var cd = bx.parentNode; bx.remove();
      var bt = cd && cd.querySelector('.rb-cm[aria-expanded="true"]'); if (bt) bt.setAttribute('aria-expanded', 'false');
    });
  }
  function cmRelayout() { try { grid(); } catch (e) {} }
  function cmOpen(btn) {
    var card = btn.closest('.toc-item'), info = card ? cardInfo(card) : { u: '' };
    var id = btn.getAttribute('data-id') || (card && card.getAttribute('data-post-id')) || '', url = btn.getAttribute('data-url') || (card && card.getAttribute('data-post-url')) || info.u || '/';
    if (!card || !id) { location.href = url + '#yorumlar'; return; }
    var mine = null, kids = card.children;
    for (var i = 0; i < kids.length; i++) { if (kids[i].classList && kids[i].classList.contains('rb-inline-cm')) { mine = kids[i]; break; } }
    if (mine) { mine.remove(); btn.setAttribute('aria-expanded', 'false'); cmRelayout(); return; }
    cmCloseAll(null);
    var box = document.createElement('div'); box.className = 'rb-inline-cm'; box.setAttribute('data-owner', id);
    box.innerHTML = '<div class="rb-icm-list"><div id="yorum-drawer-wrap" class="rb-list rb-inline-wrap"><div id="yorum-drawer" class="open rb-inline-drawer" role="region" aria-label="Yorumlar"><div id="yorum-drawer-body"><div class="yorum-drawer-inner" id="yorum-liste-container"><div id="comment-holder"><img class="rb-wp-spin" src="' + ((window.rbWpUi && window.rbWpUi.spinner) || '/wp-includes/images/spinner-2x.gif') + '" width="20" height="20" alt="Yükleniyor"></div></div></div></div></div></div>';
    card.appendChild(box); btn.setAttribute('aria-expanded', 'true');
    var holder = box.querySelector('#comment-holder');
    cmRelayout();
    function setCount(n) { [].slice.call(btn.childNodes).forEach(function (x) { if (x.nodeType === 3) x.remove(); }); var sp = btn.querySelector('span'); if (sp) sp.textContent = n; else btn.appendChild(document.createTextNode(' ' + n)); btn.setAttribute('data-n', n); btn.setAttribute('aria-label', 'Yorumlar: ' + n); }
    function buildForm(me) {
      var f = document.createElement('form'); f.className = 'rb-icm-form'; f.noValidate = true;
      var guest = !me.in;
      f.innerHTML = (guest ? '<input type="text" name="author" placeholder="Adınız" autocomplete="name" maxlength="80" required><input type="email" name="email" placeholder="E-posta (yayımlanmaz)" autocomplete="email" maxlength="100" required>' : '<div class="rb-icm-as">' + esc(me.name || '') + ' olarak yorum yazıyorsun</div>')
        + '<textarea name="comment" rows="3" placeholder="Yorumunu yaz…" maxlength="3000" required></textarea>'
        + '<div class="rb-icm-row"><span class="rb-icm-msg" role="status" aria-live="polite"></span><button type="submit" class="rb-icm-send"><i class="fa-solid fa-paper-plane" aria-hidden="true"></i> Gönder</button></div>'
        + '<input type="hidden" name="comment_post_ID" value="' + esc(id) + '"><input type="hidden" name="comment_parent" value="0"><input type="hidden" name="action" value="rbarut33_cm_post">'
        + (guest ? '<input type="hidden" name="wp-comment-cookies-consent" value="yes">' : '');
      if (guest) { f.author.value = me.name || ''; f.email.value = me.email || ''; }
      var msg = f.querySelector('.rb-icm-msg'), sb = f.querySelector('.rb-icm-send');
      f.addEventListener('submit', function (e) {
        e.preventDefault();
        if (!f.comment.value.trim()) { msg.textContent = 'Yorum boş olamaz.'; f.comment.focus(); return; }
        if (guest && (!f.author.value.trim() || !/.+@.+\..+/.test(f.email.value))) { msg.textContent = 'Ad ve geçerli e-posta gerekli.'; return; }
        sb.disabled = true; msg.textContent = 'Gönderiliyor…';
        fetch(cmAjax(), { method: 'POST', body: new FormData(f), credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (j) {
          sb.disabled = false;
          if (j && j.success) {
            holder.innerHTML = j.data.list || ''; setCount(j.data.n); f.comment.value = '';
            msg.textContent = j.data.ok ? 'Yorumun eklendi.' : 'Yorumun onay bekliyor.'; cmRelayout();
          } else { msg.textContent = (j && j.data && j.data.m) || 'Yorum gönderilemedi.'; }
        }).catch(function () { sb.disabled = false; msg.textContent = 'Bağlantı hatası, tekrar dene.'; });
      });
      return f;
    }
    fetch(cmAjax() + '?action=rbarut33_cm&id=' + encodeURIComponent(id), { credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (j) {
        if (!box.isConnected) return;
        if (j && j.success && j.data.n) { holder.innerHTML = j.data.list; }
        else { holder.innerHTML = '<p class="rb-cm-msg rb-cm-first">Henüz yorum yok.</p>'; }
        if (j && j.success && j.data.open) { box.appendChild(buildForm(j.data.me || { in: false })); }
        else { var c = document.createElement('p'); c.className = 'rb-cm-msg'; c.textContent = 'Bu konuda yorumlar kapalı.'; box.appendChild(c); }
        cmRelayout();
      })
      .catch(function () { if (box.isConnected) { holder.innerHTML = '<p class="rb-cm-msg">Yorumlar yüklenemedi.</p>'; cmRelayout(); } });
  }
  /* panel içindeki "N Cevap" düğmesi: yanıtlar yorumun altında, panelin içinde açılır (yüzen balon ve gövdeye taşıma yok) */
  document.addEventListener('click', function (e) {
    var cv = e.target.closest && e.target.closest('.rb-inline-cm .rb-cv'); if (!cv) return;
    e.preventDefault(); e.stopPropagation();
    var li = cv.closest('li.comment'), bal = li && li.querySelector(':scope > .rb-bal'); if (!bal) return;
    var open = bal.hidden;
    bal.classList.add('rb-bal-inline'); bal.hidden = !open;
    var old = bal.querySelector('.rb-bal-first'); if (old) old.remove();
    cv.setAttribute('aria-expanded', open ? 'true' : 'false');
    cmRelayout();
  }, true);
  document.addEventListener('click', function (e) {
    var x = e.target.closest && e.target.closest('.rb-inline-cm .rb-bal-x'); if (!x) return;
    e.preventDefault(); e.stopPropagation();
    var bal = x.closest('.rb-bal'); if (bal) { bal.hidden = true; var li = bal.closest('li.comment'), cv = li && li.querySelector('.rb-cv'); if (cv) cv.setAttribute('aria-expanded', 'false'); }
    cmRelayout();
  }, true);
  document.addEventListener('click', function (e) {
    var b = e.target.closest && e.target.closest('.rb-cm'); if (!b) return;
    if (b.disabled || b.getAttribute('data-comments-closed') === '1') { e.preventDefault(); e.stopPropagation(); return; }
    e.preventDefault(); e.stopPropagation(); cmOpen(b);
  }, true);
  window.addEventListener('storage', function (e) { if (e.key === KEY) { lastSig = ''; refresh(); } });
  window.addEventListener('pageshow', function () { lastSig = ''; refresh(); });
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start); else start();
})();

//]]>

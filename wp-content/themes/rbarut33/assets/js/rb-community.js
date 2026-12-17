/* Topluluk: üyeler dock'u, alıntı, yorum yönetimi, uyarı penceresi */
(function () {
  'use strict';
  var CFG = window.rbWpUi || {};
  var root = document.documentElement;
  function $(s, c) { return (c || document).querySelector(s); }
  function esc(s) { var d = document.createElement('div'); d.textContent = s == null ? '' : String(s); return d.innerHTML; }
  function post(action, data) {
    var fd = new FormData(); fd.append('action', action); fd.append('n', CFG.memberNonce || '');
    for (var k in data) fd.append(k, data[k]);
    return fetch(CFG.ajaxUrl, { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json(); });
  }
  function get(action, data) {
    var q = 'action=' + action; for (var k in data) q += '&' + k + '=' + encodeURIComponent(data[k]);
    return fetch(CFG.ajaxUrl + '?' + q, { credentials: 'same-origin' }).then(function (r) { return r.json(); });
  }
  var stars = function (n) { return n ? '<span class="rb-stars">' + new Array(n + 1).join('★') + '</span>' : ''; };
  var AV = CFG.avatar || '';
  var img = function (u) { return '<img src="' + esc(u || AV) + '" alt="" width="40" height="40" loading="lazy" onerror="this.onerror=null;this.src=\'' + esc(AV) + '\'">'; };

  /* ---------- uyarı penceresi ---------- */
  function warnBox(o) {
    var old = $('#rb-warnbox'); if (old) old.remove();
    var w = document.createElement('div'); w.id = 'rb-warnbox';
    w.innerHTML = '<div class="rbw-b" role="dialog" aria-label="Uyarı gönder"><h4><i class="fa-solid fa-triangle-exclamation"></i> ' + esc(o.name || 'Üye') + ' kişisine uyarı</h4>' +
      (o.about ? '<blockquote>' + esc(o.about) + '</blockquote>' : '') +
      '<textarea rows="5" maxlength="1000" placeholder="Uyarı metnini yaz…"></textarea><div class="rbw-m" role="status"></div>' +
      '<div class="rbw-a"><button type="button" class="rbw-go">Gönder</button><button type="button" class="rbw-x">İptal</button></div></div>';
    document.body.appendChild(w);
    var ta = $('textarea', w), m = $('.rbw-m', w), go = $('.rbw-go', w);
    ta.focus();
    function close() { w.remove(); }
    $('.rbw-x', w).addEventListener('click', close);
    w.addEventListener('click', function (e) { if (e.target === w) close(); });
    go.addEventListener('click', function () {
      if (!confirm('Bu uyarı gönderilsin mi?')) return;
      go.disabled = true; m.textContent = 'Gönderiliyor…';
      post('rbarut33_warn', { uid: o.uid, kind: o.kind || 'none', ref: o.ref || 0, text: ta.value }).then(function (j) {
        m.textContent = (j.data && j.data.m) || (j.success ? 'Gönderildi.' : 'Gönderilemedi.');
        if (j.success) setTimeout(close, 1400); else go.disabled = false;
      }).catch(function () { go.disabled = false; m.textContent = 'Bağlantı hatası.'; });
    });
  }
  window.rbWarnBox = warnBox;
  document.addEventListener('click', function (e) {
    var b = e.target.closest && e.target.closest('.rb-warn'); if (!b) return;
    e.preventDefault();
    var kind = b.getAttribute('data-kind') || 'none', about = '';
    if (kind === 'comment') {
      var blk = b.closest('.comment-block'), t = blk && blk.querySelector('.comment-content');
      about = 'Şu yorumla ilgili: “' + (t ? t.textContent.trim().slice(0, 120) : '') + '”';
    } else if (kind === 'post') about = 'Şu başlıklı yazıyla ilgili: ' + (document.title || '');
    else if (kind === 'profile') about = 'Profiliyle ilgili';
    var pm = document.getElementById('memberPanel'); if (pm) pm.classList.remove('open');
    warnBox({ uid: b.getAttribute('data-uid'), name: b.getAttribute('data-name'), kind: kind, ref: b.getAttribute('data-ref'), about: about });
  });

  /* ---------- yanıt balonu: konuşma simgesine basınca yanıtlar açılır/kapanır ---------- */
  document.addEventListener('click', function (e) {
    var t = e.target.closest && e.target.closest('.rb-bal-t'); if (!t) return;
    e.preventDefault();
    var box = t.parentNode, c = box.classList.toggle('rb-collapsed');
    t.setAttribute('aria-expanded', c ? 'false' : 'true');
  });

  /* ---------- yorum yönetimi ---------- */
  function undoToast(cid, msg) {
    var old = document.getElementById('rb-undo'); if (old) old.remove();
    var t = document.createElement('div'); t.id = 'rb-undo'; t.setAttribute('role', 'status');
    t.innerHTML = '<span></span><button type="button" class="rb-undo-go">Geri al</button><button type="button" class="rb-undo-x" aria-label="Kapat">×</button>';
    t.querySelector('span').textContent = msg;
    document.body.appendChild(t);
    var timer = setTimeout(function () { t.remove(); }, 15000);
    t.querySelector('.rb-undo-x').addEventListener('click', function () { clearTimeout(timer); t.remove(); });
    t.querySelector('.rb-undo-go').addEventListener('click', function () {
      post('rbarut33_cmod', { cid: cid, a: 'undo' }).then(function (j) {
        t.querySelector('span').textContent = j.success ? 'Geri alındı. Sayfa yenileniyor…' : ((j.data && j.data.m) || 'Geri alınamadı.');
        if (j.success) setTimeout(function () { location.reload(); }, 900);
      });
    });
  }
  document.addEventListener('click', function (e) {
    var b = e.target.closest && e.target.closest('.rb-mod'); if (!b) return;
    e.preventDefault();
    var a = b.getAttribute('data-a'), blk = b.closest('.comment-block'), cid = b.getAttribute('data-cid') || (blk && blk.getAttribute('data-cid'));
    if (!cid) return;
    var li = b.closest('li.comment');
    if (a === 'edit' && blk) {
      var c = $('.comment-content', blk); if (!c || $('textarea.rb-edit', blk)) return;
      var raw = c.textContent.replace(/^\s*Onay bekliyor\.\s*/, '').trim();
      var ta = document.createElement('textarea'); ta.className = 'rb-edit'; ta.rows = 4; ta.value = raw;
      var bar = document.createElement('div'); bar.className = 'rb-edit-a';
      bar.innerHTML = '<button type="button" class="rb-mod-s">Kaydet</button><button type="button" class="rb-mod-c">İptal</button>';
      c.style.display = 'none'; c.parentNode.insertBefore(ta, c.nextSibling); ta.parentNode.insertBefore(bar, ta.nextSibling); ta.focus();
      $('.rb-mod-c', bar).addEventListener('click', function () { ta.remove(); bar.remove(); c.style.display = ''; });
      $('.rb-mod-s', bar).addEventListener('click', function () {
        if (!confirm('Yorumun metni değiştirilsin mi?')) return;
        post('rbarut33_cmod', { cid: cid, a: 'edit', text: ta.value }).then(function (j) {
          if (j.success) { c.innerHTML = j.data.html; ta.remove(); bar.remove(); c.style.display = ''; } else alert((j.data && j.data.m) || 'Kaydedilemedi.');
        });
      });
      return;
    }
    var q = { approve: 'Bu yorum onaylansın mı?', spam: 'Bu yorum spam olarak işaretlensin mi? Geri alabilirsin.', trash: 'Bu yorum çöpe taşınsın mı? Geri alabilirsin.' }[a];
    if (q && !confirm(q)) return;
    b.disabled = true;
    post('rbarut33_cmod', { cid: cid, a: a }).then(function (j) {
      if (!j.success) { b.disabled = false; alert((j.data && j.data.m) || 'İşlem yapılamadı.'); return; }
      if (a === 'approve') { var p = blk && $('.rb-pend', blk); if (p) p.remove(); b.remove(); var nb = b.closest('.np-w'); if (nb) nb.classList.add('done'); }
      else if (li) li.remove();
      else { var w = b.closest('.np-w'); if (w) w.remove(); }
      try { document.dispatchEvent(new CustomEvent('rb-note-cs', { detail: { cid: cid, cs: a === 'approve' ? 'approved' : (a === 'spam' ? 'spam' : 'trash') } })); } catch (er) {}
      undoToast(cid, a === 'approve' ? 'Yorum onaylandı.' : (a === 'spam' ? 'Yorum spam’e taşındı.' : 'Yorum çöpe taşındı.'));
    }).catch(function () { b.disabled = false; });
  });

  /* ---------- alıntı ---------- */
  function findForm() {
    var fs = document.querySelectorAll('#yorum-drawer form, #yorum-drawer-yazma form, #respond form');
    for (var i = 0; i < fs.length; i++) { if (fs[i].querySelector('textarea[name=comment]')) return fs[i]; }
    return null;
  }
  document.addEventListener('click', function (e) {
    var b = e.target.closest && e.target.closest('.rb-quote'); if (!b) return;
    e.preventDefault();
    var blk = b.closest('.comment-block'), c = blk && blk.querySelector('.comment-content');
    if (window.rbOpenForm && document.getElementById('yorum-drawer-yazma')) { var pi0 = document.querySelector('#yorum-drawer-yazma input[name=comment_parent]'); if (pi0 && !document.getElementById('yorum-drawer-yazma').classList.contains('rb-form-open')) pi0.value = '0'; document.dispatchEvent(new Event('rb-ctx-refresh')); window.rbOpenForm(); }
    var f = findForm(), box = f && f.closest('#yorum-form-container, #yorum-drawer-yazma, #respond');
    var old = blk && blk.querySelector('.rb-reply-hint'); if (old) old.remove();
    if (!f || (box && box.offsetParent === null)) {
      if (blk) { var m = document.createElement('span'); m.className = 'rb-reply-hint'; m.textContent = 'Alıntı yapmak için yorum formu açılamadı. Yorumlar bu konuya kapalı olabilir.'; blk.appendChild(m); }
      return;
    }
    var name = (blk.getAttribute('data-name') || 'Okur').replace(/[\[\]]/g, ''), txt = (c ? c.textContent : '').replace(/^\s*Onay bekliyor\.\s*/, '').replace(/Yorumunuz onay bekliyor\./, '').trim().replace(/\s+/g, ' ').slice(0, 240);
    var ta = f.querySelector('textarea[name=comment]');
    ta.value = '[alıntı=' + name + ']' + txt + '[/alıntı]\n' + ta.value.replace(/^\s+/, '');
    try { ta.focus(); ta.setSelectionRange(ta.value.length, ta.value.length); } catch (er) {}
  });

  /* ---------- üyeler dock'u ---------- */
  var btn = $('#membersDockBtn'), panel = $('#membersPanel');
  if (!btn || !panel) return;
  var list = $('#mb-list'), more = $('#mb-more'), card = $('#mb-card'), desc = $('#mb-desc');
  var DESC = {
    comments: 'Son yazılan yorumlar. Tıklayınca yoruma gider.',
    top: 'Puana göre en iyi 10 üye. Yorum, yanıt, okuma ve yazıyla puan kazanılır.',
    'new': 'Aramıza yeni katılanlar. Hoş geldin demeyi unutma!',
    chat: 'En çok yorum yapan üyeler.',
    staff: 'Sitede yazan yönetici, yazar ve içerik sağlayıcılar.'
  };
  var tab = 'comments', off = 0, busy = false;
  function isOpen() { return panel.classList.contains('open'); }
  function place() {
    if (!isOpen()) return;
    var vh = window.innerHeight, br = btn.getBoundingClientRect(), h = panel.offsetHeight;
    var top = Math.max(8, Math.min(br.top, vh - h - 8));
    panel.style.setProperty('--rb-panel-top', Math.round(top) + 'px');
    panel.style.setProperty('--rb-arrow-top', Math.max(8, Math.min(Math.round(br.top - top + br.height / 2 - 12), Math.max(8, h - 32))) + 'px');
  }
  function setOpen(v) { panel.classList.toggle('open', v); btn.setAttribute('aria-expanded', v ? 'true' : 'false'); if (v) { if (!list.children.length) load(true); place(); setTimeout(place, 80); } }
  function row(it, tb) {
    if (it.k === 'c') {
      return '<a class="mb-it" href="' + esc(it.url) + '">' + img(it.avatar) + '<span class="mb-t"><b>' + esc(it.name) + '</b> ' + stars(it.stars) + ' <i>' + esc(it.ago) + '</i><small>' + esc(it.post) + (it.text ? ' — “' + esc(it.text) + '”' : '') + '</small></span></a>';
    }
    var tail = '', sub = '';
    if (tb === 'top') { tail = (it.rank <= 3 ? ['🥇', '🥈', '🥉'][it.rank - 1] : '#' + it.rank); sub = it.pts + ' puan'; }
    else if (tb === 'chat') { tail = it.rank <= 3 ? ['🥇', '🥈', '🥉'][it.rank - 1] : '#' + it.rank; sub = it.comments + ' yorum'; }
    else if (tb === 'new') sub = 'Katıldı: ' + it.since;
    else if (tb === 'staff') sub = (it.role || '') + ' · ' + it.posts + ' yazı';
    return '<div class="mb-it mb-u" data-id="' + it.id + '" role="button" tabindex="0">' + img(it.avatar) + '<span class="mb-t"><b>' + esc(it.name) + '</b> ' + stars(it.stars) + '<small>' + esc(sub) + '</small></span>' + (tail ? '<em class="mb-rank">' + tail + '</em>' : '') + '</div>';
  }
  function load(reset) {
    if (busy) return; busy = true;
    if (reset) { off = 0; list.innerHTML = '<p class="mb-empty"><span class="rb-mini-load" role="status" aria-label="Yükleniyor"><i></i><i></i><i></i></span></p>'; more.hidden = true; }
    var t = tab;
    get('rbarut33_members', { tab: t, off: off }).then(function (j) {
      busy = false; if (t !== tab || !j.success) return;
      var d = j.data; if (reset) list.innerHTML = '';
      if (!d.items.length && reset) list.innerHTML = '<p class="mb-empty">Henüz kimse yok.</p>';
      list.insertAdjacentHTML('beforeend', d.items.map(function (it) { return row(it, t); }).join(''));
      off += d.items.length; more.hidden = !d.more; place();
    }).catch(function () { busy = false; list.innerHTML = '<p class="mb-empty">Liste yüklenemedi.</p>'; });
  }
  function setTab(t) {
    tab = t; card.hidden = true; list.hidden = false;
    Array.prototype.forEach.call(panel.querySelectorAll('.mb-tabs button'), function (b) { b.classList.toggle('on', b.getAttribute('data-t') === t); });
    desc.textContent = DESC[t] || ''; desc.hidden = false; load(true);
  }
  desc.textContent = DESC.comments;
  panel.querySelector('.mb-tabs').addEventListener('click', function (e) { var b = e.target.closest('button'); if (b) setTab(b.getAttribute('data-t')); });
  more.addEventListener('click', function () { load(false); });
  btn.addEventListener('click', function (e) { if (e.target.closest && e.target.closest('.rb-x')) return; setOpen(!isOpen()); });
  btn.addEventListener('keydown', function (e) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); setOpen(!isOpen()); } });
  $('#membersPanelClose').addEventListener('click', function () { setOpen(false); });
  document.addEventListener('click', function (e) { if (isOpen() && !panel.contains(e.target) && !btn.contains(e.target) && !(window.rbDockUi && window.rbDockUi(e.target))) setOpen(false); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') setOpen(false); });
  var x = btn.querySelector('.rb-x');
  function setHide(h, save) { root.classList.toggle('rb-hide-u', h); if (h) setOpen(false); if (save) { try { localStorage.setItem('rbHideU', h ? '1' : '0'); } catch (e) {} } }
  try { setHide(localStorage.getItem('rbHideU') === '1', false); } catch (e) {}
  if (x) x.addEventListener('click', function (e) { e.preventDefault(); e.stopPropagation(); setHide(!root.classList.contains('rb-hide-u'), true); });
  window.addEventListener('resize', place); window.addEventListener('rbdockmove', place);

  /* profil kartı */
  list.addEventListener('click', function (e) {
    var u = e.target.closest('.mb-u'); if (!u) return;
    openCard(u.getAttribute('data-id'));
  });
  list.addEventListener('keydown', function (e) { if ((e.key === 'Enter' || e.key === ' ') && e.target.classList.contains('mb-u')) { e.preventDefault(); e.target.click(); } });
  function openCard(id) {
    card.innerHTML = '<p class="mb-empty"><span class="rb-mini-load" role="status" aria-label="Yükleniyor"><i></i><i></i><i></i></span></p>'; card.hidden = false; list.hidden = true; more.hidden = true; desc.hidden = true;
    get('rbarut33_mprofile', { id: id }).then(function (j) {
      if (!j.success) { card.innerHTML = '<a class="mp-sub mb-back" href="#">← Geri</a><p class="mb-empty">Profil açılamadı.</p>'; return; }
      var d = j.data, h = '<a class="mp-sub mb-back" href="#">← Geri</a><div class="mb-pc">' + img(d.avatar) + '<div><strong>' + esc(d.name) + '</strong> ' + stars(d.stars) + '<small>' + esc(d.role) + ' · Üyelik: ' + esc(d.since) + '</small></div></div>' +
        '<div class="mb-st"><span><b>' + d.comments + '</b> yorum</span><span><b>' + d.posts + '</b> yazı</span><span><b>' + d.pts + '</b> puan</span></div>' +
        (d.bio ? '<p class="mb-bio">' + esc(d.bio) + '</p>' : '');
      if (d.last && d.last.length) h += '<div class="mb-last"><b>Son yorumları</b>' + d.last.map(function (c) { return '<a href="' + esc(c.url) + '"><small>' + esc(c.post) + '</small>“' + esc(c.text) + '”</a>'; }).join('') + '</div>';
      if (d.warns) {
        h += '<div class="mb-adm"><b>Yönetici</b><div class="mb-adm-b"><button type="button" class="rb-warn" data-kind="profile" data-uid="' + d.id + '" data-name="' + esc(d.name) + '"><i class="fa-solid fa-triangle-exclamation"></i> Uyar</button>' +
          '<button type="button" data-ua="name">Adı düzelt</button><button type="button" data-ua="photo">Fotoğrafı kaldır</button><button type="button" data-ua="bio">Hakkımda’yı düzenle</button></div>' +
          (d.can_role ? '<label class="mb-role">Kademe <select data-ua="role"><option value="subscriber"' + (d.roles.indexOf('subscriber') > -1 ? ' selected' : '') + '>Üye</option><option value="contributor"' + (d.roles.indexOf('contributor') > -1 ? ' selected' : '') + '>İçerik sağlayıcı</option><option value="author"' + (d.roles.indexOf('author') > -1 ? ' selected' : '') + '>Yazar</option></select></label>' : '') +
          '<div class="mb-msg" role="status"></div>' +
          '<div class="mb-warns"><b>Uyarı geçmişi (' + d.warns.length + ')</b>' + (d.warns.length ? d.warns.map(function (w) { return '<p><small>' + esc(w.d) + (w.about ? ' · ' + esc(w.about) : '') + '</small>' + esc(w.text) + '</p>'; }).join('') : '<p><small>Hiç uyarı yok.</small></p>') + '</div></div>';
      }
      card.innerHTML = h; card._d = d; place();
    }).catch(function () { card.innerHTML = '<a class="mp-sub mb-back" href="#">← Geri</a><p class="mb-empty">Bağlantı hatası.</p>'; });
  }
  card.addEventListener('click', function (e) {
    if (e.target.closest('.mb-back')) { e.preventDefault(); card.hidden = true; list.hidden = false; desc.hidden = false; more.hidden = false && more.hidden; load(true); return; }
    var b = e.target.closest('[data-ua]'); if (!b || b.tagName === 'SELECT') return;
    var d = card._d, a = b.getAttribute('data-ua'), v = '', msg = $('.mb-msg', card);
    if (a === 'name') { v = prompt('Yeni görünen ad:', d.name); if (v === null) return; }
    else if (a === 'bio') { v = prompt('Hakkımda metni:', d.bio_raw || ''); if (v === null) return; }
    else if (a === 'photo' && !confirm('Profil fotoğrafı kaldırılsın mı?')) return;
    post('rbarut33_uadmin', { uid: d.id, a: a, v: v }).then(function (j) { msg.textContent = (j.data && j.data.m) || (j.success ? 'Kaydedildi.' : 'Yapılamadı.'); if (j.success) setTimeout(function () { openCard(d.id); }, 900); });
  });
  card.addEventListener('change', function (e) {
    var s = e.target.closest('select[data-ua]'); if (!s) return;
    post('rbarut33_uadmin', { uid: card._d.id, a: 'role', v: s.value }).then(function (j) { var m = $('.mb-msg', card); m.textContent = (j.data && j.data.m) || (j.success ? 'Kaydedildi.' : 'Yapılamadı.'); });
  });
}());

/* Yorum avatarına tıklanınca profil değil, fotoğrafın büyük hali açılır; kapatmak için tıkla veya Esc */
(function () {
  'use strict';
  var box = null;
  function close() { if (box) { box.remove(); box = null; document.removeEventListener('keydown', onKey, true); } }
  function onKey(e) { if (e.key === 'Escape') { e.stopPropagation(); close(); } }
  function open(src, alt) {
    close();
    box = document.createElement('div');
    box.id = 'rb-zoom';
    box.setAttribute('role', 'dialog');
    box.setAttribute('aria-label', alt || 'Profil fotoğrafı');
    var im = document.createElement('img');
    im.src = src; im.alt = alt || '';
    box.appendChild(im);
    box.addEventListener('click', function (e) { e.stopPropagation(); close(); });
    document.body.appendChild(box);
    document.addEventListener('keydown', onKey, true);
  }
  document.addEventListener('click', function (e) {
    var a = e.target.closest && e.target.closest('#yorum-drawer .avatar-image-container a, #yorum-drawer .avatar-image-container img');
    if (!a) return;
    var img = a.tagName === 'IMG' ? a : a.querySelector('img');
    var src = (a.dataset && a.dataset.zoom) || (img && img.src);
    if (!src) return;
    e.preventDefault(); e.stopPropagation();
    open(src, img ? img.alt : '');
  }, true);
}());

/* Yorum yazma alanına biçimlendirme araç çubuğu: kalın, italik, üstü çizili, alıntı, kod, bağlantı (WordPress'in izin verdiği etiketler) */
(function () {
  'use strict';
  function wrap(ta, open, close) {
    var s = ta.selectionStart, e = ta.selectionEnd, v = ta.value, sel = v.slice(s, e);
    ta.value = v.slice(0, s) + open + sel + close + v.slice(e);
    ta.focus();
    ta.selectionStart = s + open.length; ta.selectionEnd = s + open.length + sel.length;
  }
  /* Biçim simgeleri harf olarak çizilir: yerel ikon setinde bu dört simge yoktu (boş kare çıkıyordu) */
  var ACTS = [
    { t: '<span class="rb-ft rb-ft-b" aria-hidden="true">B</span>', title: 'Kalın', run: function (ta) { wrap(ta, '<b>', '</b>'); } },
    { t: '<span class="rb-ft rb-ft-i" aria-hidden="true">I</span>', title: 'İtalik', run: function (ta) { wrap(ta, '<i>', '</i>'); } },
    { t: '<span class="rb-ft rb-ft-q" aria-hidden="true">&ldquo;</span>', title: 'Alıntı', run: function (ta) { wrap(ta, '<blockquote>', '</blockquote>'); } },
    { t: '<i class="fa-solid fa-code" aria-hidden="true"></i>', title: 'Kod', run: function (ta) { wrap(ta, '<code>', '</code>'); } },
    { t: '<i class="fa-solid fa-link" aria-hidden="true"></i>', title: 'Bağlantı', run: function (ta) { var u = window.prompt('Bağlantı adresi (https://…)'); if (u && /^https?:\/\//i.test(u)) wrap(ta, '<a href="' + u.replace(/"/g, '') + '" rel="nofollow ugc">', '</a>'); } }
  ];
  /* Önizleme: yazılan metni, yorum olarak görüneceği gibi (izinli etiketlerle) gösterir */
  var OK = { B: 1, I: 1, S: 1, STRONG: 1, EM: 1, U: 1, BLOCKQUOTE: 1, CODE: 1, A: 1, BR: 1, P: 1 };
  function clean(html) {
    var root = new DOMParser().parseFromString('<div>' + html + '</div>', 'text/html').body.firstChild;
    (function walk(n) {
      Array.prototype.slice.call(n.childNodes).forEach(function (c) {
        if (c.nodeType === 3) return;
        if (c.nodeType !== 1) { n.removeChild(c); return; }
        walk(c);
        var href = c.getAttribute('href') || '';
        var keep = OK[c.tagName] && (c.tagName !== 'A' || /^https?:\/\//i.test(href));
        if (!keep && /^(SCRIPT|STYLE|IFRAME|OBJECT|EMBED|NOSCRIPT|TEMPLATE)$/.test(c.tagName)) { n.removeChild(c); return; }
        if (!keep) { while (c.firstChild) n.insertBefore(c.firstChild, c); n.removeChild(c); return; }
        Array.prototype.slice.call(c.attributes).forEach(function (at) {
          if (!(c.tagName === 'A' && at.name === 'href')) c.removeAttribute(at.name);
        });
        if (c.tagName === 'A') { c.setAttribute('target', '_blank'); c.setAttribute('rel', 'nofollow ugc noopener'); }
      });
    }(root));
    return root.innerHTML;
  }
  function preview(ta) {
    var pv = document.createElement('div');
    pv.className = 'rb-pv'; pv.hidden = true;
    pv.innerHTML = '<div class="rb-pv-h">Önizleme</div><div class="rb-pv-b"></div>';
    var btn = document.createElement('button');
    btn.type = 'button'; btn.className = 'rb-pv-btn'; btn.title = 'Önizleme'; btn.setAttribute('aria-label', 'Önizleme'); btn.setAttribute('aria-pressed', 'false');
    btn.innerHTML = '<i class="fa-solid fa-eye" aria-hidden="true"></i> <span>Önizleme</span>';
    function show() {
      pv.querySelector('.rb-pv-b').innerHTML = clean(ta.value) || '<span class="rb-pv-e">Yazı yok</span>';
    }
    btn.addEventListener('mousedown', function (e) { e.preventDefault(); });
    btn.addEventListener('click', function () {
      pv.hidden = !pv.hidden;
      btn.classList.toggle('open', !pv.hidden);
      btn.setAttribute('aria-pressed', String(!pv.hidden));
      if (!pv.hidden) show();
    });
    ta.addEventListener('input', function () { if (!pv.hidden) show(); });
    return { btn: btn, pv: pv };
  }

  /* Araç çubuğu yazı kutusunun ÜSTÜNDE, form satırında durur; GIF ve görsel simgeleri de aynı çubuğa girer */
  function ensure() {
    document.querySelectorAll('textarea[name="comment"]:not([data-rb-tb])').forEach(function (ta) {
      ta.setAttribute('data-rb-tb', '1');
      var bar = document.createElement('div');
      bar.className = 'rb-tb';
      var pvx = preview(ta);
      bar.appendChild(pvx.btn);
      ACTS.forEach(function (a) {
        var b = document.createElement('button');
        b.type = 'button'; b.innerHTML = a.t; b.title = a.title; b.setAttribute('aria-label', a.title);
        b.addEventListener('mousedown', function (e) { e.preventDefault(); });
        b.addEventListener('click', function () { a.run(ta); });
        bar.appendChild(b);
      });
      var row = ta.closest('.rb-cmp');
      if (row && row.parentNode) { row.parentNode.insertBefore(bar, row); } else { ta.parentNode.insertBefore(bar, ta); }
      bar.parentNode.insertBefore(pvx.pv, bar);
    });
    /* GIF / görsel simgeleri henüz araç çubuğunda değilse oraya taşınır */
    document.querySelectorAll('.rb-tb').forEach(function (bar) {
      var form = bar.closest('form'), gt = form && form.querySelector('.rb-gif-tools');
      if (gt && gt.parentNode !== bar) bar.appendChild(gt);
    });
  }
  ensure();
  new MutationObserver(ensure).observe(document.body, { childList: true, subtree: true });
}());

/* Tüm balonlar (yorum, yanıt, GIF/görsel, sağ kenar düğmelerinin balonları) tek sayaçla sıralanır:
   sonra açılan en önde durur; bir balona tıklanınca o balon öne geçer. Balonlar birbirinden bağımsızdır. */
(function () {
  'use strict';
  window.rbZ = window.rbZ || 10010;
  var SEL = '#memberPanel, #membersPanel, #followFloatPanel, #notifPanel, #translateFloatPanel, #rb-mail-overlay, #fbPanel, .rb-pf-panel';
  var WRAP = '#yorum-drawer-wrap';
  var BAL = SEL + ', ' + WRAP + ', .rb-bal, .rb-gif-pop, .rb-rx-pick';
  var was = new WeakMap();
  function vis(el) {
    if (el.hasAttribute('hidden')) return false;
    if (el.matches(WRAP)) return el.classList.contains('open');
    var cs = getComputedStyle(el);
    if (el.matches(SEL) && el.classList.contains('open')) return true;
    if (el.matches(SEL)) return false;
    return cs.display !== 'none' && cs.visibility !== 'hidden' && parseFloat(cs.opacity) > 0.01;
  }
  function raise(el) {
    window.rbZ = (window.rbZ || 10010) + 1;
    el.style.setProperty('z-index', String(window.rbZ), 'important');
  }
  window.rbRaise = raise;
  /* kapalıdan açığa geçen her balon öne alınır */
  function scan() {
    document.querySelectorAll(BAL).forEach(function (el) {
      var o = vis(el);
      if (o && !was.get(el)) raise(el);
      was.set(el, o);
    });
  }
  var queued = false;
  function later() {
    if (queued) return; queued = true;
    requestAnimationFrame(function () { queued = false; scan(); });
  }
  new MutationObserver(later).observe(document.body, { attributes: true, attributeFilter: ['class', 'hidden'], subtree: true, childList: true });
  scan();
  /* balona dokununca o balon öne geçer */
  document.addEventListener('pointerdown', function (e) {
    var b = e.target.closest && e.target.closest(BAL);
    if (b) raise(b);
  }, true);
}());

/* (v1.191) Panel gövdesi sarmalama artık tek yerde: rb-wp-ui.js > wrapBody. Burada ikinci bir sarmalayıcı yok. */

/* Bir yan düğme gizlenince (yan şerit) onun konuşma balonu da balonun işaretçisiyle birlikte kapanır */
(function () {
  'use strict';
  var MAP = { 't': 'translateFloatPanel', 'n': 'notifPanel', 'm': 'memberPanel', 'u': 'membersPanel', 'f': 'followFloatPanel', 'b': 'fbPanel' };
  var root = document.documentElement;
  function sync() {
    Object.keys(MAP).forEach(function (k) {
      if (!root.classList.contains('rb-hide-' + k)) return;
      var p = document.getElementById(MAP[k]);
      if (p && p.classList.contains('open')) p.classList.remove('open');
    });
  }
  sync();
  try { new MutationObserver(sync).observe(root, { attributes: true, attributeFilter: ['class'] }); } catch (e) {}
  /* v1.208: yorum görseli kaldırılmışsa kutu boş kalmaz; kaynak sayfası bağlantısı gösterilir.
     Görsel dışında metni olmayan yorum gizlenir (yanıtları görünür kalır). */
  var goneFix = function (fig) {
    if (!fig || fig.classList.contains('rb-gif-gone')) return;
    fig.classList.add('rb-gif-gone');
    var im = fig.querySelector('img'); if (im) im.remove();
    var tag = fig.querySelector('.rb-gif-tag');
    var box = document.createElement('div'); box.className = 'rb-gif-gone-box';
    box.appendChild(document.createTextNode('Görsel kaldırılmış'));
    if (tag && tag.getAttribute('href')) {
      box.appendChild(document.createTextNode(' · '));
      var a = document.createElement('a'); a.href = tag.getAttribute('href'); a.target = '_blank'; a.rel = 'nofollow noopener'; a.textContent = 'kaynağa git';
      box.appendChild(a);
    }
    fig.appendChild(box);
    if (tag) tag.remove();
    var cb = fig.closest('.comment-block');
    if (cb && !cb.querySelector('.comment-content') && !cb.querySelector('.rb-gw-own')) {
      var av = cb.previousElementSibling;
      if (av && av.classList.contains('avatar-image-container')) av.hidden = true;
      cb.hidden = true;
    }
  };
  document.addEventListener('error', function (e) {
    var im = e.target;
    if (!im || im.tagName !== 'IMG' || !im.closest) return;
    var fig = im.closest('.comment-block .rb-gif-fig');
    if (fig) goneFix(fig);
  }, true);
  var scanGone = function () {
    document.querySelectorAll('.comment-block .rb-gif-fig img').forEach(function (im) {
      if (im.complete && im.naturalWidth === 0 && im.getAttribute('src')) goneFix(im.closest('.rb-gif-fig'));
    });
  };
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', scanGone); else scanGone();
  /* v1.209: yorum sahibi görselini değiştirir ya da kaldırır */
  var saveGif = function (cid, url, src) {
    post('rbarut33_gif_set', { cid: cid, url: url || '', src: src || '' }).then(function (j) {
      if (j && j.success) location.reload(); else alert((j && j.data && j.data.m) || 'Görsel kaydedilemedi.');
    });
  };
  document.addEventListener('click', function (e) {
    var rm = e.target.closest && e.target.closest('.rb-gif-edit-rm'); if (!rm) return;
    e.preventDefault();
    if (confirm('Görsel kaldırılsın mı?')) saveGif(rm.getAttribute('data-cid'), '', '');
  });
  document.addEventListener('click', function (e) {
    var r = e.target.closest && e.target.closest('.rb-gif-res'); if (!r) return;
    var pop = r.closest('.rb-gif-pop'), w = pop && pop._rbW;
    if (!w || !w.classList || !w.classList.contains('rb-gw-own')) return;
    saveGif(w.getAttribute('data-cid'), r.getAttribute('data-u'), r.getAttribute('data-s'));
  });
  document.addEventListener('change', function (e) {
    var u = e.target.closest && e.target.closest('.rb-gif-pop .rb-gif-url'); if (!u) return;
    var pop = u.closest('.rb-gif-pop'), w = pop && pop._rbW;
    if (!w || !w.classList || !w.classList.contains('rb-gw-own')) return;
    var v = u.value.trim(); if (/^https:\/\//i.test(v)) saveGif(w.getAttribute('data-cid'), v, '');
  });
}());

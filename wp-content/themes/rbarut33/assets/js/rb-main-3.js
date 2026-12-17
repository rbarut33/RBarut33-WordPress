
//<![CDATA[

(function () {
  'use strict';
  var CACHE_KEY = 'rbFeedV4', CACHE_MS = 10 * 60 * 1000, PER = 11;
  var root = document.documentElement;
  var MAP = { 'İ': 'i', 'I': 'i', 'ı': 'i', 'Ş': 's', 'ş': 's', 'Ğ': 'g', 'ğ': 'g', 'Ü': 'u', 'ü': 'u', 'Ö': 'o', 'ö': 'o', 'Ç': 'c', 'ç': 'c', 'Â': 'a', 'â': 'a', 'Î': 'i', 'î': 'i', 'Û': 'u', 'û': 'u' };

  function norm(s) {
    s = String(s == null ? '' : s);
    var o = '';
    for (var i = 0; i < s.length; i++) { var c = s.charAt(i); o += MAP[c] || c.toLowerCase(); }
    return o;
  }
  function esc(s) {
    return String(s == null ? '' : s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
  }

  var TERM_URL = {};
  function termUrl(t) { return TERM_URL[t] || ('/?s=' + encodeURIComponent(t)); }

  function load() {
    try {
      var c = JSON.parse(sessionStorage.getItem(CACHE_KEY) || 'null');
      if (c && c.v && Date.now() - c.at < CACHE_MS) { TERM_URL = c.m || {}; return Promise.resolve(c.v); }
    } catch (e) {}
    var out = [];
    function page(start) {
      return fetch('/feeds/posts/summary?alt=json&max-results=50&start-index=' + start, { credentials: 'same-origin' })
        .then(function (r) { if (!r.ok) throw new Error('feed'); return r.json(); })
        .then(function (j) {
          var f = j.feed || {}, es = f.entry || [];
          var total = parseInt(((f['openSearch$totalResults'] || {}).$t), 10) || 0;
          es.forEach(function (e) {
            var u = '';
            (e.link || []).forEach(function (l) { if (l.rel === 'alternate') u = l.href; });
            if (!u) return;
            out.push({
              t: (e.title && e.title.$t) || '',
              u: u,
              l: (e.category || []).map(function (c) { if (c.term && c.href) TERM_URL[c.term] = c.href; return c.term; }).filter(Boolean),
              s: String((e.summary && e.summary.$t) || '').replace(/<[^>]*>/g, ' ').replace(/\s+/g, ' ').trim(),
              d: (e.published && e.published.$t) || '',
              i: (e['media$thumbnail'] && e['media$thumbnail'].url) || '',
              c: parseInt((e['thr$total'] && e['thr$total'].$t) || 0, 10) || 0,
              k: ((/(\d+)\D*$/.exec((e.id && e.id.$t) || '')) || [])[1] || ''
            });
          });
          if (es.length && out.length < total && start < 3000) return page(start + 50).catch(function () { return null; });
        });
    }
    return page(1).then(function () {
      try { sessionStorage.setItem(CACHE_KEY, JSON.stringify({ at: Date.now(), v: out, m: TERM_URL })); } catch (e) {}
      return out;
    });
  }

  function prep(e) {
    if (e._nt === undefined) { e._nt = norm(e.t); e._nl = norm(e.l.join(' | ')); e._ns = norm(e.s); }
    return e;
  }
  function cnt(h, w) { var c = 0, p = 0, i; while ((i = h.indexOf(w, p)) > -1) { c++; p = i + w.length; if (c > 20) break; } return c; }
  /* alaka sırası: başlıkta geçme > kategori > özet; tekrar sayısı, nadir kelime ağırlığı, tam ifade eşleşmesi puanı artırır */
  function search(list, q) {
    var terms = norm(q).split(/\s+/).filter(Boolean);
    if (!terms.length) return { res: [], partial: false, terms: terms };
    var nq = terms.join(' '), N = list.length || 1;
    list.forEach(prep);
    var idf = terms.map(function (w) {
      var d = 0; list.forEach(function (e) { if (e._nt.indexOf(w) > -1 || e._nl.indexOf(w) > -1 || e._ns.indexOf(w) > -1) d++; });
      return Math.log(1 + N / (d + 1));
    });
    function run(needAll) {
      var res = [];
      list.forEach(function (e) {
        var sc = 0, hits = 0, inT = 0;
        terms.forEach(function (w, k) {
          var ct = cnt(e._nt, w), cl = cnt(e._nl, w), cs = cnt(e._ns, w), it = e._nt.indexOf(w), s1 = 0;
          if (ct) { s1 += 10 + Math.min(ct, 3) * 2 + ((it === 0 || e._nt.charAt(it - 1) === ' ') ? 8 : 0); inT++; }
          if (cl) s1 += 7;
          if (cs) s1 += 2 + Math.min(Math.log(1 + cs) * 2.5, 6);
          if (s1) { hits++; sc += s1 * idf[k]; }
        });
        if (needAll ? hits < terms.length : hits < 1) return;
        if (terms.length > 1) { if (e._nt.indexOf(nq) > -1) sc += 30; if (e._ns.indexOf(nq) > -1) sc += 10; if (inT === terms.length) sc += 12; }
        else if (e._nt === nq) sc += 25;
        res.push({ e: e, sc: sc });
      });
      res.sort(function (a, b) { return b.sc - a.sc || (a.e.d < b.e.d ? 1 : a.e.d > b.e.d ? -1 : 0); });
      return res.map(function (x) { return x.e; });
    }
    var r = run(true);
    if (r.length) return { res: r, partial: false, terms: terms };
    return { res: run(false), partial: true, terms: terms };
  }

  function hl(text, terms) {
    var n = norm(text), ranges = [];
    terms.forEach(function (w) {
      if (!w) return;
      var p = 0, i;
      while ((i = n.indexOf(w, p)) > -1) { ranges.push([i, i + w.length]); p = i + w.length; }
    });
    if (!ranges.length) return esc(text);
    ranges.sort(function (a, b) { return a[0] - b[0]; });
    var m = [ranges[0]];
    for (var k = 1; k < ranges.length; k++) {
      var last = m[m.length - 1];
      if (ranges[k][0] <= last[1]) { if (ranges[k][1] > last[1]) last[1] = ranges[k][1]; } else m.push(ranges[k]);
    }
    var o = '', pos = 0;
    m.forEach(function (r) {
      o += esc(text.slice(pos, r[0])) + '<mark class="rb-hl">' + esc(text.slice(r[0], r[1])) + '</mark>';
      pos = r[1];
    });
    return o + esc(text.slice(pos));
  }

  function snip(e, terms) {
    var s = e.s;
    if (!s) return '';
    var ns = norm(s), idx = -1;
    terms.forEach(function (w) { var i = ns.indexOf(w); if (i > -1 && (idx === -1 || i < idx)) idx = i; });
    var start = idx > 80 ? idx - 60 : 0, len = 260;
    var part = s.substr(start, len);
    return (start > 0 ? '… ' : '') + hl(part, terms) + (start + len < s.length ? ' …' : '');
  }

  function thumb(u) {
    if (!u) return '';
    var w = u.replace(/\/s\d+(-c)?\//, '/w480-h270-c-rw/');
    return w;
  }

  var HR = '<hr style=" border:none; height:2px; background:linear-gradient(to right, rgba(107,16,38,0), #6b1026 20%, #b3264a 50%, #6b1026 80%, rgba(107,16,38,0) ); box-shadow: 0 0 6px rgba(0,90,40,0.45), 0 0 12px rgba(0,120,50,0.35), 0 0 18px rgba(0,150,60,0.25), 0 0 26px rgba(0,180,70,0.15); margin:5px 0; "/>';

  function shareHtml(e) {
    var u = e.u, ue = encodeURIComponent(u), te = encodeURIComponent(e.t), U = '&utm_source=rbarut33&utm_medium=social&utm_campaign=share';
    var sn = (e.s || '').slice(0, 160), tg = e.l.slice(0, 3).map(function (l) { return '<i>' + esc(l) + '</i>'; }).join('');
    function b(c, href, title, ic, x) { return '<a class="social-button ' + c + '" ' + (x || '') + ' href="' + href + '" title="' + title + '">' + ic + '</a>'; }
    function su(url) { return 'data-surl="' + esc(url) + '"'; }
    return '<div class="share-container"><div class="share-trigger" title="Paylaş"><i class="fa-solid fa-share-nodes"></i></div>' +
      '<span class="rb-sh-meta" data-desc="' + esc(sn) + '" style="display:none">' + tg + '</span><div class="social-buttons">' +
      b('email', esc('mailto:?subject=' + e.t + '&body=' + sn + ' — ' + u), 'E-posta ile Gönder', '<i class="fas fa-envelope"></i>') +
      b('pocket', '#', 'Pocket\'a Kaydet', '<i class="fab fa-get-pocket"></i>', su('https://getpocket.com/save?url=' + ue + '&title=' + te + U)) +
      b('reddit', '#', 'Reddit\'te Paylaş', '<i class="fab fa-reddit-alien"></i>', su('https://www.reddit.com/submit?url=' + ue + '&title=' + te + U)) +
      b('linkedin', '#', 'LinkedIn\'de Paylaş', '<i class="fab fa-linkedin-in"></i>', su('https://www.linkedin.com/shareArticle?mini=true&url=' + ue + '&title=' + te + U)) +
      b('pinterest', '#', 'Pinterest\'te Paylaş', '<i class="fab fa-pinterest"></i>', su('https://www.pinterest.com/pin/create/button/?url=' + ue + '&media=' + encodeURIComponent(e.i || '') + '&description=' + te + U)) +
      b('telegram', '#', 'Telegram\'da Paylaş', '<i class="fab fa-telegram"></i>', su('https://t.me/share/url?url=' + ue + '&text=' + te + ' — RBarut33' + U)) +
      b('facebook', '#', 'Facebook\'ta Paylaş', '<i class="fab fa-facebook-f"></i>', su('https://www.facebook.com/sharer/sharer.php?u=' + ue + U)) +
      b('x', '#', 'X\'te Paylaş', '<i class="fab fa-x-twitter"></i>', su('https://twitter.com/intent/tweet?url=' + ue + '&text=' + te + ' via @RBarut33' + U)) +
      b('bluesky', '#', 'Bluesky\'de Paylaş', '<svg style="width:14px;height:14px;fill:currentColor;display:block;" viewBox="0 0 568 501" xmlns="http://www.w3.org/2000/svg"><path d="M123.121 33.664C188.241 82.553 258.281 181.68 284 234.873c25.719-53.192 95.759-152.32 160.879-201.209C491.866-1.611 568-28.906 568 57.947c0 17.346-9.945 145.713-15.778 166.555-20.275 72.453-94.155 90.933-159.875 79.748C507.222 323.8 536.444 372.6 473.333 415.5c-116 74.1-166.667-18.556-180-57.667-13.333 39.111-64 131.767-180 57.667C50.222 372.6 79.444 323.8 175.653 304.25 109.933 315.435 36.053 296.955 15.778 224.502 9.945 203.66 0 75.293 0 57.947 0-28.906 76.134-1.611 123.121 33.664z"/></svg>', su('https://bsky.app/intent/compose?text=' + te + ' — ' + ue)) +
      b('whatsapp', '#', 'WhatsApp\'ta Paylaş', '<i class="fab fa-whatsapp"></i>', su('https://api.whatsapp.com/send?text=' + te + ' — ' + ue + U)) +
      b('copy-link', '#', 'Bağlantıyı Kopyala', '<i class="fas fa-copy"></i>', 'data-url="' + esc(u) + '"') +
      b('print-post', '#', 'PDF Olarak Kaydet / Yazdır', '<svg style="width:21px;height:21px;display:block;" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path style="fill:currentColor" d="M5 1h9l6 6v15a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V2a1 1 0 0 1 1-1z"/><path style="fill:#FAF3E0;opacity:.55" d="M14 1l6 6h-5a1 1 0 0 1-1-1z"/><text x="12" y="18" text-anchor="middle" style="fill:#FAF3E0;font:900 7.6px Arial,Helvetica,sans-serif">PDF</text></svg>') +
      b('qr-post', '#', 'QR Kod', '<i class="fas fa-qrcode"></i>') +
      b('native-share', '#', 'Uygulamalarla Paylaş', '<i class="fas fa-circle-nodes"></i>', 'data-title="' + esc(e.t) + '" data-url="' + esc(u) + '"') +
      '</div></div>';
  }

  function card(e, terms) {
    var th = thumb(e.i);
    var img = th
      ? '<img class="toc-item-thumbnail" decoding="async" loading="lazy" width="480" height="270" alt="' + esc(e.t) + '" src="' + esc(th) + '" data-o="' + esc(e.i) + '" onerror="if(this.dataset.o&amp;&amp;this.src!==this.dataset.o){this.src=this.dataset.o}"/>'
      : '';
    var tags = e.l.map(function (l) {
      return '<a href="' + esc(termUrl(l)) + '" rel="tag">' + hl(l, terms) + '</a>';
    }).join('');
    return '<article class="toc-item hentry rb-sr-item" data-post-id="' + esc(e.k) + '" data-post-title="' + esc(e.t) + '" data-post-url="' + esc(e.u) + '">' +
      '<div class="toc-title-row"><h2 class="toc-item-title entry-title"><a href="' + esc(e.u) + '">' + hl(e.t, terms) + '</a></h2></div>' +
      '<div class="toc-middle-content">' +
            '<div class="toc-right-wrapper">' +
      '<div class="toc-meta-row"><span class="rb-card-progress rb-bdg" aria-label="Okuma durumu"></span><span class="rb-row-br" aria-hidden="true"></span>' + (e.d ? '<time class="rb-card-date">' + esc(e.d) + '</time>' : '') + (e.k ? '<button type="button" class="rb-cm" title="Yorumlar" aria-label="Yorumlar: ' + (e.c | 0) + '" data-id="' + esc(e.k) + '" data-n="' + (e.c | 0) + '" data-url="' + esc(e.u) + '"><i class="fa-solid fa-comments"></i><span>' + (e.c | 0) + '</span></button>' : '') + '<span class="toc-meta-comments">' + (tags ? '<div class="toc-tags-row"><i class="fa-solid fa-tags"></i><div class="rb-tagfade"><div class="toc-meta-labels">' + tags + '</div></div></div>' : '') + '</span>' + shareHtml(e) + '</div>' +
      '</div></div>' + HR + '</article>';
  }

  function pageList(p, n) {
    var set = {}, arr = [], i;
    [1, n, p - 1, p, p + 1].forEach(function (x) { if (x >= 1 && x <= n) set[x] = 1; });
    for (i in set) arr.push(+i);
    arr.sort(function (a, b) { return a - b; });
    var out = [];
    arr.forEach(function (x, k) { if (k && x - arr[k - 1] > 1) out.push('…'); out.push(x); });
    return out;
  }

  function searchPage() {
    var u = new URL(location.href);
    if (!/^\/search\/?$/.test(u.pathname)) return;
    var q = (u.searchParams.get('q') || '').trim();
    if (!q) return;
    if (u.searchParams.get('rb') === 'n') {
      ready(function () {
        var e0 = document.querySelector('main .error-page-container.rb-noresult');
        if (!e0) return;
        load().then(function (list) { suggest(list, e0); }).catch(function () { fallbackSuggest(e0); });
      });
      return;
    }

    root.classList.add('rb-searching');
    window._rbHoldLoader = true;
    function releaseLoader() { window._rbHoldLoader = false; if (window.rbReleaseLoader) { try { window.rbReleaseLoader(); } catch (e) {} } }
    var failsafe = setTimeout(function () { root.classList.remove('rb-searching'); releaseLoader(); }, 8000);

    function ready(fn) {
      if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', fn); else fn();
    }
    ready(function () {
      var host = document.querySelector('main .blog-posts.hfeed');
      var err = document.querySelector('main .error-page-container');
      var nativeEmpty = !host && !!err;
      if (!host && !err) { root.classList.remove('rb-searching'); clearTimeout(failsafe); releaseLoader(); return; }

      var wrap = null, nativeTitle = null, tBox = null, h1 = null, h1Orig = '';
      var BARS = '';
      if (nativeEmpty) {
        nativeTitle = document.querySelector('main .post-title-container.item-page');
        wrap = document.createElement('div');
        wrap.className = 'toc-container rb-sr-made';
        wrap.innerHTML = '<div class="post-title-container item-page"><h1 class="entry-title"></h1></div><div class="blog-posts hfeed"></div>';
        err.parentNode.insertBefore(wrap, nativeTitle || err);
        if (nativeTitle) nativeTitle.classList.add('rb-sr-native');
        err.classList.add('rb-sr-native');
        host = wrap.querySelector('.blog-posts');
        tBox = wrap.querySelector('.post-title-container');
      } else {
        tBox = document.querySelector('main .post-title-container.item-page');
      }
      h1 = tBox ? tBox.querySelector('.entry-title') : null;
      if (h1) { h1Orig = h1.innerHTML; h1.innerHTML = 'Aranıyor…' + BARS; }

      function giveUp(restore) {
        clearTimeout(failsafe);
        root.classList.remove('rb-searching');
        releaseLoader();
        if (!restore) return;
        if (nativeEmpty && wrap) {
          if (wrap.parentNode) wrap.parentNode.removeChild(wrap);
          if (nativeTitle) nativeTitle.classList.remove('rb-sr-native');
          err.classList.remove('rb-sr-native');
        } else if (h1) h1.innerHTML = h1Orig;
      }

      load().then(function (list) {
        var r = search(list, q);
        if (!r.res.length) {
          giveUp(true);
          if (nativeEmpty) suggest(list, err);
          return;
        }
        var slide = document.createElement('div');
        slide.className = 'rb-sr-slide';
        slide.style.maxHeight = '0px';
        host.parentNode.insertBefore(slide, host);
        var info = document.createElement('div');
        info.className = 'rb-sr-info';
        var pager = document.createElement('nav');
        pager.className = 'rb-sr-pager';
        pager.setAttribute('aria-label', 'Arama sonuç sayfaları');
        slide.appendChild(info);
        slide.appendChild(host);
        slide.appendChild(pager);

        function cur() {
          var p = parseInt(new URL(location.href).searchParams.get('p'), 10) || 1;
          var n = Math.max(1, Math.ceil(r.res.length / PER));
          return Math.min(Math.max(1, p), n);
        }
        function href(p) {
          var x = new URL(location.href);
          x.searchParams.delete('rb');
          if (p > 1) x.searchParams.set('p', p); else x.searchParams.delete('p');
          return x.pathname + x.search;
        }
        function render() {
          var p = cur(), n = Math.max(1, Math.ceil(r.res.length / PER));
          host.innerHTML = r.res.slice((p - 1) * PER, p * PER).map(function (e) { return card(e, r.terms); }).join('');
          try { if (window.rbCards) { window.rbCards(); setTimeout(window.rbCards, 150); setTimeout(window.rbCards, 700); } } catch (x) {}
          info.innerHTML = '<b>' + r.res.length + '</b> sonuç bulundu' + (r.partial ? ' · tam eşleşme yok, benzer sonuçlar gösteriliyor' : '') +
            ' · <a href="/search?q=' + encodeURIComponent(q) + '&amp;rb=n">Yazıların tam metninde ara</a>';
          var h = '';
          if (n > 1) {
            pageList(p, n).forEach(function (x) {
              if (x === '…') h += '<span class="rb-pg-gap" aria-hidden="true">…</span>';
              else h += '<a class="rb-pg' + (x === p ? ' on' : '') + '" href="' + esc(href(x)) + '" data-p="' + x + '"' + (x === p ? ' aria-current="page"' : '') + ' aria-label="Sayfa ' + x + '">' + x + '</a>';
            });
          }
          pager.innerHTML = h;
        }
        pager.addEventListener('click', function (ev) {
          var a = ev.target && ev.target.closest ? ev.target.closest('a[data-p]') : null;
          if (!a) return;
          ev.preventDefault();
          history.pushState({}, '', href(parseInt(a.getAttribute('data-p'), 10)));
          render();
          var t = document.querySelector('main .post-title-container') || host;
          if (t && t.scrollIntoView) t.scrollIntoView({ block: 'start' });
        });
        window.addEventListener('popstate', render);
        render();
        if (h1) h1.textContent = '\u201C' + q + '\u201D ile ilgili ' + r.res.length + ' sonuç';
        root.classList.add('rb-sr-on');
        giveUp(false);
        var full = slide.scrollHeight;
        slide.getBoundingClientRect();
        slide.style.maxHeight = full + 'px';
        setTimeout(function () { slide.style.maxHeight = 'none'; slide.classList.add('rb-sr-open'); }, 700);
      }).catch(function () { giveUp(true); if (nativeEmpty) fallbackSuggest(err); });
    });
  }

  function fallbackSuggest(err) {
    try {
      if (!err || !err.parentNode || err.classList.contains('rb-sr-native') || document.querySelector('.rb-sr-suggest')) return;
      var d = document.createElement('div');
      d.className = 'rb-sr-suggest';
      d.innerHTML = '<p>Şu sayfalara göz atabilirsin:</p><ul><li><a href="/p/kategoriler.html">Kategoriler</a></li></ul>';
      err.parentNode.insertBefore(d, err.nextSibling);
    } catch (e) {}
  }
  function suggest(list, err) {
    try {
      var cnt = {};
      list.forEach(function (e) { e.l.forEach(function (l) { cnt[l] = (cnt[l] || 0) + 1; }); });
      var tags = Object.keys(cnt).sort(function (a, b) { return cnt[b] - cnt[a] || a.localeCompare(b, 'tr'); }).slice(0, 10);
      var latest = list.slice().sort(function (a, b) { return a.d < b.d ? 1 : -1; }).slice(0, 3);
      if (!tags.length && !latest.length) { fallbackSuggest(err); return; }
      var d = document.createElement('div');
      d.className = 'rb-sr-suggest';
      d.innerHTML = (tags.length ? '<p>Şu kategorilere göz atabilirsin:</p><div class="rb-lbl-list">' + tags.map(function (t) {
        return '<a class="rb-lbl" href="' + esc(termUrl(t)) + '"><span class="rb-lbl-n">' + esc(t) + '</span><span class="rb-lbl-c">' + cnt[t] + '</span></a>';
      }).join('') + '</div>' : '') +
        (tags.length && latest.length ? '<hr class="rb-sr-hr"/>' : '') + (latest.length ? '<p>Son yazılar:</p><ul>' + latest.map(function (e) { return '<li><a href="' + esc(e.u) + '">' + esc(e.t) + '</a></li>'; }).join('') + '</ul>' : '');
      err.parentNode.insertBefore(d, err.nextSibling);
    } catch (e) {}
  }

  var ALPHA = 'ABCÇDEFGĞHIİJKLMNOÖPQRSŞTUÜVWXYZ';
  function firstLetter(n) {
    var u = String(n).trim().charAt(0).toLocaleUpperCase('tr');
    return (u && ALPHA.indexOf(u) > -1) ? u : '#';
  }
  function chip(t, c) {
    return '<a class="rb-lbl" href="' + esc(termUrl(t)) + '"><span class="rb-lbl-n">' + esc(t) + '</span><span class="rb-lbl-c">' + c + '</span></a>';
  }
  /* Tüm sitede hata: ziyaretçi /hata/ sayfasına, nedeni adreste yazılı olarak yönlendirilir. */
  function rbGoError(bolum, neden) {
    try {
      location.href = '/hata/?bolum=' + encodeURIComponent(bolum || '') + '&neden=' + encodeURIComponent(neden || 'bilinmiyor') + '&from=' + encodeURIComponent(location.href);
    } catch (e) {}
  }
  function labelsPage() {
    var body = document.querySelector('.post-body');
    if (!body) return;
    var mark = !!body.querySelector('.rb-kategoriler, .rb-etiketler');
    if (!mark) return; /* yalnızca sayfada <div class="rb-kategoriler"> varsa */
    var lh1 = document.querySelector('.post-title-container .entry-title'), lh1o = lh1 ? lh1.innerHTML : '';
    if (lh1) lh1.innerHTML = '<span class="rb-mini-load" role="status" aria-label="Yükleniyor"><i></i><i></i><i></i></span>';
    body.innerHTML = '';
    function lback() { if (lh1) { lh1.innerHTML = lh1o; lh1 = null; } }
    Promise.all([load().catch(function () { return []; }), fetch("/wp-json/wp/v2/categories?per_page=100&hide_empty=false", { credentials: "same-origin" }).then(function (r) { return r.ok ? r.json() : []; }).catch(function () { return []; }), fetch("/wp-json/wp/v2/posts?per_page=20&_fields=link,title", { credentials: "same-origin" }).then(function (r) { return r.ok ? r.json() : []; }).catch(function () { return []; }), fetch("/wp-json/wp/v2/tags?per_page=100&hide_empty=false", { credentials: "same-origin" }).then(function (r) { return r.ok ? r.json() : []; }).catch(function () { return []; })]).then(function (res) { var list = res[0], wpCats = res[1] || [], wpPosts = res[2] || [], wpTags = res[3] || [];
      lback();
      var cnt = {};
      list.forEach(function (e) { e.l.forEach(function (l) { cnt[l] = (cnt[l] || 0) + 1; }); });
      wpCats.forEach(function (c) { if (!c || !c.name) return; var ta = document.createElement("textarea"); ta.innerHTML = c.name; var nm = ta.value; if (cnt[nm] === undefined) cnt[nm] = c.count || 0; if (!TERM_URL[nm] && c.link) TERM_URL[nm] = c.link; });
      var all = Object.keys(cnt).map(function (n) { return { n: n, c: cnt[n], k: norm(n), L: firstLetter(n) }; });
      if (!all.length) { body.innerHTML = '<p>Henüz kategori yok.</p>'; return; }
      var POP = 15;
      var yc = {};
      list.forEach(function (e) { var y = String(e.d || '').slice(0, 4); if (/^\d{4}$/.test(y)) yc[y] = (yc[y] || 0) + 1; });
      var years = Object.keys(yc).sort(function (a, b) { return b - a; });
      var yrHtml = years.length ? '<div class="rb-yr-row"><span class="rb-yr-h">Yıllar:</span><div class="rb-lbl-list rb-yr">' + years.map(function (y) {
        return '<a class="rb-lbl" href="/' + y + '/" title="' + y + ' yılında yayınlanan yazılar"><span class="rb-lbl-n">' + y + '</span><span class="rb-lbl-c">' + yc[y] + '</span></a>';
      }).join('') + '</div></div>' : '';
      var rowsCache = {};
      var wrapEl = null;
      var st = { q: '', L: '', mode: 'n', p: 1 };
      var present = {};
      all.forEach(function (x) { present[x.L] = (present[x.L] || 0) + 1; });
      var letters = ALPHA.split('').filter(function (l) { return present[l]; });
      if (present['#']) letters.push('#');

      body.innerHTML = '<div class="rb-lbl-wrap">' +
        '<div class="rb-az notranslate" translate="no" role="group" aria-label="Harfe göre kategoriler"></div>' +
        '<div class="rb-lbl-bar"><input class="rb-lbl-q" type="search" placeholder="Kategori ara…" aria-label="Kategori ara" autocomplete="off"/>' +
        '<div class="rb-lbl-sort"><button type="button" class="on" data-s="n">Çok yazılı</button><button type="button" data-s="a">A–Z</button></div></div>' +
        '<div class="rb-lbl-sum"></div>' + yrHtml +
        '<div class="rb-lbl-pop"><div class="rb-lbl-h">Popüler kategoriler</div><div class="rb-lbl-list rb-lbl-poplist"></div></div>' +
        '<div class="rb-lbl-h rb-lbl-h2"></div>' +
        '<div class="rb-lbl-list rb-lbl-main"></div>' +
        '<div class="rb-lbl-empty" style="display:none">Eşleşen kategori yok.</div>' +
        '<nav class="rb-sr-pager rb-lbl-pager" aria-label="Kategori sayfaları"></nav></div>';
      var $ = function (s) { return body.querySelector(s); };
      wrapEl = $('.rb-lbl-wrap');
      var az = $('.rb-az'), inp = $('.rb-lbl-q'), sum = $('.rb-lbl-sum'), pop = $('.rb-lbl-pop'), poplist = $('.rb-lbl-poplist');
      var h2 = $('.rb-lbl-h2'), main = $('.rb-lbl-main'), empty = $('.rb-lbl-empty'), pager = $('.rb-lbl-pager');
      var sug = null;
      try {
        var seenM = {};
        try { seenM = (JSON.parse(localStorage.getItem('rbarut33') || '{}') || {}).seen || {}; } catch (e0) {}
        var pth = function (u) { try { return new URL(u, location.href).pathname; } catch (e1) { return u; } };
        var srcL = list.length ? list : wpPosts.map(function (p) { var ta = document.createElement("textarea"); ta.innerHTML = (p.title && p.title.rendered) || ""; return { u: p.link, t: ta.value }; });
        var pool = srcL.filter(function (e) { return e && e.u && pth(e.u) !== location.pathname; });
        var unseen = pool.filter(function (e) { return !seenM[pth(e.u)]; });
        for (var si = unseen.length - 1; si > 0; si--) { var sj = Math.floor(Math.random() * (si + 1)), tmp = unseen[si]; unseen[si] = unseen[sj]; unseen[sj] = tmp; }
        var older = pool.filter(function (e) { return seenM[pth(e.u)]; }).sort(function (x, y) { return seenM[pth(x.u)] - seenM[pth(y.u)]; });
        var rec = unseen.concat(older).slice(0, 3);
        if (rec.length) {
          sug = document.createElement('div');
          sug.className = 'rb-sr-suggest rb-sug-cat';
          sug.innerHTML = '<hr class="rb-sr-hr"/><p>Önerilen konular:</p><ul>' + rec.map(function (e) { return '<li><a href="' + esc(e.u) + '">' + esc(e.t) + '</a></li>'; }).join('') + '</ul>';
          wrapEl.parentNode.insertBefore(sug, wrapEl.nextSibling);
        }
      } catch (e) { sug = null; }
      var tagsL = (function () { var t = []; wpTags.forEach(function (g) { if (!g || !g.name) return; var ta = document.createElement("textarea"); ta.innerHTML = g.name; var nm = ta.value; if (!TERM_URL[nm] && g.link) TERM_URL[nm] = g.link; t.push({ n: nm, c: g.count || 0 }); }); return t.sort(function (a, b) { return b.c - a.c || a.n.localeCompare(b.n, "tr"); }); })();
      if (tagsL.length) { var tb = document.createElement("div"); tb.className = "rb-tag-sec"; tb.innerHTML = '<div class="rb-lbl-h">Etiketler</div><div class="rb-lbl-list">' + tagsL.map(function (x) { return chip(x.n, x.c); }).join("") + "</div>"; wrapEl.parentNode.appendChild(tb); }
      var homeB = document.createElement("div"); homeB.innerHTML = '<div class="rb-cat-home" style="text-align:center;margin:24px 0 8px"><a class="rb-btn" href="/"><i class="fa-solid fa-list" aria-hidden="true"></i> Ana sayfaya dön</a></div>'; wrapEl.parentNode.appendChild(homeB.firstChild);

      az.innerHTML = letters.map(function (l) {
        return '<button type="button" data-l="' + esc(l) + '" title="' + present[l] + ' kategori" aria-label="' + esc(l) + ' harfi, ' + present[l] + ' kategori"></button>';
      }).join('');

      function byCount(a, b) { return b.c - a.c || a.n.localeCompare(b.n, 'tr'); }
      function byAZ(a, b) { return a.n.localeCompare(b.n, 'tr'); }

      function pagesFor(rest, key, rowsFirst, rowsOther) {
        var ck = key + '|' + rowsFirst + '|' + rowsOther + '|' + wrapEl.clientWidth;
        if (rowsCache[ck]) return rowsCache[ck];
        var m = document.createElement('div');
        m.className = 'rb-lbl-list rb-lbl-meas';
        m.setAttribute('aria-hidden', 'true');
        m.innerHTML = rest.map(function (x) { return chip(x.n, x.c); }).join('');
        wrapEl.appendChild(m);
        var kids = m.children, starts = [0], last = 0;
        for (var i = 0; i < kids.length; i++) {
          var row = Math.floor(kids[i].offsetTop / 32);
          var pg = row < rowsFirst ? 0 : 1 + Math.floor((row - rowsFirst) / rowsOther);
          while (last < pg) { starts.push(i); last++; }
        }
        wrapEl.removeChild(m);
        rowsCache[ck] = starts;
        return starts;
      }
      var lastW = 0, lastH = 0, adj = 0;
      function render() {
        wrapEl.style.minHeight = '0';
        var f = norm(st.q.trim());
        var filtering = !!(f || st.L);
        var arr = all.filter(function (x) { return (!f || x.k.indexOf(f) > -1) && (!st.L || x.L === st.L); });
        arr.sort(st.mode === 'a' ? byAZ : byCount);
        var showPop = !filtering && st.mode === 'n';
        var rest = arr;
        var H = window.innerHeight || 700;
        lastW = window.innerWidth; lastH = H;
        var wTop = wrapEl.getBoundingClientRect().top + (window.pageYOffset || 0);
        var avail = H - wTop - 16 - (sug ? sug.offsetHeight : 0);
        h2.textContent = st.L ? (st.L + ' harfi ile başlayanlar') : (f ? 'Arama sonucu' : 'Tüm kategoriler');
        sum.innerHTML = all.length + ' kategori · ' + list.length + ' yazı' + (filtering ? ' · <b>' + arr.length + '</b> sonuç <button type="button" class="rb-lbl-clr">↩ Başa dön</button>' : '');
        pop.style.display = 'none';
        var topBase = main.offsetTop, popH = 0;
        if (showPop) {
          poplist.innerHTML = arr.slice(0, POP).map(function (x) { return chip(x.n, x.c); }).join('');
          rest = arr.slice(POP);
          pop.style.display = '';
          popH = pop.offsetHeight;
        }
        var rowsOther = 100000;
        var rowsFirst = 100000;
        var starts = pagesFor(rest, st.mode + '|' + st.q + '|' + st.L, rowsFirst, rowsOther);
        var pages = starts.length;
        if (st.p > pages) st.p = pages;
        pop.style.display = (showPop && st.p === 1) ? '' : 'none';
        h2.innerHTML = esc(st.L ? (st.L + ' harfi ile başlayanlar') : (f ? 'Arama sonucu' : 'Tüm kategoriler')) + (st.p > 1 ? '<button type="button" class="rb-lbl-top">↑ Başa dön</button>' : '');
        var from = starts[st.p - 1], to = st.p < pages ? starts[st.p] : rest.length;
        main.innerHTML = rest.slice(from, to).map(function (x) { return chip(x.n, x.c); }).join('');
        empty.style.display = arr.length ? 'none' : '';
        var bs = az.querySelectorAll('button');
        for (var i = 0; i < bs.length; i++) bs[i].classList.toggle('on', bs[i].getAttribute('data-l') === st.L);
        var h = '';
        if (pages > 1) {
          pageList(st.p, pages).forEach(function (x) {
            if (x === '…') h += '<span class="rb-pg-gap" aria-hidden="true">…</span>';
            else h += '<a class="rb-pg' + (x === st.p ? ' on' : '') + '" href="#" data-p="' + x + '"' + (x === st.p ? ' aria-current="page"' : '') + ' aria-label="Sayfa ' + x + '">' + x + '</a>';
          });
        }
        pager.innerHTML = h;

      }

      /* Sayfa yüksekliği = sayfanın doğal (alt bilgi dahil) ekran boyu. Ölçerek sığdırır: taşıyorsa satır azaltır, sığıyorsa satır ekler. */
      function docH() { return Math.max(document.documentElement.scrollHeight, document.body.scrollHeight); }
      function floorH() {
        var ds = wrapEl.style.display, ss = sug ? sug.style.display : '';
        wrapEl.style.display = 'none'; if (sug) sug.style.display = 'none';
        var f = docH();
        wrapEl.style.display = ds; if (sug) sug.style.display = ss;
        return Math.max(f, document.documentElement.clientHeight);
      }
      function isFiltering() { return !!(norm(st.q.trim()) || st.L); }
      function draw() {
        render();
        if (isFiltering()) return;
        var F = floorH(), k;
        for (k = 0; k < 8 && docH() > F && adj < 60; k++) { adj += Math.max(1, Math.ceil((docH() - F) / 32)); render(); }
        for (k = 0; k < 10 && adj > -40; k++) {
          adj -= 1; render();
          if (docH() > F) { adj += 1; render(); break; }
        }
      }
      function top() { try { window.scrollTo(0, 0); } catch (e) {} }

      inp.addEventListener('input', function () { st.q = inp.value; st.p = 1; draw(); });
      az.addEventListener('click', function (ev) {
        var b = ev.target && ev.target.closest ? ev.target.closest('button[data-l]') : null;
        if (!b) return;
        var l = b.getAttribute('data-l');
        st.L = st.L === l ? '' : l; st.p = 1; draw();
      });
      $('.rb-lbl-sort').addEventListener('click', function (ev) {
        var b = ev.target && ev.target.closest ? ev.target.closest('button[data-s]') : null;
        if (!b) return;
        st.mode = b.getAttribute('data-s'); st.p = 1;
        var bs = this.querySelectorAll('button');
        for (var i = 0; i < bs.length; i++) bs[i].classList.toggle('on', bs[i] === b);
        draw();
      });
      h2.addEventListener('click', function (ev) {
        if (ev.target && ev.target.classList && ev.target.classList.contains('rb-lbl-top')) { st.p = 1; draw(); top(); }
      });
      sum.addEventListener('click', function (ev) {
        if (ev.target && ev.target.classList && ev.target.classList.contains('rb-lbl-clr')) { st.q = ''; st.L = ''; st.p = 1; inp.value = ''; draw(); }
      });
      pager.addEventListener('click', function (ev) {
        var a = ev.target && ev.target.closest ? ev.target.closest('a[data-p]') : null;
        if (!a) return;
        ev.preventDefault();
        st.p = parseInt(a.getAttribute('data-p'), 10) || 1;
        draw(); top();
      });
      var rt = 0;
      window.addEventListener('resize', function () {
        clearTimeout(rt);
        rt = setTimeout(function () {
          if (window.innerWidth !== lastW || Math.abs((window.innerHeight || 0) - lastH) > 80) draw();
        }, 250);
      });
      var trState = '', trT = 0;
      function trNow() { var h = document.documentElement; return (/translated-/.test(h.className) ? 'T' : 'N') + (h.getAttribute('lang') || ''); }
      trState = trNow();
      try {
        new MutationObserver(function () {
          var n = trNow();
          if (n === trState) return;
          trState = n;
          clearTimeout(trT);
          trT = setTimeout(function () { rowsCache = {}; draw(); }, 800);
        }).observe(document.documentElement, { attributes: true, attributeFilter: ['class', 'lang'] });
      } catch (e) {}
      draw();
      window.addEventListener('load', function () { rowsCache = {}; draw(); });
      try { if (document.fonts && document.fonts.ready) document.fonts.ready.then(function () { rowsCache = {}; draw(); }); } catch (e) {}
    }).catch(function (err) {
      lback();
      try { console.error('[Kategoriler]', err); } catch (e0) {}
      rbGoError('Kategoriler', err && err.message === 'feed' ? 'feed' : 'bilinmiyor');
    });
  }

  function readTime() {
    if (!document.body || !document.body.classList.contains('item')) return;
    var b = document.querySelector('.post-body'), ts = document.querySelector('.post-timestamp-container');
    if (!b || !ts || ts.querySelector('.rb-readtime')) return;
    var w = (b.textContent || '').trim().split(/\s+/).filter(Boolean).length;
    if (w < 40) return;
    var sp = document.createElement('span');
    sp.className = 'rb-readtime';
    sp.textContent = '· ' + Math.max(1, Math.round(w / 200)) + ' dk okuma';
    ts.appendChild(sp);
  }

  function errorPage() {
    if (/^\/search\/?$/.test(location.pathname)) return;
    var err = document.querySelector('main .error-page-container');
    if (!err) return;
    load().then(function (list) { suggest(list, err); }).catch(function () {});
  }

  /* Sunucu worker'a ulaşamazsa (DNS vb.) sayfayı ziyaretçinin tarayıcısı okur; worker yanıtında CORS izni gerekir */
  function workerJson(j) {
    var K = ['youtube', 'twitch', 'kick', 'facebook'], out = { sayilar: {}, profil: {}, canli: {}, gecmis: {} };
    var s = j.sayilar || {}, pr = j.profil || {};
    K.forEach(function (k) { if (typeof s[k] === 'number') out.sayilar[k] = s[k]; });
    if (typeof s.youtubeId === 'string') out.sayilar.youtubeId = s.youtubeId;
    K.forEach(function (k) { var v = pr[k], img = v && typeof v === 'object' ? v.img : v; if (typeof img === 'string' && /^https:\/\//i.test(img)) out.profil[k] = img; });
    (j.platformlar || []).forEach(function (p) {
      var k = String(p.key || p.ad || '').toLowerCase();
      if (K.indexOf(k) < 0) return;
      if (!out.profil[k] && typeof p.img === 'string' && /^https:\/\//i.test(p.img)) out.profil[k] = p.img;
      var vid = (typeof p.videoId === 'string' && /^[A-Za-z0-9_-]{11}$/.test(p.videoId)) ? p.videoId : '';
      out.canli[k] = { live: !!p.live, videoId: vid, url: p.canliUrl || '' };
      if (p.gecmisUrl) out.gecmis[k] = p.gecmisUrl;
    });
    if (!Object.keys(out.sayilar).length) throw new Error('p');
    return out;
  }
  function workerTarayici(url) {
    return fetch(url, { cache: 'no-store', mode: 'cors', credentials: 'omit' }).then(function (r) { if (!r.ok) throw new Error('w'); return r.text(); }).then(function (html) {
      var jj = null;
      try { jj = JSON.parse(html); } catch (e) { jj = null; }
      if (jj && typeof jj === 'object' && (jj.platformlar || jj.sayilar)) return workerJson(jj);
      html = html.replace(/<(script|style)\b[\s\S]*?<\/\1>/gi, ' ').replace(/<(br|\/p|\/div|\/li|\/tr|\/h\d|\/section|\/span)\b[^>]*>/gi, '\n').replace(/<[^>]*>/g, ' ');
      var ta = document.createElement('textarea'); ta.innerHTML = html;
      var txt = ta.value, names = { youtube: 'YouTube', twitch: 'Twitch', kick: 'Kick', facebook: 'Facebook' };
      var pos = [], out = { sayilar: {}, profil: {}, canli: {}, gecmis: {} };
      Object.keys(names).forEach(function (k) {
        var m = new RegExp('(^|\\n)\\s*' + names[k] + '\\s*(\\n|$)').exec(txt);
        if (m) pos.push({ k: k, i: m.index });
      });
      pos.sort(function (a, b) { return a.i - b.i; });
      pos.forEach(function (x, n) {
        var seg = txt.slice(x.i, n + 1 < pos.length ? pos[n + 1].i : txt.length), m, k = x.k;
        if ((m = /ÜYE\s*:?\s*([\d.,]+)/i.exec(seg))) out.sayilar[k] = parseInt(m[1].replace(/\D/g, ''), 10) || 0;
        if ((m = /GÖRSEL\s*:?\s*(https?:\/\/\S+)/i.exec(seg))) out.profil[k] = m[1];
        if ((m = /GE.M..\s+YAYIN\s*:?\s*(https?:\/\/\S+)/i.exec(seg))) out.gecmis[k] = m[1];
        var live = false, vid = '';
        if ((m = /CANLI\s+YAYIN\s*:?\s*([^\n]*)/i.exec(seg))) {
          var v = m[1].trim(), mm;
          live = v !== '' && !/^(yok|hayır|hayir|kapalı|kapali|no|false|-|—)$/i.test(v);
          if (live && (mm = /(?:v=|youtu\.be\/|\/live\/|^)([A-Za-z0-9_-]{11})(?:[&?\/]|$)/.exec(v))) vid = mm[1];
        }
        out.canli[k] = { live: live, videoId: vid };
      });
      if (!Object.keys(out.sayilar).length) throw new Error('p');
      return out;
    });
  }
  var HEPSI_P = null, HEPSI_T = 0;
  function hepsiGetir(taze) {
    if (taze || !HEPSI_P || Date.now() - HEPSI_T > 55000) {
      var u = (window.rbWpUi && window.rbWpUi.ajaxUrl) || '/wp-admin/admin-ajax.php';
      HEPSI_T = Date.now();
      HEPSI_P = fetch(u + '?action=rbarut33_pf', { cache: 'no-store', credentials: 'same-origin' }).then(function (r) { if (!r.ok) throw new Error('x'); return r.json(); }).then(function (j) {
        if (j && j.wurl && !Object.keys(j.sayilar || {}).length) { return workerTarayici(j.wurl).catch(function () { return j; }); }
        return j;
      });
    }
    return HEPSI_P;
  }
  function sayiGetir() {
    return hepsiGetir().then(function (h) {
      var s = (h && h.sayilar) || {};
      if (!s.profil && h && h.profil) {
        s.profil = {};
        Object.keys(h.profil).forEach(function (k) { var v = h.profil[k]; s.profil[k] = (typeof v === 'string') ? { img: v } : v; });
      }
      return s;
    });
  }
  var FB_PAGE = 'https://www.facebook.com/RBarut33Web';
  function fmtN(n) {
    if (n >= 1e6) return (n / 1e6).toFixed(1).replace(/\.0$/, '').replace('.', ',') + ' M';
    if (n >= 1e3) return (n / 1e3).toFixed(1).replace(/\.0$/, '').replace('.', ',') + ' B';
    return n.toLocaleString('tr-TR');
  }
  function followCord() {
    if (document.getElementById('followFloatBtn')) return;
    var root = document.documentElement;
    var btn = document.createElement('div');
    btn.id = 'followFloatBtn';
    btn.setAttribute('role', 'button');
    btn.setAttribute('tabindex', '0');
    btn.setAttribute('aria-label', 'E-posta ile takip et');
    btn.setAttribute('aria-expanded', 'false');
    btn.setAttribute('aria-controls', 'followFloatPanel');
    btn.innerHTML = '<span class="ff-plus" aria-hidden="true"><i class="fa-solid fa-envelope"></i></span><span class="ff-n" id="ff-n" aria-hidden="true"></span>' +
      '<span class="rb-xf" role="button" aria-label="Gizle" title="Gizle"><svg aria-hidden="true" viewBox="0 0 10 16"><path d="M8 2L2 8l6 6" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2.6"></path></svg></span>';
    var panel = document.createElement('div');
    panel.id = 'followFloatPanel';
    panel.setAttribute('role', 'dialog');
    panel.setAttribute('aria-label', 'Takip et');
    panel.innerHTML = '<div class="ff-header"><span>E-posta ile takip et</span><button type="button" id="followPanelClose" aria-label="Kapat">×</button></div>' +
      '<div class="ff-body"><div class="ff-box" id="ff-box"></div></div>';
    document.body.appendChild(btn);
    document.body.appendChild(panel);
    var num = document.getElementById('ff-n');
    function subPaint(n) { if (typeof n === 'number' && n >= 0 && num) { num.textContent = fmtN(n); btn.setAttribute('aria-label', 'E-posta ile takip et, ' + n.toLocaleString('tr-TR') + ' abone'); } }
    (function () {
      var base = (window.rbWpUi && window.rbWpUi.ajaxUrl) || '/wp-admin/admin-ajax.php';
      fetch(base + (base.indexOf('?') > -1 ? '&' : '?') + 'action=rbarut33_subcount', { credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .then(function (j) { if (j && j.success) subPaint(j.data.n); })
        .catch(function () {});
    }());
    var xs = btn.querySelector('.rb-xf'), loaded = false;
    function isOpen() { return panel.classList.contains('open'); }
    function place() {
      if (!isOpen()) return;
      var vh = window.innerHeight, br = btn.getBoundingClientRect(), h = panel.offsetHeight;
      var top = Math.max(8, Math.min(br.top, vh - h - 8));
      var arrow = Math.max(8, Math.min(br.top + br.height / 2 - top - 12, Math.max(8, h - 32)));
      panel.style.setProperty('--rb-panel-top', Math.round(top) + 'px');
      panel.style.setProperty('--rb-arrow-top', Math.round(arrow) + 'px');
    }
    function load() { loaded = true; } /* Facebook eklentisi kaldırıldı: bu panel yalnızca e-posta takibi içindir */
    function setOpen(v) {
      panel.classList.toggle('open', v);
      btn.setAttribute('aria-expanded', v ? 'true' : 'false');
      if (v) { load(); place(); setTimeout(place, 60); }
    }
    function setHide(h, save) {
      root.classList.toggle('rb-hide-f', h);
      xs.title = h ? 'Göster' : 'Gizle';
      xs.setAttribute('aria-label', xs.title);
      if (h) setOpen(false);
      if (save) { try { localStorage.setItem('rbHideF', h ? '1' : '0'); } catch (e) {} }
    }
    try { setHide(localStorage.getItem('rbHideF') === '1', false); } catch (e) {}
    xs.addEventListener('click', function (e) { e.preventDefault(); e.stopPropagation(); setHide(!root.classList.contains('rb-hide-f'), true); });
    btn.addEventListener('click', function (e) { if (e.target.closest && e.target.closest('.rb-xf')) return; setOpen(!isOpen()); });
    btn.addEventListener('keydown', function (e) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); setOpen(!isOpen()); } });
    document.getElementById('followPanelClose').addEventListener('click', function () { setOpen(false); btn.focus(); });
    document.addEventListener('click', function (e) { if (isOpen() && !panel.contains(e.target) && !btn.contains(e.target) && !(window.rbDockUi && window.rbDockUi(e.target))) setOpen(false); });
    document.addEventListener('keydown', function (e) { if (isOpen() && e.key === 'Escape') { setOpen(false); btn.focus(); } });
    window.addEventListener('resize', place);
    window.addEventListener('rbdockmove', place);
  }

  function fbDock() {
    if (document.getElementById('fbDockBtn')) return;
    var root = document.documentElement;
    var btn = document.createElement('div');
    btn.id = 'fbDockBtn'; btn.setAttribute('role', 'button'); btn.setAttribute('tabindex', '0'); btn.setAttribute('aria-label', 'Facebook'); btn.setAttribute('aria-expanded', 'false');
    btn.innerHTML = '<i class="fa-brands fa-facebook-f" aria-hidden="true"></i><span class="pf-n" id="fb-n" aria-hidden="true"></span><span class="rb-xf" role="button" aria-label="Gizle" title="Gizle"><svg aria-hidden="true" viewBox="0 0 10 16"><path d="M8 2L2 8l6 6" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2.6"></path></svg></span>';
    var panel = document.createElement('div');
    panel.id = 'fbPanel'; panel.setAttribute('role', 'dialog'); panel.setAttribute('aria-label', 'Facebook');
    panel.innerHTML = '<div class="ff-header"><span>Facebook</span><button type="button" id="fbPanelClose" aria-label="Kapat">×</button></div>' +
      '<div class="ff-body"><div class="ff-live" id="fb-live" hidden>🔴 Canlı yayında!</div><div class="ff-box" id="fb-box"></div>' +
      '<div class="ff-f"><span class="ff-pr"><span class="ff-av"><i class="fa-brands fa-facebook-f"></i></span><b id="fb-ad">RBarut33 Web</b></span>' +
      '<a class="ff-a" href="' + FB_PAGE + '" target="_blank" rel="noopener">Takip et ↗</a></div>' +
      '<div class="ff-rate"><b>Siteyi değerlendir</b><span>Sayfayı değil, bu siteyi puanlayın: tasarımı, işlevselliği, yazıların kalitesi.</span>' +
      '<a class="ff-rate-a" href="' + FB_PAGE + '/reviews" target="_blank" rel="noopener">Değerlendir ★</a></div></div>';
    document.body.appendChild(btn); document.body.appendChild(panel);
    var xs = btn.querySelector('.rb-xf');
    function isOpen() { return panel.classList.contains('open'); }
    function place() {
      if (!isOpen()) return;
      var vh = window.innerHeight, br = btn.getBoundingClientRect(), h = panel.offsetHeight;
      var top = Math.max(8, Math.min(br.top, vh - h - 8));
      var arrow = Math.max(8, Math.min(br.top + br.height / 2 - top - 12, Math.max(8, h - 32)));
      panel.style.setProperty('--rb-panel-top', Math.round(top) + 'px'); panel.style.setProperty('--rb-arrow-top', Math.round(arrow) + 'px');
    }
    var fbBox = panel.querySelector('#fb-box'), fbLoaded = false;
    /* Sayfanın video sekmesi (canlı yayın varsa o da burada); otomatik oynatma yok */
    function fbLoad() {
      if (fbLoaded) return;
      if (window.rbConsent && !window.rbConsent.has('e')) {
        fbBox.textContent = '';
        fbBox.appendChild(window.rbConsent.holder('Facebook videoları üçüncü taraftan gelir.', function () { fbLoaded = false; fbLoad(); }));
        return;
      }
      var f = document.createElement('iframe');
      f.title = 'Facebook'; f.setAttribute('loading', 'lazy'); f.setAttribute('allowfullscreen', 'true'); f.setAttribute('allow', 'encrypted-media; fullscreen');
      f.addEventListener('load', place);
      f.src = 'https://www.facebook.com/plugins/page.php?href=' + encodeURIComponent(FB_PAGE) + '&tabs=timeline&width=340&height=320&small_header=true&adapt_container_width=true&hide_cover=true&show_facepile=false';
      fbBox.textContent = ''; fbBox.appendChild(f); fbLoaded = true;
    }
    function setOpen(v) { panel.classList.toggle('open', v); btn.setAttribute('aria-expanded', v ? 'true' : 'false'); if (v) { fbLoad(); place(); setTimeout(place, 60); } }
    function setHide(h, save) { root.classList.toggle('rb-hide-b', h); xs.title = h ? 'Göster' : 'Gizle'; if (h) setOpen(false); if (save) { try { localStorage.setItem('rbHideB', h ? '1' : '0'); } catch (e) {} } }
    try { setHide(localStorage.getItem('rbHideB') === '1', false); } catch (e) {}
    xs.addEventListener('click', function (e) { e.preventDefault(); e.stopPropagation(); setHide(!root.classList.contains('rb-hide-b'), true); });
    btn.addEventListener('click', function (e) { if (e.target.closest && e.target.closest('.rb-xf')) return; setOpen(!isOpen()); });
    btn.addEventListener('keydown', function (e) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); setOpen(!isOpen()); } });
    document.getElementById('fbPanelClose').addEventListener('click', function () { setOpen(false); });
    document.addEventListener('click', function (e) { if (isOpen() && !panel.contains(e.target) && !btn.contains(e.target) && !(window.rbDockUi && window.rbDockUi(e.target))) setOpen(false); });
    window.addEventListener('resize', place); window.addEventListener('rbdockmove', place);
    var fbn = document.getElementById('fb-n');
    function fbPaint(n) { if (typeof n === 'number' && n >= 0 && fbn) { fbn.textContent = fmtN(n); btn.setAttribute('aria-label', 'Facebook, ' + n.toLocaleString('tr-TR') + ' takipçi'); try { localStorage.setItem('rbFbN', String(n)); } catch (e) {} } }
    try { var c1 = parseInt(localStorage.getItem('rbFbN'), 10); if (c1 >= 0) fbPaint(c1); } catch (e) {}
    sayiGetir().then(function (d) { fbPaint(d.facebook); }).catch(function () {});
    function fbYayin() {
      hepsiGetir().then(function (h) {
        var c = (h && h.canli && h.canli.facebook) || {}, lv = document.getElementById('fb-live');
        if (lv) lv.hidden = c.live !== true;
        btn.classList.toggle('pf-on', c.live === true);
        var pr = h && h.profil && h.profil.facebook, im = pr && (typeof pr === 'string' ? pr : pr.img), av = panel.querySelector('.ff-av');
        if (av && typeof im === 'string' && im.indexOf('https://') === 0 && !av.querySelector('img')) {
          var x = document.createElement('img'); x.alt = ''; x.width = 34; x.height = 34; x.referrerPolicy = 'no-referrer'; x.src = im; av.textContent = ''; av.appendChild(x);
        }
      }).catch(function () {});
    }
    fbYayin(); setInterval(function () { if (!document.hidden) fbYayin(); }, 60000);
  }

  var YT_ID = '';
  var fbVid = '';
  var PF = [
    { k: 'youtube', ad: 'YouTube', ad0: 'RBarut33', bas: 'Abone ol', c: '#dc2626', say: 'abone', ikon: '<i class="fa-brands fa-youtube"></i>',
      kanal: 'https://www.youtube.com/@RBarut33', canli: 'https://www.youtube.com/@RBarut33/live',
      arsiv: 'https://www.youtube.com/@RBarut33/streams', takip: 'https://www.youtube.com/@RBarut33?sub_confirmation=1', takipAd: 'Abone ol' },
    { k: 'facebook', ad: 'Facebook', ad0: 'RBarut33Web', bas: 'Takip et', c: '#1877f2', say: 'takipçi', ikon: '<i class="fa-brands fa-facebook-f"></i>',
      kanal: 'https://www.facebook.com/RBarut33Web', canli: 'https://www.facebook.com/RBarut33Web',
      arsiv: 'https://www.facebook.com/RBarut33Web/videos', takip: 'https://www.facebook.com/RBarut33Web', takipAd: 'Takip et' },
    { k: 'twitch', ad: 'Twitch', ad0: 'raborneluno', bas: 'Takip et', c: '#7c3aed', say: 'takipçi', ikon: '<i class="fa-brands fa-twitch"></i>',
      kanal: 'https://www.twitch.tv/raborneluno', canli: 'https://www.twitch.tv/raborneluno',
      arsiv: 'https://www.twitch.tv/raborneluno/videos?filter=archives&sort=time', takip: 'https://www.twitch.tv/raborneluno', takipAd: 'Takip et' },
    { k: 'kick', ad: 'Kick', ad0: 'raborneluno', bas: 'Takip et', c: '#15803d', say: 'takipçi', ikon: '<span class="pf-k">K</span>',
      kanal: 'https://kick.com/raborneluno', canli: 'https://kick.com/raborneluno',
      arsiv: 'https://kick.com/raborneluno?filter=archives&sort=time', takip: 'https://kick.com/raborneluno', takipAd: 'Takip et' }
  ];
  function showAvatar(it) {
    it.box.textContent = '';
    var im = it.panel.querySelector('.pf-av img');
    if (im && im.getAttribute('src')) {
      var b = document.createElement('img');
      b.className = 'pf-bigav'; b.alt = ''; b.src = im.getAttribute('src');
      it.box.appendChild(b); it.box.hidden = false;
    } else { it.box.hidden = true; }
  }
  function platformDocks() {
    if (document.getElementById('pfBtn-youtube')) return;
    var root = document.documentElement, items = [], ytId = YT_ID;
    window.rbDockUi = function (el) {
      return !!(el && el.closest && el.closest('#followFloatBtn,#followFloatPanel,#fbDockBtn,#fbPanel,#translateFloatBtn,#translateFloatPanel,#notifToastBtn,#notifPanel,.rb-pf,.rb-pf-panel'));
    };
    window.rbZ = window.rbZ || 10010;
    function onePlane(panel) {
      if (!panel || panel._rbZ) return;
      panel._rbZ = 1;
      var was = panel.classList.contains('open');
      new MutationObserver(function () {
        var now = panel.classList.contains('open');
        if (now && !was) { if (window.rbRaise) window.rbRaise(panel); else panel.style.zIndex = String(++window.rbZ); }
        was = now;
      }).observe(panel, { attributes: true, attributeFilter: ['class'] });
      panel.addEventListener('pointerdown', function () {
        if (window.rbRaise) window.rbRaise(panel); else if (panel.style.zIndex !== String(window.rbZ)) panel.style.zIndex = String(++window.rbZ);
      }, true);
    }
    PF.forEach(function (p) {
      var btn = document.createElement('div');
      btn.id = 'pfBtn-' + p.k;
      btn.className = 'rb-pf';
      btn.setAttribute('data-pf', p.k);
      btn.setAttribute('role', 'button');
      btn.setAttribute('tabindex', '0');
      btn.setAttribute('aria-label', p.ad);
      btn.setAttribute('aria-expanded', 'false');
      btn.setAttribute('aria-controls', 'pfPanel-' + p.k);
      btn.style.setProperty('--pf-c', p.c);
      btn.innerHTML = '<span class="pf-ic" aria-hidden="true">' + p.ikon + '</span><span class="pf-n" aria-hidden="true"></span><span class="pf-live" aria-hidden="true">CANLI</span>' +
        '<span class="rb-xp" role="button" aria-label="Gizle" title="Gizle"><svg aria-hidden="true" viewBox="0 0 10 16"><path d="M8 2L2 8l6 6" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2.6"></path></svg></span>';
      var panel = document.createElement('div');
      panel.id = 'pfPanel-' + p.k;
      panel.className = 'rb-pf-panel';
      panel.setAttribute('role', 'dialog');
      panel.setAttribute('aria-label', p.ad);
      panel.style.setProperty('--pf-c', p.c);
      panel.innerHTML = '<div class="pf-h"><span>' + p.bas + '</span><button type="button" class="pf-x" aria-label="Kapat">×</button></div>' +
        '<div class="pf-b">' + '<div class="pf-box"></div>' +
        '<a class="pf-go" target="_blank" rel="noopener" hidden href="' + p.canli + '">🔴 Canlı yayında! Yayına git ▶</a>' +
        '<div class="pf-f"><span class="pf-pr"><span class="pf-av">' + p.ikon + '</span><b>' + p.ad0 + '</b></span>' +
        '<a class="pf-a" target="_blank" rel="noopener" href="' + p.takip + '">' + p.takipAd + ' ↗</a></div></div>';
      document.body.appendChild(btn);
      document.body.appendChild(panel);
      var it = { p: p, btn: btn, panel: panel, box: panel.querySelector('.pf-box'), vidId: '', go: panel.querySelector('.pf-go'), n: btn.querySelector('.pf-n'), loaded: false };
      it.isOpen = function () { return panel.classList.contains('open'); };
      it.place = function () {
        if (!it.isOpen()) return;
        var vh = window.innerHeight, br = btn.getBoundingClientRect(), h = panel.offsetHeight;
        var top = Math.max(8, Math.min(br.top, vh - h - 8));
        var arrow = Math.max(8, Math.min(br.top + br.height / 2 - top - 12, Math.max(8, h - 32)));
        panel.style.setProperty('--rb-panel-top', Math.round(top) + 'px');
        panel.style.setProperty('--rb-arrow-top', Math.round(arrow) + 'px');
      };
      function ytLink() {
        var fb = document.createElement('a');
        fb.className = 'pf-go';
        fb.target = '_blank';
        fb.rel = 'noopener';
        fb.href = p.takip;
        fb.textContent = 'YouTube\'da abone ol ↗';
        return fb;
      }
      it.load = function () {
        if (it.loaded) return;
        var src = '';
        if (p.k === 'youtube') {
          if (it.vidId) src = 'https://www.youtube.com/embed/' + encodeURIComponent(it.vidId) + '?autoplay=0&mute=1&rel=0';
          else if (/^UC[A-Za-z0-9_-]{22}$/.test(ytId)) src = 'https://www.youtube.com/embed/videoseries?list=UU' + ytId.slice(2) + '&autoplay=0&mute=1&rel=0';
          else {
            showAvatar(it);
            return;
          }
        } else if (p.k === 'facebook') {
          if (!fbVid) { showAvatar(it); return; }
          src = 'https://www.facebook.com/plugins/video.php?href=' + encodeURIComponent(fbVid) + '&show_text=false&width=340&height=320&autoplay=false&muted=true';
        } else if (p.k === 'twitch') {
          src = 'https://player.twitch.tv/?channel=raborneluno&parent=' + encodeURIComponent(location.hostname) + '&muted=true&autoplay=false';
        } else {
          src = 'https://player.kick.com/raborneluno?autoplay=false&muted=true';
        }
        if (window.rbConsent && !window.rbConsent.has('e')) {
          it.box.textContent = '';
          it.box.appendChild(window.rbConsent.holder(p.ad + ' oynatıcısı üçüncü taraftan gelir.', function () { it.loaded = false; it.load(); }));
          return;
        }
        it.box.hidden = false;
        var f = document.createElement('iframe');
        f.title = p.ad;
        f.setAttribute('loading', 'lazy');
        f.setAttribute('allowfullscreen', 'true');
        f.setAttribute('allow', 'encrypted-media; autoplay; fullscreen');
        f.addEventListener('load', it.place);
        f.src = src;
        it.box.textContent = '';
        it.box.appendChild(f);
        it.loaded = true;
      };
      it.set = function (v) {
        if (v) it.load();
        panel.classList.toggle('open', v);
        btn.setAttribute('aria-expanded', v ? 'true' : 'false');
        if (v) { it.place(); setTimeout(it.place, 60); }
      };
      it.live = function (on) {
        btn.classList.toggle('pf-on', on);
        it.go.hidden = !on;
        it.go.classList.toggle('pf-canli', on);
        btn.setAttribute('aria-label', p.ad + (on ? ', şu an canlı yayında' : ''));
      };
      it.profil = function (pr) {
        if (!pr || typeof pr.img !== 'string' || pr.img.indexOf('https://') !== 0) return;
        var pb = panel.querySelector('.pf-pr'), im = pb.querySelector('img'), nm = pb.querySelector('b');
        if (!im) {
          im = document.createElement('img');
          im.alt = '';
          im.width = 34; im.height = 34;
          im.decoding = 'async';
          im.referrerPolicy = 'no-referrer';
          im.addEventListener('load', function () { var av = pb.querySelector('.pf-av'); if (av) av.hidden = true; });
          im.src = pr.img.replace(/-300x300(\.\w+)$/, '-70x70$1').replace(/=s\d+-c/, '=s68-c'); /* s311: küçük avatar */
          pb.insertBefore(im, pb.firstChild);
        }
        if (typeof pr.ad === 'string' && pr.ad) nm.textContent = pr.ad.slice(0, 40);
      };
      it.paint = function (n) {
        if (typeof n !== 'number' || n < 0) { if (it.p.k !== 'kick' || it.n.textContent) return; n = 0; }
        it.n.textContent = fmtN(n);
      };
      btn.addEventListener('click', function (e) { if (e.target.closest && e.target.closest('.rb-xp')) return; it.set(!it.isOpen()); });
      btn.addEventListener('keydown', function (e) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); it.set(!it.isOpen()); } });
      panel.querySelector('.pf-x').addEventListener('click', function () { it.set(false); btn.focus(); });
      onePlane(panel);
      items.push(it);
    });
    ['followFloatPanel', 'translateFloatPanel', 'notifPanel'].forEach(function (id) { onePlane(document.getElementById(id)); });
    items.forEach(function (it) {
      var x = it.btn.querySelector('.rb-xp'), key = 'rbHideP_' + it.p.k;
      function setHide(h, save) {
        it.btn.classList.toggle('pf-gizli', h);
        x.title = h ? 'Göster' : 'Gizle';
        x.setAttribute('aria-label', x.title);
        if (h) it.set(false);
        if (save) { try { localStorage.setItem(key, h ? '1' : '0'); } catch (e) {} }
      }
      try { setHide(localStorage.getItem(key) === '1', false); } catch (e) {}
      x.addEventListener('click', function (e) { e.preventDefault(); e.stopPropagation(); setHide(!it.btn.classList.contains('pf-gizli'), true); });
    });
    document.addEventListener('click', function (e) {
      if (window.rbDockUi(e.target)) return;
      items.forEach(function (it) { if (it.isOpen()) it.set(false); });
    });
    document.addEventListener('keydown', function (e) {
      if (e.key !== 'Escape') return;
      items.forEach(function (it) { if (it.isOpen()) { it.set(false); it.btn.focus(); } });
    });
    window.addEventListener('resize', function () { items.forEach(function (it) { it.place(); }); });
    window.addEventListener('rbdockmove', function () { items.forEach(function (it) { it.place(); }); });

    function checkLive(taze) {
      hepsiGetir(taze).then(function (h) {
        var cl = (h && h.canli) || {}, gc = (h && h.gecmis) || {};
        var fvRaw = gc.facebook || (cl.facebook && cl.facebook.url) || '';
        var fv = /facebook\.com\/(?:[^\/]+\/videos\/\d+|watch\/?\?v=\d+|reel\/\d+)/.test(fvRaw) ? fvRaw : '';
        if (fv !== fbVid) { fbVid = fv; items.forEach(function (it) { if (it.p.k === 'facebook') { it.loaded = false; it.box.textContent = ''; if (it.isOpen()) it.load(); } }); }
        /* YouTube: canlı yayın yokken geçmiş yayınlar (kanalın yüklemeleri) oynatıcıda duraklatılmış açılır; kanal kimliği worker'daki geçmiş yayın adresinden alınır */
        var ym = /\/channel\/(UC[A-Za-z0-9_-]{22})/.exec(gc.youtube || '');
        if (ym && ytId !== ym[1]) { ytId = ym[1]; items.forEach(function (it) { if (it.p.k === 'youtube' && !it.vidId) { it.loaded = false; it.box.textContent = ''; if (it.isOpen()) it.load(); } }); }
        items.forEach(function (it) {
          var d = cl[it.p.k];
          if (!d) return;
          var on = d.live === true;
          if (on && it.p.k === 'youtube') {
            var t = String(d.type || d.broadcastStatus || d.liveBroadcastContent || '').toLowerCase();
            if (t === 'completed' || t === 'none' || t === 'vod' || t === 'archive') on = false;
          }
          it.live(on);
          if (it.p.k === 'youtube') {
            var vid = on && /^[A-Za-z0-9_-]{11}$/.test(d.videoId || '') ? d.videoId : '';
            if (vid !== it.vidId) {
              it.vidId = vid;
              { it.loaded = false; it.box.textContent = ''; if (it.isOpen()) it.load(); }
            }
          }
        });
      }).catch(function () {});
    }
    var lastCheck = 0;
    function checkOnce(taze) { lastCheck = Date.now(); checkLive(taze === true); }
    setTimeout(function () { checkOnce(false); }, 800);
    setInterval(function () { if (!document.hidden) checkOnce(true); }, 60000);
    document.addEventListener('visibilitychange', function () {
      if (!document.hidden && lastCheck && Date.now() - lastCheck > 60000) checkOnce(true);
    });

    var last = {};
    try { last = JSON.parse(localStorage.getItem('rbPfLast') || '{}') || {}; } catch (e) {}
    var lastP = {};
    try { lastP = JSON.parse(localStorage.getItem('rbPfProf') || '{}') || {}; } catch (e) {}
    function paintAll(d) {
      if (d && d.youtubeId) ytId = d.youtubeId;
      items.forEach(function (it) {
        var n = d && d[it.p.k];
        if (typeof n === 'number' && n >= 0) last[it.p.k] = n;
        else if (typeof last[it.p.k] === 'number') n = last[it.p.k];
        it.paint(n);
        var pr = d && d.profil && d.profil[it.p.k];
        if (pr) { lastP[it.p.k] = pr; } else pr = lastP[it.p.k];
        it.profil(pr);
        if (it.isOpen()) it.load();
      });
      try { localStorage.setItem('rbPfLast', JSON.stringify(last)); localStorage.setItem('rbPfProf', JSON.stringify(lastP)); } catch (e) {}
    }
    paintAll(null);
    try {
      var c0 = JSON.parse(sessionStorage.getItem('rbPfV2') || 'null');
      if (c0 && c0.d && Date.now() - c0.at < 2 * 60 * 1000 && ['youtube', 'twitch', 'kick'].every(function (k) { return typeof c0.d[k] === 'number'; })) { paintAll(c0.d); return; }
    } catch (e) {}
    sayiGetir().then(function (d) {
      paintAll(d);
      try { sessionStorage.setItem('rbPfV2', JSON.stringify({ at: Date.now(), d: d })); } catch (e) {}
    }).catch(function () {});
  }

  /* GEÇİCİ TEŞHİS: adresin sonuna ?rbdebug=1 eklenince ekranın altında PWA durumu yazar. Sorun çözülünce silinebilir. */
  function rbPwaDebug() {
    if (!/[?&]rbdebug=1(&|$)/.test(location.search)) return;
    var kutu = document.createElement('pre');
    kutu.style.cssText = 'position:fixed;left:0;right:0;bottom:0;max-height:60vh;overflow:auto;margin:0;padding:8px;background:#000;color:#0f0;font:11px/1.4 monospace;z-index:2147483647;white-space:pre-wrap;word-break:break-all';
    document.body.appendChild(kutu);
    function yaz(t) { kutu.textContent += t + '\n'; }
    yaz('rb-app-data: ' + (document.getElementById('rb-app-data') ? 'var' : 'YOK'));
    yaz('standalone: ' + (window.matchMedia && window.matchMedia('(display-mode: standalone)').matches));
    yaz('localStorage rbAppIn: ' + (function () { try { return localStorage.getItem('rbAppIn'); } catch (e) { return 'okunamadi'; } })());
    yaz('serviceWorker destegi: ' + ('serviceWorker' in navigator));
    var lm = document.querySelector('link[rel="manifest"]');
    yaz('manifest link: ' + (lm ? lm.href : 'YOK'));
    window.addEventListener('beforeinstallprompt', function () { yaz('>>> beforeinstallprompt GELDI'); });
    window.addEventListener('appinstalled', function () { yaz('>>> appinstalled'); });
    var swu = (window.rbWpUi && window.rbWpUi.swUrl) || '/?rb_pwa=sw';
    yaz('sw adresi: ' + swu);
    fetch(swu, { cache: 'no-store', redirect: 'manual' }).then(function (r) {
      yaz('SW fetch: durum=' + r.status + ' tip=' + r.type + ' content-type=' + r.headers.get('content-type'));
      return r.text();
    }).then(function (t) { yaz('SW ilk 60 karakter: ' + t.slice(0, 60).replace(/\s+/g, ' ')); }).catch(function (e) { yaz('SW fetch HATA: ' + e); });
    fetch(lm ? lm.href : '/?rb_pwa=manifest', { cache: 'no-store', redirect: 'manual' }).then(function (r) {
      yaz('Manifest fetch: durum=' + r.status + ' tip=' + r.type + ' content-type=' + r.headers.get('content-type'));
    }).catch(function (e) { yaz('Manifest fetch HATA: ' + e); });
    if ('serviceWorker' in navigator) {
      navigator.serviceWorker.register(swu, { scope: '/' }).then(function (reg) {
        yaz('SW KAYIT BASARILI, scope=' + reg.scope);
      }).catch(function (e) { yaz('SW KAYIT HATASI: ' + (e && e.name) + ' - ' + (e && e.message)); });
      navigator.serviceWorker.getRegistrations().then(function (l) { yaz('Mevcut kayit sayisi: ' + l.length); });
    }
    setTimeout(function () { yaz('--- 8 sn sonra: beforeinstallprompt gelmediyse yukarida GELDI satiri olmaz ---'); }, 8000);
  }

  function appInstall() {
    try { rbPwaDebug(); } catch (e) {}
    var uyg = window.matchMedia && window.matchMedia('(display-mode: standalone)').matches;
    if (uyg) {
      try { if (location.pathname !== '/' && !document.referrer && !sessionStorage.getItem('rbAppAna')) { sessionStorage.setItem('rbAppAna', '1'); location.replace('/'); return; } } catch (x) {}
      var tc = document.querySelector('meta[name="theme-color"]');
      if (tc) tc.setAttribute('content', '#d9b78c');
    }
    var veri = document.getElementById('rb-app-data');
    if (!veri || document.getElementById('rb-app-bar')) return;
    var ad = veri.getAttribute('data-ad') || document.title, simge = veri.getAttribute('data-simge') || '';
    if (window.matchMedia && window.matchMedia('(display-mode: standalone)').matches) return;
    /* yüklü değilse her sayfada gösterilir; yalnızca yüklendiği anlaşılırsa bir daha gösterilmez */
    function hayir() { try { return localStorage.getItem('rbAppIn') === '1'; } catch (e) { return false; } }
    function hayirYaz(v) { try { if (v === 'in') localStorage.setItem('rbAppIn', '1'); } catch (e) {} }
    try {
      if (navigator.getInstalledRelatedApps) navigator.getInstalledRelatedApps().then(function (l) { if (l && l.length) { hayirYaz('in'); if (bar) kapat(false); } }).catch(function () {});
    } catch (e) {}
    if (/[?&]uygulama=1(&|$)/.test(location.search)) { try { localStorage.removeItem('rbAppNo'); localStorage.removeItem('rbAppIn'); } catch (e) {} }
    var kok = location.origin + '/';
    var buyuk = 'https://blogger.googleusercontent.com/img/b/R29vZ2xl/AVvXsEjZSdHZYib8jww8R-SFJ-i76POFOLe0L28-V7rktvKca4L1Ni3gkFEkFP-1DgY2YnMo0Olzt0ybbHRTIPLOLDnmHcdifewznF5XOBlner0PQCHr-72Y5PJ5X0p0vuC4VMWLC8vsOy91SR5L53iBKudRiOCmt3kmRAZB8Z1qAMEOGakejjRmwCts6TSrEXLJ/s512/1000062571.png';
    var kucuk = 'https://blogger.googleusercontent.com/img/b/R29vZ2xl/AVvXsEjZSdHZYib8jww8R-SFJ-i76POFOLe0L28-V7rktvKca4L1Ni3gkFEkFP-1DgY2YnMo0Olzt0ybbHRTIPLOLDnmHcdifewznF5XOBlner0PQCHr-72Y5PJ5X0p0vuC4VMWLC8vsOy91SR5L53iBKudRiOCmt3kmRAZB8Z1qAMEOGakejjRmwCts6TSrEXLJ/s192/1000062571.png';
    /* gerçek manifest sunucudan gelir (<link rel=manifest> wp_head'de); burada yalnızca servis çalışanı kaydedilir */
    try { if ('serviceWorker' in navigator) navigator.serviceWorker.register((window.rbWpUi && window.rbWpUi.swUrl) || '/?rb_pwa=sw', { scope: '/' }).catch(function () {}); } catch (e) {}
    var ertele = null, bar = null;
    var mob = false;
    try {
      mob = (navigator.userAgentData && typeof navigator.userAgentData.mobile === 'boolean') ? navigator.userAgentData.mobile : /Android|iPhone|iPad|iPod|Mobile/i.test(navigator.userAgent);
      /* Chrome'da "Masaüstü sitesi" seçili olsa bile dokunmatik ve küçük ekran = telefon */
      if (!mob && (navigator.maxTouchPoints || 0) > 0 && Math.min(screen.width, screen.height) <= 820) mob = true;
    } catch (e) {}
    var masa = !mob;
    var yer = masa ? 'Uygulamayı' : 'Ana ekrana';
    function kapat(kalici) {
      if (bar && bar.parentNode) bar.parentNode.removeChild(bar);
      bar = null;
      if (kalici) hayirYaz('no');
    }
    window.addEventListener('appinstalled', function () { hayirYaz('in'); kapat(false); });
    window.addEventListener('beforeinstallprompt', function (e) {
      e.preventDefault();
      ertele = e;
      if (hayir()) return;
      if (bar) return;
      bar = document.createElement('div');
      bar.id = 'rb-app-bar';
      bar.setAttribute('role', 'dialog');
      bar.setAttribute('aria-label', 'Uygulamayı yükle');
      var im = document.createElement('img');
      im.src = 'https://blogger.googleusercontent.com/img/b/R29vZ2xl/AVvXsEjZSdHZYib8jww8R-SFJ-i76POFOLe0L28-V7rktvKca4L1Ni3gkFEkFP-1DgY2YnMo0Olzt0ybbHRTIPLOLDnmHcdifewznF5XOBlner0PQCHr-72Y5PJ5X0p0vuC4VMWLC8vsOy91SR5L53iBKudRiOCmt3kmRAZB8Z1qAMEOGakejjRmwCts6TSrEXLJ/s96/1000062571.png'; im.alt = ''; im.width = 40; im.height = 40;
      var tx = document.createElement('div');
      tx.className = 'ab-t';
      var b1 = document.createElement('b');
      b1.textContent = ad;
      var s1 = document.createElement('span');
      s1.textContent = masa ? 'Uygulamayı bilgisayarınıza yüklemek ister misiniz?' : 'Uygulamayı telefonunuza yüklemek ister misiniz?';
      tx.appendChild(b1); tx.appendChild(s1);
      var y = document.createElement('button');
      y.type = 'button'; y.className = 'ab-y'; y.textContent = 'Uygulamayı yükle';
      var k = document.createElement('button');
      k.type = 'button'; k.className = 'ab-k'; k.setAttribute('aria-label', 'Kapat'); k.textContent = '×';
      y.addEventListener('click', function () {
        if (!ertele) return;
        var o = ertele; ertele = null;
        kapat(false);
        try { o.prompt(); if (o.userChoice) o.userChoice.then(function (c) { if (c && c.outcome === 'accepted') hayirYaz('in'); }); } catch (e) {}
      });
      k.addEventListener('click', function () { kapat(true); });
      bar.appendChild(im); bar.appendChild(tx); bar.appendChild(y); bar.appendChild(k);
      document.body.appendChild(bar);
      /* belirli süre görünür, sonra kaybolur; balona dokunulursa kapatılana kadar kalır */
      var zm = setTimeout(function () { kapat(false); }, 10000);
      ['pointerdown', 'touchstart', 'mouseenter', 'focusin'].forEach(function (n) { bar.addEventListener(n, function () { clearTimeout(zm); }, { passive: true }); });
      yerles();
      window.addEventListener('resize', yerles);
    });
    function yerles() {
      if (!bar) return;
      var lg = document.getElementById('logo-container');
      if (!lg) return;
      var r = lg.getBoundingClientRect(), br = bar.getBoundingClientRect();
      var top = r.bottom + (window.pageYOffset || 0) + 16;
      var ok = r.left + r.width / 2 - br.left;
      bar.style.top = Math.round(top) + 'px';
      bar.style.setProperty('--ok', Math.round(Math.max(24, Math.min(ok, br.width - 24))) + 'px');
    }
  }

  function menuTips() {
    var tabs = document.querySelectorAll('.header-buttons .bookmark-tab[title]');
    if (!tabs.length) return;
    var tip = document.createElement('div');
    tip.id = 'rb-tip';
    tip.setAttribute('role', 'tooltip');
    tip.setAttribute('aria-hidden', 'true');
    document.body.appendChild(tip);
    var hideT = 0, pressT = 0, longFired = false, touching = false, sx = 0, sy = 0;
    function show(el) {
      var t = el.getAttribute('data-rbtip');
      if (!t) return;
      clearTimeout(hideT);
      tip.textContent = t;
      tip.style.left = '0px'; tip.style.top = '0px';
      tip.className = 'on';
      var r = el.getBoundingClientRect(), w = tip.offsetWidth;
      var x = Math.max(8, Math.min(r.left + r.width / 2 - w / 2, window.innerWidth - w - 8));
      tip.style.left = x + 'px';
      tip.style.top = (r.bottom + 10) + 'px';
      tip.style.setProperty('--ax', (r.left + r.width / 2 - x) + 'px');
    }
    function hide() { tip.className = ''; }
    for (var i = 0; i < tabs.length; i++) (function (el) {
      var t = el.getAttribute('title');
      el.setAttribute('data-rbtip', t);
      if (!el.getAttribute('aria-label')) el.setAttribute('aria-label', t);
      el.removeAttribute('title');
      el.addEventListener('mouseenter', function () { if (!touching && window.matchMedia && window.matchMedia('(hover: hover)').matches) show(el); });
      el.addEventListener('mouseleave', hide);
      el.addEventListener('focus', function () { try { if (el.matches(':focus-visible')) show(el); } catch (e) {} });
      el.addEventListener('blur', hide);
      el.addEventListener('touchstart', function (e) {
        touching = true; longFired = false;
        clearTimeout(pressT);
        var p = e.touches[0]; sx = p.clientX; sy = p.clientY;
        pressT = setTimeout(function () { longFired = true; show(el); }, 400);
      }, { passive: true });
      el.addEventListener('touchmove', function (e) {
        var p = e.touches[0];
        if (Math.abs(p.clientX - sx) > 10 || Math.abs(p.clientY - sy) > 10) clearTimeout(pressT);
      }, { passive: true });
      el.addEventListener('touchend', function (e) {
        clearTimeout(pressT);
        if (longFired) { e.preventDefault(); clearTimeout(hideT); hideT = setTimeout(hide, 2000); }
        setTimeout(function () { touching = false; }, 400);
      });
      el.addEventListener('touchcancel', function () { clearTimeout(pressT); touching = false; });
      el.addEventListener('contextmenu', function (e) {
        if (touching || longFired) { e.preventDefault(); if (!longFired) { longFired = true; show(el); } }
      });
      el.addEventListener('click', function (e) {
        if (longFired) { e.preventDefault(); e.stopPropagation(); longFired = false; }
      }, true);
    })(tabs[i]);
    document.addEventListener('touchstart', function (e) {
      if (!(e.target && e.target.closest && e.target.closest('.bookmark-tab'))) hide();
    }, { passive: true });
  }

  try { searchPage(); } catch (e) { root.classList.remove('rb-searching'); }
  function onReady() {
    /* sağ kenar butonları önce oluşturulur, hepsi hazır olunca TEK SEFERDE gösterilir */
    var fns = [labelsPage, readTime, followCord, platformDocks, errorPage, menuTips, appInstall], i = 0;
    function showDock() {
      var r = document.documentElement;
      if (r.classList.contains('rb-dock-ready')) return;
      try { requestAnimationFrame(function () { setTimeout(function () { r.classList.add('rb-dock-ready'); }, 60); }); }
      catch (e) { r.classList.add('rb-dock-ready'); }
    }
    (function next() {
      if (i >= fns.length) return;
      try { fns[i++](); } catch (e) {}
      if (i === 4) showDock();
      setTimeout(next, 0);
    })();
  }
  /* v1.192b: sosyal medya düğmeleri DOMContentLoaded'ı beklemeden, betik çalışır çalışmaz oluşturulur */
  try { if (document.body) platformDocks(); } catch (e) {}
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', onReady);
  else onReady();
})();

//]]>

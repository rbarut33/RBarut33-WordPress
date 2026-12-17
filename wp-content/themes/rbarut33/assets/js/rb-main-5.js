
//<![CDATA[
document.addEventListener("DOMContentLoaded", function() {

    const globalLoader = document.getElementById('global-loader');
    if (globalLoader) {
        const _loaderStart = window._loaderStart || Date.now();
        const ringLeft  = globalLoader.querySelector('.ring-left');
        const ringRight = globalLoader.querySelector('.ring-right');

        function initRingPaths() {
          if (!ringLeft || !ringRight) return;
          try {
            var leftLen  = ringLeft.getTotalLength()  || 220;
            var rightLen = ringRight.getTotalLength() || 220;
            ringLeft.style.strokeDasharray  = leftLen;
            ringLeft.style.strokeDashoffset = leftLen;
            ringRight.style.strokeDasharray  = rightLen;
            ringRight.style.strokeDashoffset = rightLen;
          } catch(e) {
            [ringLeft, ringRight].forEach(function(r){ if(r){ r.style.strokeDasharray='220'; r.style.strokeDashoffset='220'; }});
          }
        }

        function layoutRing() {
          try {
            var box = globalLoader.querySelector('.loader-content');
            var svg = document.getElementById('loader-ring-svg');
            if (!box || !svg || !ringLeft || !ringRight) return;
            var W = box.offsetWidth, H = box.offsetHeight;
            if (!W || !H) return;
            var cr = parseFloat(getComputedStyle(box).borderTopLeftRadius) || 8;
            var r = Math.max(2, cr - 0.5);
            var w = W + 1, h = H + 1, x0 = 1, x1 = w - 1, y0 = 1, y1 = h - 1, cx = w / 2;
            svg.setAttribute('viewBox', '0 0 ' + w + ' ' + h);
            ringLeft.setAttribute('d',  'M ' + cx + ',' + y1 + ' L ' + (x0 + r) + ',' + y1 + ' A ' + r + ',' + r + ' 0 0 1 ' + x0 + ',' + (y1 - r) + ' L ' + x0 + ',' + (y0 + r) + ' A ' + r + ',' + r + ' 0 0 1 ' + (x0 + r) + ',' + y0 + ' L ' + cx + ',' + y0);
            ringRight.setAttribute('d', 'M ' + cx + ',' + y1 + ' L ' + (x1 - r) + ',' + y1 + ' A ' + r + ',' + r + ' 0 0 0 ' + x1 + ',' + (y1 - r) + ' L ' + x1 + ',' + (y0 + r) + ' A ' + r + ',' + r + ' 0 0 0 ' + (x1 - r) + ',' + y0 + ' L ' + cx + ',' + y0);
          } catch(e) {}
        }
        layoutRing();
        initRingPaths();

        function hideLoader() {
            if (window._rbHoldLoader) return;
            if (!globalLoader || globalLoader.classList.contains('hidden')) return;
            globalLoader.classList.add('hidden');
            setTimeout(function() {
                globalLoader.style.display = 'none';
            }, 300);
        }

        window.rbReleaseLoader = hideLoader;
        /* Sunucu tarafından gelen yazıları bekletme; görseller arkadan yüklenebilir. */
        setTimeout(hideLoader, 120);

        function animateRings(durationMs) {
          if (!ringLeft || !ringRight) return;
          var dur = (durationMs / 1000).toFixed(2) + 's';
          ringLeft.style.transition  = 'stroke-dashoffset ' + dur + ' linear';
          ringRight.style.transition = 'stroke-dashoffset ' + dur + ' linear';
          requestAnimationFrame(function(){
            requestAnimationFrame(function(){
              ringLeft.style.strokeDashoffset  = '0';
              ringRight.style.strokeDashoffset = '0';
            });
          });
        }

        window.addEventListener('load', function () {
            var elapsed = Date.now() - _loaderStart;
            var remaining = Math.max(200, Math.min(3000, elapsed + 300));
            animateRings(remaining);
            setTimeout(hideLoader, remaining);
        });

        setTimeout(function(){
            if (globalLoader && !globalLoader.classList.contains('hidden')) hideLoader();
        }, 4000);

        const allLinks = document.querySelectorAll('a');
        allLinks.forEach(link => {
            link.addEventListener('click', function(e) {
                const href = this.getAttribute('href');
                const target = this.getAttribute('target');
                if(href && href.startsWith('/') && !href.startsWith('#') && target !== '_blank' && !href.includes('javascript')) {
                    if (ringLeft && ringRight) {
                      try {
                        var ll = ringLeft.getTotalLength()  || 220;
                        var rl = ringRight.getTotalLength() || 220;
                        ringLeft.style.transition  = 'none';
                        ringRight.style.transition = 'none';
                        ringLeft.style.strokeDasharray  = ll;
                        ringLeft.style.strokeDashoffset = ll;
                        ringRight.style.strokeDasharray  = rl;
                        ringRight.style.strokeDashoffset = rl;
                      } catch(e) {}
                    }
                    globalLoader.style.display = 'flex';
                    globalLoader.classList.remove('hidden');
                    animateRings(3000);
                }
            });
        });
    }
const relatedPlaceholder = document.getElementById('custom-related-injection');
if (relatedPlaceholder) {

    fetch('/feeds/posts/summary?max-results=1&alt=json')
        .then(response => response.json())
        .then(data => {
            if (data.feed && data.feed.entry && data.feed.entry.length > 0) {
                const entry = data.feed.entry[0];
                const title = entry.title.$t;
                const link = entry.link.find(l => l.rel === 'alternate').href;
                const nArea = document.getElementById('newest-post-area');
                const nThumb = entry.media$thumbnail ? entry.media$thumbnail.url.replace('s72-c', 'w400-h300-c') : '';
                nArea.classList.toggle('rb-textonly', !nThumb);
                nArea.innerHTML = (nThumb ? `<img src="${nThumb}" class="related-thumb" alt="${title}" loading="lazy" decoding="async">` : '') +
                    `<a href="${link}" class="related-title">${title}</a>`;
            } else {
                document.getElementById('newest-post-area').innerHTML = '<div style="padding:20px; text-align:center;">Yeni yazı bulunamadı</div>';
            }
        }).catch(error => {
            console.log('En yeni yazı yüklenemedi:', error);
            document.getElementById('newest-post-area').innerHTML = '<div style="padding:20px; text-align:center;">Yüklenemedi</div>';
        });

    (function() {
        var area = document.getElementById('popular-post-area');
        if (!area) return;
        var DEF = 'https://blogger.googleusercontent.com/img/b/default-fallback.webp';
        function path(u) { try { var a = document.createElement('a'); a.href = u; return a.pathname; } catch (e) { return u; } }
        function big(u) { return (u || DEF).replace(/\/s\d+(-c)?\//, '/w400-h300-c/').replace(/=s\d+(-c)?/, '=w400-h300-c'); }
        function show(p) {
            area.innerHTML = '';
            area.classList.remove('rb-textonly');
            if (p.thumb && p.thumb.indexOf('default-fallback') < 0) {
                var img = document.createElement('img');
                img.className = 'related-thumb'; img.alt = p.title; img.loading = 'lazy'; img.decoding = 'async'; img.src = big(p.thumb);
                area.appendChild(img);
            } else {
                area.classList.add('rb-textonly');
            }
            var a = document.createElement('a');
            a.className = 'related-title'; a.href = p.link; a.textContent = p.title;
            area.appendChild(a);
        }
        function none() {
            var box = area.closest ? area.closest('.related-box') : null;
            if (box) box.style.display = 'none';
            var c = document.getElementById('custom-related-injection');
            if (c) c.style.gridTemplateColumns = '1fr';
        }
        function skip() {
            var s = {}; s[path(location.href)] = 1;
            var n = document.querySelector('#newest-post-area a'); if (n) s[path(n.href)] = 1;
            return s;
        }
        function pick(list) {
            var sk = skip();
            return list.filter(function(p) { return p.link && !sk[path(p.link)]; })[0] || null;
        }
        function fromWidget() {
            var out = [];
            Array.prototype.forEach.call(document.querySelectorAll('#rb-popular-src a'), function(a) {
                var im = a.querySelector('img'), sp = a.querySelector('span');
                out.push({ link: a.href, title: sp ? sp.textContent.trim() : a.textContent.trim(), thumb: im ? im.getAttribute('src') : '' });
            });
            return out;
        }
        function comments(e) {
            var v = e['thr$total'], n = 0;
            if (v) n = parseInt((typeof v === 'object') ? v['$t'] : v, 10) || 0;
            return n;
        }
        function fromFeed() {
            var BATCH = 150;
            return fetch('/feeds/posts/summary?max-results=1&alt=json').then(function(r) { return r.json(); }).then(function(meta) {
                var total = parseInt((meta.feed.openSearch$totalResults && meta.feed.openSearch$totalResults.$t) || 0, 10);
                var starts = []; for (var i = 1; i <= total; i += BATCH) starts.push(i);
                return Promise.all(starts.map(function(st) {
                    return fetch('/feeds/posts/summary?max-results=' + BATCH + '&start-index=' + st + '&alt=json')
                        .then(function(r) { return r.json(); })
                        .then(function(d) { return (d.feed && d.feed.entry) || []; })
                        .catch(function() { return []; });
                }));
            }).then(function(parts) {
                var all = [];
                parts.forEach(function(es) { es.forEach(function(e) {
                    var l = (e.link || []).filter(function(x) { return x.rel === 'alternate'; })[0];
                    if (!l) return;
                    all.push({ link: l.href, title: e.title ? e.title.$t : '', thumb: e.media$thumbnail ? e.media$thumbnail.url : '', c: comments(e) });
                }); });
                all.sort(function(a, b) { return b.c - a.c; });
                return all;
            });
        }
        function run() {
            var w = pick(fromWidget());
            if (w) { show(w); return; }
            fromFeed().then(function(list) {
                var p = pick(list);
                if (p) show(p); else none();
            }).catch(function() { none(); });
        }
        var waited = 0;
        (function wait() {
            if (document.querySelector('#newest-post-area a') || waited >= 3000) { run(); return; }
            waited += 150; setTimeout(wait, 150);
        })();
    })();
}
    const header = document.getElementById("header-container");
    const searchToggleBtn = document.getElementById("search-toggle-btn");
    const searchBox = document.getElementById("search-box");
    const searchInput = searchBox ? searchBox.querySelector('.search-input') : null;
    const searchClearBtn = document.getElementById("search-clear-btn");
    const hasQueryParams = window.location.search.indexOf("q=") > -1;
    let rememberedSearchTerm = '';
    function syncSearchUi() {
        if (!searchBox || !searchInput) return;
        searchBox.classList.toggle('has-text', searchInput.value !== '');
        var gap = 0;
        if (searchToggleBtn) {
            var b = searchBox.getBoundingClientRect(), t = searchToggleBtn.getBoundingClientRect();
            if (t.width && t.left < b.right && t.right > b.left && t.top < b.bottom && t.bottom > b.top) gap = Math.max(0, Math.round(b.right - t.left));
        }
        searchBox.style.setProperty('--rb-tg', gap + 'px');
        if (searchToggleBtn && header && true) {
            var hb = header.getBoundingClientRect(), tb = searchToggleBtn.getBoundingClientRect();
            if (tb.height) {
                var ty = 0; try { ty = new DOMMatrixReadOnly(getComputedStyle(searchToggleBtn).transform).m42 || 0; } catch (e) {}
                searchBox.style.setProperty('--rb-st', Math.round((tb.top - ty - hb.top) * 10) / 10 + 'px');
                searchBox.style.setProperty('--rb-sh', Math.round(tb.height * 10) / 10 + 'px');
            }
        }
    }

    function closeSearch() {
        if (!header) return;
        header.classList.remove('search-active');
        if (searchBox) { searchBox.classList.remove('open'); searchBox.setAttribute('aria-hidden', 'true'); }
        if (searchToggleBtn) { searchToggleBtn.classList.remove('active'); searchToggleBtn.setAttribute('aria-expanded', 'false'); }
        if (searchInput) searchInput.blur();
    }

    var rbInline = null;
    function rbBuildInlineSearch(q) {
        var main = document.getElementById('rb-icerik');
        if (!main || !searchInput || !searchInput.form || document.getElementById('rb-inline-search')) return null;
        var f = document.createElement('form');
        f.id = 'rb-inline-search';
        f.className = 'rb-inline-search';
        f.method = 'get';
        f.action = searchInput.form.action;
        f.setAttribute('role', 'search');
        var i = document.createElement('input');
        i.type = 'search';
        i.name = 'q';
        i.placeholder = 'Ara...';
        i.value = q;
        i.autocomplete = 'off';
        i.setAttribute('aria-label', 'Ara');
        i.setAttribute('enterkeyhint', 'search');
        var b = document.createElement('button');
        b.type = 'submit';
        b.setAttribute('aria-label', 'Ara');
        b.innerHTML = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 1.5a7.5 7.5 0 1 0 0 15 7.5 7.5 0 0 0 0-15zm0 3a4.5 4.5 0 1 1 0 9 4.5 4.5 0 0 1 0-9z" fill-rule="evenodd"></path><rect x="10.5" y="16" width="3" height="8" rx="1.4"></rect></svg>';
        f.appendChild(i);
        f.appendChild(b);
        f.addEventListener('submit', function (e) { if (!i.value.trim()) e.preventDefault(); });
        main.insertBefore(f, main.firstChild);
        return i;
    }
    if (header && searchBox && hasQueryParams) {
        const urlParams = new URLSearchParams(window.location.search);
        const query = urlParams.get('q') || '';
        if (searchInput) { searchInput.value = query; rememberedSearchTerm = query; }
        header.classList.add('search-active');
        searchBox.classList.add('open');
        searchBox.setAttribute('aria-hidden', 'false');
        if (searchToggleBtn) { searchToggleBtn.classList.add('active'); searchToggleBtn.setAttribute('aria-expanded', 'true'); }
    }
    window.addEventListener('load', syncSearchUi);
    try { if (window.ResizeObserver && header) new ResizeObserver(syncSearchUi).observe(header); } catch (e) {}
    if (document.fonts && document.fonts.ready) document.fonts.ready.then(syncSearchUi);
    window.addEventListener('resize', syncSearchUi);
    setTimeout(syncSearchUi, 600);

    if (searchToggleBtn && searchInput) {
        searchToggleBtn.setAttribute('role', 'button');
        searchToggleBtn.setAttribute('aria-expanded', searchBox.classList.contains('open') ? 'true' : 'false');
        searchToggleBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            if (searchBox.classList.contains('open')) {
                closeSearch();
            } else {
                header.classList.add('search-active');
                searchBox.classList.add('open');
                searchBox.setAttribute('aria-hidden', 'false');
                searchToggleBtn.classList.add('active');
                searchToggleBtn.setAttribute('aria-expanded', 'true');
                if (!searchInput.value) searchInput.value = rememberedSearchTerm;
                syncSearchUi();
                setTimeout(() => {
                    syncSearchUi();
                    searchInput.focus();
                    if (searchInput.value) searchInput.select();
                }, 200);
            }
        });

        searchInput.addEventListener('click', (e) => { e.stopPropagation(); });
        searchInput.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') {
                e.preventDefault();
                if (searchInput.value.trim() !== '') {
                    searchBox.classList.add('rb-busy');
                    searchInput.form.submit();
                }
            }
            if (e.key === 'Escape') {
                closeSearch();
            }
        });
        searchInput.addEventListener('input', (e) => { rememberedSearchTerm = e.target.value; syncSearchUi(); });
        if (searchInput.form) searchInput.form.addEventListener('submit', (e) => {
            if (searchInput.value.trim() === '') { e.preventDefault(); return; }
            searchBox.classList.add('rb-busy');
        });
        window.addEventListener('pageshow', () => { searchBox.classList.remove('rb-busy'); });
    }

    if (searchClearBtn && searchInput) {
        searchClearBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            searchInput.value = '';
            rememberedSearchTerm = '';
            syncSearchUi();
            searchInput.focus();
        });
        searchClearBtn.addEventListener('mousedown', (e) => { e.preventDefault(); });
    }

    /* arama paneli yalnızca arama ikonuyla açılır/kapanır; dışarı tıklamak kapatmaz */

    const translateToggleBtn = document.getElementById('translate-toggle-btn');
    if (translateToggleBtn) {
        translateToggleBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            translateToggleBtn.classList.toggle('active');
        });
    }
    document.addEventListener('click', (e) => {
        if (translateToggleBtn && !translateToggleBtn.closest('.translate-container').contains(e.target)) {
            translateToggleBtn.classList.remove('active');
        }
    });

    (function() {
      var floatBtn   = document.getElementById('translateFloatBtn');
      var floatPanel = document.getElementById('translateFloatPanel');
      var badge      = floatBtn && floatBtn.querySelector('.float-badge');
      var injected   = false;

      window.googleTranslateElementInit = function() {
        new google.translate.TranslateElement({ pageLanguage: 'auto', autoDisplay: false }, 'google_translate_element');
      };

      function loadGT() {
        if (!injected) {
          injected = true;
          var s = document.createElement('script');
          s.async = true;
          s.src = 'https://translate.google.com/translate_a/element.js?cb=googleTranslateElementInit';
          document.body.appendChild(s);
        }
      }

      function setTranslateBadge(open) {
        if (!badge) return;
        badge.textContent = open ? '✓' : '🌐';
      }

      try {
        var gm = document.cookie.match(/(?:^|;\s*)googtrans=\/([^\/;]+)\/([^;]+)/);
        if (gm && gm[1] !== gm[2]) loadGT();
      } catch (e) {}

      if (floatBtn) {
        floatBtn.addEventListener('mouseover', loadGT, { once: true });
        floatBtn.addEventListener('click', function(e) {
          e.stopPropagation();
          loadGT();
          var isOpen = floatPanel.classList.toggle('open');
          floatBtn.classList.toggle('translate-open', isOpen);
          setTranslateBadge(isOpen);
        });
      }
      var tpClose = document.getElementById('translatePanelClose');
      if (tpClose) {
        tpClose.addEventListener('click', function(e) {
          e.stopPropagation();
          floatPanel.classList.remove('open');
          floatBtn.classList.remove('translate-open');
          setTranslateBadge(false);
        });
      }
      document.addEventListener('click', function(e) {
        if (floatPanel && floatPanel.classList.contains('open') &&
            !floatPanel.contains(e.target) && e.target !== floatBtn && !floatBtn.contains(e.target) && !(window.rbDockUi && window.rbDockUi(e.target))) {
          floatPanel.classList.remove('open');
          floatBtn.classList.remove('translate-open');
          setTranslateBadge(false);
        }
      });
    })();

    (function() {
      window._rbOpenAndMark = function(el, url, w, h) {
        openSmallWindow(url, w, h);
      };

      function checkFollowIt() {
        var ok = false;
        try { ok = sessionStorage.getItem('rb_followit_submitted') === '1'; } catch (e) {}
        document.querySelectorAll('.np-link[data-platform="mail"]').forEach(function(el) {
          if (ok) el.classList.add('verified'); else el.classList.remove('verified');
        });
      }

      var panel    = document.getElementById('notifPanel');
      var toastBtn = document.getElementById('notifToastBtn');
      var closeBtn = document.getElementById('notifPanelClose');

      function openPanel() { if (panel) { panel.classList.add('open'); checkFollowIt(); } }
      function closePanel() { if (panel) panel.classList.remove('open'); }

      if (toastBtn) {
        toastBtn.addEventListener('click', function(e) {
          e.stopPropagation();
          if (panel && panel.classList.contains('open')) closePanel(); else openPanel();
        });
      }
      if (closeBtn) closeBtn.addEventListener('click', function(e) { e.stopPropagation(); closePanel(); });
      document.addEventListener('click', function(e) {
        if (panel && panel.classList.contains('open') &&
            !panel.contains(e.target) && toastBtn && !toastBtn.contains(e.target) && !(window.rbDockUi && window.rbDockUi(e.target))) {
          closePanel();
        }
      });
    })();

(function() {
  try {
    var overlay  = document.getElementById('rb-mail-overlay');
    var closeBtn = document.getElementById('rb-mail-close');
    var submitBtn = document.getElementById('rmp-submit-btn');
    var emailInp = document.getElementById('rmp-email');
    var nameInp  = document.getElementById('rmp-name');
    var formWrap = document.getElementById('rmp-form-wrap');
    var success  = document.getElementById('rmp-success');

    var FOLLOW_URL = 'https://api.follow.it/subscription-form/N1kwVzBaYjNnUDBkZ0tZZVVWZkRFbmt3ZVdCN3JldjUvWGJUeHpPemRBZWwvTVExUFBQZlpidlp0N2d2OHFLcE9iR2RSbU5TbnNzUUxTNmpCV1gzU3RteURLeElkYUxnVFg2SHNzbnZSaHFrK2N0Vnl2b0xHVzZGdHFMdGtkVm58MjlvOEZhNWR1QWtTZ2tyK3VJbU44N2RMYWcrNEYvdGpqaEJBM3p1R0JNND0=/8';

    window._rbOpenMailPopup = function() {
      try {
        var np = document.getElementById('notifPanel');
        if (np) np.classList.remove('open');

        if (overlay) {
          overlay.classList.add('open');
          setTimeout(function() {
            if (emailInp) emailInp.focus();
          }, 300);
        }
      } catch (e) {
        console.log('Popup açma hatası:', e);
      }
    };

    function closePopup() {
      if (overlay) overlay.classList.remove('open');
    }

    if (closeBtn) closeBtn.addEventListener('click', closePopup);

    if (overlay) {
      overlay.addEventListener('click', function(e) {
        if (e.target === overlay) closePopup();
      });
    }

    document.addEventListener('keydown', function(e) {
      if (e.key === 'Escape') closePopup();
    });

    if (submitBtn) {
      submitBtn.addEventListener('click', function(e) {
        e.preventDefault();

        var email = emailInp ? emailInp.value.trim() : '';

        if (!email || !/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(email)) {
          if (emailInp) {
            emailInp.style.borderColor = '#c0392b';
            emailInp.placeholder = 'Geçerli bir e-posta girin!';
            setTimeout(function() {
              emailInp.style.borderColor = '';
              emailInp.placeholder = 'E-posta adresiniz *';
            }, 2500);
          }
          return false;
        }

        var name = nameInp ? nameInp.value.trim() : '';

        var tempForm = document.createElement('form');
        tempForm.method = 'POST';
        tempForm.action = FOLLOW_URL;
        tempForm.target = 'follow_it_window';
        tempForm.style.display = 'none';

        var emailInput = document.createElement('input');
        emailInput.type = 'hidden';
        emailInput.name = 'email';
        emailInput.value = email;
        tempForm.appendChild(emailInput);

        if (name) {
          var nameInput = document.createElement('input');
          nameInput.type = 'hidden';
          nameInput.name = 'name';
          nameInput.value = name;
          tempForm.appendChild(nameInput);
        }

        document.body.appendChild(tempForm);

        var w = 620, h = 700;
        var left = Math.round((window.screen.width - w) / 2);
        var top = Math.round((window.screen.height - h) / 2);

        var windowFeatures =
          'width=' + w + ',height=' + h +
          ',left=' + left + ',top=' + top +
          ',resizable=yes,scrollbars=yes,toolbar=no,menubar=no,location=no,status=yes';

        var popupWindow = window.open('', 'follow_it_window', windowFeatures);

        if (!popupWindow || popupWindow.closed) {
          alert('Popup engelleyiciyi devre dışı bırakın.');
          document.body.removeChild(tempForm);
          return false;
        }

        var checkInterval = setInterval(function() {
          try {
            if (popupWindow.document && popupWindow.document.body) {
              clearInterval(checkInterval);

              var style = popupWindow.document.createElement('style');
              style.textContent = `
                #google_translate_element {
                  position: fixed;
                  top: 10px;
                  right: 10px;
                  z-index: 9999;
                  background: white;
                  padding: 8px;
                  border-radius: 8px;
                  box-shadow: 0 2px 10px rgba(0,0,0,0.1);
                  border: 1px solid #ddd;
                  font-family: Arial, sans-serif;
                }
                .goog-te-combo {
                  padding: 5px;
                  border-radius: 4px;
                  border: 1px solid #ccc;
                  font-size: 14px;
                }
                .goog-logo-link {
                  display: none !important;
                }
                .goog-te-gadget {
                  color: transparent !important;
                  font-size: 0px !important;
                }
                .goog-te-gadget .goog-te-combo {
                  color: #333 !important;
                  font-size: 13px !important;
                }
              `;
              popupWindow.document.head.appendChild(style);

              var translateDiv = popupWindow.document.createElement('div');
              translateDiv.id = 'google_translate_element';
              popupWindow.document.body.insertBefore(translateDiv, popupWindow.document.body.firstChild);

              var script = popupWindow.document.createElement('script');
              script.type = 'text/javascript';
              script.src = 'https://translate.google.com/translate_a/element.js?cb=loadGoogleTranslate';
              popupWindow.document.head.appendChild(script);

              popupWindow.loadGoogleTranslate = function() {
                new popupWindow.google.translate.TranslateElement({
                  pageLanguage: 'en',
                  includedLanguages: 'tr,en,de,fr,es,it,ru,ar,zh-CN,ja',
                  layout: popupWindow.google.translate.TranslateElement.InlineLayout.SIMPLE,
                  autoDisplay: false
                }, 'google_translate_element');
              };

              if (popupWindow.document.readyState === 'loading') {
                popupWindow.document.addEventListener('DOMContentLoaded', function() {
                  if (typeof popupWindow.loadGoogleTranslate === 'function') {
                    popupWindow.loadGoogleTranslate();
                  }
                });
              } else {
                if (typeof popupWindow.loadGoogleTranslate === 'function') {
                  popupWindow.loadGoogleTranslate();
                }
              }
            }
          } catch (e) {
            clearInterval(checkInterval);
          }
        }, 500);

        tempForm.submit();

        setTimeout(function() {
          if (tempForm.parentNode) {
            document.body.removeChild(tempForm);
          }
        }, 1000);

        try { sessionStorage.setItem('rb_followit_submitted', '1'); } catch(e) {}

        document.querySelectorAll('.np-link[data-platform="mail"]')
          .forEach(function(el){ el.classList.add('verified'); });
        if (formWrap) formWrap.style.display = 'none';
        if (success) success.style.display = 'block';

        setTimeout(closePopup, 8000);

        setTimeout(function() {
          if (formWrap) formWrap.style.display = '';
          if (success) success.style.display = 'none';
          if (emailInp) emailInp.value = '';
          if (nameInp) nameInp.value = '';
        }, 8500);
      });
    }

  } catch (e) {
    console.log('Mail popup başlatma hatası:', e);
  }
})();

    (function () {

      var POPUP_SIZES = {
        'facebook.com':    { w: 600, h: 400 },
        'twitter.com':     { w: 560, h: 420 },
        'x.com':           { w: 560, h: 420 },
        'linkedin.com':    { w: 600, h: 450 },
        'whatsapp.com':    { w: 620, h: 520 },
        't.me':            { w: 580, h: 480 },
        'reddit.com':      { w: 760, h: 580 },
        'pinterest.com':   { w: 740, h: 560 },
        'getpocket.com':   { w: 550, h: 420 },
        'bsky.app':        { w: 600, h: 520 }
      };

      function openPopup(url, w, h) {
        var sw = window.screen.width  || 1280;
        var sh = window.screen.height || 800;
        var left = Math.round((sw - w) / 2);
        var top  = Math.round((sh - h) / 2);
        window.open(
          url, 'rb_share_popup',
          'width=' + w + ',height=' + h +
          ',left=' + left + ',top=' + top +
          ',scrollbars=yes,resizable=yes' +
          ',toolbar=no,menubar=no,location=no,status=no'
        );
      }

      function getSizeForUrl(url) {
        var keys = Object.keys(POPUP_SIZES);
        for (var i = 0; i < keys.length; i++) {
          if (url.indexOf(keys[i]) !== -1) return POPUP_SIZES[keys[i]];
        }
        return { w: 640, h: 480 };
      }

      function flashIcon(el, icon) {
        var orig = el.innerHTML;
        el.innerHTML = icon;
        setTimeout(function () { el.innerHTML = orig; }, 2000);
      }

      window.addEventListener('resize', function () {
        document.querySelectorAll('.share-container.active').forEach(function (c) { c.classList.remove('active'); });
      });

      document.body.addEventListener('click', function (e) {

        var trigger = e.target.closest('.share-trigger');
        if (trigger) {
          e.preventDefault();
          e.stopPropagation();
          var container = trigger.closest('.share-container');
          document.querySelectorAll('.share-container.active').forEach(function (c) {
            if (c !== container) c.classList.remove('active');
          });
          if (!container.classList.contains('active')) {
            var par = container.parentNode;
            if (par) container.style.setProperty('--rb-shw', Math.max(120, Math.round(trigger.getBoundingClientRect().left - par.getBoundingClientRect().left)) + 'px');
            var sb = container.querySelector('.social-buttons');
            if (sb) {
              var pr = sb.getBoundingClientRect();
              sb.querySelectorAll('.social-button').forEach(function (b) {
                var r = b.getBoundingClientRect();
                var d = ((pr.right - r.right) / Math.max(1, pr.width)) * 0.18 + ((r.top - pr.top) / Math.max(1, pr.height)) * 0.05;
                b.style.setProperty('--rb-d', Math.max(0, d).toFixed(3) + 's');
                b.style.setProperty('--rb-o', Math.max(0, Math.round(pr.right - r.left)) + 'px');
              });
            }
          }
          container.classList.toggle('active');
          return;
        }

        var socialBtn = e.target.closest('.social-button[data-surl]');
        if (socialBtn) {
          e.preventDefault();
          var url = (window.rbShareUrl && window.rbShareUrl(socialBtn)) || socialBtn.getAttribute('data-surl') || '';
          if (url) {
            var size = getSizeForUrl(url);
            openPopup(url, size.w, size.h);
          }
          var sc = socialBtn.closest('.share-container');
          if (sc) sc.classList.remove('active');
          return;
        }

        var copyBtn = e.target.closest('.copy-link');
        if (copyBtn) {
          e.preventDefault();
          var urlToCopy = copyBtn.getAttribute('data-url') || window.location.href;
          navigator.clipboard.writeText(urlToCopy).then(function () {
            flashIcon(copyBtn, "<i class='fas fa-check'></i>");
          });
          var sc2 = copyBtn.closest('.share-container');
          if (sc2) sc2.classList.remove('active');
          return;
        }

        var nativeBtn = e.target.closest('.native-share');
        if (nativeBtn) {
          e.preventDefault();
          var shareUrl   = nativeBtn.getAttribute('data-url')   || window.location.href;
          var shareTitle = nativeBtn.getAttribute('data-title') || document.title;
          if (navigator.share) {
            navigator.share({ title: shareTitle, url: shareUrl });
          } else {
            navigator.clipboard.writeText(shareUrl).then(function () {
              flashIcon(nativeBtn, "<i class='fas fa-check'></i>");
            });
          }
          var sc4 = nativeBtn.closest('.share-container');
          if (sc4) sc4.classList.remove('active');
          return;
        }

        if (!e.target.closest('.share-container')) {
          document.querySelectorAll('.share-container.active').forEach(function (c) {
            c.classList.remove('active');
          });
        }
      });

    })();

    function setupYouTubePlaylists() {
        document.querySelectorAll('.playlist-container').forEach(container => {
            const playlistId = container.dataset.list;
            if (!playlistId) return;
            const maxWidth = 1280;
            const width = Math.min(container.parentElement.clientWidth, maxWidth);
            const height = width * 9 / 16;
            container.style.width = width + 'px';
            container.style.height = height + 'px';
            if (window.rbConsent && !window.rbConsent.has('e')) {
                container.innerHTML = '';
                container.appendChild(window.rbConsent.holder('YouTube oynatma listesi üçüncü taraftan gelir.', function () { window.dispatchEvent(new Event('resize')); location.reload(); }));
                return;
            }
            const iframe = document.createElement('iframe');
            iframe.src = `https://www.youtube.com/embed/videoseries?list=${playlistId}`;
            iframe.title = 'YouTube video player';
            iframe.setAttribute('frameborder', '0');
            iframe.setAttribute('allow', 'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share');
            iframe.allowFullscreen = true;
            iframe.style.cssText = 'width:100%; height:100%; border:0; display:block;';
            iframe.loading = 'lazy';
            container.innerHTML = '';
            container.appendChild(iframe);
            window.addEventListener('resize', () => {
                const newWidth = Math.min(container.parentElement.clientWidth, maxWidth);
                const newHeight = newWidth * 9 / 16;
                container.style.width = newWidth + 'px';
                container.style.height = newHeight + 'px';
            });
        });
    }
    setupYouTubePlaylists();

    function wrapTables() {
        document.querySelectorAll('.post-body table').forEach(table => {
            if (!table.parentNode.classList.contains('table-wrapper')) {
                const wrapper = document.createElement('div');
                wrapper.className = 'table-wrapper';
                table.parentNode.insertBefore(wrapper, table);
                wrapper.appendChild(table);
            }
        });
    }
    wrapTables();

    function rbBlocks() {
        document.querySelectorAll('.post-body a[href]').forEach(function (a) {
            var h = a.getAttribute('href') || '';
            var m = h.match(/#(indir|buton|git)$/i);
            var kind = m ? m[1].toLowerCase() : (a.classList.contains('indir') ? 'indir' : (a.classList.contains('buton') ? 'buton' : (a.classList.contains('git') ? 'git' : '')));
            if (!kind) return;
            if (m) a.setAttribute('href', h.slice(0, -m[0].length));
            a.classList.add('rb-btn');
            a.setAttribute('target', '_blank');
            a.setAttribute('rel', 'noopener noreferrer');
            if ((kind === 'indir' || kind === 'git') && !a.querySelector('i')) {
                var ic = document.createElement('i');
                ic.className = kind === 'git' ? 'fa-solid fa-arrow-up-right-from-square' : 'fa-solid fa-download';
                ic.setAttribute('aria-hidden', 'true');
                a.insertBefore(ic, a.firstChild);
            }
        });
        var map = { 'not': 'rb-not', 'uyari': 'rb-uyari', 'uyar\u0131': 'rb-uyari', 'ipucu': 'rb-ipucu' };
        var closeRe = /\[\/(not|uyari|uyar\u0131|ipucu)\]\s*$/;
        function lastText(el) {
            var w = document.createTreeWalker(el, NodeFilter.SHOW_TEXT), n, last = null;
            while ((n = w.nextNode())) if (n.nodeValue.trim()) last = n;
            return last;
        }
        function isEmpty(el) { return el.nodeType === 1 && !el.textContent.trim() && !el.querySelector('img, iframe, video, table'); }
        document.querySelectorAll('.post-body p, .post-body div').forEach(function (el) {
            if (el.classList.contains('rb-kutu') || el.querySelector('div, p, table, img, figure')) return;
            var n = el.firstChild;
            while (n && n.nodeType === 1 && n.firstChild) n = n.firstChild;
            if (!n || n.nodeType !== 3) return;
            var mm = n.nodeValue.toLocaleLowerCase('tr').match(/^\s*\[(not|uyari|uyar\u0131|ipucu)\]\s*/);
            if (!mm) return;
            n.nodeValue = n.nodeValue.slice(mm[0].length);
            var cls = map[mm[1]];
            var close = null, cur = el, guard = 0;
            while (cur && guard++ < 300) {
                if (cur !== el && /^\[(not|uyari|uyar\u0131|ipucu)\]/.test(cur.textContent.trim().toLocaleLowerCase('tr'))) break;
                var lt = lastText(cur);
                if (lt) {
                    var cm = lt.nodeValue.toLocaleLowerCase('tr').match(closeRe);
                    if (cm && map[cm[1]] !== cls) cm = null;
                    if (cm) { lt.nodeValue = lt.nodeValue.slice(0, lt.nodeValue.length - cm[0].length).replace(/\s+$/, ''); close = cur; break; }
                }
                cur = cur.nextElementSibling;
            }
            if (close && close !== el) {
                var box = document.createElement('div');
                box.className = 'rb-kutu rb-grup ' + cls;
                el.parentNode.insertBefore(box, el);
                var nodes = [], x = el;
                while (x) { nodes.push(x); if (x === close) break; x = x.nextSibling; }
                nodes.forEach(function (nd) { box.appendChild(nd); });
                while (box.firstChild && (isEmpty(box.firstChild) || (box.firstChild.nodeType === 3 && !box.firstChild.nodeValue.trim()))) box.removeChild(box.firstChild);
                while (box.lastChild && (isEmpty(box.lastChild) || (box.lastChild.nodeType === 3 && !box.lastChild.nodeValue.trim()))) box.removeChild(box.lastChild);
            } else {
                el.classList.add('rb-kutu', cls);
            }
        });
        document.querySelectorAll('.post-body .rb-not, .post-body .rb-uyari, .post-body .rb-ipucu').forEach(function (el) { el.classList.add('rb-kutu'); });
    }
    rbBlocks();

});

(function () {
  'use strict';

  var BLOGID = '4732532347048442650';
  var MAX    = 12;

  document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.post-body img, .entry-content img').forEach(function (img) {
      var src = img.getAttribute('src') || '';
      if (!src || src.indexOf('blogger.googleusercontent.com') === -1) return;
      var fixed = src
        .replace(/\/s\d{2,4}(-c)?\//g, '/s1600/')
        .replace(/=s\d{2,4}(-c)?($|&)/g, '=s1600$2')
        .replace(/\/s\d{2,4}\//g, '/s1600/');
      if (fixed !== src) {
        img.removeAttribute('width');
        img.removeAttribute('height');
        img.style.width = '100%';
        img.style.height = 'auto';
        var hi = new Image();
        hi.onload = function () { img.src = fixed; };
        hi.src = fixed;
      }
    });
  });

})();

(function () {
  function setBleed() {
    var pb = document.querySelector('.post-body'), sc = document.querySelector('.page-scrollable-content');
    if (!pb || !sc) return;
    var a = pb.getBoundingClientRect(), b = sc.getBoundingClientRect(), cs = getComputedStyle(pb);
    var l = Math.max(0, Math.round(a.left + (parseFloat(cs.paddingLeft) || 0) - b.left)), r = Math.max(0, Math.round(b.right - (a.right - (parseFloat(cs.paddingRight) || 0))));
    pb.style.setProperty('--rb-bl', l + 'px');
    pb.style.setProperty('--rb-br', r + 'px');
  }
  /* büyük + ortalanmış görsel → tam genişlik; yüzen/yaslı/küçük → rb-nobleed (dokunulmaz) */
  function isSide(img, pb) {
    for (var el = img; el && el !== pb; el = el.parentElement) {
      var cs; try { cs = getComputedStyle(el); } catch (e) { cs = null; }
      if (cs && (cs.cssFloat === 'left' || cs.cssFloat === 'right')) return true;
      var al = el.getAttribute ? (el.getAttribute('align') || '') : '';
      if (/^(left|right)$/i.test(al)) return true;
    }
    return false;
  }
  function judgeOne(img) {
    var pb = img.closest ? img.closest('.post-body') : null;
    var box = img.closest ? img.closest('.separator, figure') : null;
    if (!pb || !box) return;
    var w = parseInt(img.getAttribute('data-original-width'), 10) || img.naturalWidth || 0;
    var thr = Math.min(600, Math.round((pb.clientWidth || 800) * 0.6));
    var ta = ''; try { ta = getComputedStyle(box).textAlign; } catch (e) {}
    var centered = (ta === 'center' || ta === '-webkit-center');
    var big = !w || w >= thr;   /* boyut henüz bilinmiyorsa (yüklenmedi) büyük sayılır */
    box.classList.toggle('rb-nobleed', !(big && centered && !isSide(img, pb)));
  }
  function judgeAll() {
    var l = document.querySelectorAll('.post-body img');
    for (var i = 0; i < l.length; i++) {
      try { judgeOne(l[i]); } catch (e) {}
      if (!l[i].complete) l[i].addEventListener('load', function () { try { judgeOne(this); setBleed(); } catch (e) {} }, { once: true });
    }
  }
  function all() { judgeAll(); setBleed(); }
  if (window.requestAnimationFrame) requestAnimationFrame(all); else all();
  document.addEventListener('DOMContentLoaded', all);
  /* mobilde kaydırırken adres çubuğu açılıp kapanınca 'resize' tetiklenir; yalnızca genişlik değişince yeniden hesapla (sayfa kendi kendine kaymasın) */
  var lastW = window.innerWidth;
  window.addEventListener('resize', function () { if (window.innerWidth !== lastW) { lastW = window.innerWidth; all(); } });
  window.addEventListener('load', all);
})();

(function () {
  function alignRuled() {
    var el = document.querySelector('.error-page-container.rb-noresult');
    var host = document.querySelector('.page-scrollable-content');
    if (!el || !host) return;
    el.style.marginTop = '0px';
    var top = el.getBoundingClientRect().top - host.getBoundingClientRect().top + host.scrollTop - host.clientTop;
    el.style.marginTop = ((32 - (top % 32)) % 32) + 'px';
  }
  var el0 = document.querySelector('.error-page-container.rb-noresult');
  if (!el0) return;
  try {
    var qq = (new URL(location.href).searchParams.get('q') || '').trim();
    var nq = document.getElementById('rb-noq');
    if (qq && nq) nq.textContent = '\u201C' + (qq.length > 60 ? qq.slice(0, 60) + '\u2026' : qq) + '\u201D ile ilgili ';
  } catch (e) {}
  var run = function () { if (window.requestAnimationFrame) requestAnimationFrame(alignRuled); else alignRuled(); };
  run();
  window.addEventListener('load', run);
  window.addEventListener('resize', run);
  setTimeout(run, 400); setTimeout(run, 1500);
  if (window.MutationObserver && el0.parentNode) new MutationObserver(run).observe(el0.parentNode, { childList: true });
})();

document.addEventListener('DOMContentLoaded', function() {
  try {
    var scrollToTopBtn = document.getElementById("scrollToTopBtn");
    if (scrollToTopBtn) {
      window.addEventListener("scroll", function() {
        try {
          if (window.scrollY > 300) {
            scrollToTopBtn.classList.add("visible");
          } else {
            scrollToTopBtn.classList.remove("visible");
          }
        } catch (e) {
          console.log('Scroll hatası:', e);
        }
      });

      scrollToTopBtn.addEventListener("click", function() {
        window.scrollTo({ top: 0, behavior: "smooth" });
      });
    }
  } catch (e) {
    console.log('Scroll butonu başlatma hatası:', e);
  }
});

//]]>

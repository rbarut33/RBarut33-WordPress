
//<![CDATA[

(function(){
  try {
    var RE = /^(https:\/\/[^\/]*googleusercontent\.com\/.*\/w\d+-h\d+[^\/]*)(\/[^\/]+)$/;
    function fix(img){
      if (!img || img.getAttribute('data-rbw')) return;
      var s = img.getAttribute('src') || '';
      var m = s.match(RE);
      if (!m || /-rw$/.test(m[1])) return;
      img.setAttribute('data-rbw', '1');
      img.addEventListener('error', function(){ if (img.getAttribute('src') !== s) img.setAttribute('src', s); }, { once: true });
      img.setAttribute('src', m[1] + '-rw' + m[2]);
    }
    function sweep(root){
      var l = (root || document).querySelectorAll('img.toc-item-thumbnail');
      for (var i = 0; i < l.length; i++) fix(l[i]);
    }
    if (window.MutationObserver) {
      var mo = new MutationObserver(function(ms){
        for (var i = 0; i < ms.length; i++) {
          var a = ms[i].addedNodes;
          for (var j = 0; j < a.length; j++) {
            var n = a[j];
            if (n.nodeType !== 1) continue;
            if (n.tagName === 'IMG') { if (n.classList.contains('toc-item-thumbnail')) fix(n); }
            else if (n.querySelectorAll) sweep(n);
          }
        }
      });
      mo.observe(document.documentElement, { childList: true, subtree: true });
      window.addEventListener('load', function(){ sweep(); setTimeout(function(){ mo.disconnect(); }, 4000); });
    }
    document.addEventListener('DOMContentLoaded', function(){ sweep(); var y = document.getElementById('rb-year'); var now = new Date().getFullYear(), start = 2018, age = now - start; if (y) { var lk = y.nextElementSibling; var box = y.parentNode; if (age > 0 && lk && lk.tagName === 'A' && box && !document.getElementById('rb-age')) { var ag = document.createElement('span'); ag.id = 'rb-age'; ag.appendChild(document.createTextNode(', ')); var an = document.createElement('span'); an.className = 'rb-age-n'; an.textContent = String(age); ag.appendChild(an); ag.appendChild(document.createTextNode(' ya\u015f\u0131nda ')); y.textContent = start + '-' + now; while (box.firstChild) { box.removeChild(box.firstChild); } box.appendChild(lk); box.appendChild(ag); box.appendChild(y); box.appendChild(document.createTextNode(' t\u00fcm haklar\u0131 sakl\u0131d\u0131r.')); if (box.parentNode && box.parentNode.firstElementChild !== box) { box.parentNode.insertBefore(box, box.parentNode.firstElementChild); } } else { y.textContent = String(now); } } var sn = document.getElementById('rb-since'); if (sn && age > 0) { sn.setAttribute('data-tooltip', 'Sitenin açılış yılı · ' + age + ' yaşında'); } });
  } catch (e) {}
})();

(function(){
  try {
    document.addEventListener('click', function(e){
      var a = e.target && e.target.closest ? e.target.closest('.rb-skip') : null;
      if (!a) return;
      e.preventDefault();
      var t = document.querySelector('#rb-icerik h1.entry-title') || document.getElementById('rb-icerik');
      if (t) { t.setAttribute('tabindex', '-1'); t.focus(); if (t.scrollIntoView) t.scrollIntoView({ block: 'start' }); }
    });
    var IDS = ['search-toggle-btn', 'translateFloatBtn', 'notifToastBtn'];
    document.addEventListener('DOMContentLoaded', function(){
      var els = IDS.map(function(id){ return document.getElementById(id); }).filter(Boolean);
      els.forEach(function(el){
        if (!el.getAttribute('role')) el.setAttribute('role', 'button');
        if (!el.hasAttribute('tabindex')) el.setAttribute('tabindex', '0');
        if (!el.getAttribute('aria-label') && el.getAttribute('title')) el.setAttribute('aria-label', el.getAttribute('title'));
      });
    });
    document.addEventListener('keydown', function(e){
      if (e.key !== 'Enter' && e.key !== ' ') return;
      var el = e.target;
      if (!el || el.getAttribute('role') !== 'button' || el.tagName === 'BUTTON' || el.tagName === 'A') return;
      if (IDS.indexOf(el.id) === -1) return;
      e.preventDefault();
      el.click();
    });
  } catch (e) {}
})();
//]]>


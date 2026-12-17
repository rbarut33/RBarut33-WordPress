<?php
/**
 * Blogger -> yeni site el sıkışması ("hoş geldiniz" karşılaması). ELLE AYAR GEREKMEZ.
 *
 * Blogger yönlendirme teması yeni siteye şu bilgiyi ekler:  ?kaynak=blogger&t=ZAMAN&b=ESKI-ADRES&k=KOD
 *   t = gönderilme anı (dakika, 36'lık sayı), b = özgün Blogger adı, k = ("rb33|b|t" metninin FNV-1a özeti)
 * Burada aynı özet yeniden hesaplanır; KOD tutuyorsa ve bağlantı tazeyse (son 30 dk) ekranın üstünde
 * "Yeni sistemimize hoş geldiniz" kartı açılır, adres çubuğu temizlenir. Paylaşılan/kopyalanan eski
 * bağlantılar kartı tekrar göstermez. Önbellekli sayfalarda da çalışır (kontrol tarayıcıda yapılır).
 * Eski yönlendirmeden gelen ?hg=1 ise yalnızca gelen sayfa blogspot.com ise kabul edilir.
 * Kartın yazısını değiştirmek için aşağıdaki $title ve $text metinlerini düzenleyin.
 */
if (!defined('ABSPATH')) { exit; }

add_action('wp_footer', function () {
    if (is_admin() || is_feed() || is_embed()) { return; }
    $title = 'Yeni sistemimize hoş geldiniz!';
    $text  = 'RBarut33 artık yeni adresinde. Eski bloga girdiğiniz için sizi buraya aktardık; aradığınız sayfa yerinde.';
    ?>
<script>
(function () {
  try {
    var qs = new URLSearchParams(window.location.search);
    if (!qs.has('kaynak') && !qs.has('hg')) { return; }
    function hash(s) { var h = 2166136261; for (var i = 0; i < s.length; i++) { h ^= s.charCodeAt(i); h = (h + ((h << 1) + (h << 4) + (h << 7) + (h << 8) + (h << 24))) >>> 0; } return h.toString(36); }
    var ok = false;
    if (qs.get('kaynak') === 'blogger' && qs.get('k')) {
      var t = qs.get('t') || '', b = qs.get('b') || '';
      var age = Math.floor(Date.now() / 60000) - parseInt(t, 36);
      ok = hash('rb33|' + b + '|' + t) === qs.get('k') && age >= -2 && age <= 30;
    } else if (qs.get('hg') === '1') {
      ok = /(^|\.)blogspot\.com\/?$/i.test((document.referrer || '').replace(/^https?:\/\//i, '').split('/')[0]);
    }
    ['kaynak', 't', 'b', 'k', 'hg'].forEach(function (p) { qs.delete(p); });
    var clean = window.location.pathname + (qs.toString() ? '?' + qs.toString() : '') + window.location.hash;
    if (window.history && history.replaceState) { history.replaceState(history.state, '', clean); }
    if (!ok) { return; }

    var st = document.createElement('style');
    st.textContent = '#rb-hg{position:fixed;left:50%;top:calc(env(safe-area-inset-top,0px) + 12px);z-index:2147483000;width:min(92vw,460px);box-sizing:border-box;padding:12px 42px 12px 14px;background:#FAF3E0;color:#1f1f1f;border:2px solid #800020;border-left-width:10px;border-radius:6px;box-shadow:0 10px 25px rgba(0,0,0,.25);font-family:"Times New Roman",Times,serif;font-size:16px;line-height:1.45;transform:translate(-50%,-160%);transition:transform .55s cubic-bezier(.2,.8,.2,1)}'
      + '#rb-hg.on{transform:translate(-50%,0)}#rb-hg b{display:block;margin-bottom:2px;color:#800020;font-size:18px}'
      + '#rb-hg button{position:absolute;top:6px;right:8px;width:28px;height:28px;border:0;border-radius:50%;background:transparent;color:#800020;font-size:22px;line-height:1;cursor:pointer}#rb-hg button:hover{color:#006400}'
      + '@media (prefers-reduced-motion:reduce){#rb-hg{transition:none}}';
    document.head.appendChild(st);
    var box = document.createElement('div');
    box.id = 'rb-hg'; box.setAttribute('role', 'status'); box.setAttribute('aria-live', 'polite');
    box.innerHTML = '<b></b><span></span><button type="button" aria-label="Kapat">&times;</button>';
    box.querySelector('b').textContent = <?php echo wp_json_encode($title); ?>;
    box.querySelector('span').textContent = <?php echo wp_json_encode($text); ?>;
    document.body.appendChild(box);
    function close() { box.classList.remove('on'); setTimeout(function () { if (box.parentNode) { box.parentNode.removeChild(box); } }, 700); }
    box.querySelector('button').addEventListener('click', close);
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { close(); } });
    setTimeout(function () { box.classList.add('on'); }, 400);
    setTimeout(close, 10000);
  } catch (e) {}
})();
</script>
<?php
}, 99);

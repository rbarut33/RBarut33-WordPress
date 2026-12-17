<?php
/* Kopyalanabilir hata metni (404 ve hata sayfası). Beklenen: $rb_hf = array('tur'=>..., 'bolum'=>..., 'neden'=>..., 'adres'=>...) */
if (!defined('ABSPATH')) { exit; }
$rb_hf = isset($rb_hf) ? $rb_hf : array();
?>
<div class="rb-hf" data-tur="<?php echo esc_attr($rb_hf['tur'] ?? 'Hata'); ?>" data-bolum="<?php echo esc_attr($rb_hf['bolum'] ?? ''); ?>" data-neden="<?php echo esc_attr($rb_hf['neden'] ?? ''); ?>" data-adres="<?php echo esc_attr($rb_hf['adres'] ?? ''); ?>" style="margin:18px 0;text-align:center">
  <textarea readonly rows="7" aria-label="Hata metni" style="width:100%;box-sizing:border-box;padding:10px;border:2px solid #800020;border-radius:8px;background:#FAF3E0;color:#1f1f1f;font:15px/1.5 'Times New Roman',Times,serif"></textarea>
  <button type="button" style="margin-top:8px;padding:10px 22px;border:2px solid #800020;border-radius:6px;background:#800020;color:#fff;font-weight:700;cursor:pointer">Kopyala</button>
  <div role="status" style="font-size:13px;margin-top:6px"></div>
</div>
<script>
(function () {
  var k = document.querySelector('.rb-hf'); if (!k) return;
  var t = k.querySelector('textarea'), d = k.querySelector('[role=status]');
  t.value = [
    'RBarut33 hata bildirimi',
    'Hata: ' + k.getAttribute('data-tur'),
    'Bölüm: ' + (k.getAttribute('data-bolum') || 'belirtilmedi'),
    'Neden: ' + k.getAttribute('data-neden'),
    'Adres: ' + (k.getAttribute('data-adres') || location.href),
    'Gelinen sayfa: ' + (document.referrer || 'yok'),
    'Zaman: ' + new Date().toLocaleString('tr-TR'),
    'Tarayıcı: ' + navigator.userAgent
  ].join('\n');
  k.querySelector('button').addEventListener('click', function () {
    function elle() {
      t.focus(); t.select();
      var ok = false; try { ok = document.execCommand('copy'); } catch (e) {}
      d.textContent = ok ? 'Kopyalandı.' : 'Kopyalanamadı. Metni basılı tutup kopyalayın.';
    }
    if (navigator.clipboard && navigator.clipboard.writeText) {
      navigator.clipboard.writeText(t.value).then(function () { d.textContent = 'Kopyalandı.'; }, elle);
    } else { elle(); }
  });
})();
</script>

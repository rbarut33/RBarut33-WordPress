<?php
/* Hata sayfası: /hata/?bolum=...&neden=...&from=... adresinden açılır. Değerler yalnızca tanımlı listeden okunur. */
$rb_bolum_adi = isset($_GET['bolum']) ? sanitize_text_field(wp_unslash($_GET['bolum'])) : '';
$rb_bolum_adi = preg_replace('~[^\p{L}\p{N} \-]~u', '', mb_substr($rb_bolum_adi, 0, 40));
$rb_neden = isset($_GET['neden']) ? sanitize_key(wp_unslash($_GET['neden'])) : 'bilinmiyor';
$rb_from = isset($_GET['from']) ? esc_url_raw(wp_unslash($_GET['from'])) : '';
if ($rb_from && strpos($rb_from, home_url('/')) !== 0) { $rb_from = ''; }

$rb_nedenler = array(
    'feed' => array('veri kaynağına ulaşılamadı', array(
        'Sunucu geçici olarak yanıt vermiyor olabilir.',
        'İçerik listesi çok büyük olabilir ve sunucu zaman aşımına uğramış olabilir.',
        'Sitenin bağlantısında geçici bir sorun olabilir.',
    )),
    'ag' => array('internet bağlantısı kesildi', array(
        'Mobil veri ya da Wi-Fi bağlantınız kopmuş olabilir.',
        'Bağlantı yavaş olduğunda istek zaman aşımına uğramış olabilir.',
    )),
    'sunucu' => array('sunucu yanıt vermedi', array(
        'Site geçici olarak yoğun ya da bakımda olabilir.',
        'Sunucu tarafında geçici bir hata oluşmuş olabilir.',
    )),
    'yasak' => array('erişime kapalı (403)', array(
        'Bu adres ya da klasör herkese açık olmayabilir.',
        'Adresi yanlış yazmış veya eski bir bağlantıdan gelmiş olabilirsiniz.',
        'Ana sayfaya dönüp aradığınız içeriği menüden ya da aramadan bulabilirsiniz.',
    )),
    'bilinmiyor' => array('beklenmeyen bir hata oluştu', array(
        'Sayfa, beklenmeyen bir durumla karşılaştı.',
        'Sayfayı yenilediğinizde sorun geçebilir.',
    )),
);
$rb_n = isset($rb_nedenler[$rb_neden]) ? $rb_nedenler[$rb_neden] : $rb_nedenler['bilinmiyor'];
$rb_baslik = ($rb_bolum_adi !== '' ? $rb_bolum_adi . ' ' : 'Bu bölüm ') . $rb_n[0];

$rb_pg['title'] = $rb_bolum_adi !== '' ? $rb_bolum_adi . ' açılamadı' : 'Bir Sorun Oluştu';
$rb_pg['desc'] = 'RBarut33 sitesinde bir hata oluştuğunda gösterilen sayfa.';
?>
<div class="sy-ozet"><b>Ne oldu?</b> <?php echo esc_html(ucfirst($rb_baslik)); ?>.</div>
<p><b>Olası sebepler:</b></p>
<ul>
<?php foreach ($rb_n[1] as $rb_madde) : ?>
  <li><?php echo esc_html($rb_madde); ?></li>
<?php endforeach; ?>
</ul>
<p>Sayfayı yenileyerek tekrar deneyebilirsiniz. Sorun devam ederse aşağıdaki düğmeyle bize bildirin, hata bilgisi mesaja otomatik eklenir.</p>

<?php $rb_hf = array('tur' => ucfirst($rb_baslik), 'bolum' => $rb_bolum_adi, 'neden' => $rb_neden . ' (' . implode(' ', $rb_n[1]) . ')', 'adres' => $rb_from); require get_template_directory() . '/inc/hata-formu.php'; ?>
<div class="rb-hata-bildir" data-bolum="<?php echo esc_attr($rb_bolum_adi); ?>" data-neden="<?php echo esc_attr($rb_neden); ?>" data-from="<?php echo esc_attr($rb_from); ?>" style="margin:18px 0;display:grid;grid-template-columns:1fr 1fr;gap:12px;align-items:start">
  <div style="text-align:center">
    <button type="button" class="rb-hata-mail" style="padding:10px 18px;border:2px solid #800020;background:#800020;color:#fff;border-radius:6px;font-weight:700;cursor:pointer">E-posta ile bildir</button>
    <div style="font-size:13px;margin-top:6px"><span style="display:inline-block;width:10px;height:10px;border-radius:50%;background:#c62828;margin-right:6px"></span>Yavaş erişim</div>
  </div>
  <div style="text-align:center">
    <button type="button" class="rb-hata-msj" style="padding:10px 18px;border:2px solid #800020;background:transparent;color:#800020;border-radius:6px;font-weight:700;cursor:pointer">Messenger ile bildir</button>
    <div style="font-size:13px;margin-top:6px"><span style="display:inline-block;width:10px;height:10px;border-radius:50%;background:#2e7d32;margin-right:6px"></span>Canlı</div>
    <div style="font-size:13px;margin-top:8px">Messenger üzerinden ulaşabilmek için öncelikle <a href="https://www.facebook.com/RBarut33Web" target="_blank" rel="noopener">sayfamızı takip ediyor</a> olmanız gerekmektedir.</div>
  </div>
</div>
<p class="rb-hata-not" style="font-size:13px;opacity:.8;text-align:center"></p>

<script>
(function () {
  var box = document.querySelector('.rb-hata-bildir');
  if (!box) return;
  var bolum = box.getAttribute('data-bolum') || 'Bilinmeyen bölüm';
  var neden = box.getAttribute('data-neden') || 'bilinmiyor';
  var from = box.getAttribute('data-from') || document.referrer || location.href;
  var zaman = new Date().toLocaleString('tr-TR');
  var metin = 'RBarut33 hata bildirimi\n' +
    'Bölüm: ' + bolum + '\n' +
    'Sebep kodu: ' + neden + '\n' +
    'Sayfa: ' + from + '\n' +
    'Zaman: ' + zaman + '\n' +
    'Tarayıcı: ' + navigator.userAgent + '\n';
  var note = document.querySelector('.rb-hata-not');
  function say(t) { if (note) note.textContent = t; }
  box.querySelector('.rb-hata-mail').addEventListener('click', function () {
    var konu = 'RBarut33 hata bildirimi: ' + bolum;
    location.href = 'mailto:RBarut33@gmail.com?subject=' + encodeURIComponent(konu) + '&body=' + encodeURIComponent(metin);
  });
  box.querySelector('.rb-hata-msj').addEventListener('click', function () {
    var yeni = function () { window.open('https://m.me/RBarut33Web', '_blank', 'noopener'); };
    if (navigator.clipboard && navigator.clipboard.writeText) {
      navigator.clipboard.writeText(metin).then(function () { say('Bildirim metni kopyalandı. Messenger açılınca yapıştırıp gönderin.'); yeni(); }, function () { say('Metin kopyalanamadı. Aşağıdakini elle kopyalayıp gönderin: ' + metin); yeni(); });
    } else { say(metin); yeni(); }
  });
})();
</script>

<?php
/**
 * RBarut33 WordPress sistem katmanı.
 * Bakım modu, eski adres yönlendirmeleri ve hata/onarım davranışları temadan bağımsız çalışır.
 */
if (!defined('ABSPATH')) { exit; }

// Eski yönlendirme eklentisi artık RBarut33 sistem özelliğine taşındı.
// Güncelleme alan mevcut sitelerde eski dosyayı da kaldırarak çift yönlendirmeyi önle.
$rb33_legacy_redirect = WP_PLUGIN_DIR . '/rbarut33-redirect-panel/rbarut33-redirect-panel.php';
if (is_file($rb33_legacy_redirect)) {
    @unlink($rb33_legacy_redirect);
    @rmdir(dirname($rb33_legacy_redirect));
}
require_once __DIR__ . '/rbarut33-system/maintenance.php';
require_once __DIR__ . '/rbarut33-system/fonts.php';
require_once __DIR__ . '/rbarut33-dosya.php';
require_once __DIR__ . '/rbarut33-system/legacy-redirect.php';
require_once __DIR__ . '/rbarut33-github-updater.php';

/* Aç/kapat seçenekleri yalnızca açıkça true/1/on değerlerinde etkin kabul edilir.
   Eski veritabanında kalmış "false" metni PHP tarafından yanlışlıkla true sayılmaz. */
function rbarut33_feature_enabled($value) {
    if (is_bool($value)) return $value;
    if (is_int($value) || is_float($value)) return (int) $value === 1;
    return in_array(strtolower(trim((string) $value)), array('1', 'true', 'yes', 'on'), true);
}

/* Yönlendirme ayarları: mevcut RBarut33 geçiş tasarımıyla birlikte yönetilir. */
function rbarut33_redirect_admin_save() {
    if (!is_admin() || !current_user_can('manage_options') || empty($_POST['rb33_save_redirect'])) return;
    check_admin_referer('rb33_save_redirect_action');
    $enabled = !empty($_POST['rbmu_yon_acik']);
    $address = isset($_POST['rbmu_yon_adres']) ? esc_url_raw(trim(wp_unslash($_POST['rbmu_yon_adres']))) : '';
    if ($enabled && ($address === '' || !preg_match('~^https?://~i', $address))) {
        add_settings_error('rb33_redirect', 'rb33_redirect_invalid', 'Yönlendirmeyi açmak için http:// veya https:// ile başlayan geçerli bir yeni site adresi girin.', 'error');
        return;
    }
    $target_host = strtolower(preg_replace('/^www\\./i', '', (string) wp_parse_url($address, PHP_URL_HOST)));
    $current_host = strtolower(preg_replace('/^www\\./i', '', (string) wp_parse_url(home_url(), PHP_URL_HOST)));
    if ($enabled && $target_host !== '' && $target_host === $current_host) {
        add_settings_error('rb33_redirect', 'rb33_redirect_same_host', 'Yeni site adresi mevcut sitenin alan adıyla aynı. Yönlendirme için yeni sitenin farklı alan adını girin.', 'error');
        return;
    }
    update_option('rbmu_yon_adres', $address);
    update_option('rbmu_yon_acik', $enabled);
    // Durum zaten açık olsa ve update_option kancası çalışmasa bile çakışmayı gider.
    if ($enabled && rbarut33_feature_enabled(get_option('rb_bakim_acik', false))) {
        update_option('rb_bakim_acik', false);
    }
    foreach (array('micup', 'facebook', 'x', 'email') as $key) {
        $value = trim((string) wp_unslash($_POST['rb_yon_sosyal_' . $key] ?? ''));
        update_option('rb_yon_sosyal_' . $key, $value === '' ? '' : esc_url_raw($value));
    }
    set_transient('rb33_redirect_saved_' . get_current_user_id(), 1, MINUTE_IN_SECONDS);
    wp_safe_redirect(admin_url('options-general.php?page=rb33-redirect'));
    exit;
}
add_action('admin_init', 'rbarut33_redirect_admin_save');

function rbarut33_redirect_admin_page() {
    if (!current_user_can('manage_options')) return;
    $enabled = rbarut33_feature_enabled(get_option('rbmu_yon_acik', false));
    $address = (string) get_option('rbmu_yon_adres', 'https://rbarut33.wordpress.com');
    $social_defaults = array(
        'micup' => 'https://micup.gg/invite/NZVBy1Vz',
        'facebook' => 'https://www.facebook.com/RBarut33Web',
        'x' => 'https://x.com/RBarut33',
        'email' => 'mailto:rbarut33@gmail.com',
    );
    $social = array();
    foreach ($social_defaults as $key => $default) {
        $legacy = get_option('rb_bakim_sosyal_' . $key, $default);
        $social[$key] = (string) get_option('rb_yon_sosyal_' . $key, $legacy);
    }
    ?>
    <div class="wrap">
        <h1>Yönlendirme</h1>
        <p>Ziyaretçilere mevcut RBarut33 otomatik yönlendirme tasarımı gösterilir. Geri sayım tamamlandığında yeni adrese geçilir; ziyaretçi isterse bağlantıya kendisi de dokunabilir.</p>
        <?php settings_errors('rb33_redirect'); ?>
        <?php if (get_transient('rb33_redirect_saved_' . get_current_user_id())) : delete_transient('rb33_redirect_saved_' . get_current_user_id()); ?><div class="notice notice-success is-dismissible"><p>Yönlendirme ayarları kaydedildi.</p></div><?php endif; ?>
        <form method="post">
            <?php wp_nonce_field('rb33_save_redirect_action'); ?>
            <table class="form-table" role="presentation">
                <tr><th scope="row">Yönlendirme durumu</th><td><label><input type="checkbox" name="rbmu_yon_acik" value="1" <?php checked($enabled); ?>> Yönlendirmeyi etkinleştir</label></td></tr>
                <tr><th scope="row"><label for="rbmu_yon_adres">Yeni site adresi</label></th><td><input class="regular-text" type="url" id="rbmu_yon_adres" name="rbmu_yon_adres" value="<?php echo esc_attr($address); ?>" placeholder="https://yenisite.com"></td></tr>
                <tr><th scope="row"><label for="rb_yon_sosyal_micup">MicUp bağlantısı</label></th><td><input class="regular-text" type="url" id="rb_yon_sosyal_micup" name="rb_yon_sosyal_micup" value="<?php echo esc_attr($social['micup']); ?>"></td></tr>
                <tr><th scope="row"><label for="rb_yon_sosyal_facebook">Facebook bağlantısı</label></th><td><input class="regular-text" type="url" id="rb_yon_sosyal_facebook" name="rb_yon_sosyal_facebook" value="<?php echo esc_attr($social['facebook']); ?>"></td></tr>
                <tr><th scope="row"><label for="rb_yon_sosyal_x">X bağlantısı</label></th><td><input class="regular-text" type="url" id="rb_yon_sosyal_x" name="rb_yon_sosyal_x" value="<?php echo esc_attr($social['x']); ?>"></td></tr>
                <tr><th scope="row"><label for="rb_yon_sosyal_email">E-posta bağlantısı</label></th><td><input class="regular-text" type="text" id="rb_yon_sosyal_email" name="rb_yon_sosyal_email" value="<?php echo esc_attr($social['email']); ?>"><p class="description">E-posta için mailto:adres@ornek.com biçimini kullanabilirsiniz.</p></td></tr>
            </table>
            <?php submit_button('Yönlendirme ayarlarını kaydet', 'primary', 'rb33_save_redirect'); ?>
        </form>

        <details class="rb33-template-guide" style="margin:22px 0;background:#fff;border:1px solid #dcdcde;border-left:4px solid #800020;border-radius:5px;padding:16px 18px;max-width:1000px">
            <summary style="cursor:pointer;font-size:16px;font-weight:700;color:#800020">Kendi Tasarımını Hazırla – HTML Tasarım Rehberi</summary>
            <div style="padding-top:12px;line-height:1.65">
                <p>Yönlendirme ekranını kendi renklerin, yazıların, görsellerin ve sayfa düzeninle tasarlayabilirsin. Bir HTML düzenleyicide yeni bir <code>.html</code> dosyası oluşturabilir, aşağıdaki örneği başlangıç noktası olarak kullanabilir ve kodların üzerine kendi tasarımını yazabilirsin. Bu örnek, özel HTML yükleme alanında kullanılacak şablon yapısını gösterir.</p>
                <h3>Örnek HTML tasarımı</h3>
                <p>Aşağıdaki örneği kopyalayıp bir HTML dosyasına yapıştırabilir, CSS bölümünü değiştirerek görünümü kendine göre tasarlayabilirsin.</p>
                <?php $rb33_redirect_example = <<<'HTML'
<!DOCTYPE html>
<html lang="tr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex,nofollow">
  <title>{{TITLE}}</title>
  <style>
    * { box-sizing: border-box; }
    body {
      margin: 0; min-height: 100vh; padding: 24px;
      display: grid; place-items: center;
      background: #FAF3E0; color: #33251f;
      font-family: Georgia, "Times New Roman", serif;
    }
    .card {
      width: min(680px, 100%); padding: 36px 24px;
      text-align: center; background: #fffaf0;
      border: 1px solid #d8c5a5; border-top: 7px solid #800020;
      border-radius: 14px; box-shadow: 0 12px 35px #40201020;
    }
    h1 { color: #800020; }
    .go {
      display: inline-block; margin: 20px 0; padding: 13px 24px;
      border-radius: 30px; background: #800020; color: white;
      text-decoration: none; font-weight: bold;
    }
    .social { display: flex; flex-wrap: wrap; justify-content: center; gap: 14px; }
    .social a { color: #006400; }
    @media (max-width: 520px) { .card { padding: 26px 16px; } }
  </style>
</head>
<body>
  <main class="card">
    <img src="{{LOGO_URL}}" alt="Site logosu" style="max-width:180px;max-height:90px">
    <h1>{{TITLE}}</h1>
    <p>{{MESSAGE}}</p>
    <p>Yeni adrese geçiş için kalan süre:</p>
    <strong id="rb-countdown">{{COUNTDOWN}}</strong>
    <p><a class="go" href="{{TARGET_URL}}">Yeni web sitesine git</a></p>
    <nav class="social" aria-label="Sosyal bağlantılar">{{SOCIAL_LINKS}}</nav>
    <small>© {{YEAR}} RBarut33</small>
  </main>
</body>
</html>
HTML;
                ?>
                <textarea readonly rows="25" class="large-text code" id="rb33-redirect-example" style="font-family:Consolas,monospace;font-size:12px;white-space:pre;max-width:100%;"><?php echo esc_textarea($rb33_redirect_example); ?></textarea>
                <p><button type="button" class="button" id="rb33-copy-redirect-example">Örnek kodu kopyala</button></p>
                <h3>Kullanabileceğin özel kodlar</h3>
                <table class="widefat striped" style="max-width:850px">
                    <thead><tr><th>Kod</th><th>Görevi</th></tr></thead>
                    <tbody>
                        <tr><td><code>{{TITLE}}</code></td><td>Yönlendirme ekranının başlığı.</td></tr>
                        <tr><td><code>{{MESSAGE}}</code></td><td>Bilgilendirme metni.</td></tr>
                        <tr><td><code>{{LOGO_URL}}</code></td><td>WordPress'te tanımlı site logosunun adresi.</td></tr>
                        <tr><td><code>{{TARGET_URL}}</code></td><td>Sayfanın yönlendirileceği, eski sayfa yolunu da koruyan tam hedef adres.</td></tr>
                        <tr><td><code>{{COUNTDOWN}}</code></td><td>Geri sayımın başlangıç değeri. Sayısal alanı <code>id="rb-countdown"</code> ile kullan.</td></tr>
                        <tr><td><code>{{SOCIAL_LINKS}}</code></td><td>Panelde tanımlı sosyal medya ve e-posta bağlantıları.</td></tr>
                        <tr><td><code>{{YEAR}}</code></td><td>Geçerli yıl.</td></tr>
                    </tbody>
                </table>
                <h3>Tasarım hazırlarken dikkat et</h3>
                <ul>
                    <li>Dosyayı <strong>.html</strong> uzantısıyla kaydet ve karakter kodlamasını <strong>UTF-8</strong> seç.</li>
                    <li><code>&lt;meta name="viewport" content="width=device-width, initial-scale=1"&gt;</code> satırını koru; böylece tasarım telefon ve tablet ekranlarına uyum sağlayabilir.</li>
                    <li>Başlık, açıklama, logo ve hedef bağlantı için yukarıdaki yer tutucuları aynen yaz; süslü parantezleri veya kod adlarını değiştirme.</li>
                    <li>Manuel geçiş bağlantısında <code>href="{{TARGET_URL}}"</code> kullan. Böylece ziyaretçi beklemeden yeni adrese geçebilir.</li>
                    <li>Geri sayımın görüneceği yerde <code>&lt;span id="rb-countdown"&gt;{{COUNTDOWN}}&lt;/span&gt;</code> kullan.</li>
                    <li>Renk, yazı tipi, kenarlık, arka plan, animasyon ve yerleşimi CSS ile dilediğin gibi değiştirebilirsin.</li>
                    <li>Harici görsel veya yazı tipi kullanırsan bunların herkese açık HTTPS adresinden erişilebilir olduğundan emin ol.</li>
                    <li>Önizleme ekranında otomatik yönlendirme yapılmamalı; gerçek ziyaretçi ekranında geri sayım sonunda yönlendirme gerçekleşmelidir.</li>
                </ul>
                <p><strong>Not:</strong> HTML dosyasına PHP kodu ekleme. Tasarımın çalışması için yer tutucu adlarını aynen koru. Yükleme ve önizleme alanı, özel tasarım dosyasını kullanacak şekilde yapılandırıldığında bu kodlar sistem tarafından doldurulur; dosyanın içine ayrıca yönlendirme betiği yazman gerekmez.</p>
            </div>
        </details>
        <script>
        (function(){
            var button=document.getElementById('rb33-copy-redirect-example');
            var area=document.getElementById('rb33-redirect-example');
            if(!button||!area)return;
            button.addEventListener('click',function(){
                area.focus();area.select();area.setSelectionRange(0,area.value.length);
                if(navigator.clipboard&&window.isSecureContext){
                    navigator.clipboard.writeText(area.value).then(function(){button.textContent='Kod kopyalandı';},function(){document.execCommand('copy');button.textContent='Kod kopyalandı';});
                }else{document.execCommand('copy');button.textContent='Kod kopyalandı';}
                window.setTimeout(function(){button.textContent='Örnek kodu kopyala';},1800);
            });
        })();
        </script>
        <p><strong>Mevcut durum:</strong> <?php echo $enabled && $address ? 'Yönlendirme açık' : 'Yönlendirme kapalı'; ?></p>
        <p><a class="button" href="<?php echo esc_url(add_query_arg('rbtest', 'yonlendirme', home_url('/'))); ?>" target="_blank" rel="noopener">Yönlendirme tasarımını önizle</a></p>
    </div>
    <?php
}
add_action('admin_menu', function () {
    add_options_page('Yönlendirme', 'Yönlendirme', 'manage_options', 'rb33-redirect', 'rbarut33_redirect_admin_page');
}, 25);

require_once __DIR__ . '/rbarut33-system/redirect-page.php';

/* Tema/eklenti kaynaklı kritik PHP hatalarında sonraki ziyaretler bakım ekranına alınır.
   Yönlendirme açıksa bakım yerine yönlendirme tasarımı korunur. */
register_shutdown_function(function () {
    $last = error_get_last();
    if (!$last || !in_array((int) $last['type'], array(E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR), true)) return;
    if (function_exists('rbarut33_feature_enabled') && rbarut33_feature_enabled(get_option('rbmu_yon_acik', false))) {
        update_option('rb_bakim_acik', false);
        return;
    }
    update_option('rb_bakim_acik', true);
});

function rbarut33_error_help_links() {
    return array(
        'Ana sayfaya dön' => home_url('/'),
        'WordPress yönetimi' => is_user_logged_in() && current_user_can('manage_options') ? admin_url() : wp_login_url(),
        'Siteyi ara' => home_url('/?s='),
        'WordPress yardım' => 'https://wordpress.org/support/',
        'RBarut33 destek' => 'mailto:RBarut33@gmail.com',
    );
}

function rbarut33_wp_help_for_error($status) {
    $help = array(
        404 => array('WordPress 404 hatası nedir ve nasıl çözülür?', 'https://wordpress.org/documentation/article/404-errors/'),
        403 => array('WordPress erişim ve izin hataları', 'https://wordpress.org/documentation/article/changing-file-permissions/'),
        500 => array('WordPress 500 Internal Server Error nasıl çözülür?', 'https://wordpress.org/documentation/article/common-wordpress-errors/#internal-server-error'),
        503 => array('WordPress bakım modu ve siteye erişim sorunları', 'https://wordpress.org/documentation/article/common-wordpress-errors/'),
    );
    return isset($help[(int) $status]) ? $help[(int) $status] : array('WordPress hata giderme ve sorun çözme rehberi', 'https://wordpress.org/documentation/article/debugging-in-wordpress/');
}

function rbarut33_error_screen($status, $title, $reason, $details = array()) {
    if ((int) $status >= 500 && !is_admin()) {
        if (function_exists('rbarut33_feature_enabled') && rbarut33_feature_enabled(get_option('rbmu_yon_acik', false))) {
            update_option('rb_bakim_acik', false);
        } else {
            update_option('rb_bakim_acik', true);
        }
    }
    status_header((int) $status);
    nocache_headers();
    $request = isset($_SERVER['REQUEST_URI']) ? (string) $_SERVER['REQUEST_URI'] : '/';
    $wp_help = rbarut33_wp_help_for_error($status);
    $prompt = "Bu WordPress sitesinde bir hata oluştu. Lütfen aşağıdaki bilgileri inceleyip sorunun kaynağını ve çözüm adımlarını açıkla.\n\nHata kodu: " . (int) $status . "\nHata başlığı: " . wp_strip_all_tags((string) $title) . "\nAçıklama: " . wp_strip_all_tags((string) $reason) . "\nİstenen adres: " . $request . "\nOlası nedenler: " . implode('; ', array_map('wp_strip_all_tags', (array) $details)) . "\n\nLütfen sorunu WordPress çekirdeği, tema, eklenti, PHP sürümü, sunucu/hosting kaynakları, DNS, SSL sertifikası, ağ bağlantısı ve dosya izinleri açısından ayrı ayrı değerlendir; hangi logların ve ayarların kontrol edilmesi gerektiğini ve çözüm adımlarını sırala.";
    ?><!doctype html><html lang="tr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><title><?php echo esc_html($title); ?> - RBarut33</title><style>
    :root{--bordo:#800020;--yesil:#006400;--krem:#faf3e0;--kahve:#3e2723;--cizgi:#d2b48c}*{box-sizing:border-box}body{margin:0;min-height:100vh;background:linear-gradient(135deg,var(--krem),#e8c98a);color:var(--kahve);font-family:Georgia,'Times New Roman',serif;padding:28px 16px}.wrap{width:min(900px,100%);margin:auto}.card{background:rgba(250,243,224,.97);border:1px solid var(--cizgi);border-top:9px solid var(--bordo);border-radius:8px;padding:36px 30px;box-shadow:0 15px 40px rgba(62,39,35,.22)}.brand{color:var(--bordo);font-weight:700;letter-spacing:2px;text-align:center;font-size:14px}.logo{display:block;max-width:260px;max-height:120px;margin:0 auto 18px;object-fit:contain}.rule{height:2px;background:linear-gradient(90deg,transparent,var(--bordo),transparent);margin:18px 0 24px}h1{color:var(--bordo);text-align:center;font-size:clamp(27px,5vw,42px);margin:0 0 10px}.reason{text-align:center;font-size:18px;line-height:1.7;margin:0 auto 22px;max-width:720px}.box{border:1px solid var(--cizgi);background:rgba(255,255,255,.45);padding:18px 22px;border-radius:6px;margin:18px 0}.box h2{color:var(--bordo);font-size:20px;margin:0 0 10px}.box li{line-height:1.65;margin:5px 0}.links{display:flex;flex-wrap:wrap;gap:10px;justify-content:center;margin-top:22px}.links a{background:var(--bordo);color:#fff;padding:11px 16px;border-radius:5px;text-decoration:none;font-weight:700}.links a:hover{background:var(--yesil)}.meta{text-align:center;color:#6d5b52;font-size:13px;margin-top:22px;word-break:break-word}</style></head><body><main class="wrap"><section class="card"><img class="logo" src="<?php echo esc_attr((string) get_option('rbarut33_site_logo_url', '')); ?>" alt="RBarut33 logosu"><div class="brand">RBARUT33 WORDPRESS SİSTEMİ</div><div class="rule"></div><h1><?php echo esc_html($title); ?></h1><p class="reason"><?php echo esc_html($reason); ?></p><?php if ($details) : ?><div class="box"><h2>Olası nedenler</h2><ul><?php foreach ($details as $detail) : ?><li><?php echo esc_html($detail); ?></li><?php endforeach; ?></ul></div><?php endif; ?><div class="box"><h2>Yapay zekâya gönderilecek hata açıklaması</h2><p>Bu metni kopyalayıp yapay zekâya gönderebilir veya kendiniz okuyabilirsiniz:</p><textarea id="rb33-error-prompt" readonly style="width:100%;min-height:170px;box-sizing:border-box;padding:12px;border:1px solid var(--cizgi);border-radius:5px;background:#fffaf0;color:var(--kahve);font:14px/1.55 Georgia,serif"><?php echo esc_textarea($prompt); ?></textarea><button type="button" id="rb33-copy-prompt" style="margin-top:10px;padding:10px 16px;border:0;border-radius:5px;background:var(--bordo);color:#fff;font-weight:700;cursor:pointer">Hata açıklamasını kopyala</button><script>(function(){var b=document.getElementById('rb33-copy-prompt'),t=document.getElementById('rb33-error-prompt');if(!b||!t)return;b.addEventListener('click',function(){t.select();if(navigator.clipboard){navigator.clipboard.writeText(t.value).then(function(){b.textContent='Kopyalandı';setTimeout(function(){b.textContent='Hata açıklamasını kopyala'},1800)})}else{document.execCommand('copy');b.textContent='Kopyalandı'}})})();</script></div><div class="box"><h2>WordPress’in resmi yardım konusu</h2><p>Bu hatanın nedenlerini ve çözüm adımlarını WordPress’in kendi yardım konusu açıklıyor:</p><p><a href="<?php echo esc_url($wp_help[1]); ?>" target="_blank" rel="noopener"><?php echo esc_html($wp_help[0]); ?></a></p></div><div class="box"><h2>Ne yapabilirsiniz?</h2><p>Adresi kontrol edip sayfayı yenileyebilirsiniz. Sorun devam ederse yukarıdaki WordPress yardım konusunu inceleyin. Yöneticiyseniz WordPress yönetiminden ilgili ayarları inceleyebilirsiniz.</p></div><nav class="links" aria-label="Yardım bağlantıları"><?php foreach (rbarut33_error_help_links() as $label => $url) : ?><a href="<?php echo esc_url($url); ?>"><?php echo esc_html($label); ?></a><?php endforeach; ?></nav><p class="meta">Hata kodu: <?php echo (int) $status; ?> · İstenen adres: <?php echo esc_html($request); ?></p></section></main></body></html><?php
    exit;
}

function rbarut33_system_404_screen() {
    if (is_admin() || wp_doing_ajax() || (defined('REST_REQUEST') && REST_REQUEST) || !is_404()) {
        return;
    }
    rbarut33_error_screen(404, 'Sayfa bulunamadı', 'Aradığınız sayfa bulunamadı veya bağlantı değişmiş olabilir.', array(
        'Adres yanlış yazılmış olabilir.',
        'İçerik taşınmış, kaldırılmış ya da henüz yayımlanmamış olabilir.',
        'Eski bir bağlantı kullanıyorsanız ana sayfadan arama yapmayı deneyin.',
    ));
}
add_action('template_redirect', 'rbarut33_system_404_screen', 100);


function rbarut33_wp_die_handler($message, $title = '', $args = array()) {
    if (is_admin() && !wp_doing_ajax()) {
        _default_wp_die_handler($message, $title, $args);
        return;
    }
    $status = isset($args['response']) && is_numeric($args['response']) ? (int) $args['response'] : 500;
    $clean = wp_strip_all_tags((string) $message);
    rbarut33_error_screen($status, $title ? wp_strip_all_tags($title) : 'WordPress sistem hatası', $clean ?: 'WordPress beklenmeyen bir hata ile karşılaştı.', array(
        'Eklenti veya tema kodunda uyumsuzluk olabilir.',
        'Sunucu, hosting, PHP sürümü, bellek sınırı veya dosya izinleri sorun çıkarıyor olabilir.',
        'WordPress’in bu hata için verdiği resmi yardım konusunu inceleyin; DNS, SSL veya hosting şüphesi varsa hosting sağlayıcınızın hata kayıtlarını da kontrol edin.',
    ));
}
add_filter('wp_die_handler', 'rbarut33_wp_die_handler');

/* ---------- RBarut33 sistem ayarları: MCP, arama doğrulama ve yönetim görünümü ---------- */
function rbarut33_system_defaults() {
    return array(
        'google_verification' => '',
        'yandex_verification' => '',
        'bing_verification' => '',
        'mcp_endpoint' => '',
        'mcp_enabled' => false,
        'mcp_token' => '',
        'mcp_permissions' => "site.read\ncontent.read",
    );
}
function rbarut33_system_settings() {
    return wp_parse_args((array) get_option('rbarut33_system_settings', array()), rbarut33_system_defaults());
}
function rbarut33_system_sanitize($input) {
    $d = rbarut33_system_defaults();
    $input = is_array($input) ? $input : array();
    $previous = rbarut33_system_settings();
    $enabled = !empty($input['mcp_enabled']);
    $token = sanitize_text_field($input['mcp_token'] ?? '');
    // Boş bırakılan anahtar korunur; ilk etkinleştirmede güvenli anahtar otomatik üretilir.
    if ($token === '') {
        $token = (string) ($previous['mcp_token'] ?? '');
        if ($enabled && $token === '') $token = wp_generate_password(48, false, false);
    }
    return array(
        'google_verification' => sanitize_text_field($input['google_verification'] ?? $d['google_verification']),
        'yandex_verification' => sanitize_text_field($input['yandex_verification'] ?? $d['yandex_verification']),
        'bing_verification' => sanitize_text_field($input['bing_verification'] ?? $d['bing_verification']),
        'mcp_endpoint' => esc_url_raw($input['mcp_endpoint'] ?? $d['mcp_endpoint']),
        'mcp_enabled' => $enabled && $token !== '',
        'mcp_token' => $token,
        'mcp_permissions' => implode("\n", rbarut33_mcp_permissions_array($input['mcp_permissions'] ?? $d['mcp_permissions'])),
    );
}
function rbarut33_system_settings_register() {
    register_setting('rbarut33_system_group', 'rbarut33_system_settings', array('sanitize_callback' => 'rbarut33_system_sanitize'));
}
add_action('admin_init', 'rbarut33_system_settings_register');
function rbarut33_mcp_connection_card($title, $description, $value, $button = 'Yapılandırmayı kopyala', $connect_url = '') {
    ?><section class="rb33-mcp-card"><h3><?php echo esc_html($title); ?></h3><p><?php echo esc_html($description); ?></p><div class="rbarut33-mcp-connect-form"><textarea class="rbarut33-mcp-copy" readonly><?php echo esc_textarea($value); ?></textarea><p><?php if ($connect_url) : ?><a class="button button-primary rbarut33-mcp-copy-button" href="<?php echo esc_url($connect_url); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html($button); ?></a><?php else : ?><button type="button" class="button button-primary rbarut33-mcp-copy-button"><?php echo esc_html($button); ?></button><?php endif; ?><span class="rbarut33-mcp-copied" aria-live="polite"></span></p></div></section><?php
}
/* Tek MCP bağlantı arayüzü aşağıda, RBarut33 Sistem ekranında gösterilir. */
function rbarut33_mcp_connection_section() {
    if (!current_user_can('manage_options')) return;
    $settings = rbarut33_system_settings();
    $endpoint = rest_url('rbarut33/v1/mcp');
    $token = (string) $settings['mcp_token'];
    $bearer = 'Bearer ' . $token;
    $generic = wp_json_encode(array('mcpServers' => array('RBarut33' => array('url' => $endpoint))), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    $gemini = wp_json_encode(array('mcpServers' => array('RBarut33' => array('httpUrl' => $endpoint, 'headers' => array('Authorization' => $bearer)))), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    $claude = "MCP Server URL\n" . $endpoint;
    $openai = "MCP Server URL: " . $endpoint . "\nAuthentication: OAuth 2.1 (automatic discovery)";
    ?>
    <section class="rb33-mcp-connections">
      <h2>Bağlantı seçenekleri</h2>
      <p>Bu alandan MCP bağlantı seçeneklerini yönetebilirsiniz. Claude ve ChatGPT düğmeleri kendi sayfalarını yeni sekmede açar; mevcut WordPress yönetim sayfanız açık kalır. Bağlantı bilgileri de aynı anda kopyalanır.</p>
      <div class="rb33-mcp-status">
        <p><strong>MCP sunucu adresi:</strong> <code><?php echo esc_html($endpoint); ?></code></p>
        <p><strong>OAuth keşif adresleri:</strong> <code><?php echo esc_html(home_url('/.well-known/oauth-protected-resource')); ?></code> · <code><?php echo esc_html(home_url('/.well-known/oauth-authorization-server')); ?></code></p>
        <p><strong>Durum:</strong> <?php echo !empty($settings['mcp_enabled']) && $token !== '' ? '<span class="rb33-mcp-on">Etkin</span>' : '<span class="rb33-mcp-off">Kapalı</span>'; ?></p>
<p class="description">Etkinleştirme ve kapatma işlemi yukarıdaki MCP ayarından yapılır.</p>
      </div>
      <?php
      rbarut33_mcp_connection_card('Claude', 'Claude bağlantı ayarlarını yeni sekmede açar; MCP sunucu adresini kopyalar.', $claude, 'Claude ile bağlan', 'https://claude.ai/settings/connectors');
      rbarut33_mcp_connection_card('ChatGPT / OpenAI', 'OpenAI özel MCP bağlantı rehberini yeni sekmede açar; sunucu adresini kopyalar.', $openai, 'ChatGPT ile bağlan', 'https://help.openai.com/en/articles/12584461-connecting-custom-mcp-servers-in-chatgpt');
      rbarut33_mcp_connection_card('Gemini CLI', 'Yerel settings.json yapılandırması için eski Bearer yöntemiyle uyumlu hazır ayar.', $gemini);
      rbarut33_mcp_connection_card('OAuth destekli diğer MCP istemcileri', 'OAuth keşfini destekleyen istemciler için sunucu adresi yapılandırması.', $generic);
      ?>
      <p class="description">WordPress’in kendi “Bağlayıcılar” ekranı farklıdır: WordPress’i harici yapay zekâ servislerine bağlar. MCP ise harici yapay zekâların bu siteye erişmesini sağlar. Bu nedenle iki özellik birleştirilmez; RBarut33 tarafında ayar ve bağlantı seçenekleri artık bu tek alandadır.</p>
      <p class="description">OAuth uyumlu istemcilerde izin ekranı açılır. WordPress yönetici onayı olmadan erişim belirteci verilmez.</p>
    </section>
    <style>
      .rb33-mcp-connections{margin:24px 0;padding:22px;background:#faf3e0;border:1px solid #d2b48c;border-top:5px solid #800020;color:#33251f}
      .rb33-mcp-connections h2,.rb33-mcp-card h3{color:#800020;margin-top:0}
      .rb33-mcp-status,.rb33-mcp-card{margin:14px 0;padding:16px;background:#fffaf0;border:1px solid rgba(128,0,32,.28)}
      .rb33-mcp-on{color:#006400;font-weight:bold}.rb33-mcp-off{color:#800020;font-weight:bold}
      .rb33-mcp-card textarea{display:block;width:100%;min-height:88px;box-sizing:border-box;padding:10px;background:#fffdf6;border:1px solid #d2b48c;color:#33251f}
      .rb33-mcp-card .rbarut33-mcp-copied{margin-left:10px;color:#006400}
      .rb33-mcp-card .button-primary,.rb33-mcp-status .button-primary{background:#800020;border-color:#800020;color:#fff}
      .rb33-mcp-card .button-primary:hover,.rb33-mcp-status .button-primary:hover{background:#006400;border-color:#006400;color:#fff}
    </style>
    <script>
    (function(){
      function copy(button){
        var form=button.closest('.rbarut33-mcp-connect-form'); if(!form)return;
        var area=form.querySelector('.rbarut33-mcp-copy'), note=form.querySelector('.rbarut33-mcp-copied');
        var done=function(){if(note){note.textContent='Bağlantı bilgileri kopyalandı';window.setTimeout(function(){note.textContent='';},2200);}};
        if(navigator.clipboard&&window.isSecureContext){navigator.clipboard.writeText(area.value).then(done).catch(function(){area.select();document.execCommand('copy');done();});}
        else{area.select();document.execCommand('copy');done();}
      }
      document.querySelectorAll('.rbarut33-mcp-copy-button').forEach(function(button){button.addEventListener('click',function(){copy(button);});});
    })();
    </script>
    <?php
}
function rbarut33_mcp_toggle_handler() {
    if (!current_user_can('manage_options')) wp_die('Bu işlem için yönetici yetkisi gereklidir.', 'Yetki gerekli', array('response'=>403));
    check_admin_referer('rb33_toggle_mcp_action');
    $enabled = isset($_POST['enabled']) && '1' === (string) wp_unslash($_POST['enabled']);
    $settings = rbarut33_system_settings();
    if ($enabled) {
        if (empty($settings['mcp_token'])) $settings['mcp_token'] = wp_generate_password(48, false, false);
        if (empty($settings['mcp_permissions'])) $settings['mcp_permissions'] = "site.read\ncontent.read";
    }
    $settings['mcp_enabled'] = $enabled && !empty($settings['mcp_token']);
    update_option('rbarut33_system_settings', $settings, false);
    wp_safe_redirect(add_query_arg(array('page'=>'rbarut33-system','rb33_mcp_status'=>$settings['mcp_enabled']?'enabled':'disabled'),admin_url('options-general.php')));
    exit;
}
add_action('admin_post_rb33_toggle_mcp','rbarut33_mcp_toggle_handler');

function rbarut33_setup_password_reset() {
    if (!is_admin() || !current_user_can('manage_options') || empty($_POST['rb33_reset_setup_password'])) return;
    check_admin_referer('rb33_reset_setup_password_action');
    $new = trim((string) ($_POST['rb33_new_setup_password'] ?? ''));
    if (strlen($new) < 8) { add_settings_error('rbarut33_system', 'rb33_password_short', 'Yeni kurulum şifresi en az 8 karakter olmalı.', 'error'); return; }
    $file = ABSPATH . '.rb33-owner-auth';
    $old = file_exists($file) ? json_decode((string) @file_get_contents($file), true) : array();
    if (!is_array($old)) $old = array();
    $old['hash'] = password_hash($new, PASSWORD_DEFAULT);
    $old['changed'] = true;
    if (!isset($old['auto_remove'])) $old['auto_remove'] = false;
    @file_put_contents($file, json_encode($old), LOCK_EX);
    @chmod($file, 0600);
    add_settings_error('rbarut33_system', 'rb33_password_reset', 'Kurulum erişim şifresi güncellendi.', 'updated');
}
add_action('admin_init', 'rbarut33_setup_password_reset');
function rbarut33_system_settings_menu() {
    // MCP, WordPress'in kendi Bağlayıcılar ekranıyla aynı ayar grubunda ve hemen yanında görünür.
    add_options_page('MCP Bağlantısı', 'MCP Bağlantısı', 'manage_options', 'rbarut33-system', 'rbarut33_system_settings_page');
    add_action('admin_menu', 'rbarut33_reorder_connection_settings', 999);
}
add_action('admin_menu', 'rbarut33_system_settings_menu', 20);
function rbarut33_reorder_connection_settings() {
    global $submenu;
    $parent = 'options-general.php';
    if (empty($submenu[$parent]) || !is_array($submenu[$parent])) return;
    $connector = $mcp = null;
    foreach ($submenu[$parent] as $index => $item) {
        $label = wp_strip_all_tags((string)($item[0] ?? ''));
        if (mb_strtolower($label, 'UTF-8') === 'bağlayıcılar') { $connector = $item; unset($submenu[$parent][$index]); }
        if (($item[2] ?? '') === 'rbarut33-system') { $mcp = $item; unset($submenu[$parent][$index]); }
    }
    if ($connector !== null || $mcp !== null) {
        $ordered = array();
        foreach ($submenu[$parent] as $item) $ordered[] = $item;
        if ($connector !== null) $ordered[] = $connector;
        if ($mcp !== null) $ordered[] = $mcp;
        $submenu[$parent] = $ordered;
    }
}
function rbarut33_mcp_permission_catalog() {
    return array(
        'site.read' => 'Site bilgilerini oku',
        'content.read' => 'Yazı ve sayfaları oku',
        'content.write' => 'Yazı ve sayfa oluştur/düzenle',
        'media.read' => 'Medya listesini oku',
        'users.read' => 'Kullanıcı listesini oku',
        'settings.read' => 'Sistem ayarlarını oku',
    );
}
function rbarut33_mcp_permissions_array($value) {
    $items = is_array($value) ? $value : preg_split('/\r?\n/', (string) $value);
    $items = array_map(function ($item) { return trim((string) $item); }, (array) $items);
    return array_values(array_intersect(array_keys(rbarut33_mcp_permission_catalog()), $items));
}
function rbarut33_mcp_permission_allowed($permission) {
    $current = rbarut33_mcp_permissions_array(rbarut33_system_settings()['mcp_permissions']);
    $oauth = $GLOBALS['rbarut33_mcp_oauth_auth'] ?? false;
    if (is_array($oauth)) return in_array($permission, (array) ($oauth['scopes'] ?? array()), true) && in_array($permission, $current, true);
    return in_array($permission, $current, true);
}
function rbarut33_mcp_authenticate(WP_REST_Request $request) {
    $settings = rbarut33_system_settings();
    if (empty($settings['mcp_enabled'])) return new WP_Error('mcp_disabled', 'MCP sunucusu WordPress ayarlarından kapatılmış.', array('status' => 503));
    $header = (string) $request->get_header('authorization');
    $token = (string) $request->get_header('x-rbarut33-mcp-token');
    if (!$token && stripos($header, 'Bearer ') === 0) $token = trim(substr($header, 7));
    $oauth = function_exists('rbarut33_oauth_authenticate_token') ? rbarut33_oauth_authenticate_token($token) : false;
    if ($oauth) {
        $GLOBALS['rbarut33_mcp_oauth_auth'] = $oauth;
        return true;
    }
    if ($token !== '' && !empty($settings['mcp_token']) && hash_equals((string) $settings['mcp_token'], $token)) {
        $GLOBALS['rbarut33_mcp_oauth_auth'] = false;
        return true;
    }
    return new WP_Error('mcp_forbidden', 'Geçerli MCP erişim belirteci gerekli.', array('status' => 401));
}
function rbarut33_mcp_tools() {
    return array(
        'site_info' => array('title' => 'Site bilgilerini oku', 'permission' => 'site.read', 'description' => 'RBarut33 sitesinin adı, adresi ve açıklamasını döndürür.', 'inputSchema' => array('type' => 'object', 'properties' => array())),
        'list_content' => array('title' => 'İçerikleri listele', 'permission' => 'content.read', 'description' => 'Yayınlanmış yazı ve sayfaları listeler.', 'inputSchema' => array('type' => 'object', 'properties' => array('limit' => array('type' => 'integer', 'minimum' => 1, 'maximum' => 100)))),
        'list_media' => array('title' => 'Medya listesini oku', 'permission' => 'media.read', 'description' => 'WordPress medya dosyalarını listeler.', 'inputSchema' => array('type' => 'object', 'properties' => array('limit' => array('type' => 'integer', 'minimum' => 1, 'maximum' => 100)))),
        'list_users' => array('title' => 'Kullanıcıları oku', 'permission' => 'users.read', 'description' => 'Kullanıcıların herkese açık olmayan yönetim listesini döndürür; yalnızca bu yetki açılırsa kullanılabilir.', 'inputSchema' => array('type' => 'object', 'properties' => array())),
        'site_settings' => array('title' => 'Site ayarlarını oku', 'permission' => 'settings.read', 'description' => 'Site URL, ana adres, saat dilimi ve WordPress sürümünü döndürür.', 'inputSchema' => array('type' => 'object', 'properties' => array())),
        'create_or_update_post' => array('title' => 'Yazı oluştur veya güncelle', 'permission' => 'content.write', 'description' => 'İzin verilirse başlık ve içerikle yazı oluşturur; id verilirse günceller. Varsayılan durum taslaktır.', 'inputSchema' => array('type' => 'object', 'properties' => array('id' => array('type' => 'integer'), 'title' => array('type' => 'string'), 'content' => array('type' => 'string'), 'status' => array('type' => 'string', 'enum' => array('draft', 'pending'))), 'required' => array('title', 'content'))),
    );
}
function rbarut33_mcp_error($id, $code, $message) {
    return new WP_REST_Response(array('jsonrpc' => '2.0', 'id' => $id, 'error' => array('code' => (int) $code, 'message' => $message)), 200);
}
function rbarut33_mcp_result($id, $result) {
    return new WP_REST_Response(array('jsonrpc' => '2.0', 'id' => $id, 'result' => $result), 200);
}
function rbarut33_mcp_call_tool($name, $args) {
    $limit = max(1, min(100, (int) ($args['limit'] ?? 50)));
    if ($name === 'site_info') return array('name' => get_bloginfo('name'), 'url' => home_url('/'), 'description' => get_bloginfo('description'), 'language' => get_bloginfo('language'));
    if ($name === 'list_content') return array('items' => array_map(function ($post) { return array('id' => $post->ID, 'type' => $post->post_type, 'title' => get_the_title($post), 'url' => get_permalink($post), 'status' => $post->post_status); }, get_posts(array('numberposts' => $limit, 'post_status' => 'publish', 'post_type' => array('post', 'page')))));
    if ($name === 'list_media') return array('items' => array_map(function ($post) { return array('id' => $post->ID, 'title' => get_the_title($post), 'url' => wp_get_attachment_url($post->ID), 'mime' => get_post_mime_type($post->ID)); }, get_posts(array('post_type' => 'attachment', 'numberposts' => $limit, 'post_status' => 'inherit'))));
    if ($name === 'list_users') return array('items' => array_map(function ($user) { return array('id' => $user->ID, 'name' => $user->display_name, 'roles' => $user->roles); }, get_users(array('number' => $limit))));
    if ($name === 'site_settings') return array('site_url' => site_url('/'), 'home_url' => home_url('/'), 'timezone' => wp_timezone_string(), 'version' => get_bloginfo('version'));
    if ($name === 'create_or_update_post') {
        $title = sanitize_text_field($args['title'] ?? '');
        $content = wp_kses_post($args['content'] ?? '');
        if ($title === '' || $content === '') return new WP_Error('mcp_invalid_arguments', 'Başlık ve içerik zorunludur.');
        $post = array('post_title' => $title, 'post_content' => $content, 'post_status' => in_array(($args['status'] ?? 'draft'), array('draft', 'pending'), true) ? $args['status'] : 'draft', 'post_type' => 'post');
        if (!empty($args['id'])) $post['ID'] = (int) $args['id'];
        $id = wp_insert_post($post, true);
        if (is_wp_error($id)) return $id;
        return array('id' => (int) $id, 'url' => get_edit_post_link($id, 'raw'), 'status' => get_post_status($id));
    }
    return new WP_Error('mcp_unknown_tool', 'Bilinmeyen MCP aracı.');
}
function rbarut33_mcp_endpoint(WP_REST_Request $request) {
    $auth = rbarut33_mcp_authenticate($request);
    if (is_wp_error($auth)) return $auth;
    $body = json_decode((string) $request->get_body(), true);
    if (!is_array($body)) return rbarut33_mcp_error(null, -32700, 'Geçerli JSON gönderilmedi.');
    $id = $body['id'] ?? null;
    $method = (string) ($body['method'] ?? '');
    $params = is_array($body['params'] ?? null) ? $body['params'] : array();
    if ($method === 'initialize') return rbarut33_mcp_result($id, array('protocolVersion' => '2025-11-25', 'capabilities' => array('tools' => array()), 'serverInfo' => array('name' => 'RBarut33 MCP', 'version' => '1.0.0')));
    if ($method === 'notifications/initialized') return new WP_REST_Response(null, 202);
    if ($method === 'ping') return rbarut33_mcp_result($id, array());
    if ($method === 'tools/list') {
        $tools = array();
        foreach (rbarut33_mcp_tools() as $name => $tool) if (rbarut33_mcp_permission_allowed($tool['permission'])) $tools[] = array('name' => $name, 'title' => $tool['title'], 'description' => $tool['description'], 'inputSchema' => $tool['inputSchema']);
        return rbarut33_mcp_result($id, array('tools' => $tools));
    }
    if ($method === 'tools/call') {
        $name = sanitize_key($params['name'] ?? '');
        $tools = rbarut33_mcp_tools();
        if (!isset($tools[$name])) return rbarut33_mcp_error($id, -32602, 'Bu MCP aracı bulunamadı veya etkin değil.');
        if (!rbarut33_mcp_permission_allowed($tools[$name]['permission'])) return rbarut33_mcp_error($id, -32003, 'Bu araç için WordPress Yapay zekâ MCP ayarlarında yetki verilmemiş.');
        $value = rbarut33_mcp_call_tool($name, is_array($params['arguments'] ?? null) ? $params['arguments'] : array());
        if (is_wp_error($value)) return rbarut33_mcp_error($id, -32602, $value->get_error_message());
        return rbarut33_mcp_result($id, array('content' => array(array('type' => 'text', 'text' => wp_json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES))), 'structuredContent' => $value, 'isError' => false));
    }
    return rbarut33_mcp_error($id, -32601, 'MCP yöntemi desteklenmiyor.');
}
add_action('rest_api_init', function () {
    register_rest_route('rbarut33/v1', '/mcp', array('methods' => 'POST', 'callback' => 'rbarut33_mcp_endpoint', 'permission_callback' => '__return_true'));
});

function rbarut33_system_settings_page() {
    if (!current_user_can('manage_options')) return;
    $s = rbarut33_system_settings();
    ?><div class="wrap"><h1>Genel Sistem Ayarları</h1><p>Bu ayarlar temadan bağımsız WordPress sisteminde tutulur.</p><?php settings_errors('rbarut33_system'); if (isset($_GET['rb33_mcp_status'])) : ?><div class="notice notice-success"><p><?php echo 'enabled' === sanitize_key(wp_unslash($_GET['rb33_mcp_status'])) ? 'MCP sunucusu etkinleştirildi.' : 'MCP sunucusu kapatıldı.'; ?></p></div><?php endif; ?><section style="border:1px solid #d2b48c;padding:18px;margin:18px 0;background:#faf3e0;"><h2>WordPress çekirdek güncellemeleri</h2><p>Bu bölüm yalnızca WordPress’in kendi sistem ve güvenlik güncellemeleri içindir.</p><?php do_action('rbarut33_core_update_tools'); ?></section><section style="border:1px solid #d2b48c;padding:18px;margin:18px 0;background:#faf3e0;"><h2>RBarut33 Tasarım güncellemeleri</h2><p>Bu bölüm yalnızca RBarut33 temasının ve tasarım dosyalarının GitHub sürümünü kontrol eder.</p><?php do_action('rbarut33_design_update_tools'); ?></section><section style="border:1px solid #d2b48c;padding:18px;margin:18px 0;background:#faf3e0;"><h2>Kurulum erişim şifresi</h2><p>Kurulum şifresini unutursanız, WordPress yönetici hesabınızla buradan yeni bir şifre belirleyebilirsiniz. Eski şifre gösterilmez.</p><form method="post"><?php wp_nonce_field('rb33_reset_setup_password_action'); ?><input type="password" name="rb33_new_setup_password" placeholder="Yeni kurulum şifresi" minlength="8" autocomplete="new-password" required><button class="button button-primary" type="submit" name="rb33_reset_setup_password" value="1">Kurulum şifresini güncelle</button></form></section><form method="post" action="options.php"><?php settings_fields('rbarut33_system_group'); ?><h2>Arama motoru doğrulama</h2><p>Google, Yandex veya Bing’in verdiği doğrulama kodunun yalnızca içerik kısmını girin. Kodlar sitenin üst bölümüne otomatik eklenir.</p><table class="form-table"><tr><th>Google doğrulama</th><td><input class="regular-text" name="rbarut33_system_settings[google_verification]" value="<?php echo esc_attr($s['google_verification']); ?>" placeholder="google-site-verification kodu"></td></tr><tr><th>Yandex doğrulama</th><td><input class="regular-text" name="rbarut33_system_settings[yandex_verification]" value="<?php echo esc_attr($s['yandex_verification']); ?>" placeholder="Yandex doğrulama kodu"></td></tr><tr><th>Bing doğrulama</th><td><input class="regular-text" name="rbarut33_system_settings[bing_verification]" value="<?php echo esc_attr($s['bing_verification']); ?>" placeholder="Bing doğrulama kodu"></td></tr></table><h2>Yapay zekâ MCP</h2><p>MCP sunucusunu ve yapay zekâ bağlantılarını aşağıdaki tek bölümden yönetin. Etkinleştirme, sunucu adresi ve erişim izinleri aynı alandadır.</p><table class="form-table"><tr><th>MCP sunucusu</th><td><label><input type="checkbox" name="rbarut33_system_settings[mcp_enabled]" value="1" <?php checked(!empty($s['mcp_enabled'])); ?>> MCP sunucusunu etkinleştir</label><p class="description">Etkinleştirildiğinde yetkili MCP istemcileri izin ekranı üzerinden bağlanabilir.</p></td></tr><tr><th>Erişim anahtarı</th><td><input class="regular-text code" type="password" name="rbarut33_system_settings[mcp_token]" value="<?php echo esc_attr($s['mcp_token']); ?>" autocomplete="new-password" placeholder="İlk etkinleştirmede otomatik oluşturulur"><p class="description">Alanı boş bırakırsanız mevcut anahtar korunur; ilk kez açarken güvenli erişim anahtarı otomatik oluşturulur.</p></td></tr><tr><th>İzin verilen yetkiler</th><td><?php $mcp_permissions = rbarut33_mcp_permissions_array($s['mcp_permissions']); foreach (rbarut33_mcp_permission_catalog() as $permission_key => $permission_label) : ?><label style="display:block;margin:8px 0"><input type="checkbox" name="rbarut33_system_settings[mcp_permissions][]" value="<?php echo esc_attr($permission_key); ?>" <?php checked(in_array($permission_key, $mcp_permissions, true)); ?>> <?php echo esc_html($permission_label); ?> <code><?php echo esc_html($permission_key); ?></code></label><?php endforeach; ?><p class="description">Yalnızca seçilen yetkiler açılır. MCP adresi: <code><?php echo esc_html(rest_url('rbarut33/v1/mcp')); ?></code></p></td></tr></table><?php submit_button('Ayarları kaydet'); ?></form><?php rbarut33_mcp_connection_section(); ?></div><?php
}
function rbarut33_system_verification_tags() {
    $s = rbarut33_system_settings();
    if ($s['google_verification'] !== '') echo '<meta name="google-site-verification" content="' . esc_attr($s['google_verification']) . '">' . "\n";
    if ($s['yandex_verification'] !== '') echo '<meta name="yandex-verification" content="' . esc_attr($s['yandex_verification']) . '">' . "\n";
    if ($s['bing_verification'] !== '') echo '<meta name="msvalidate.01" content="' . esc_attr($s['bing_verification']) . '">' . "\n";
}
add_action('wp_head', 'rbarut33_system_verification_tags', 2);
function rbarut33_admin_branding() {
    echo '<style>
      #wpadminbar{background:#5c0017!important}
      #wpadminbar .ab-item:hover{background:#800020!important;color:#fff!important}
      #adminmenu .wp-has-current-submenu .wp-submenu,#adminmenu .wp-menu-arrow{background:#8fbc8f!important}
      #adminmenu a:hover{background:#006400!important;color:#fff!important}
      #adminmenu .current a{color:#fff!important}
    </style>';
}
add_action('admin_head', 'rbarut33_admin_branding');

/** Tek durum işareti: yalnızca bakım veya yönlendirme gerçekten açıkken gösterilir. */
function rbarut33_status_admin_bar($bar) {
    if (!is_object($bar) || !current_user_can('manage_options')) return;

    $maintenance_on = function_exists('rbarut33_maintenance_active') && rbarut33_maintenance_active();
    $redirect_on = !$maintenance_on && rbarut33_feature_enabled(get_option('rbmu_yon_acik', false)) && trim((string) get_option('rbmu_yon_adres', '')) !== '';

    if (!$maintenance_on && !$redirect_on) return;

    $label = $maintenance_on ? 'Bakım modu açık' : 'Yönlendirme açık';
    $target = $maintenance_on
        ? admin_url('options-general.php?page=rb33-maintenance')
        : admin_url('options-general.php?page=rb33-redirect');

    $bar->add_node(array(
        'id' => 'rb33-status-active',
        'title' => '<span class="rb33-status-icon" aria-hidden="true">✓</span>',
        'href' => $target,
        'meta' => array('title' => $label, 'aria-label' => $label),
    ));
}
add_action('admin_bar_menu', 'rbarut33_status_admin_bar', 90);

function rbarut33_square_admin_ui() {
    echo '<style>
    .wrap .postbox,.wrap .notice,.wrap .updated,.wrap .error,.wrap .form-table,.wrap .nav-tab-wrapper,.wrap .widefat,.wrap input,.wrap textarea,.wrap select,.wrap button,.wrap .button,.wrap .button-primary,.wrap .button-secondary,.wrap .card,.wrap .components-panel,.wrap .components-base-control__field{border-radius:0!important}
    .wrap input,.wrap textarea,.wrap select{border:1px solid #8b7b70!important;box-shadow:none!important}
    .wrap input:focus,.wrap textarea:focus,.wrap select:focus{border-color:#800020!important;box-shadow:0 0 0 1px #800020!important}
    .wrap .button-primary,
    .wrap .button-primary:visited,
    .wrap .button-primary:focus,
    .wrap .button-primary:active{background:#800020!important;border:1px solid #800020!important;color:#fff!important;box-shadow:none!important;text-shadow:none!important}
    .wrap .button-primary:hover,
    .wrap .button-primary:focus:hover{background:#006400!important;border-color:#006400!important;color:#fff!important}
    .wrap h1,.wrap h2{color:#800020}
    .wrap .postbox{border-color:#d2b48c}
    .wrap .notice{border-left-color:#800020}
    </style>';
}
add_action('admin_head', 'rbarut33_square_admin_ui', 99);


/* ---------- RBarut33 MCP OAuth 2.1 / PKCE ---------- */
define('RBarut33_OAUTH_VERSION', '1.0.0');

function rbarut33_oauth_issuer() {
    return untrailingslashit(home_url('/'));
}
function rbarut33_oauth_resource() {
    return rest_url('rbarut33/v1/mcp');
}
function rbarut33_oauth_well_known() {
    add_rewrite_rule('^\\.well-known/oauth-protected-resource/?$', 'index.php?rb33_oauth_meta=resource', 'top');
    add_rewrite_rule('^\\.well-known/oauth-authorization-server/?$', 'index.php?rb33_oauth_meta=server', 'top');
}
add_action('init', 'rbarut33_oauth_well_known', 1);
function rbarut33_oauth_rewrite_refresh() {
    if (get_option('rbarut33_oauth_rewrite_version') !== RBarut33_OAUTH_VERSION) {
        flush_rewrite_rules(false);
        update_option('rbarut33_oauth_rewrite_version', RBarut33_OAUTH_VERSION, false);
    }
}
add_action('init', 'rbarut33_oauth_rewrite_refresh', 99);
function rbarut33_oauth_metadata_output() {
    $kind = get_query_var('rb33_oauth_meta');
    if (!$kind) return;
    $issuer = rbarut33_oauth_issuer();
    $resource = rbarut33_oauth_resource();
    if ($kind === 'resource') {
        $data = array(
            'resource' => $resource,
            'authorization_servers' => array($issuer),
            'scopes_supported' => array('site.read','content.read','media.read','users.read','settings.read','content.write'),
            'bearer_methods_supported' => array('header'),
        );
    } else {
        $data = array(
            'issuer' => $issuer,
            'authorization_endpoint' => rest_url('rbarut33/v1/oauth/authorize'),
            'token_endpoint' => rest_url('rbarut33/v1/oauth/token'),
            'registration_endpoint' => rest_url('rbarut33/v1/oauth/register'),
            'response_types_supported' => array('code'),
            'grant_types_supported' => array('authorization_code','refresh_token'),
            'code_challenge_methods_supported' => array('S256'),
            'token_endpoint_auth_methods_supported' => array('none'),
            'scopes_supported' => array('site.read','content.read','media.read','users.read','settings.read','content.write'),
            'client_id_metadata_document_supported' => true,
        );
    }
    nocache_headers();
    header('Content-Type: application/json; charset=' . get_option('blog_charset'));
    echo wp_json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}
add_action('template_redirect', 'rbarut33_oauth_metadata_output', 0);
add_filter('query_vars', function($vars) { $vars[] = 'rb33_oauth_meta'; return $vars; });

function rbarut33_oauth_redirect_uri_valid($uri) {
    $parts = wp_parse_url((string)$uri);
    if (!is_array($parts) || empty($parts['host'])) return false;
    $host = strtolower((string)$parts['host']);
    $local = in_array($host,array('localhost','127.0.0.1','::1'),true);
    return ($local && in_array(strtolower((string)($parts['scheme'] ?? '')) ,array('http','https'),true)) || (!$local && strtolower((string)($parts['scheme'] ?? '')) === 'https');
}
function rbarut33_oauth_resolve_client($client_id) {
    $clients = rbarut33_oauth_client_store();
    if (isset($clients[$client_id])) return $clients[$client_id];
    $parts = wp_parse_url((string)$client_id);
    if (!is_array($parts) || strtolower((string)($parts['scheme'] ?? '')) !== 'https' || empty($parts['host']) || empty($parts['path'])) return false;
    $response = wp_safe_remote_get($client_id,array('timeout'=>6,'redirection'=>2,'limit_response_size'=>65536,'headers'=>array('Accept'=>'application/json')));
    if (is_wp_error($response) || wp_remote_retrieve_response_code($response) !== 200) return false;
    $doc = json_decode(wp_remote_retrieve_body($response),true);
    if (!is_array($doc) || !isset($doc['client_id']) || !hash_equals((string)$doc['client_id'],(string)$client_id) || empty($doc['client_name']) || empty($doc['redirect_uris']) || !is_array($doc['redirect_uris'])) return false;
    if (!in_array('authorization_code',(array)($doc['grant_types'] ?? array()),true) || !in_array('code',(array)($doc['response_types'] ?? array()),true) || ($doc['token_endpoint_auth_method'] ?? 'none') !== 'none') return false;
    foreach ($doc['redirect_uris'] as $uri) if (!rbarut33_oauth_redirect_uri_valid($uri)) return false;
    return array('client_id'=>$client_id,'client_name'=>sanitize_text_field($doc['client_name']),'redirect_uris'=>array_values($doc['redirect_uris']),'grant_types'=>array('authorization_code','refresh_token'),'response_types'=>array('code'),'token_endpoint_auth_method'=>'none');
}
function rbarut33_oauth_client_store() {
    return (array) get_option('rbarut33_oauth_clients', array());
}
function rbarut33_oauth_register_client(WP_REST_Request $request) {
    if (strtolower((string) wp_parse_url(home_url('/'), PHP_URL_SCHEME)) !== 'https') return new WP_REST_Response(array('error'=>'invalid_request','error_description'=>'OAuth yetkilendirmesi için sitenin HTTPS kullanması gerekir.'),400);
    $ip = (string) ($request->get_header('x-forwarded-for') ?: $request->get_header('x-real-ip') ?: 'unknown');
    $rate_key = 'rb33_oauth_reg_' . hash('sha256',$ip);
    $attempts = (int) get_transient($rate_key);
    if ($attempts >= 20) return new WP_REST_Response(array('error'=>'slow_down'),429);
    set_transient($rate_key,$attempts + 1,HOUR_IN_SECONDS);
    $input = $request->get_json_params();
    if (!is_array($input)) $input = $request->get_body_params();
    $redirects = isset($input['redirect_uris']) && is_array($input['redirect_uris']) ? array_values($input['redirect_uris']) : array();
    if (!$redirects || count($redirects) > 10) return new WP_REST_Response(array('error'=>'invalid_client_metadata','error_description'=>'En az bir ve en fazla 10 yönlendirme adresi gereklidir.'),400);
    foreach ($redirects as $uri) if (!rbarut33_oauth_redirect_uri_valid($uri)) return new WP_REST_Response(array('error'=>'invalid_redirect_uri','error_description'=>'Yönlendirme adresleri HTTPS veya localhost olmalıdır.'),400);
    $client_id = 'rb33_' . wp_generate_password(40, false, false);
    $clients = rbarut33_oauth_client_store();
    $clients[$client_id] = array(
        'client_id'=>$client_id,
        'client_name'=>sanitize_text_field($input['client_name'] ?? 'MCP istemcisi'),
        'redirect_uris'=>array_map('esc_url_raw',$redirects),
        'grant_types'=>array('authorization_code','refresh_token'),
        'response_types'=>array('code'),
        'token_endpoint_auth_method'=>'none',
        'created'=>time(),
    );
    update_option('rbarut33_oauth_clients',$clients,false);
    return new WP_REST_Response($clients[$client_id],201);
}
function rbarut33_oauth_authorize(WP_REST_Request $request) {
    if (empty(rbarut33_system_settings()['mcp_enabled'])) return new WP_REST_Response(array('error'=>'server_error','error_description'=>'RBarut33 MCP sunucusu şu anda kapalı.'),503);
    $p = $request->get_params();
    $client_id = sanitize_text_field($p['client_id'] ?? '');
    $client = rbarut33_oauth_resolve_client($client_id);
    $redirect = (string) ($p['redirect_uri'] ?? '');
    $challenge = (string) ($p['code_challenge'] ?? '');
    $state = (string) ($p['state'] ?? '');
    $resource = (string) ($p['resource'] ?? '');
    if (($p['response_type'] ?? '') !== 'code' || !$client || !in_array($redirect,$client['redirect_uris'],true) || ($p['code_challenge_method'] ?? '') !== 'S256' || !preg_match('/^[A-Za-z0-9_-]{43,128}$/',$challenge) || !$state || !hash_equals(rbarut33_oauth_resource(),$resource)) {
        return new WP_REST_Response(array('error'=>'invalid_request','error_description'=>'OAuth isteği geçersiz veya istemci kayıtlı değil.'),400);
    }
    $scopes = preg_split('/\s+/', trim((string)($p['scope'] ?? 'site.read content.read')));
    $allowed = rbarut33_mcp_permissions_array(rbarut33_system_settings()['mcp_permissions']);
    $scopes = array_values(array_intersect(array_unique($scopes),$allowed));
    if (!$scopes) $scopes = array_values(array_intersect(array('site.read','content.read'),$allowed));
    if (!is_user_logged_in()) {
        $url = add_query_arg($p, rest_url('rbarut33/v1/oauth/authorize'));
        wp_safe_redirect(wp_login_url($url)); exit;
    }
    if (!current_user_can('manage_options')) return new WP_REST_Response(array('error'=>'access_denied','error_description'=>'Yalnızca yetkili WordPress yöneticisi onay verebilir.'),403);
    $flow_id = wp_generate_password(32,false,false);
    set_transient('rb33_oauth_flow_' . hash('sha256',$flow_id),array('client_id'=>$client_id,'redirect_uri'=>$redirect,'challenge'=>$challenge,'state'=>$state,'resource'=>$resource,'scopes'=>$scopes),600);
    $html = '<!doctype html><html lang="tr"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>RBarut33 bağlantı izni</title><body style="margin:0;background:#5c0017;font:16px Arial;color:#321"><main style="max-width:560px;margin:8vh auto;background:#faf3e0;padding:28px;border-radius:12px"><h1 style="color:#800020">RBarut33 bağlantı izni</h1><p><strong>'.esc_html($client['client_name']).'</strong> uygulaması RBarut33 MCP sunucusuna erişmek istiyor.</p><p>İstenen izinler:</p><ul>';
    foreach ($scopes as $scope) $html .= '<li>'.esc_html($scope).'</li>';
    $html .= '</ul><p>Yalnızca yukarıda listelenen izinler verilecektir. İzni istediğiniz zaman WordPress sistem ayarlarından geri alabilirsiniz.</p><form method="post" action="'.esc_url(admin_url('admin-post.php')).'">'.wp_nonce_field('rb33_oauth_consent','_wpnonce',true,false).'<input type="hidden" name="action" value="rb33_oauth_consent"><input type="hidden" name="flow_id" value="'.esc_attr($flow_id).'"><input type="hidden" name="client_id" value="'.esc_attr($client_id).'"><input type="hidden" name="redirect_uri" value="'.esc_attr($redirect).'"><input type="hidden" name="response_type" value="code"><input type="hidden" name="code_challenge" value="'.esc_attr($challenge).'"><input type="hidden" name="code_challenge_method" value="S256"><input type="hidden" name="state" value="'.esc_attr($state).'"><input type="hidden" name="resource" value="'.esc_attr($resource).'"><input type="hidden" name="scope" value="'.esc_attr(implode(' ',$scopes)).'"><button name="consent" value="approve" style="background:#800020;color:white;border:0;padding:12px 20px">İzin ver ve bağlan</button> <button name="consent" value="deny" style="padding:12px 20px">Reddet</button></form></main></body></html>';
    status_header(200);
    header('Content-Type: text/html; charset=utf-8');
    header('Cache-Control: no-store');
    echo $html;
    exit;
}
function rbarut33_oauth_issue_tokens($data) {
    $access = wp_generate_password(64,false,false);
    $refresh = wp_generate_password(72,false,false);
    $record = array('client_id'=>$data['client_id'],'user_id'=>$data['user_id'],'scopes'=>$data['scopes'],'resource'=>$data['resource']);
    set_transient('rb33_oauth_access_' . hash('sha256',$access),$record,3600);
    set_transient('rb33_oauth_refresh_' . hash('sha256',$refresh),$record,30 * DAY_IN_SECONDS);
    return new WP_REST_Response(array('access_token'=>$access,'token_type'=>'Bearer','expires_in'=>3600,'refresh_token'=>$refresh,'refresh_token_expires_in'=>30 * DAY_IN_SECONDS,'scope'=>implode(' ',$data['scopes'])),200,array('Cache-Control'=>'no-store','Pragma'=>'no-cache'));
}
function rbarut33_oauth_consent_submit() {
    if (!is_user_logged_in() || !current_user_can('manage_options')) wp_die('Bu bağlantı için WordPress yönetici girişi gereklidir.', 'Yetki gerekli', array('response'=>403));
    check_admin_referer('rb33_oauth_consent');
    $flow_id = sanitize_text_field(wp_unslash($_POST['flow_id'] ?? ''));
    $flow_key = 'rb33_oauth_flow_' . hash('sha256',$flow_id);
    $flow = $flow_id !== '' ? get_transient($flow_key) : false;
    if (!$flow) wp_die('Yetkilendirme isteğinin süresi dolmuş. Bağlantıyı yeniden başlatın.', 'Oturum süresi doldu', array('response'=>400));
    delete_transient($flow_key);
    $client_id = (string)$flow['client_id'];
    $redirect = (string)$flow['redirect_uri'];
    $challenge = (string)$flow['challenge'];
    $state = (string)$flow['state'];
    $resource = (string)$flow['resource'];
    $scopes = (array)$flow['scopes'];
    if (!hash_equals($client_id,sanitize_text_field(wp_unslash($_POST['client_id'] ?? ''))) || !hash_equals($redirect,esc_url_raw(wp_unslash($_POST['redirect_uri'] ?? ''))) || !hash_equals($challenge,sanitize_text_field(wp_unslash($_POST['code_challenge'] ?? ''))) || !hash_equals($state,sanitize_text_field(wp_unslash($_POST['state'] ?? ''))) || !hash_equals($resource,esc_url_raw(wp_unslash($_POST['resource'] ?? ''))) || !hash_equals(implode(' ',$scopes),sanitize_text_field(wp_unslash($_POST['scope'] ?? ''))) || !hash_equals('S256',sanitize_text_field(wp_unslash($_POST['code_challenge_method'] ?? '')))) wp_die('OAuth onay bilgileri değiştirilmiş veya geçersiz.', 'Geçersiz istek', array('response'=>400));
    $client = rbarut33_oauth_resolve_client($client_id);
    if (!$client || !in_array($redirect,(array)$client['redirect_uris'],true)) wp_die('Kayıtlı istemci bulunamadı.', 'Geçersiz istemci', array('response'=>400));
    if (($_POST['consent'] ?? '') !== 'approve') {
        wp_redirect(add_query_arg(array('error'=>'access_denied','state'=>$state),$redirect),302,'RBarut33 OAuth'); exit;
    }
    $allowed = rbarut33_mcp_permissions_array(rbarut33_system_settings()['mcp_permissions']);
    $scopes = array_values(array_intersect($scopes,$allowed));
    if (!$scopes) wp_die('İstenen izinler artık etkin değil. WordPress MCP ayarlarını kontrol edin.', 'İzin bulunamadı', array('response'=>403));
    $code = wp_generate_password(48,false,false);
    set_transient('rb33_oauth_code_' . hash('sha256',$code),array('client_id'=>$client_id,'redirect_uri'=>$redirect,'challenge'=>$challenge,'scopes'=>$scopes,'resource'=>$resource,'user_id'=>get_current_user_id(),'created'=>time()),300);
    wp_redirect(add_query_arg(array('code'=>$code,'state'=>$state),$redirect),302,'RBarut33 OAuth'); exit;
}
add_action('admin_post_rb33_oauth_consent','rbarut33_oauth_consent_submit');
function rbarut33_oauth_token(WP_REST_Request $request) {
    if (empty(rbarut33_system_settings()['mcp_enabled'])) return new WP_REST_Response(array('error'=>'server_error','error_description'=>'RBarut33 MCP sunucusu şu anda kapalı.'),503);
    $p = $request->get_body_params();
    if (!$p) $p = $request->get_json_params();
    if (!is_array($p)) $p = array();
    $grant = (string)($p['grant_type'] ?? '');
    if ($grant === 'authorization_code') {
        $code = (string)($p['code'] ?? '');
        $key = 'rb33_oauth_code_' . hash('sha256',$code);
        $data = get_transient($key);
        if (!$data || !hash_equals((string)$data['client_id'],(string)($p['client_id'] ?? '')) || !hash_equals((string)$data['redirect_uri'],(string)($p['redirect_uri'] ?? ''))) return new WP_REST_Response(array('error'=>'invalid_grant'),400);
        $verifier = (string)($p['code_verifier'] ?? '');
        if (!preg_match('/^[A-Za-z0-9._~-]{43,128}$/',$verifier) || !hash_equals((string)$data['challenge'],rtrim(strtr(base64_encode(hash('sha256',$verifier,true)),'+/','-_'),'='))) return new WP_REST_Response(array('error'=>'invalid_grant','error_description'=>'PKCE doğrulaması başarısız.'),400);
        if (!hash_equals(rbarut33_oauth_resource(),(string)($p['resource'] ?? ''))) return new WP_REST_Response(array('error'=>'invalid_target'),400);
        delete_transient($key);
        return rbarut33_oauth_issue_tokens($data);
    }
    if ($grant === 'refresh_token') {
        $refresh = (string)($p['refresh_token'] ?? '');
        $key = 'rb33_oauth_refresh_' . hash('sha256',$refresh);
        $data = get_transient($key);
        if (!$data || !hash_equals((string)$data['client_id'],(string)($p['client_id'] ?? '')) || !hash_equals(rbarut33_oauth_resource(),(string)$data['resource']) || !hash_equals(rbarut33_oauth_resource(),(string)($p['resource'] ?? ''))) return new WP_REST_Response(array('error'=>'invalid_grant'),400);
        delete_transient($key);
        return rbarut33_oauth_issue_tokens($data);
    }
    return new WP_REST_Response(array('error'=>'unsupported_grant_type'),400);
}
function rbarut33_oauth_authenticate_token($token) {
    if (!$token) return false;
    $data = get_transient('rb33_oauth_access_' . hash('sha256',$token));
    if (!$data || !hash_equals(rbarut33_oauth_resource(),(string)($data['resource'] ?? ''))) return false;
    $user = get_userdata((int)($data['user_id'] ?? 0));
    if (!$user || !user_can($user,'manage_options')) return false;
    return $data;
}
add_action('rest_api_init', function() {
    register_rest_route('rbarut33/v1','/oauth/register',array('methods'=>'POST','callback'=>'rbarut33_oauth_register_client','permission_callback'=>'__return_true'));
    register_rest_route('rbarut33/v1','/oauth/authorize',array(
        array('methods'=>'GET','callback'=>'rbarut33_oauth_authorize','permission_callback'=>'__return_true'),
    ));
    register_rest_route('rbarut33/v1','/oauth/token',array('methods'=>'POST','callback'=>'rbarut33_oauth_token','permission_callback'=>'__return_true'));
});

add_filter('rest_post_dispatch', function($response, $server, $request) {
    if ($request->get_route() === '/rbarut33/v1/mcp' && $response instanceof WP_REST_Response && $response->get_status() === 401) {
        $metadata = home_url('/.well-known/oauth-protected-resource');
        $response->header('WWW-Authenticate', 'Bearer resource_metadata="' . esc_url_raw($metadata) . '", scope="site.read content.read"');
        $response->header('Cache-Control', 'no-store');
    }
    return $response;
}, 10, 3);

/* Eklentiler, Görünüm altında tek bir yönetim alanında yer alır. */
add_action('admin_menu', function () { if (!current_user_can('activate_plugins')) return; remove_menu_page('plugins.php'); add_submenu_page('themes.php', 'Eklentiler', 'Eklentiler', 'activate_plugins', 'plugins.php'); }, 999);

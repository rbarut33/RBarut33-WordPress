<?php
/**
 * RBarut33 WordPress sistem katmanı.
 * Bakım modu, eski adres yönlendirmeleri ve hata/onarım davranışları temadan bağımsız çalışır.
 */
if (!defined('ABSPATH')) { exit; }
require_once __DIR__ . '/rbarut33-system/maintenance.php';
require_once __DIR__ . '/rbarut33-system/legacy-redirect.php';

function rbarut33_theme_switch_notice() {
    set_transient('rbarut33_theme_switch_notice', 1, HOUR_IN_SECONDS);
}
add_action('after_switch_theme', 'rbarut33_theme_switch_notice');

function rbarut33_show_theme_switch_notice() {
    if (!current_user_can('manage_options') || !get_transient('rbarut33_theme_switch_notice')) {
        return;
    }
    delete_transient('rbarut33_theme_switch_notice');
    echo '<div class="notice notice-warning is-dismissible"><p><strong>RBarut33 bakım modu açık.</strong> Tema etkinleştirildi; ziyaretçilere bakım sayfası gösterilmeye devam ediyor. Hazır olduğunuzda <a href="customize.php?autofocus[section]=rbarut33_bakim">Bakım ayarlarından</a> kapatabilirsiniz.</p></div>';
}
add_action('admin_notices', 'rbarut33_show_theme_switch_notice');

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

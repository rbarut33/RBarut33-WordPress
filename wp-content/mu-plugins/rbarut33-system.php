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

function rbarut33_error_screen($status, $title, $reason, $details = array()) {
    status_header((int) $status);
    nocache_headers();
    $request = isset($_SERVER['REQUEST_URI']) ? (string) $_SERVER['REQUEST_URI'] : '/';
    ?><!doctype html><html lang="tr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><title><?php echo esc_html($title); ?> - RBarut33</title><style>
    :root{--bordo:#800020;--yesil:#006400;--krem:#faf3e0;--kahve:#3e2723;--cizgi:#d2b48c}*{box-sizing:border-box}body{margin:0;min-height:100vh;background:linear-gradient(135deg,var(--krem),#e8c98a);color:var(--kahve);font-family:Georgia,'Times New Roman',serif;padding:28px 16px}.wrap{width:min(900px,100%);margin:auto}.card{background:rgba(250,243,224,.97);border:1px solid var(--cizgi);border-top:9px solid var(--bordo);border-radius:8px;padding:36px 30px;box-shadow:0 15px 40px rgba(62,39,35,.22)}.brand{color:var(--bordo);font-weight:700;letter-spacing:2px;text-align:center;font-size:14px}.logo{display:block;max-width:260px;max-height:120px;margin:0 auto 18px;object-fit:contain}.rule{height:2px;background:linear-gradient(90deg,transparent,var(--bordo),transparent);margin:18px 0 24px}h1{color:var(--bordo);text-align:center;font-size:clamp(27px,5vw,42px);margin:0 0 10px}.reason{text-align:center;font-size:18px;line-height:1.7;margin:0 auto 22px;max-width:720px}.box{border:1px solid var(--cizgi);background:rgba(255,255,255,.45);padding:18px 22px;border-radius:6px;margin:18px 0}.box h2{color:var(--bordo);font-size:20px;margin:0 0 10px}.box li{line-height:1.65;margin:5px 0}.links{display:flex;flex-wrap:wrap;gap:10px;justify-content:center;margin-top:22px}.links a{background:var(--bordo);color:#fff;padding:11px 16px;border-radius:5px;text-decoration:none;font-weight:700}.links a:hover{background:var(--yesil)}.meta{text-align:center;color:#6d5b52;font-size:13px;margin-top:22px;word-break:break-word}</style></head><body><main class="wrap"><section class="card"><img class="logo" src="<?php echo esc_attr((string) get_option('rbarut33_site_logo_url', '')); ?>" alt="RBarut33 logosu"><div class="brand">RBARUT33 WORDPRESS SİSTEMİ</div><div class="rule"></div><h1><?php echo esc_html($title); ?></h1><p class="reason"><?php echo esc_html($reason); ?></p><?php if ($details) : ?><div class="box"><h2>Olası nedenler</h2><ul><?php foreach ($details as $detail) : ?><li><?php echo esc_html($detail); ?></li><?php endforeach; ?></ul></div><?php endif; ?><div class="box"><h2>Ne yapabilirsiniz?</h2><p>Adresi kontrol edip sayfayı yenileyebilirsiniz. Sorun devam ederse aşağıdaki yardım bağlantılarını kullanın. Yöneticiyseniz WordPress yönetiminden ilgili ayarları inceleyebilirsiniz.</p></div><nav class="links" aria-label="Yardım bağlantıları"><?php foreach (rbarut33_error_help_links() as $label => $url) : ?><a href="<?php echo esc_url($url); ?>"><?php echo esc_html($label); ?></a><?php endforeach; ?></nav><p class="meta">Hata kodu: <?php echo (int) $status; ?> · İstenen adres: <?php echo esc_html($request); ?></p></section></main></body></html><?php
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

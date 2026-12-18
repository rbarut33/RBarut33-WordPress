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
require_once __DIR__ . '/rbarut33-system/legacy-redirect.php';
require_once __DIR__ . '/rbarut33-github-updater.php';

/* Yönlendirme ayarları: Ayarlar > Yönlendirme altında doğrudan yönetilir. */
function rbarut33_redirect_admin_save() {
    if (!is_admin() || !current_user_can('manage_options') || empty($_POST['rb33_save_redirect'])) return;
    check_admin_referer('rb33_save_redirect_action');
    $enabled = !empty($_POST['rbmu_yon_acik']) ? '1' : '';
    $address = isset($_POST['rbmu_yon_adres']) ? esc_url_raw(trim(wp_unslash($_POST['rbmu_yon_adres']))) : '';
    if ($address !== '' && !preg_match('~^https?://~i', $address)) {
        add_settings_error('rb33_redirect', 'rb33_redirect_invalid', 'Yeni adres http:// veya https:// ile başlamalıdır.', 'error');
        return;
    }
    update_option('rbmu_yon_adres', $address);
    update_option('rbmu_yon_acik', $enabled);
    add_settings_error('rb33_redirect', 'rb33_redirect_saved', 'Yönlendirme ayarları kaydedildi.', 'updated');
}
add_action('admin_init', 'rbarut33_redirect_admin_save');

function rbarut33_redirect_admin_page() {
    if (!current_user_can('manage_options')) return;
    $enabled = (bool) get_option('rbmu_yon_acik');
    $address = (string) get_option('rbmu_yon_adres');
    ?>
    <div class="wrap">
        <h1>Yönlendirme</h1>
        <p>Eski sitenize gelen ziyaretçileri, aynı sayfa yolu korunarak belirlediğiniz yeni kök adrese yönlendirir. WordPress yöneticileri ve editörleri yönlendirilmez.</p>
        <?php settings_errors('rb33_redirect'); ?>
        <form method="post">
            <?php wp_nonce_field('rb33_save_redirect_action'); ?>
            <table class="form-table" role="presentation">
                <tr>
                    <th scope="row">Yönlendirme durumu</th>
                    <td><label><input type="checkbox" name="rbmu_yon_acik" value="1" <?php checked($enabled); ?>> Yönlendirmeyi etkinleştir</label></td>
                </tr>
                <tr>
                    <th scope="row"><label for="rbmu_yon_adres">Yeni kök adres</label></th>
                    <td><input class="regular-text" type="url" id="rbmu_yon_adres" name="rbmu_yon_adres" value="<?php echo esc_attr($address); ?>" placeholder="https://yenisite.com"><p class="description">Örnek: https://yenisite.com</p></td>
                </tr>
            </table>
            <?php submit_button('Yönlendirme ayarlarını kaydet', 'primary', 'rb33_save_redirect'); ?>
        </form>
        <p><strong>Mevcut durum:</strong> <?php echo $enabled && $address ? 'Yönlendirme açık' : 'Yönlendirme kapalı'; ?></p>
    </div>
    <?php
}
add_action('admin_menu', function () {
    add_options_page('Yönlendirme', 'Yönlendirme', 'manage_options', 'rb33-redirect', 'rbarut33_redirect_admin_page');
}, 25);

add_action('template_redirect', function () {
    if (!get_option('rbmu_yon_acik') || current_user_can('manage_options') || is_customize_preview()) return;
    $hedef = untrailingslashit((string) get_option('rbmu_yon_adres'));
    $host = wp_parse_url($hedef, PHP_URL_HOST);
    if (!$host || 0 === strcasecmp($host, (string) wp_parse_url(home_url(), PHP_URL_HOST))) return;
    $istek = isset($_SERVER['REQUEST_URI']) ? wp_unslash($_SERVER['REQUEST_URI']) : '/';
    $taban = untrailingslashit((string) wp_parse_url(home_url(), PHP_URL_PATH));
    if ('' !== $taban && 0 === strpos($istek, $taban . '/')) $istek = substr($istek, strlen($taban));
    wp_redirect(esc_url_raw(add_query_arg('kaynak', 'yonlendirme', $hedef . $istek)), 302);
    exit;
}, 0);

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
function rbarut33_mcp_connection_card($title, $description, $value, $button = 'Yapılandırmayı kopyala') {
    $tool_name = 'rbarut33_mcp_connect_' . sanitize_title($title);
    ?><section style="border:1px solid #d2b48c;padding:18px;margin:18px 0;background:#faf3e0"><h2><?php echo esc_html($title); ?></h2><p><?php echo esc_html($description); ?></p><form method="post" action="#rbarut33-mcp" class="rbarut33-mcp-connect-form" toolname="<?php echo esc_attr($tool_name); ?>" tooldescription="<?php echo esc_attr('RBarut33 sitesinin ' . $title . ' MCP bağlantı yapılandırmasını hazırlar. Kullanıcı göndermeden önce yapılandırmayı inceleyip onaylamalıdır.'); ?>"><textarea name="mcp_configuration" class="rbarut33-mcp-copy" readonly toolparamdescription="<?php echo esc_attr('Seçilen MCP istemcisi için hazırlanmış bağlantı yapılandırması. Göndermeden önce kullanıcı bu değeri inceleyip onaylar.'); ?>" style="width:100%;min-height:120px;box-sizing:border-box;padding:10px;font-family:monospace;background:#fffaf0;border:1px solid #d2b48c"><?php echo esc_textarea($value); ?></textarea><p><button type="button" class="button button-primary rbarut33-mcp-copy-button"><?php echo esc_html($button); ?></button> <button type="button" class="button rbarut33-mcp-copy-button">Yapılandırmayı kopyala</button><span class="rbarut33-mcp-copied" style="margin-left:10px"></span></p></form></section><?php
}
function rbarut33_mcp_connection_page() {
    if (!current_user_can('manage_options')) return;
    $settings = rbarut33_system_settings();
    $endpoint = rest_url('rbarut33/v1/mcp');
    $token = (string) $settings['mcp_token'];
    $bearer = 'Bearer ' . $token;
    $generic = wp_json_encode(array('mcpServers' => array('RBarut33' => array('url' => $endpoint, 'headers' => array('Authorization' => $bearer)))), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    $gemini = wp_json_encode(array('mcpServers' => array('RBarut33' => array('httpUrl' => $endpoint, 'headers' => array('Authorization' => $bearer)))), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    $claude = "Sunucu URL\n" . $endpoint . "\n\nAuthorization header\n" . $bearer;
    $openai = 'MCP server URL: ' . $endpoint . "\nAuthentication: Bearer token\nToken: " . $token;
    $manus = 'MCP adresi: ' . $endpoint . "\nErişim yöntemi: Bearer token\nToken: " . $token;
    ?><div class="wrap"><h1>RBarut33 MCP Bağlantısı</h1><p>Bu ekran, RBarut33 sitesinin kendi MCP sunucusunu yapay zekâ istemcilerine bağlamak için hazırlanmış ayrı bağlantı alanıdır. Yetkiler ve sunucunun açık/kapalı durumu <a href="<?php echo esc_url(admin_url('options-general.php?page=rbarut33-system')); ?>">RBarut33 Sistem Ayarları</a> ekranından yönetilir.</p><section style="border:1px solid #d2b48c;padding:18px;margin:18px 0;background:#faf3e0"><h2>Bağlantı durumu</h2><p><strong>Adres:</strong> <code><?php echo esc_html($endpoint); ?></code></p><p><strong>Durum:</strong> <?php echo !empty($settings['mcp_enabled']) && $token !== '' ? '<span style="color:#006400;font-weight:700">Açık ve token tanımlı</span>' : '<span style="color:#800020;font-weight:700">Hazır değil — sistem ayarlarından MCP’yi açıp token belirleyin</span>'; ?></p><p>Bu sayfa tokenı yalnızca yöneticiye gösterir. Tokenı kopyalayıp paylaşırken dikkat edin.</p></section><?php
    rbarut33_mcp_connection_card('Manus / genel MCP istemcisi', 'Bağlan ekranındaki MCP URL ve Bearer token alanlarına aşağıdaki bilgileri girin.', $manus, 'Bağlantı bilgilerini kopyala');
    rbarut33_mcp_connection_card('Gemini CLI', 'settings.json içindeki mcpServers bölümüne ekleyebileceğiniz hazır yapılandırma.', $gemini);
    rbarut33_mcp_connection_card('Claude', 'Claude Connectors veya Claude Code içindeki uzak MCP sunucusu alanlarına URL ve Authorization bilgilerini girin.', $claude, 'Claude bilgilerini kopyala');
    rbarut33_mcp_connection_card('GPT / OpenAI', 'ChatGPT veya OpenAI MCP bağlantı ekranında sunucu URL’si olarak adresi, kimlik doğrulamada Bearer tokenı kullanın.', $openai, 'GPT bağlantı bilgilerini kopyala');
    rbarut33_mcp_connection_card('Genel JSON yapılandırması', 'mcpServers biçimini kullanan MCP istemcileri için hazır yapılandırma.', $generic);
    ?><p class="description">“Bağlan” düğmesi kullanıcı onayından sonra yapılandırmayı panoya kopyalar. WordPress, güvenlik nedeniyle Manus, Claude, Gemini veya GPT hesaplarının kendi ayar ekranlarına otomatik giriş yapıp onay veremez; kopyalanan yapılandırma ilgili istemcinin bağlantı alanına yapıştırılır. Formlar WebMCP Declarative API ile araç olarak tanımlıdır ve otomatik gönderim kullanmaz.</p><script>(function(){function copy(form){var area=form.querySelector('.rbarut33-mcp-copy');var note=form.querySelector('.rbarut33-mcp-copied');var done=function(){note.textContent='Bağlantı bilgileri kopyalandı';setTimeout(function(){note.textContent=''},1800)};if(navigator.clipboard){navigator.clipboard.writeText(area.value).then(done)}else{area.select();document.execCommand('copy');done()}}document.querySelectorAll('.rbarut33-mcp-copy-button').forEach(function(button){button.addEventListener('click',function(){copy(button.closest('form'))})});document.querySelectorAll('.rbarut33-mcp-connect-form').forEach(function(form){form.addEventListener('submit',function(event){event.preventDefault();copy(form)})})})();</script></div><?php
}
add_action('admin_menu', function () {
    add_submenu_page('options-general.php', 'RBarut33 MCP Bağlantısı', 'MCP Bağlantısı', 'manage_options', 'rbarut33-mcp-connection', 'rbarut33_mcp_connection_page');
});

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
    add_options_page('RBarut33 Sistem Ayarları', 'RBarut33 Sistem', 'manage_options', 'rbarut33-system', 'rbarut33_system_settings_page');
}
add_action('admin_menu', 'rbarut33_system_settings_menu');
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
    return in_array($permission, rbarut33_mcp_permissions_array(rbarut33_system_settings()['mcp_permissions']), true);
}
function rbarut33_mcp_authenticate(WP_REST_Request $request) {
    $settings = rbarut33_system_settings();
    if (empty($settings['mcp_enabled'])) return new WP_Error('mcp_disabled', 'MCP sunucusu WordPress ayarlarından kapatılmış.', array('status' => 503));
    if (empty($settings['mcp_token'])) return new WP_Error('mcp_not_configured', 'MCP erişim anahtarı henüz ayarlanmadı.', array('status' => 503));
    $header = (string) $request->get_header('authorization');
    $token = (string) $request->get_header('x-rbarut33-mcp-token');
    if (!$token && stripos($header, 'Bearer ') === 0) $token = trim(substr($header, 7));
    if (!$token || !hash_equals((string) $settings['mcp_token'], $token)) return new WP_Error('mcp_forbidden', 'MCP erişim anahtarı geçersiz.', array('status' => 401));
    return true;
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
        if (!rbarut33_mcp_permission_allowed($tools[$name]['permission'])) return rbarut33_mcp_error($id, -32003, 'Bu araç için WordPress RBarut33 Sistem ayarlarında yetki verilmemiş.');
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
    ?><div class="wrap"><h1>RBarut33 Sistem Ayarları</h1><p>Bu ayarlar temadan bağımsız WordPress sisteminde tutulur.</p><?php settings_errors('rbarut33_system'); ?><section style="border:1px solid #d2b48c;padding:18px;margin:18px 0;background:#faf3e0;"><h2>WordPress çekirdek güncellemeleri</h2><p>Bu bölüm yalnızca WordPress’in kendi sistem ve güvenlik güncellemeleri içindir.</p><?php do_action('rbarut33_core_update_tools'); ?></section><section style="border:1px solid #d2b48c;padding:18px;margin:18px 0;background:#faf3e0;"><h2>RBarut33 Tasarım güncellemeleri</h2><p>Bu bölüm yalnızca RBarut33 temasının ve tasarım dosyalarının GitHub sürümünü kontrol eder.</p><?php do_action('rbarut33_design_update_tools'); ?></section><section style="border:1px solid #d2b48c;padding:18px;margin:18px 0;background:#faf3e0;"><h2>Kurulum erişim şifresi</h2><p>Kurulum şifresini unutursanız, WordPress yönetici hesabınızla buradan yeni bir şifre belirleyebilirsiniz. Eski şifre gösterilmez.</p><form method="post"><?php wp_nonce_field('rb33_reset_setup_password_action'); ?><input type="password" name="rb33_new_setup_password" placeholder="Yeni kurulum şifresi" minlength="8" autocomplete="new-password" required><button class="button button-primary" type="submit" name="rb33_reset_setup_password" value="1">Kurulum şifresini güncelle</button></form></section><form method="post" action="options.php"><?php settings_fields('rbarut33_system_group'); ?><h2>Arama motoru doğrulama</h2><p>Google, Yandex veya Bing’in verdiği doğrulama kodunun yalnızca içerik kısmını girin. Kodlar sitenin üst bölümüne otomatik eklenir.</p><table class="form-table"><tr><th>Google doğrulama</th><td><input class="regular-text" name="rbarut33_system_settings[google_verification]" value="<?php echo esc_attr($s['google_verification']); ?>" placeholder="google-site-verification kodu"></td></tr><tr><th>Yandex doğrulama</th><td><input class="regular-text" name="rbarut33_system_settings[yandex_verification]" value="<?php echo esc_attr($s['yandex_verification']); ?>" placeholder="Yandex doğrulama kodu"></td></tr><tr><th>Bing doğrulama</th><td><input class="regular-text" name="rbarut33_system_settings[bing_verification]" value="<?php echo esc_attr($s['bing_verification']); ?>" placeholder="Bing doğrulama kodu"></td></tr></table><h2>MCP adaptörü</h2><p>Bu sitenin kendi MCP sunucusu aşağıdaki adreste çalışır. Yapay zekâ istemcisine bu adresi ve aşağıdaki Bearer anahtarını verin. Token yalnızca bağlantı için kullanılır; tema dosyalarına yazılmaz.</p><p><strong>MCP sunucu adresi:</strong> <code><?php echo esc_html(rest_url('rbarut33/v1/mcp')); ?></code></p><table class="form-table"><tr><th>MCP sunucusu</th><td><label><input type="checkbox" name="rbarut33_system_settings[mcp_enabled]" value="1" <?php checked(!empty($s['mcp_enabled'])); ?>> MCP sunucusunu aç</label><p class="description">Kapalıyken bu siteye gelen tüm MCP bağlantıları reddedilir.</p></td></tr><tr><th>MCP erişim anahtarı</th><td><input class="regular-text code" type="password" name="rbarut33_system_settings[mcp_token]" value="<?php echo esc_attr($s['mcp_token']); ?>" autocomplete="new-password" placeholder="İlk etkinleştirmede otomatik oluşturulur"><p class="description">Alanı boş bırakırsanız mevcut anahtar korunur; ilk kez açarken güvenli erişim anahtarı otomatik oluşturulur.</p></td></tr><tr><th>İzin verilen yetkiler</th><td><?php $mcp_permissions = rbarut33_mcp_permissions_array($s['mcp_permissions']); foreach (rbarut33_mcp_permission_catalog() as $permission_key => $permission_label) : ?><label style="display:block;margin:8px 0"><input type="checkbox" name="rbarut33_system_settings[mcp_permissions][]" value="<?php echo esc_attr($permission_key); ?>" <?php checked(in_array($permission_key, $mcp_permissions, true)); ?>> <?php echo esc_html($permission_label); ?> <code><?php echo esc_html($permission_key); ?></code></label><?php endforeach; ?><p class="description">MCP sunucusuna yalnızca burada tiklediğiniz yetkiler açılır. Adaptör adresi: <code><?php echo esc_html(rest_url('rbarut33/v1/mcp')); ?></code></p></td></tr></table><?php submit_button('Sistem ayarlarını kaydet'); ?></form></div><?php
}
function rbarut33_system_verification_tags() {
    $s = rbarut33_system_settings();
    if ($s['google_verification'] !== '') echo '<meta name="google-site-verification" content="' . esc_attr($s['google_verification']) . '">' . "\n";
    if ($s['yandex_verification'] !== '') echo '<meta name="yandex-verification" content="' . esc_attr($s['yandex_verification']) . '">' . "\n";
    if ($s['bing_verification'] !== '') echo '<meta name="msvalidate.01" content="' . esc_attr($s['bing_verification']) . '">' . "\n";
}
add_action('wp_head', 'rbarut33_system_verification_tags', 2);
function rbarut33_admin_branding() {
    $logo = get_option('rbarut33_site_icon_url', '');
    if (!$logo) $logo = content_url('uploads/rbarut33-icon.png');
    $wordmark = file_exists(WP_CONTENT_DIR . '/themes/rbarut33/assets/img/logo.png') ? content_url('themes/rbarut33/assets/img/logo.png') : content_url('uploads/rbarut33-logo.png');
    $home = esc_url(home_url('/'));
    echo '<style>#wpadminbar{background:#5c0017!important}#wpadminbar .ab-item:hover{background:#800020!important;color:#fff!important}#wpadminbar .rbarut33-admin-brand{border-radius:0!important}#adminmenu .wp-has-current-submenu .wp-submenu,#adminmenu .wp-menu-arrow{background:#8fbc8f!important}#adminmenu a:hover{background:#006400!important;color:#fff!important}#adminmenu .current a{color:#fff!important}.rbarut33-admin-brand img{height:34px;width:160px;object-fit:contain;border-radius:0!important;vertical-align:middle}.rbarut33-admin-brand{display:flex!important;align-items:center;gap:7px}</style>';
    if ($wordmark) echo '<script>document.addEventListener("DOMContentLoaded",function(){var n=document.getElementById("wp-admin-bar-wp-logo");if(n){n.innerHTML="<a class=\\"ab-item rbarut33-admin-brand\\" href=' . json_encode($home) . '><img src=' . json_encode(esc_url($wordmark)) . ' alt=\\"RBarut33\\"></a>";}});</script>';
}
add_action('admin_head', 'rbarut33_admin_branding');

/** Admin üst çubuğunda yalnızca gerçek durumları simge olarak göster. */
function rbarut33_status_admin_bar($bar) {
    if (!is_object($bar) || !current_user_can('manage_options')) return;
    if (function_exists('rbarut33_maintenance_active') && rbarut33_maintenance_active()) {
        $bar->add_node(array('id' => 'rb33-status-maintenance', 'title' => '<span class="rb33-status-icon" title="Bakım modu açık" aria-label="Bakım modu açık">🛠</span>', 'href' => admin_url('customize.php'), 'meta' => array('title' => 'Bakım modu açık')));
    } elseif (get_option('rbmu_yon_acik') && get_option('rbmu_yon_adres')) {
        $bar->add_node(array('id' => 'rb33-status-redirect', 'title' => '<span class="rb33-status-icon" title="Yönlendirme açık" aria-label="Yönlendirme açık">↪</span>', 'href' => admin_url('options-general.php?page=rb33-redirect'), 'meta' => array('title' => 'Yönlendirme açık')));
    }
}
add_action('admin_bar_menu', 'rbarut33_status_admin_bar', 90);

function rbarut33_square_admin_ui() {
    echo '<style>
    .wrap .postbox,.wrap .notice,.wrap .updated,.wrap .error,.wrap .form-table,.wrap .nav-tab-wrapper,.wrap .widefat,.wrap input,.wrap textarea,.wrap select,.wrap button,.wrap .button,.wrap .button-primary,.wrap .button-secondary,.wrap .card,.wrap .components-panel,.wrap .components-base-control__field{border-radius:0!important}
    .wrap input,.wrap textarea,.wrap select{border:1px solid #8b7b70!important;box-shadow:none!important}
    .wrap input:focus,.wrap textarea:focus,.wrap select:focus{border-color:#800020!important;box-shadow:0 0 0 1px #800020!important}
    .wrap .button-primary{background:#800020!important;border-color:#800020!important;color:#fff!important}
    .wrap .button-primary:hover{background:#006400!important;border-color:#006400!important}
    .wrap h1,.wrap h2{color:#800020}
    .wrap .postbox{border-color:#d2b48c}
    .wrap .notice{border-left-color:#800020}
    </style>';
}
add_action('admin_head', 'rbarut33_square_admin_ui', 99);

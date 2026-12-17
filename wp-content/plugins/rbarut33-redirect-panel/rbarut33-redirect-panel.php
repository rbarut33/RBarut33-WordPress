<?php
/**
 * Plugin Name: RBarut33 Yönlendirme Paneli
 * Description: Kaynak alan adını otomatik taşıyan WordPress yönlendirme paneli.
 * Version: 1.0.0
 * Author: RBarut33
 */
if (!defined('ABSPATH')) exit;

const RB33_OPTION = 'rb33_redirect_settings';

function rb33_defaults() {
    return array(
        'enabled' => '1',
        'target' => 'https://rbarut33.wordpress.com/',
        'delay' => '3',
        'admin_bypass' => '1',
    );
}
function rb33_settings() {
    return wp_parse_args((array) get_option(RB33_OPTION, array()), rb33_defaults());
}
function rb33_host_from_request() {
    $ref = isset($_SERVER['HTTP_REFERER']) ? wp_unslash($_SERVER['HTTP_REFERER']) : '';
    $host = $ref ? wp_parse_url($ref, PHP_URL_HOST) : '';
    if (!$host) $host = wp_parse_url(home_url('/'), PHP_URL_HOST);
    $host = strtolower((string) $host);
    return preg_replace('/^www\./i', '', $host);
}
function rb33_target_url($target) {
    $target = trim((string) $target);
    if (!$target || !wp_http_validate_url($target)) return home_url('/');
    return $target;
}
function rb33_redirect_frontend() {
    $s = rb33_settings();
    if ($s['enabled'] !== '1' || is_admin() || wp_doing_ajax() || wp_doing_cron()) return;
    if (isset($_GET['customize_changeset_uuid']) || isset($_GET['preview'])) return;
    if (current_user_can('manage_options') && $s['admin_bypass'] === '1') return;
    if (is_feed() || is_trackback() || is_robots() || is_favicon()) return;
    $target = rb33_target_url($s['target']);
    $parts = wp_parse_url($target);
    $query = array();
    if (!empty($parts['query'])) parse_str($parts['query'], $query);
    $query['kaynak'] = rb33_host_from_request();
    $target = add_query_arg($query, $target);
    $delay = max(0, min(30, absint($s['delay'])));
    status_header(200);
    nocache_headers();
    ?><!doctype html><html lang="tr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Yönlendiriliyor</title><?php if (!$delay): ?><meta http-equiv="refresh" content="0;url=<?php echo esc_attr($target); ?>"><?php endif; ?><style>body{font-family:Arial,sans-serif;display:grid;place-items:center;min-height:100vh;margin:0;background:#f5f7fb;color:#172033}.box{text-align:center;background:#fff;padding:40px;border-radius:18px;box-shadow:0 10px 30px #17203318}a{color:#1769e0}</style></head><body><main class="box"><h1>Yönlendiriliyorsunuz</h1><p><span id="count"><?php echo esc_html($delay); ?></span> saniye içinde devam edeceksiniz.</p><p><a id="go" href="<?php echo esc_attr($target); ?>">Hemen devam et</a></p></main><script>const u=<?php echo wp_json_encode($target); ?>,d=<?php echo (int)$delay; ?>;let n=d;const c=document.getElementById('count');document.getElementById('go').href=u;if(d===0)location.replace(u);else{const t=setInterval(()=>{n--;c.textContent=n;if(n<=0){clearInterval(t);location.replace(u)}},1000)}</script></body></html><?php
    exit;
}
add_action('template_redirect', 'rb33_redirect_frontend', 1);

function rb33_register_settings() {
    register_setting('rb33_settings_group', RB33_OPTION, array('sanitize_callback' => 'rb33_sanitize'));
}
add_action('admin_init', 'rb33_register_settings');
function rb33_sanitize($in) {
    $d = rb33_defaults();
    return array(
        'enabled' => !empty($in['enabled']) ? '1' : '0',
        'target' => rb33_target_url(sanitize_text_field($in['target'] ?? $d['target'])),
        'delay' => (string) max(0, min(30, absint($in['delay'] ?? $d['delay']))),
        'admin_bypass' => !empty($in['admin_bypass']) ? '1' : '0',
    );
}
function rb33_menu() {
    add_options_page('RBarut33 Yönlendirme', 'RBarut33 Yönlendirme', 'manage_options', 'rb33-redirect', 'rb33_page');
}
add_action('admin_menu', 'rb33_menu');
function rb33_page() {
    if (!current_user_can('manage_options')) return;
    $s = rb33_settings(); ?><div class="wrap"><h1>RBarut33 Yönlendirme Paneli</h1><p>Kaynak alan adı ziyaretçinin geldiği siteden otomatik alınır. Ek parametre gönderilmez; yalnızca <code>kaynak</code> kullanılır.</p><form method="post" action="options.php"><?php settings_fields('rb33_settings_group'); ?><table class="form-table"><tr><th scope="row">Yönlendirme aktif</th><td><label><input type="checkbox" name="<?php echo esc_attr(RB33_OPTION); ?>[enabled]" value="1" <?php checked($s['enabled'], '1'); ?>> Ziyaretçileri hedefe yönlendir</label></td></tr><tr><th scope="row">Hedef adres</th><td><input class="regular-text" type="url" name="<?php echo esc_attr(RB33_OPTION); ?>[target]" value="<?php echo esc_attr($s['target']); ?>" required></td></tr><tr><th scope="row">Geri sayım</th><td><input type="number" min="0" max="30" name="<?php echo esc_attr(RB33_OPTION); ?>[delay]" value="<?php echo esc_attr($s['delay']); ?>"> saniye</td></tr><tr><th scope="row">Yönetici muafiyeti</th><td><label><input type="checkbox" name="<?php echo esc_attr(RB33_OPTION); ?>[admin_bypass]" value="1" <?php checked($s['admin_bypass'], '1'); ?>> Yönetici giriş yapmışken siteyi görmeye devam et</label></td></tr></table><?php submit_button('Ayarları kaydet'); ?></form><hr><h2>Test bilgisi</h2><p>Kaynak: <code><?php echo esc_html(rb33_host_from_request()); ?></code></p><p>Örnek: <code><?php echo esc_html(add_query_arg('kaynak', rb33_host_from_request(), rb33_target_url($s['target']))); ?></code></p></div><?php
}

function rb33_customizer($wp_customize) {
    $s = rb33_settings();
    $wp_customize->add_section('rb33_redirect_section', array('title' => 'RBarut33 Yönlendirme', 'priority' => 5, 'description' => 'Kaynak alan adı otomatik alınır ve hedefe yalnızca kaynak parametresi eklenir.'));
    $wp_customize->add_setting(RB33_OPTION . '[enabled]', array('default' => $s['enabled'], 'type' => 'option', 'sanitize_callback' => function($v){return $v ? '1' : '0';}));
    $wp_customize->add_control(RB33_OPTION . '[enabled]', array('section' => 'rb33_redirect_section', 'label' => 'Yönlendirmeyi etkinleştir', 'type' => 'checkbox'));
    $wp_customize->add_setting(RB33_OPTION . '[target]', array('default' => $s['target'], 'type' => 'option', 'sanitize_callback' => 'esc_url_raw'));
    $wp_customize->add_control(RB33_OPTION . '[target]', array('section' => 'rb33_redirect_section', 'label' => 'Hedef adres', 'type' => 'url'));
    $wp_customize->add_setting(RB33_OPTION . '[delay]', array('default' => $s['delay'], 'type' => 'option', 'sanitize_callback' => 'absint'));
    $wp_customize->add_control(RB33_OPTION . '[delay]', array('section' => 'rb33_redirect_section', 'label' => 'Geri sayım (saniye)', 'type' => 'number', 'input_attrs' => array('min' => 0, 'max' => 30)));
}
add_action('customize_register', 'rb33_customizer');

function rb33_admin_colors() {
    echo '<style>#adminmenu .toplevel_page_rb33-redirect>a,.wrap h1{color:#800020!important}#adminmenu .wp-submenu a:hover,#adminmenu .current a{color:#800020!important}#wpadminbar{background:#800020}</style>';
}
add_action('admin_head', 'rb33_admin_colors');


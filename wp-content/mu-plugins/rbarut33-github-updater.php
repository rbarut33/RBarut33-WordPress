<?php
/**
 * Plugin Name: RBarut33 GitHub Güncelleme Denetleyicisi
 * Description: RBarut33 temasını GitHub deposundan kontrol eder ve WordPress güncelleme ekranına bağlar.
 * Version: 1.0.0
 * Author: RBarut33
 */
if (!defined('ABSPATH')) { exit; }

function rb33_github_theme_repo() {
    return array(
        'theme' => 'rbarut33',
        'repository' => 'https://github.com/rbarut33/RBarut33-tema',
        'branch' => 'main',
        'style_url' => 'https://raw.githubusercontent.com/rbarut33/RBarut33-tema/main/style.css',
        'package' => 'https://github.com/rbarut33/RBarut33-tema/archive/refs/heads/main.zip',
    );
}

function rb33_github_theme_installed() {
    return is_dir(WP_CONTENT_DIR . '/themes/rbarut33') && wp_get_theme('rbarut33')->exists();
}

function rb33_github_theme_version($force = false) {
    $key = 'rb33_github_theme_version';
    if (!$force) {
        $cached = get_site_transient($key);
        if (is_string($cached) && $cached !== '') return $cached;
    }
    $repo = rb33_github_theme_repo();
    $response = wp_safe_remote_get($repo['style_url'], array('timeout' => 15, 'redirection' => 2, 'user-agent' => 'RBarut33-WordPress-Updater'));
    if (is_wp_error($response) || wp_remote_retrieve_response_code($response) !== 200) return '';
    $style = (string) wp_remote_retrieve_body($response);
    if (!preg_match('/^Version:\s*([^\r\n]+)/mi', $style, $match)) return '';
    $version = sanitize_text_field(trim($match[1]));
    if ($version !== '') set_site_transient($key, $version, 6 * HOUR_IN_SECONDS);
    return $version;
}

function rb33_github_theme_update_transient($transient) {
    if (!is_object($transient)) $transient = new stdClass();
    $repo = rb33_github_theme_repo();
    $theme = wp_get_theme('rbarut33');
    if (!$theme->exists()) return $transient;
    $remote_version = rb33_github_theme_version();
    $installed_version = $theme->get('Version');
    if ($remote_version === '' || !version_compare($remote_version, $installed_version, '>')) return $transient;
    if (!isset($transient->response) || !is_array($transient->response)) $transient->response = array();
    $transient->response[$repo['theme']] = array(
        'theme' => $repo['theme'],
        'new_version' => $remote_version,
        'url' => $repo['repository'],
        'package' => $repo['package'],
    );
    return $transient;
}
// RBarut33 güncellemeleri WordPress tema güncellemelerinden ayrı gösterilir.

function rb33_github_theme_update_check() {
    if (!current_user_can('update_themes') || !rb33_github_theme_installed()) return;
    check_admin_referer('rb33_github_theme_check');
    rb33_github_theme_version(true);
    delete_site_transient('update_themes');
    wp_update_themes();
    wp_safe_redirect(add_query_arg(array('page' => 'rbarut33-system', 'rb33_update_checked' => '1'), admin_url('options-general.php')));
    exit;
}
add_action('admin_post_rb33_github_theme_check', 'rb33_github_theme_update_check');

function rb33_github_theme_install() {
    if (!current_user_can('update_themes')) wp_die('Bu güncellemeyi yükleme yetkiniz yok.');
    if (!rb33_github_theme_installed()) wp_die('RBarut33 teması kurulu olmadığı için tema güncellemesi çalıştırılamaz.');
    check_admin_referer('rb33_github_theme_install');
    $repo = rb33_github_theme_repo();
    $theme = wp_get_theme('rbarut33');
    $remote = rb33_github_theme_version(true);
    if ($remote === '' || !version_compare($remote, $theme->get('Version'), '>')) {
        wp_safe_redirect(add_query_arg(array('page' => 'rbarut33-system', 'rb33_update_result' => 'current'), admin_url('options-general.php')));
        exit;
    }
    require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
    $skin = new Automatic_Upgrader_Skin();
    $upgrader = new Theme_Upgrader($skin);
    $result = $upgrader->upgrade('rbarut33', array('package' => $repo['package'], 'clear_destination' => true));
    wp_safe_redirect(add_query_arg(array('page' => 'rbarut33-system', 'rb33_update_result' => is_wp_error($result) ? 'error' : 'updated'), admin_url('options-general.php')));
    exit;
}
add_action('admin_post_rb33_github_theme_install', 'rb33_github_theme_install');

function rb33_core_update_object() {
    require_once ABSPATH . 'wp-admin/includes/update.php';
    wp_version_check();
    $updates = get_core_updates(array('dismissed' => false));
    if (!is_array($updates)) return false;
    foreach ($updates as $update) {
        if (is_object($update) && isset($update->response) && 'upgrade' === $update->response) return $update;
    }
    return false;
}

function rb33_core_update_check() {
    if (!current_user_can('update_core')) wp_die('WordPress güncellemesi için yetkiniz yok.');
    check_admin_referer('rb33_core_update_check');
    $update = rb33_core_update_object();
    if (!$update) {
        wp_safe_redirect(add_query_arg(array('page' => 'rbarut33-system', 'rb33_core_result' => 'current'), admin_url('options-general.php')));
        exit;
    }
    require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
    $skin = new Automatic_Upgrader_Skin();
    $upgrader = new Core_Upgrader($skin);
    $result = $upgrader->upgrade($update);
    wp_safe_redirect(add_query_arg(array('page' => 'rbarut33-system', 'rb33_core_result' => is_wp_error($result) ? 'error' : 'updated'), admin_url('options-general.php')));
    exit;
}
add_action('admin_post_rb33_core_update_check', 'rb33_core_update_check');

function rb33_core_update_tools() {
    if (!current_user_can('update_core')) return;
    global $wp_version;
    echo '<p><strong>WordPress çekirdek sürümü:</strong> ' . esc_html($wp_version) . '</p>';
    echo '<p><a class="button" href="' . esc_url(wp_nonce_url(admin_url('admin-post.php?action=rb33_core_update_check'), 'rb33_core_update_check')) . '">WordPress sürümünü kontrol et ve varsa güncelle</a></p>';
}
add_action('rbarut33_core_update_tools', 'rb33_core_update_tools', 5);

function rb33_core_update_notice() {
    if (!current_user_can('update_core') || !isset($_GET['rb33_core_result'])) return;
    $result = sanitize_key($_GET['rb33_core_result']);
    if ('updated' === $result) echo '<div class="notice notice-success"><p><strong>WordPress çekirdeği güncellendi.</strong></p></div>';
    elseif ('error' === $result) echo '<div class="notice notice-error"><p><strong>WordPress çekirdeği güncellenemedi.</strong> WordPress güncelleme kayıtlarını kontrol edin.</p></div>';
    elseif ('current' === $result) echo '<div class="notice notice-info"><p><strong>WordPress zaten güncel.</strong></p></div>';
}
add_action('admin_notices', 'rb33_core_update_notice');

function rb33_github_theme_update_notice() {
    if (!current_user_can('update_themes') || !rb33_github_theme_installed()) return;
    if (isset($_GET['rb33_update_result'])) {
        $result = sanitize_key($_GET['rb33_update_result']);
        if ($result === 'updated') echo '<div class="notice notice-success"><p><strong>RBarut33 teması güncellendi.</strong></p></div>';
        elseif ($result === 'error') echo '<div class="notice notice-error"><p><strong>RBarut33 teması güncellenemedi.</strong> WordPress güncelleme kayıtlarını kontrol edin.</p></div>';
        elseif ($result === 'current') echo '<div class="notice notice-info"><p><strong>RBarut33 teması zaten güncel.</strong></p></div>';
        return;
    }
    if (!isset($_GET['rb33_update_checked'])) return;
    $theme = wp_get_theme('rbarut33');
    $remote = rb33_github_theme_version();
    if ($remote !== '' && version_compare($remote, $theme->get('Version'), '>')) {
        echo '<div class="notice notice-warning"><p><strong>RBarut33 tema güncellemesi bulundu:</strong> ' . esc_html($theme->get('Version')) . ' → ' . esc_html($remote) . '. <a href="' . esc_url(admin_url('update-core.php')) . '">WordPress güncelleme ekranına git</a></p></div>';
    } else {
        echo '<div class="notice notice-success"><p><strong>RBarut33 güncelleme kontrolü tamamlandı.</strong> Tema güncel görünüyor.</p></div>';
    }
}
add_action('admin_notices', 'rb33_github_theme_update_notice');

function rb33_github_theme_settings_button() {
    if (!current_user_can('update_themes') || !rb33_github_theme_installed()) return;
    echo '<p><a class="button" href="' . esc_url(wp_nonce_url(admin_url('admin-post.php?action=rb33_github_theme_check'), 'rb33_github_theme_check')) . '">GitHub tema güncellemelerini kontrol et</a></p>';
}
add_action('rbarut33_design_update_tools', 'rb33_github_theme_settings_button');


function rb33_github_dashboard_widget() {
    if (!current_user_can('update_themes') || !rb33_github_theme_installed()) return;
    $theme = wp_get_theme('rbarut33');
    $remote = rb33_github_theme_version();
    echo '<div class="rb33-update-widget" style="border-left:4px solid #800020;padding:12px 14px;background:#faf3e0;color:#1f1f1f">';
    echo '<p style="margin-top:0"><strong>RBarut33 tema güncellemeleri</strong></p>';
    echo '<p>Kurulu sürüm: <strong>' . esc_html($theme->get('Version')) . '</strong>';
    if ($remote !== '' && version_compare($remote, $theme->get('Version'), '>')) {
        echo ' · Yeni sürüm: <strong style="color:#800020">' . esc_html($remote) . '</strong></p>';
        echo '<p><a class="button button-primary" href="' . esc_url(wp_nonce_url(admin_url('admin-post.php?action=rb33_github_theme_install'), 'rb33_github_theme_install')) . '">Tek tıkla güncelle</a> <a class="button" href="' . esc_url(admin_url('update-core.php')) . '">Güncelleme ekranına git</a></p>';
    } else {
        echo ' · Güncel</p>';
        echo '<p><a class="button" href="' . esc_url(wp_nonce_url(admin_url('admin-post.php?action=rb33_github_theme_check'), 'rb33_github_theme_check')) . '">Güncellemeleri kontrol et</a></p>';
    }
    echo '</div>';
}
function rb33_github_add_dashboard_widget() {
    if (current_user_can('update_themes') && rb33_github_theme_installed()) add_meta_box('rb33_github_updates', 'RBarut33 Güncellemeleri', 'rb33_github_dashboard_widget', 'dashboard', 'normal', 'high');
}
add_action('wp_dashboard_setup', 'rb33_github_add_dashboard_widget', 30);


function rb33_github_update_core_screen_panel() {
    global $pagenow;
    if ('update-core.php' !== $pagenow || !current_user_can('update_themes') || !rb33_github_theme_installed()) return;
    $theme = wp_get_theme('rbarut33');
    $remote = rb33_github_theme_version();
    $has_update = $remote !== '' && version_compare($remote, $theme->get('Version'), '>');
    $logo = content_url('themes/rbarut33/assets/img/logo.png');
    echo '<section id="rb33-update-panel" style="display:flex;gap:18px;align-items:center;flex-wrap:wrap;margin:12px 0 24px;padding:20px;background:#faf3e0;border:1px solid #d2b48c;border-top:6px solid #800020;color:#33251f">';
    echo '<div style="flex:0 0 170px;max-width:100%;text-align:center"><img src="' . esc_url($logo) . '" alt="RBarut33" style="display:block;width:160px;max-width:100%;max-height:82px;object-fit:contain;margin:0 auto"></div>';
    echo '<div style="flex:1 1 300px;min-width:0"><h2 style="margin:0 0 8px;color:#800020">RBarut33 tasarım güncellemeleri</h2>';
    echo '<p style="margin:5px 0">Bu bölüm yalnızca RBarut33 tema ve tasarım dosyalarını denetler. WordPress çekirdek, eklenti ve çeviri güncellemeleri aşağıdaki WordPress bölümünde kalır.</p>';
    echo '<p style="margin:5px 0"><strong>Kurulu RBarut33 sürümü:</strong> ' . esc_html($theme->get('Version')) . '</p>';
    if ($has_update) {
        echo '<p style="margin:5px 0;color:#800020"><strong>Yeni RBarut33 sürümü bulundu:</strong> ' . esc_html($remote) . '</p>';
        echo '<a class="button button-primary" href="' . esc_url(wp_nonce_url(admin_url('admin-post.php?action=rb33_github_theme_install'),'rb33_github_theme_install')) . '">RBarut33 güncellemesini yükle</a>';
    } else {
        echo '<p style="margin:5px 0;color:#006400"><strong>' . ($remote !== '' ? 'RBarut33 güncel.' : 'Sürüm bilgisi şu anda alınamadı.') . '</strong></p>';
        echo '<a class="button" href="' . esc_url(wp_nonce_url(admin_url('admin-post.php?action=rb33_github_theme_check'),'rb33_github_theme_check')) . '">RBarut33 güncellemelerini denetle</a>';
    }
    echo '</div></section>';
}
add_action('admin_notices','rb33_github_update_core_screen_panel',1);

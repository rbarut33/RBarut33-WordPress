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

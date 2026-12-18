<?php
/**
 * Plugin Name: RBarut33 Yönetim, Güncelleme ve Tema Ayarları
 * Description: Güncellemeleri açar, temayı sabitler, tanıtım/reklam bölümlerini kaldırır, giriş ve yönetim ekranını tema tasarımına uyarlar.
 * Version: 2.0.0
 * Author: RBarut33
 *
 * Gerekirse wp-config.php'ye eklenebilecek anahtarlar:
 *   define('RB_THEME_UNLOCK', true);   // tema kilidini kaldırır (başka tema seçilebilir)
 *   define('RB_NO_AUTO_UPDATE', true); // otomatik güncellemeleri kapatır (elle güncelleme çalışmaya devam eder)
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

/* ---------------------------------------------------------------- Tema: değişmez ---------- */
if ( ! defined( 'WP_DEFAULT_THEME' ) && is_dir( WP_CONTENT_DIR . '/themes/rbarut33' ) ) { define( 'WP_DEFAULT_THEME', 'rbarut33' ); }

function rbmu_theme_locked() {
    return ! ( defined( 'RB_THEME_UNLOCK' ) && RB_THEME_UNLOCK ) && is_dir( WP_CONTENT_DIR . '/themes/rbarut33' );
}
function rbmu_runtime_theme_slug() {
    if ( is_dir( WP_CONTENT_DIR . '/themes/rbarut33' ) ) return 'rbarut33';
    if ( is_dir( WP_CONTENT_DIR . '/themes/rbarut33-system-fallback' ) ) return 'rbarut33-system-fallback';
    return '';
}
/* Etkin tema her zaman RBarut33'tür; güncelleme, içe aktarma ya da yanlış tıklama temayı değiştiremez. */
add_filter( 'pre_option_template', function ( $v ) { $runtime = rbmu_runtime_theme_slug(); return $runtime ? $runtime : $v; } );
add_filter( 'pre_option_stylesheet', function ( $v ) { $runtime = rbmu_runtime_theme_slug(); return $runtime ? $runtime : $v; } );
/* Tema, WordPress.org'daki başka bir temayla karışıp "güncellenmesin" */
add_filter( 'http_request_args', function ( $r, $url ) {
    if ( is_string( $url ) && 0 === strpos( $url, 'https://api.wordpress.org/themes/update-check/' ) && isset( $r['body']['themes'] ) ) {
        $t = json_decode( $r['body']['themes'], true );
        if ( is_array( $t ) && isset( $t['themes']['rbarut33'] ) ) {
            unset( $t['themes']['rbarut33'] );
            $r['body']['themes'] = wp_json_encode( $t );
        }
    }
    return $r;
}, 5, 2 );
add_filter( 'auto_update_theme', function ( $update, $item = null ) {
    if ( is_object( $item ) && isset( $item->theme ) && 'rbarut33' === $item->theme ) { return false; }
    return true;
}, 10, 2 );
/* ---------------------------------------------------------------- Yükle / Ekle ayrı ---------- */
/* "Yükle": dosya yükleme alanı doğrudan açılır. "Ekle": WordPress kataloğu; yalnızca arama çubuğu, öneri/reklam listesi yok. */
add_action( 'admin_menu', function () {
    if ( current_user_can( 'install_themes' ) ) {
        add_submenu_page( 'themes.php', 'Tema yükle', 'Tema yükle', 'install_themes', 'theme-install.php?tab=upload' );
    }
    if ( current_user_can( 'install_plugins' ) ) {
        add_submenu_page( 'plugins.php', 'Eklenti yükle', 'Eklenti yükle', 'install_plugins', 'plugin-install.php?tab=upload' );
    }
}, 99 );

/* Kurulumda tema seçilmediyse boş/kırık tema kartı yerine açık yönlendirme göster. */
add_action( 'admin_notices', function () {
    if ( ! current_user_can( 'install_themes' ) || is_dir( WP_CONTENT_DIR . '/themes/rbarut33' ) ) return;
    global $pagenow;
    if ( 'themes.php' !== $pagenow && 'index.php' !== $pagenow ) return;
    echo '<div class="notice notice-info"><p><strong>RBarut33 teması bu kurulumda yüklenmedi.</strong> Yeni bir sayfa tasarımı için üstteki <a href="' . esc_url( admin_url( 'theme-install.php' ) ) . '">Ekle</a> veya <a href="' . esc_url( admin_url( 'theme-install.php?tab=upload' ) ) . '">Yükle</a> seçeneğini kullanabilirsiniz.</p></div>';
} );

/* Katalog sayfaları arama yapılmadıkça WordPress.org'a hiç istek göndermez (veri tasarrufu, öneri/reklam yok) */
function rbmu_catalog_idle( $args ) {
    $a = (array) $args;
    foreach ( array( 'search', 'author', 'tag', 'user', 'slug' ) as $k ) { if ( ! empty( $a[ $k ] ) ) { return false; } }
    return true;
}
add_filter( 'plugins_api', function ( $res, $action, $args ) {
    if ( 'hot_tags' === $action ) { return array(); }
    if ( 'query_plugins' === $action && rbmu_catalog_idle( $args ) ) {
        return (object) array( 'plugins' => array(), 'info' => array( 'page' => 1, 'pages' => 0, 'results' => 0 ) );
    }
    return $res;
}, 5, 3 );
add_filter( 'themes_api', function ( $res, $action, $args ) {
    if ( 'query_themes' === $action && rbmu_catalog_idle( $args ) ) {
        return (object) array( 'themes' => array(), 'info' => array( 'page' => 1, 'pages' => 0, 'results' => 0 ) );
    }
    if ( 'feature_list' === $action ) { return array(); }
    return $res;
}, 5, 3 );
add_filter( 'wp_prepare_themes_for_js', function ( $themes ) {
    unset( $themes['rbarut33-system-fallback'] );
    return $themes;
} );
/* Gereksiz arka plan istekleri: tarayıcı uyarısı, PHP uyarısı, etkinlik/haber akışı */
add_filter( 'pre_http_request', function ( $pre, $args, $url ) {
    if ( is_string( $url ) && preg_match( '~^https?://api\.wordpress\.org/(core/browse-happy|events)/~', $url ) ) {
        return new WP_Error( 'rb_blocked', 'Kapalı' );
    }
    return $pre;
}, 10, 3 );

/* Başlık düğmeleri: "Ekle" ve "Yükle" iki ayrı, renkli düğme */
add_action( 'admin_footer', function () {
    global $pagenow;
    if ( ! in_array( $pagenow, array( 'themes.php', 'plugins.php', 'theme-install.php', 'plugin-install.php' ), true ) ) { return; }
    ?>
<script>
(function () {
  var p = location.pathname.split('/').pop(), q = location.search;
  function mk(href, txt, cls) { var a = document.createElement('a'); a.href = href; a.className = 'page-title-action ' + cls; a.textContent = txt; return a; }
  if (p === 'themes.php' || p === 'plugins.php') {
    var t = (p === 'themes.php') ? 'theme-install.php' : 'plugin-install.php';
    var add = document.querySelector('.wrap a.page-title-action[href$="' + t + '"]');
    if (add) { add.textContent = 'Ekle'; add.classList.add('rb-ico-add'); add.href = t; var up = mk(t + '?tab=upload', 'Yükle', 'rb-ico-up'); add.parentNode.insertBefore(up, add); }
  } else {
    var h = document.querySelector('.wrap h1.wp-heading-inline') || document.querySelector('.wrap h1');
    if (h && !document.querySelector('.rb-ys-up')) {
      var old = document.querySelector('.upload-view-toggle'); if (old) old.style.display = 'none';
      var isUp = /tab=upload/.test(q);
      var u = mk((p === 'theme-install.php' ? 'theme-install.php' : 'plugin-install.php') + '?tab=upload', 'Yükle', 'rb-ico-up rb-ys-up'),
          e = mk(p, 'Ekle', 'rb-ico-add rb-ys-add');
      h.parentNode.insertBefore(u, h.nextSibling); h.parentNode.insertBefore(e, u.nextSibling);
      if (p === 'theme-install.php' && isUp && old) { var go = function () { old.click(); }; if (document.readyState === 'complete') { setTimeout(go, 300); } else { window.addEventListener('load', function () { setTimeout(go, 300); }); } }
      var sr = document.querySelector('.wp-filter input[type=search]'); if (sr && !isUp) { sr.setAttribute('placeholder', 'Aramak için yazın…'); }
    }
  }
})();
</script>
    <?php
} );

/* ---------------------------------------------------------------- Güncellemeler: açık ---------- */
if ( ! ( defined( 'RB_NO_AUTO_UPDATE' ) && RB_NO_AUTO_UPDATE ) ) {
    add_filter( 'automatic_updater_disabled', '__return_false' );
    add_filter( 'allow_dev_auto_core_updates', '__return_false' );
    add_filter( 'allow_minor_auto_core_updates', '__return_true' );
    add_filter( 'allow_major_auto_core_updates', '__return_true' );
    add_filter( 'auto_update_core', '__return_true' );
    add_filter( 'auto_update_plugin', '__return_true' );
    add_filter( 'auto_update_translation', '__return_true' );
}

/* ---------------------------------------------------------------- Reklam / tanıtım / gereksiz öğeler ---------- */
add_action( 'wp_dashboard_setup', function () {
    remove_action( 'welcome_panel', 'wp_welcome_panel' );
    foreach ( array( 'dashboard_primary', 'dashboard_secondary', 'dashboard_quick_press', 'dashboard_site_health_unused' ) as $id ) {
        remove_meta_box( $id, 'dashboard', 'side' ); remove_meta_box( $id, 'dashboard', 'normal' );
    }
}, 100 );
add_action( 'admin_bar_menu', function ( $bar ) {
    $bar->remove_node( 'wp-logo' );
    $bar->remove_node( 'search' );
    $bar->remove_node( 'rb33-design-shortcut' );
    $rb_wordmark = function_exists( 'rbmu_wordmark_url' ) ? rbmu_wordmark_url() : content_url( 'themes/rbarut33/assets/img/logo.png' );
    $bar->add_node( array( 'id' => 'wp-logo', 'title' => $rb_wordmark ? '<img class="rb33-admin-wordmark" src="' . esc_url( $rb_wordmark ) . '" alt="RBarut33" />' : 'RBarut33', 'href' => home_url( '/' ), 'meta' => array( 'title' => 'Ana sayfaya git' ) ) );
    $bar->remove_node( 'customize-background' );
    $bar->remove_node( 'customize-header' );
}, 999 );
add_filter( 'admin_footer_text', function () { return 'RBarut33 • Modern Defter yönetimi'; } );
add_filter( 'update_footer', '__return_empty_string', 99 );
add_filter( 'xmlrpc_enabled', '__return_false' );
add_filter( 'the_generator', '__return_empty_string' );
add_action( 'init', function () {
    remove_action( 'wp_head', 'wp_generator' );
    remove_action( 'wp_head', 'rsd_link' );
    remove_action( 'wp_head', 'wlwmanifest_link' );
} );
/* Ziyaretçiye dashicons yüklenmez (yalnızca giriş yapmış yöneticiye) */
add_action( 'wp_enqueue_scripts', function () {
    if ( ! is_user_logged_in() ) { wp_dequeue_style( 'dashicons' ); wp_deregister_style( 'dashicons' ); }
}, 100 );

/* WP Mail SMTP: Pro'ya yükseltme, bildirim, pano kutusu ve kullanım izleme kaldırılır (e-posta gönderimi aynen çalışır) */
foreach ( array(
    'wp_mail_smtp_admin_adminbarmenu_has_access', 'wp_mail_smtp_admin_notifications_has_access', 'wp_mail_smtp_admin_dashboard_widget',
    'wp_mail_smtp_admin_education_notice_bar', 'wp_mail_smtp_admin_woo_commerce_active_layer_education_should_display',
    'wp_mail_smtp_usage_tracking_load_allowed', 'wp_mail_smtp_admin_pages_misc_tab_show_usage_tracking_setting',
) as $rb_f ) { add_filter( $rb_f, '__return_false' ); }
unset( $rb_f );

/* ---------------------------------------------------------------- Tasarım: tema renkleri ---------- */
function rbmu_icon_url() {
    foreach ( array( 'assets/img/icon-192.png', 'assets/img/icon.png', 'assets/img/logo.png' ) as $f ) {
        if ( file_exists( WP_CONTENT_DIR . '/themes/rbarut33/' . $f ) ) { return content_url( 'themes/rbarut33/' . $f ); }
    }
    return file_exists( WP_CONTENT_DIR . '/uploads/rbarut33-icon.png' ) ? content_url( 'uploads/rbarut33-icon.png' ) : '';
}
function rbmu_wordmark_url() {
    if ( file_exists( WP_CONTENT_DIR . '/themes/rbarut33/assets/img/logo.png' ) ) return content_url( 'themes/rbarut33/assets/img/logo.png' );
    if ( file_exists( WP_CONTENT_DIR . '/uploads/rbarut33-logo.png' ) ) return content_url( 'uploads/rbarut33-logo.png' );
    return rbmu_icon_url();
}
add_action( 'admin_enqueue_scripts', function () {
    wp_enqueue_style( 'rbarut33-admin', content_url( 'mu-plugins/rbarut33-admin.css' ), array(), filemtime( __DIR__ . '/rbarut33-admin.css' ) );
} );
add_action( 'admin_head', 'rbmu_head_icons' );
add_action( 'login_head', 'rbmu_head_icons' );
function rbmu_head_icons() {
    $i = rbmu_icon_url();
    if ( $i ) { echo '<link rel="icon" href="' . esc_url( $i ) . '">' . "\n"; }
}

/* Giriş ekranı: tema logosu ve renkleri; dil seçici ve WordPress.org bağlantıları yok */
add_filter( 'login_headerurl', function () { return home_url( '/' ); } );
add_filter( 'login_headertext', function () { return get_bloginfo( 'name' ); } );
add_filter( 'login_display_language_dropdown', '__return_false' );
add_action( 'login_enqueue_scripts', function () {
    wp_enqueue_style( 'rbarut33-login', content_url( 'mu-plugins/rbarut33-login.css' ), array(), '2.1.0' );
    $i = content_url( 'themes/rbarut33/assets/img/logo.png' );
    if ( $i ) { wp_add_inline_style( 'rbarut33-login', '.login h1 a{background-image:url("' . esc_url_raw( $i ) . '") !important}' ); }
} );

/* Katalog sayfaları arama yapılmadıkça boş kalır: öneri, etiket bulutu ve hata kutusu gösterilmez */
add_filter( 'admin_body_class', function ( $c ) {
    global $pagenow;
    if ( in_array( $pagenow, array( 'plugin-install.php', 'theme-install.php' ), true ) && empty( $_GET['s'] ) ) { $c .= ' rb-idle-catalog'; }
    return $c;
} );

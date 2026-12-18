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
function rbmu_runtime_theme_slug( $stored = '' ) {
    $stored = is_string( $stored ) ? sanitize_key( $stored ) : '';
    if ( $stored !== '' && is_dir( WP_CONTENT_DIR . '/themes/' . $stored ) ) return $stored;
    if ( is_dir( WP_CONTENT_DIR . '/themes/rbarut33-system-fallback' ) ) return 'rbarut33-system-fallback';
    return $stored;
}
/* Normal tema seçimi serbesttir. Yalnızca seçili tema dosyaları yoksa sistem yedek teması devreye girer. */
add_filter( 'option_template', function ( $v ) { return rbmu_runtime_theme_slug( $v ); } );
add_filter( 'option_stylesheet', function ( $v ) { return rbmu_runtime_theme_slug( $v ); } );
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
/* Tema ve eklentiler için tek RBarut33 Ekle ekranı kullanılır. */


/* Gereksiz arka plan istekleri: tarayıcı uyarısı, PHP uyarısı, etkinlik/haber akışı */
add_filter( 'pre_http_request', function ( $pre, $args, $url ) {
    if ( is_string( $url ) && preg_match( '~^https?://api\.wordpress\.org/(core/browse-happy|events)/~', $url ) ) {
        return new WP_Error( 'rb_blocked', 'Kapalı' );
    }
    return $pre;
}, 10, 3 );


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
    foreach ( array( 'dashboard_primary', 'dashboard_secondary', 'dashboard_quick_press', 'dashboard_site_health', 'dashboard_activity', 'dashboard_site_health_unused' ) as $id ) {
        remove_meta_box( $id, 'dashboard', 'side' );
        remove_meta_box( $id, 'dashboard', 'normal' );
    }
}, 100 );
/* RBarut33 yatay logosu üst çubukta değil, dikey yönetim menüsünün üzerinde gösterilir. */
add_action( 'admin_bar_menu', function ( $bar ) {
    if ( ! current_user_can( 'manage_options' ) ) return;
    if ( is_admin() ) {
        $bar->add_node( array(
            'id' => 'rb33-view-site',
            'title' => '<span class="ab-icon dashicons dashicons-admin-site-alt3" aria-hidden="true"></span><span class="ab-label">Siteyi göster</span>',
            'href' => home_url( '/' ),
            'meta' => array( 'class' => 'rb33-view-site', 'title' => 'Siteyi göster' ),
        ) );
    } else {
        $bar->add_node( array(
            'id' => 'rb33-admin-dashboard',
            'title' => '<span class="ab-icon dashicons dashicons-admin-home" aria-hidden="true"></span><span class="ab-label">Admin paneline geç</span>',
            'href' => admin_url(),
            'meta' => array( 'class' => 'rb33-admin-dashboard', 'title' => 'Admin paneline geç' ),
        ) );
    }
}, 1 );
add_action( 'admin_bar_menu', function ( $bar ) {
    $bar->remove_node( 'wp-logo' );
    $bar->remove_node( 'site-name' );
    $bar->remove_node( 'search' );
    $bar->remove_node( 'rb33-design-shortcut' );
    $bar->remove_node( 'customize-background' );
    $bar->remove_node( 'customize-header' );
}, 999 );
add_action( 'admin_menu', function () {
    remove_submenu_page( 'themes.php', 'rb33-theme-add' );
    remove_submenu_page( 'plugins.php', 'rb33-plugin-add' );
}, 1001 );
add_action( 'admin_head', function () {
    if ( empty( $_GET['embedded'] ) || empty( $_GET['page'] ) || ! in_array( sanitize_key( $_GET['page'] ), array( 'rb33-theme-add', 'rb33-plugin-add' ), true ) ) return;
    echo '<style>#adminmenumain,#wpadminbar,#wpfooter{display:none!important}#wpcontent{margin-left:0!important;padding-left:0!important}#wpbody{padding-top:0!important}#wpbody-content>.wrap.rb33-add-wrap{max-width:none!important;margin:0!important;padding:12px!important}html.wp-toolbar{padding-top:0!important}body.wp-admin{background:#faf3e0!important}</style>';
}, 99 );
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
function rbmu_enqueue_admin_design() {
    $file = __DIR__ . '/rbarut33-admin.css';
    if ( is_readable( $file ) ) {
        wp_enqueue_style( 'rbarut33-admin', content_url( 'mu-plugins/rbarut33-admin.css' ), array(), filemtime( $file ) );
    }
}
add_action( 'admin_enqueue_scripts', 'rbmu_enqueue_admin_design', 100 );
/* Kullanıcı profilindeki "siteyi görüntülerken araç çubuğunu göster" seçeneği açıkken
   aynı bordo-krem araç çubuğu ön yüzde de uygulanır. */
add_action( 'wp_enqueue_scripts', function () {
    if ( is_user_logged_in() && is_admin_bar_showing() ) {
        rbmu_enqueue_admin_design();
    }
}, 100 );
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


/* Tema ve eklenti listelerindeki Ekle düğmesi tek RBarut33 ekleme ekranını açar. */
add_action('admin_footer', function () {
    global $pagenow;
    if (!in_array($pagenow, array('themes.php', 'plugins.php'), true) || !current_user_can('manage_options') || !empty($_GET['embedded'])) return;
    $page = 'themes.php' === $pagenow ? 'rb33-theme-add' : 'rb33-plugin-add';
    $url = admin_url($pagenow . '?page=' . $page . '&embedded=1');
    ?>
    <script>(function(){
      var w=document.querySelector('.wrap'),h=w&&(w.querySelector('h1.wp-heading-inline')||w.querySelector('h1'));
      if(!h||document.getElementById('rb33-add-modal'))return;
      var b=w.querySelector('a.page-title-action')||document.createElement('button');
      b.type='button';b.href='#rb33-add-modal';b.textContent='Ekle';b.className='page-title-action rb33-add-action';
      b.addEventListener('click',function(e){e.preventDefault();
        var modal=document.getElementById('rb33-add-modal');
        if(!modal){modal=document.createElement('div');modal.id='rb33-add-modal';modal.innerHTML='<div class="rb33-add-modal-backdrop"></div><section class="rb33-add-modal-panel" role="dialog" aria-modal="true" aria-label="Ekle"><header><strong>Yeni içerik ekle</strong><button type="button" class="rb33-add-modal-close" aria-label="Kapat">×</button></header><iframe title="Ekle ve yükle" src="<?php echo esc_url($url); ?>"></iframe></section>';document.body.appendChild(modal);modal.querySelector('.rb33-add-modal-close').addEventListener('click',function(){modal.remove()});modal.querySelector('.rb33-add-modal-backdrop').addEventListener('click',function(){modal.remove()});document.addEventListener('keydown',function(e){if(e.key==='Escape'&&document.getElementById('rb33-add-modal'))document.getElementById('rb33-add-modal').remove()},{once:true});}
      });
      if(!b.parentNode)h.parentNode.insertBefore(b,h.nextSibling);
    })();</script>
    <?php
});


/* Yüklü eklentilerde silme işlemi WordPress'in kendi güvenli silme akışıyla sunulur. */
add_filter('plugin_action_links', function($actions, $plugin_file) {
    if (!current_user_can('delete_plugins') || is_plugin_active($plugin_file)) return $actions;
    $url = wp_nonce_url(self_admin_url('plugins.php?action=delete&plugin=' . urlencode($plugin_file)), 'delete-plugin_' . $plugin_file);
    $actions['delete'] = '<a href="' . esc_url($url) . '" class="delete" aria-label="' . 'Sil' . '">' . 'Sil' . '</a>';
    return $actions;
}, 20, 2);

/* Tema silme: etkin tema da güvenli biçimde sistem yedeğine geçilerek silinebilir. */
function rb33_delete_theme_request() {
    if ( ! current_user_can( 'delete_themes' ) ) wp_die( 'Bu işlem için yetkiniz yok.' );
    $slug = isset( $_GET['stylesheet'] ) ? sanitize_key( wp_unslash( $_GET['stylesheet'] ) ) : '';
    if ( ! $slug || 'rbarut33-system-fallback' === $slug ) wp_die( 'Sistem yedek teması silinemez.' );
    check_admin_referer( 'rb33_delete_theme_' . $slug );
    if ( ! function_exists( 'delete_theme' ) ) require_once ABSPATH . 'wp-admin/includes/theme.php';
    $themes = wp_get_themes();
    if ( ! isset( $themes[ $slug ] ) ) wp_die( 'Tema bulunamadı.' );
    if ( get_stylesheet() === $slug ) {
        if ( ! is_dir( WP_CONTENT_DIR . '/themes/rbarut33-system-fallback' ) ) wp_die( 'Sistem yedek teması bulunamadı; etkin tema silinmedi.' );
        switch_theme( 'rbarut33-system-fallback' );
    }
    $deleted = delete_theme( $slug );
    if ( is_wp_error( $deleted ) || false === $deleted || null === $deleted ) {
        wp_die( is_wp_error( $deleted ) ? esc_html( $deleted->get_error_message() ) : 'Tema silinemedi. Sunucu dosya izinlerini kontrol edin.' );
    }
    $remaining = array_diff( array_keys( wp_get_themes() ), array( 'rbarut33-system-fallback' ) );
    if ( empty( $remaining ) ) {
        $redirect_on = function_exists( 'rbarut33_feature_enabled' ) && rbarut33_feature_enabled( get_option( 'rbmu_yon_acik', false ) );
        update_option( 'rb_bakim_acik', ! $redirect_on );
    }
    wp_safe_redirect( add_query_arg( array( 'rb33_theme_deleted' => 1 ), admin_url( 'themes.php' ) ) );
    exit;
}
add_action( 'admin_post_rb33_delete_theme', 'rb33_delete_theme_request' );

add_action('admin_footer-themes.php', function() {
    if (!current_user_can('delete_themes')) return;
    $links = array();
    foreach (wp_get_themes() as $stylesheet => $theme) {
        if ($stylesheet === 'rbarut33-system-fallback') continue;
        $url = wp_nonce_url(admin_url('admin-post.php?action=rb33_delete_theme&stylesheet=' . urlencode($stylesheet)), 'rb33_delete_theme_' . $stylesheet);
        $links[$stylesheet] = $url;
    }
    echo '<script>(function(){var links=' . wp_json_encode($links) . ';function apply(){document.querySelectorAll(".theme[data-slug=\"rbarut33-system-fallback\"]").forEach(function(card){card.remove();});document.querySelectorAll(".theme[data-slug]").forEach(function(card){var slug=card.getAttribute("data-slug");if(!links[slug]||card.querySelector(".rb33-theme-delete"))return;var actions=card.querySelector(".theme-actions")||card.querySelector(".theme-id-container");if(!actions)return;var a=document.createElement("a");a.className="button button-link-delete rb33-theme-delete";a.href=links[slug];a.textContent="Temayı sil";a.addEventListener("click",function(e){if(!window.confirm("Bu temayı kalıcı olarak silmek istiyor musunuz?"))e.preventDefault();});actions.appendChild(a);});}if(document.readyState==="complete")apply();else window.addEventListener("load",apply);})();</script>';
    if ( isset( $_GET['rb33_theme_deleted'] ) ) echo '<div class="notice notice-success is-dismissible"><p>Tema silindi.</p></div>';
});


/* Yatay menü yönetimi ve hesap bağlantılarının dikey menüye taşınması. */
require_once __DIR__ . '/rbarut33-horizontal-menu.php';

<?php
/**
 * Plugin Name: RBarut33 Görünüm
 * Description: Özelleştir ekranını tema renklerine geçirir; WordPress logosu yerine site simgesini gösterir.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function rbmu_logo() {
    $theme_icon = WP_CONTENT_DIR . '/themes/rbarut33/assets/img/icon.png';
    if ( file_exists( $theme_icon ) ) return content_url( 'themes/rbarut33/assets/img/icon.png' );
    $uploaded_icon = WP_CONTENT_DIR . '/uploads/rbarut33-icon.png';
    return file_exists( $uploaded_icon ) ? content_url( 'uploads/rbarut33-icon.png' ) : '';
}

/* Site simgesi seçilmemişse (sekme, düzenleyici, favicon) RBarut33 simgesi kullanılır */
add_filter( 'get_site_icon_url', function ( $url ) { return $url ? $url : rbmu_logo(); } );

function rbmu_logo_stili() {
    $u = esc_url( rbmu_logo() );
    echo '<style>.dashicons-wordpress:before,.dashicons-wordpress-alt:before,#wp-admin-bar-wp-logo .ab-icon:before{content:""!important;display:inline-block;width:20px;height:20px;background:url("' . $u . '") center/contain no-repeat;border-radius:22%}'
        . '.edit-post-fullscreen-mode-close,.edit-post-fullscreen-mode-close:before,.edit-post-fullscreen-mode-close img,#wp-admin-bar-site-name img,#wp-admin-bar-wp-logo img{border-radius:22%!important;box-shadow:none!important}'
        . '.edit-post-fullscreen-mode-close svg,.edit-site-site-hub svg.components-icon{display:none}'
        . '.edit-post-fullscreen-mode-close{background:#800020 url("' . $u . '") center/36px no-repeat!important}</style>';
}
add_action( 'admin_head', 'rbmu_logo_stili' );
add_action( 'wp_head', function () { if ( is_admin_bar_showing() ) { rbmu_logo_stili(); } } );
add_action( 'customize_controls_print_styles', 'rbmu_logo_stili' );

add_action( 'customize_controls_print_styles', function () { ?>
<style>
body.wp-customizer, #customize-controls, #customize-theme-controls, .wp-full-overlay-sidebar, .wp-full-overlay-sidebar-content { background:#FAF3E0; color:#1f1f1f; font-family:"Times New Roman",Times,serif; }
#customize-header-actions, #customize-footer-actions, .wp-full-overlay-header, .wp-full-overlay-footer { background:#FAF3E0; border-color:#800020; }
#customize-controls .customize-info, .customize-section-title, .customize-panel-back, .customize-section-back { background:#fffaf0; border-color:rgba(128,0,32,.35); color:#800020; }
#customize-theme-controls .accordion-section-title, #customize-theme-controls .control-section .accordion-section-title { background:#fffaf0; color:#800020; border-bottom:1.5px solid rgba(128,0,32,.3); }
#customize-theme-controls .control-section .accordion-section-title:hover, #customize-theme-controls .control-section .accordion-section-title:focus-within { background:rgba(0,100,0,.1); color:#006400; border-left-color:#006400; }
#customize-controls h3, .customize-control-title, #customize-controls .preview-notice { color:#800020; font-family:"Times New Roman",Times,serif; }
#customize-controls input[type=text], #customize-controls input[type=url], #customize-controls input[type=number], #customize-controls input[type=search], #customize-controls select, #customize-controls textarea { background:#fffdf6; border:1.5px solid #800020; border-radius:8px; }
#customize-controls input[type=checkbox]:checked { background:#006400; border-color:#006400; }
#customize-controls input[type=checkbox]:checked:before { filter:brightness(0) invert(1); }
#customize-controls .button, #customize-controls .button-secondary { color:#800020; border-color:#800020; background:#fffaf0; }
#customize-controls .button-primary, #customize-controls #save { color:#fff; background:#800020; border-color:#800020; }
#customize-controls .button-primary:disabled, #customize-controls #save:disabled { color:#fff!important; background:#a8707d!important; border-color:#a8707d!important; }
#customize-controls .devices button.active { border-bottom-color:#800020; }
</style>
<?php }, 99 );

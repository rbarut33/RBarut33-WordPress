<?php
/**
 * Plugin Name: RBarut33 Arayüz İsimleri
 * Description: Giriş ve yönetim ekranında görünen adları değiştirir. Dosya adlarına dokunmaz.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

/* Görünen adı değiştirmek için yalnızca bu satırı düzenleyin. */
define( 'RB_GORUNEN_AD', 'RBarut33' );

function rbmu_ad( $yazi ) {
    global $pagenow;
    if ( ! is_admin() && 'wp-login.php' !== $pagenow ) { return $yazi; }
    /* wordpress.org / WordPress.com gibi adresler olduğu gibi kalır */
    return preg_replace( '~\bWordPress\b(?!\.(org|com|net))~u', RB_GORUNEN_AD, $yazi );
}
foreach ( array( 'gettext', 'gettext_with_context', 'ngettext', 'ngettext_with_context' ) as $rb_f ) {
    add_filter( $rb_f, 'rbmu_ad', 20 );
}
unset( $rb_f );

/* Tarayıcı sekmesindeki başlık */
add_filter( 'admin_title', function ( $tam, $baslik ) { return $baslik . ' ‹ ' . get_bloginfo( 'name' ); }, 20, 2 );
add_filter( 'login_title', function ( $tam, $baslik ) { return $baslik . ' ‹ ' . get_bloginfo( 'name' ); }, 20, 2 );
/* Alt bilgideki sürüm yazısı */
add_filter( 'update_footer', '__return_empty_string', 99 );

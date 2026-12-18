<?php
/**
 * Plugin Name: RBarut33 Yazı Tipi
 * Description: Görünüm > Yazı Tipi. Bunny Fonts, Google Fonts veya Fontshare'den yazı tipi seçilir.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function rbmu_yazi_kaynaklar() {
    return array( 'bunny' => 'Bunny Fonts', 'google' => 'Google Fonts', 'fontshare' => 'Fontshare' );
}

function rbmu_yazi_ayar( $v = null ) {
    if ( null === $v ) { $v = get_option( 'rbmu_yazi', array() ); }
    if ( isset( $v['secim'] ) ) {
        $p = explode( '|', (string) $v['secim'], 2 );
        $v = 2 === count( $p ) ? array( 'kaynak' => $p[0], 'ad' => $p[1] ) : array();
    }
    $k  = isset( $v['kaynak'], rbmu_yazi_kaynaklar()[ $v['kaynak'] ] ) ? $v['kaynak'] : 'bunny';
    $ad = isset( $v['ad'] ) ? trim( preg_replace( '~[^A-Za-z0-9 ]~', '', (string) $v['ad'] ) ) : '';
    return array( 'kaynak' => $k, 'ad' => $ad );
}

function rbmu_yazi_url( $a ) {
    $slug = str_replace( ' ', '-', strtolower( $a['ad'] ) );
    if ( 'google' === $a['kaynak'] ) {
        return 'https://fonts.googleapis.com/css2?family=' . str_replace( ' ', '+', $a['ad'] ) . ':wght@400;700&display=swap';
    }
    if ( 'fontshare' === $a['kaynak'] ) {
        return 'https://api.fontshare.com/v2/css?f[]=' . $slug . '@400,700&display=swap';
    }
    return 'https://fonts.bunny.net/css?family=' . $slug . ':400,700&display=swap';
}

function rbmu_yazi_bas() {
    $a = rbmu_yazi_ayar();
    if ( '' === $a['ad'] ) { return; }
    $f = '"' . $a['ad'] . '", "Times New Roman", serif';
    echo '<link rel="stylesheet" href="' . esc_url( rbmu_yazi_url( $a ) ) . '">';
    echo '<style>:root{--font:' . $f . ' !important}'
        . 'body,h1,h2,h3,h4,input,select,textarea,button,table,#adminmenu,#wpadminbar .ab-item,#wpadminbar .ab-label{font-family:' . $f . ' !important}</style>';
}
// Eski font seçimi korunur; tek yönetim ekranı yeni Font sayfasıdır.


add_action( 'admin_init', function () {
    register_setting( 'rbmu_yazi', 'rbmu_yazi', array( 'sanitize_callback' => function ( $v ) {
        return rbmu_yazi_ayar( (array) $v );
    } ) );
} );

/* Dile göre liste: Türkçede yalnızca Türkçe harfleri destekleyenler; diğer dillerde ek seçenekler. */
function rbmu_yazi_liste() {
    $l = array(
        'Lora', 'Merriweather', 'EB Garamond', 'Noto Serif', 'Source Serif 4',
        'Literata', 'Crimson Pro', 'Libre Baskerville', 'Nunito', 'Open Sans', 'Inter',
    );
    $secenek = array();
    foreach ( array( 'bunny', 'google' ) as $k ) {
        foreach ( $l as $ad ) { $secenek[] = array( $k, $ad ); }
    }
    if ( 0 !== strpos( get_user_locale(), 'tr' ) ) {
        foreach ( array( 'Satoshi', 'General Sans', 'Cabinet Grotesk' ) as $ad ) { $secenek[] = array( 'fontshare', $ad ); }
    }
    return $secenek;
}

// Eski "Yazı Tipi" yönetim sayfası kaldırıldı. Tüm ayarlar Görünüm > Font altında toplanır.

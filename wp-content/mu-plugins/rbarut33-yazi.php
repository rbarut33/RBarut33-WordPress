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
add_action( 'wp_head', 'rbmu_yazi_bas', 999 );
add_action( 'admin_head', 'rbmu_yazi_bas', 999 );
add_action( 'login_head', 'rbmu_yazi_bas', 999 );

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

add_action( 'admin_menu', function () {
    add_theme_page( 'Yazı Tipi', 'Yazı Tipi', 'manage_options', 'rbmu-yazi', function () {
        $a     = rbmu_yazi_ayar();
        $tr    = 0 === strpos( get_user_locale(), 'tr' );
        $secili = '' === $a['ad'] ? '' : $a['kaynak'] . '|' . $a['ad']; ?>
        <div class="wrap">
            <h1><?php echo $tr ? 'Yazı Tipi' : 'Font'; ?></h1>
            <form method="post" action="options.php" class="card">
                <?php settings_fields( 'rbmu_yazi' ); ?>
                <p><select name="rbmu_yazi[secim]">
                    <option value="">Times New Roman</option>
                    <?php $kaynaklar = rbmu_yazi_kaynaklar(); foreach ( rbmu_yazi_liste() as $s ) : $d = $s[0] . '|' . $s[1]; ?>
                        <option value="<?php echo esc_attr( $d ); ?>" <?php selected( $secili, $d ); ?>><?php echo esc_html( $s[1] . ' (' . $kaynaklar[ $s[0] ] . ')' ); ?></option>
                    <?php endforeach; ?>
                </select></p>
                <?php submit_button( $tr ? 'Kaydet' : 'Save' ); ?>
                <p><?php echo $tr ? 'Örnek: Pijamalı hasta yağız şoföre çabucak güvendi. İIığ' : 'The quick brown fox jumps over the lazy dog.'; ?></p>
            </form>
        </div>
        <?php
    } );
} );

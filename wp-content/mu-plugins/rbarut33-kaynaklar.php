<?php
/**
 * RBarut33 harici depo kurulum yardımcıları.
 * Ayrı arama veya kaynak sayfası oluşturmaz.
 */
if (!defined('ABSPATH')) { exit; }
/* İndirme adresi sunucuda kurulur; dışarıdan adres kabul edilmez. Döner: array(adres, klasör) */
function rbmu_paket( $k, $kimlik ) {
    $ad = '[A-Za-z0-9_-][A-Za-z0-9_.-]*';
    if ( 'gitlab' === $k && preg_match( "~^(\d+)\|($ad)$~", $kimlik, $m ) ) {
        return array( 'https://gitlab.com/api/v4/projects/' . $m[1] . '/repository/archive.zip', $m[2] );
    }
    if ( 'codeberg' === $k && preg_match( "~^($ad)/($ad)\|($ad)$~", $kimlik, $m ) ) {
        return array( 'https://codeberg.org/' . $m[1] . '/' . $m[2] . '/archive/' . $m[3] . '.zip', $m[2] );
    }
    if ( 'github' === $k && preg_match( "~^($ad)/($ad)$~", $kimlik, $m ) ) {
        return array( 'https://api.github.com/repos/' . $m[1] . '/' . $m[2] . '/zipball', $m[2] );
    }
    return null;
}

function rbmu_kur( $tur, $paket ) {
    require_once ABSPATH . 'wp-admin/includes/file.php';
    require_once ABSPATH . 'wp-admin/includes/misc.php';
    require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';

    $duzelt = function ( $kaynak, $uzak ) use ( $paket ) {
        global $wp_filesystem;
        if ( is_wp_error( $kaynak ) ) { return $kaynak; }
        $yeni = trailingslashit( $uzak ) . sanitize_file_name( $paket[1] ) . '/';
        if ( trailingslashit( $kaynak ) === $yeni ) { return $kaynak; }
        return $wp_filesystem->move( $kaynak, $yeni ) ? $yeni : new WP_Error( 'rbmu_klasor', 'Klasör adı değiştirilemedi.' );
    };
    add_filter( 'upgrader_source_selection', $duzelt, 10, 2 );
    $arayuz    = new WP_Upgrader_Skin();
    $yukleyici = 'eklenti' === $tur ? new Plugin_Upgrader( $arayuz ) : new Theme_Upgrader( $arayuz );
    $yukleyici->install( $paket[0] );
    remove_filter( 'upgrader_source_selection', $duzelt, 10 );
}


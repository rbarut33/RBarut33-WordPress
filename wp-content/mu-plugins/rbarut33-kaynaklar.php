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

function rbmu_ara_sayfa( $tur ) {
    if ( ! current_user_can( 'eklenti' === $tur ? 'install_plugins' : 'install_themes' ) ) { return; }
    $k = isset( $_GET['k'] ) ? sanitize_key( $_GET['k'] ) : 'github';
    if ( ! isset( rbmu_kaynaklar()[ $k ] ) ) { $k = 'github'; }
    echo '<div class="wrap"><h1>' . ( 'eklenti' === $tur ? 'Eklenti ara' : 'Tema ara' ) . '</h1>';
    rbmu_kaynak_cubugu( $tur, $k );
    echo '<div class="notice notice-warning inline"><p>Bu kaynaklardaki paketler WordPress.org denetiminden geçmez. Yalnızca güvendiğiniz geliştiricinin paketini kurun.</p></div>';

    if ( isset( $_POST['rbmu_kimlik'] ) ) {
        check_admin_referer( 'rbmu_kur' );
        $paket = rbmu_paket( $k, sanitize_text_field( wp_unslash( $_POST['rbmu_kimlik'] ) ) );
        if ( $paket ) { rbmu_kur( $tur, $paket ); }
        echo '</div>';
        return;
    }

    $q = isset( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : '';
    echo '<form method="get"><input type="hidden" name="page" value="rbmu-ara-' . esc_attr( $tur ) . '">';
    echo '<input type="hidden" name="k" value="' . esc_attr( $k ) . '">';
    echo '<input type="search" name="q" value="' . esc_attr( $q ) . '" placeholder="Ara"> <button class="button">Ara</button></form>';

    if ( '' !== $q ) {
        $sonuc = rbmu_ara( $k, $q, $tur );
        if ( null === $sonuc ) {
            echo '<p>Kaynak yanıt vermedi. Biraz sonra tekrar deneyin.</p>';
        } elseif ( ! $sonuc ) {
            echo '<p>Sonuç bulunamadı.</p>';
        } else {
            foreach ( $sonuc as $r ) {
                echo '<div class="card"><h2><a target="_blank" rel="noopener" href="' . esc_url( $r[1] ) . '">' . esc_html( $r[0] ) . '</a></h2>';
                echo '<p>' . esc_html( $r[2] ) . '</p><p>★ ' . (int) $r[3] . '</p><form method="post">';
                wp_nonce_field( 'rbmu_kur' );
                echo '<input type="hidden" name="rbmu_kimlik" value="' . esc_attr( $r[4] ) . '"><button class="button button-primary">Kur</button></form></div>';
            }
        }
    }
    echo '</div>';
}

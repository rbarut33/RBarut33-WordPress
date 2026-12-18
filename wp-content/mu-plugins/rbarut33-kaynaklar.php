<?php
/**
 * Plugin Name: RBarut33 Eklenti ve Tema Kaynakları
 * Description: Eklenti/tema ekleme ekranında kaynak seçimi: Yükle, WordPress.org, GitHub, GitLab, Codeberg.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function rbmu_kaynaklar() {
    return array( 'github' => 'GitHub', 'gitlab' => 'GitLab', 'codeberg' => 'Codeberg' );
}

function rbmu_kaynak_cubugu( $tur, $etkin ) {
    $ekle = 'eklenti' === $tur ? 'plugin-install.php' : 'theme-install.php';
    $ara  = ( 'eklenti' === $tur ? 'plugins.php' : 'themes.php' ) . '?page=rbmu-ara-' . $tur;
    $liste = array(
        'yukle' => array( 'Yükle', $ekle . '?tab=upload' ),
        'wp'    => array( 'WordPress.org', $ekle . ( 'eklenti' === $tur ? '?tab=featured' : '?browse=popular' ) ),
    );
    foreach ( rbmu_kaynaklar() as $k => $ad ) { $liste[ $k ] = array( $ad, $ara . '&k=' . $k ); }
    echo '<p style="margin:12px 0;display:flex;flex-wrap:wrap;gap:6px">';
    foreach ( $liste as $k => $v ) {
        echo '<a class="button' . ( $k === $etkin ? ' button-primary' : '' ) . '" href="' . esc_url( admin_url( $v[1] ) ) . '">' . esc_html( $v[0] ) . '</a>';
    }
    echo '</p>';
}

/* "Ekle" ekranı önce Yükle bölümüyle açılır */
foreach ( array( 'load-plugin-install.php' => 'plugin-install.php', 'load-theme-install.php' => 'theme-install.php' ) as $rb_h => $rb_s ) {
    add_action( $rb_h, function () use ( $rb_s ) {
        if ( empty( $_GET ) && 'GET' === $_SERVER['REQUEST_METHOD'] ) {
            wp_safe_redirect( admin_url( $rb_s . '?tab=upload' ) );
            exit;
        }
    } );
}

add_action( 'all_admin_notices', function () {
    global $pagenow;
    $etkin = isset( $_GET['tab'] ) && 'upload' === $_GET['tab'] ? 'yukle' : 'wp';
    if ( 'plugin-install.php' === $pagenow && current_user_can( 'install_plugins' ) ) { rbmu_kaynak_cubugu( 'eklenti', $etkin ); }
    if ( 'theme-install.php' === $pagenow && current_user_can( 'install_themes' ) ) { rbmu_kaynak_cubugu( 'tema', $etkin ); }
} );

add_action( 'admin_menu', function () {
    add_plugins_page( 'Eklenti kaynakları', 'Eklenti kaynakları', 'install_plugins', 'rbmu-ara-eklenti', function () { rbmu_ara_sayfa( 'eklenti' ); } );
    add_theme_page( 'Tema kaynakları', 'Tema kaynakları', 'install_themes', 'rbmu-ara-tema', function () { rbmu_ara_sayfa( 'tema' ); } );
} );

/* Arama sonuçları ortak biçime çevrilir: ad, adres, açıklama, yıldız, kimlik */
function rbmu_ara( $k, $q, $tur ) {
    $konu = 'eklenti' === $tur ? 'wordpress-plugin' : 'wordpress-theme';
    if ( 'gitlab' === $k ) {
        $url = 'https://gitlab.com/api/v4/projects?per_page=20&order_by=star_count&topic=' . $konu . '&search=' . rawurlencode( $q );
    } elseif ( 'codeberg' === $k ) {
        $url = 'https://codeberg.org/api/v1/repos/search?limit=20&includeDesc=true&q=' . rawurlencode( $q );
    } else {
        $url = 'https://api.github.com/search/repositories?per_page=20&q=' . rawurlencode( $q . ' topic:' . $konu );
    }
    $cevap = wp_remote_get( $url );
    if ( is_wp_error( $cevap ) || 200 !== wp_remote_retrieve_response_code( $cevap ) ) { return null; }
    $veri = json_decode( wp_remote_retrieve_body( $cevap ), true );
    if ( 'gitlab' !== $k ) { $veri = $veri[ 'github' === $k ? 'items' : 'data' ] ?? null; }
    if ( ! is_array( $veri ) ) { return null; }
    $sonuc = array();
    foreach ( $veri as $r ) {
        if ( 'gitlab' === $k ) {
            $sonuc[] = array( $r['path_with_namespace'], $r['web_url'], (string) ( $r['description'] ?? '' ), (int) ( $r['star_count'] ?? 0 ), $r['id'] . '|' . $r['path'] );
        } else {
            $kimlik  = 'codeberg' === $k ? $r['full_name'] . '|' . $r['default_branch'] : $r['full_name'];
            $sonuc[] = array( $r['full_name'], $r['html_url'], (string) ( $r['description'] ?? '' ), (int) ( $r['stargazers_count'] ?? $r['stars_count'] ?? 0 ), $kimlik );
        }
    }
    return $sonuc;
}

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

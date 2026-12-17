<?php
/**
 * Plugin Name: RBarut33 İlk Kurulum Ayarları
 * Description: Bir kez çalışır: Türkiye saati/biçimleri, kalıcı bağlantılar, yorum ayarları ve tema görsellerini Ortamlar'a (site simgesi dahil) ekler.
 * Version: 1.0.0
 * Kapatmak için wp-config.php: define('RB_NO_SEED', true);
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

add_action( 'admin_init', function () {
    if ( ( defined( 'RB_NO_SEED' ) && RB_NO_SEED ) || get_option( 'rbmu_setup_v1' ) || ! current_user_can( 'manage_options' ) || wp_doing_ajax() ) { return; }
    update_option( 'rbmu_setup_v1', time(), false );

    /* Genel */
    $tz = (string) get_option( 'timezone_string' );
    if ( '' === $tz || 'UTC' === $tz ) { update_option( 'timezone_string', 'Europe/Istanbul' ); update_option( 'gmt_offset', '' ); }
    update_option( 'date_format', 'j F Y' );
    update_option( 'time_format', 'H:i' );
    update_option( 'start_of_week', 1 );
    if ( '' === trim( (string) get_option( 'blogdescription' ) ) || 'Just another WordPress site' === get_option( 'blogdescription' ) ) {
        update_option( 'blogdescription', 'Defterimden sayfalar: yazılar, notlar ve düşünceler' );
    }
    /* Yazma / okuma / tartışma */
    update_option( 'use_smilies', 1 );
    update_option( 'blog_public', 1 );
    update_option( 'default_ping_status', 'closed' );
    update_option( 'default_pingback_flag', 0 );
    update_option( 'default_comment_status', 'open' );
    update_option( 'require_name_email', 1 );
    update_option( 'comment_registration', 0 );
    update_option( 'comment_moderation', 0 );
    update_option( 'comment_previously_approved', 1 );
    update_option( 'thread_comments', 1 );
    update_option( 'close_comments_for_old_posts', 0 );
    update_option( 'show_avatars', 1 );
    /* Ortam */
    update_option( 'uploads_use_yearmonth_folders', 1 );
    update_option( 'image_default_link_type', 'none' );
    /* Kalıcı bağlantılar: düz ise /yazi-adi/ (eski Blogger adresleri tema tarafından yönlendirilir) */
    if ( '' === (string) get_option( 'permalink_structure' ) ) {
        update_option( 'permalink_structure', '/%postname%/' );
        update_option( 'rbmu_flush', 1, false );
    }

    /* Tema görsellerini Ortamlar'a tanıt; simge site simgesi olur */
    require_once ABSPATH . 'wp-admin/includes/file.php';
    require_once ABSPATH . 'wp-admin/includes/image.php';
    $dir = get_theme_root() . '/rbarut33/assets/img/';
    $up  = wp_upload_dir();
    if ( ! empty( $up['error'] ) ) { return; }
    $titles = array( 'icon.png' => 'RBarut33 Simge', 'logo.png' => 'RBarut33 Logo', 'avatar.png' => 'Varsayılan Avatar', 'avatar-yazar.png' => 'Yazar Avatarı' );
    foreach ( $titles as $f => $t ) {
        if ( ! file_exists( $dir . $f ) ) { continue; }
        $name = 'rbarut33-' . $f;
        $dest = trailingslashit( $up['path'] ) . wp_unique_filename( $up['path'], $name );
        if ( ! @copy( $dir . $f, $dest ) ) { continue; }
        $type = wp_check_filetype( $dest );
        $id = wp_insert_attachment( array( 'post_mime_type' => $type['type'], 'post_title' => $t, 'post_content' => '', 'post_status' => 'inherit' ), $dest );
        if ( is_wp_error( $id ) || ! $id ) { continue; }
        wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $dest ) );
        update_post_meta( $id, '_wp_attachment_image_alt', $t );
        if ( 'icon.png' === $f ) { update_option( 'site_icon', $id ); }
        if ( 'logo.png' === $f && current_theme_supports( 'custom-logo' ) ) { set_theme_mod( 'custom_logo', $id ); }
    }
} );
add_action( 'init', function () {
    if ( get_option( 'rbmu_flush' ) ) { delete_option( 'rbmu_flush' ); flush_rewrite_rules( false ); }
}, 99 );

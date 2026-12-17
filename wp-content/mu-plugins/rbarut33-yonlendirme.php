<?php
/**
 * Plugin Name: RBarut33 Site Yönlendirme
 * Description: Özelleştir > Yönlendirme. Açıkken ziyaretçiler aynı yol korunarak yeni kök adrese gönderilir.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

add_action( 'customize_register', function ( $c ) {
    $c->add_section( 'rbmu_yon', array( 'title' => 'YÖNLENDİRME', 'priority' => 3 ) );
    $c->add_setting( 'rbmu_yon_acik', array( 'type' => 'option', 'default' => '', 'capability' => 'manage_options', 'sanitize_callback' => function ( $v ) { return $v ? '1' : ''; } ) );
    $c->add_control( 'rbmu_yon_acik', array( 'section' => 'rbmu_yon', 'type' => 'checkbox', 'label' => 'Yönlendirme açık' ) );
    $c->add_setting( 'rbmu_yon_adres', array( 'type' => 'option', 'default' => '', 'capability' => 'manage_options', 'sanitize_callback' => 'esc_url_raw' ) );
    $c->add_control( 'rbmu_yon_adres', array( 'section' => 'rbmu_yon', 'type' => 'url', 'label' => 'Yeni kök adres', 'description' => 'Örnek: https://yenisite.com' ) );
} );

/* Yöneticiler yönlendirilmez; panel ve giriş ekranı bu kancadan geçmez. */
add_action( 'template_redirect', function () {
    if ( ! get_option( 'rbmu_yon_acik' ) || current_user_can( 'manage_options' ) || is_customize_preview() ) { return; }
    $hedef = untrailingslashit( (string) get_option( 'rbmu_yon_adres' ) );
    $h     = wp_parse_url( $hedef, PHP_URL_HOST );
    if ( ! $h || 0 === strcasecmp( $h, (string) wp_parse_url( home_url(), PHP_URL_HOST ) ) ) { return; }
    $istek = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '/';
    $taban = untrailingslashit( (string) wp_parse_url( home_url(), PHP_URL_PATH ) );
    if ( '' !== $taban && 0 === strpos( $istek, $taban . '/' ) ) { $istek = substr( $istek, strlen( $taban ) ); }
    wp_redirect( esc_url_raw( add_query_arg( 'kaynak', 'yonlendirme', $hedef . $istek ) ), 302 );
    exit;
}, 0 );

<?php
/**
 * Güvenlik başlıkları ve HTTP→HTTPS yönlendirmesi (Noroxi karnesi 7 Ara 2026 bulguları).
 *
 * Bir sorun çıkarsa wp-config.php'ye şunlardan birini ekleyerek ilgili parçayı kapatabilirsiniz:
 *   define('RB_NO_FORCE_HTTPS', true);   // HTTPS yönlendirmesini kapatır
 *   define('RB_NO_SEC_HEADERS', true);   // tüm güvenlik başlıklarını kapatır
 */
if (!defined('ABSPATH')) {
    exit;
}

/** HTTP isteklerini 301 ile HTTPS'e yönlendirir (döngü korumalı). */
function rbarut33_force_https() {
    if (defined('RB_NO_FORCE_HTTPS') && RB_NO_FORCE_HTTPS) { return; }
    if (is_admin() || (defined('WP_CLI') && WP_CLI) || (defined('DOING_CRON') && DOING_CRON)) { return; }
    if (is_ssl()) { return; }
    $xfp = isset($_SERVER['HTTP_X_FORWARDED_PROTO']) ? strtolower((string) $_SERVER['HTTP_X_FORWARDED_PROTO']) : '';
    if (strpos($xfp, 'https') !== false) { return; }
    if (!empty($_SERVER['HTTP_X_FORWARDED_SSL']) && strtolower((string) $_SERVER['HTTP_X_FORWARDED_SSL']) === 'on') { return; }
    if (!empty($_SERVER['HTTP_CF_VISITOR']) && strpos((string) $_SERVER['HTTP_CF_VISITOR'], 'https') !== false) { return; }
    $method = isset($_SERVER['REQUEST_METHOD']) ? $_SERVER['REQUEST_METHOD'] : 'GET';
    if ($method !== 'GET' && $method !== 'HEAD') { return; }
    /* Döngü koruması: sunucu TLS'i arkada bitirip PHP'ye bildirmiyorsa ikinci istekte yönlendirmeyi bırak */
    if (!empty($_COOKIE['rb_https'])) { return; }
    $host = isset($_SERVER['HTTP_HOST']) ? preg_replace('~[^A-Za-z0-9.:\-\[\]]~', '', (string) $_SERVER['HTTP_HOST']) : '';
    if ($host === '') { return; }
    $uri = isset($_SERVER['REQUEST_URI']) ? (string) $_SERVER['REQUEST_URI'] : '/';
    $uri = str_replace(array("\r", "\n"), '', $uri);
    @setcookie('rb_https', '1', time() + 120, '/', '', false, true);
    header('Location: https://' . $host . $uri, true, 301);
    exit;
}
add_action('init', 'rbarut33_force_https', 1);

/** Güvenlik başlıkları */
function rbarut33_security_headers() {
    if (defined('RB_NO_SEC_HEADERS') && RB_NO_SEC_HEADERS) { return; }
    if (headers_sent()) { return; }
    /* Sürüm sızdıran başlık (sunucu izin veriyorsa) */
    @header_remove('X-Powered-By');

    /* HSTS: HTTP üzerinden gönderilirse tarayıcılar zaten yok sayar */
    header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), payment=(), usb=(), geolocation=()');

    /* Zorunlu CSP: betik/stil yüklemeyi kısıtlamayan, sitenin çalışmasını bozmayan güvenli yönergeler */
    header("Content-Security-Policy: object-src 'none'; base-uri 'self'; frame-ancestors 'self'");

    /* Tam CSP: önce yalnızca rapor modunda. Tarayıcı konsolunda ihlal görmezseniz aşağıdaki
       "Content-Security-Policy-Report-Only" adını "Content-Security-Policy" yaparak zorunlu hâle getirin. */
    $csp = "default-src 'self'; "
        . "script-src 'self' 'unsafe-inline' https://cdnjs.cloudflare.com https://www.googletagmanager.com https://www.google-analytics.com https://www.youtube.com https://player.twitch.tv https://player.kick.com https://connect.facebook.net; "
        . "style-src 'self' 'unsafe-inline' https://cdnjs.cloudflare.com; "
        . "font-src 'self' data: https://cdnjs.cloudflare.com; "
        . "img-src 'self' data: blob: https:; "
        . "media-src 'self' data: blob: https:; "
        . "connect-src 'self' https://api.follow.it https://web.rbarut33.workers.dev https://www.google-analytics.com https://*.google-analytics.com; "
        . "frame-src https://www.youtube.com https://www.youtube-nocookie.com https://player.twitch.tv https://player.kick.com https://www.facebook.com; "
        . "worker-src 'self'; manifest-src 'self'; form-action 'self' https://api.follow.it; "
        . "object-src 'none'; base-uri 'self'; frame-ancestors 'self'";
    header('Content-Security-Policy-Report-Only: ' . $csp);
}
add_action('send_headers', 'rbarut33_security_headers', 1);

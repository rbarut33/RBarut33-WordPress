<?php
/**
 * Çerez / izin tercihleri: herkese, her cihazda sorulur. Kategoriler:
 *  - Gerekli (her zaman açık)   - İstatistik (Google Analytics / Site Kit)   - Gömülü içerik (YouTube, Twitch, Kick, Facebook)
 * İzin verilene kadar istatistik kodları ve gömülü iframe'ler çalıştırılmaz (sayfa çıktısında etkisizleştirilir).
 * Not: Site Kit/Analytics kodunun biçimi eklenti güncellemesiyle değişirse süzgeç yakalayamayabilir; sayfa kaynağında "gtag" arayarak denetle.
 */
if (!defined('ABSPATH')) { exit; }

function rbarut33_consent_filter($html) {
    if (stripos($html, '<html') === false) { return $html; }
    $html = preg_replace_callback('~<script\\b([^>]*)>(.*?)</script>~is', function ($m) {
        $all = $m[1] . $m[2];
        if (stripos($m[1], 'data-rb-keep') !== false) { return $m[0]; }
        if (!preg_match('~googletagmanager\\.com|google-analytics\\.com|\\bgtag\\s*\\(|\\bdataLayer\\b~i', $all)) { return $m[0]; }
        $attrs = preg_replace('~\\s(type|data-rb-consent)=("[^"]*"|\'[^\']*\')~i', '', $m[1]);
        return '<script' . $attrs . ' type="text/plain" data-rb-consent="a">' . $m[2] . '</script>';
    }, $html);
    $html = preg_replace_callback('~<iframe\\b([^>]*?)\\ssrc=("|\')(https?:)?(//[^"\']*(?:youtube\\.com|youtube-nocookie\\.com|youtu\\.be|twitch\\.tv|kick\\.com|facebook\\.com)[^"\']*)\\2([^>]*)>~i', function ($m) {
        $src = ($m[3] ? $m[3] : 'https:') . $m[4];
        return '<div class="rb-embed-hold" data-rb-hold>Bu içerik üçüncü taraftan (YouTube, Twitch, Kick veya Facebook) gelir. <button type="button" class="rb-embed-ok">İzin ver ve göster</button></div>'
            . '<iframe' . $m[1] . ' data-rb-src="' . esc_attr($src) . '" src="about:blank" hidden' . $m[5] . '>';
    }, $html);
    return $html;
}
add_action('template_redirect', function () {
    if (is_admin() || is_feed() || is_robots() || (function_exists('wp_doing_ajax') && wp_doing_ajax())) { return; }
    ob_start('rbarut33_consent_filter');
}, 1);

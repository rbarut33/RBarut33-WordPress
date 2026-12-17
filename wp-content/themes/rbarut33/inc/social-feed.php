<?php
/**
 * Hakkımda sayfası: son paylaşımlar (Bluesky, Facebook, X) ve [rbarut33_sosyal] kısayolu.
 * Anahtarlar sayfa içinde değil, wp-config.php içinde tanımlanır:
 *   define('RBARUT33_FB_TOKEN', '...');   // Facebook sayfa erişim jetonu (zorunlu)
 *   define('RBARUT33_X_BEARER', '...');   // X API bearer jetonu (zorunlu)
 *   define('RBARUT33_FB_PAGE', 'RBarut33Web'); // isteğe bağlı
 *   define('RBARUT33_X_USER', 'rbarut33');     // isteğe bağlı
 * Veriler 15 dakika önbelleğe alınır. Hata olursa 5 dakika beklenir.
 */
if (!defined('ABSPATH')) { exit; }

function rbarut33_sf_get($url, $headers = array()) {
    $key = 'rbsf_' . md5($url);
    $cached = get_transient($key);
    if ($cached !== false) {
        return isset($cached['__err']) ? null : $cached;
    }
    $res = wp_remote_get($url, array('timeout' => 8, 'headers' => $headers));
    if (is_wp_error($res) || wp_remote_retrieve_response_code($res) !== 200) {
        set_transient($key, array('__err' => 1), 5 * MINUTE_IN_SECONDS);
        return null;
    }
    $body = json_decode(wp_remote_retrieve_body($res), true);
    if (!is_array($body)) {
        set_transient($key, array('__err' => 1), 5 * MINUTE_IN_SECONDS);
        return null;
    }
    set_transient($key, $body, 15 * MINUTE_IN_SECONDS);
    return $body;
}

function rbarut33_sf_bsky() {
    $d = rbarut33_sf_get('https://public.api.bsky.app/xrpc/app.bsky.feed.getAuthorFeed?actor=rbarut33.bsky.social&limit=3&filter=posts_no_replies');
    if ($d === null) { return null; }
    $out = array();
    foreach (array_slice(isset($d['feed']) ? $d['feed'] : array(), 0, 3) as $it) {
        $p = isset($it['post']) ? $it['post'] : array();
        $rec = isset($p['record']) ? $p['record'] : array();
        $rkey = basename(isset($p['uri']) ? $p['uri'] : '');
        $out[] = array(
            'text' => isset($rec['text']) ? $rec['text'] : '',
            'date' => isset($rec['createdAt']) ? $rec['createdAt'] : '',
            'link' => 'https://bsky.app/profile/rbarut33.bsky.social/post/' . $rkey,
        );
    }
    return $out;
}

function rbarut33_sf_fb() {
    if (!defined('RBARUT33_FB_TOKEN') || !RBARUT33_FB_TOKEN) { return null; }
    $page = defined('RBARUT33_FB_PAGE') ? RBARUT33_FB_PAGE : 'RBarut33Web';
    $d = rbarut33_sf_get('https://graph.facebook.com/v19.0/' . rawurlencode($page) . '/posts?fields=message,created_time,permalink_url&limit=3',
        array('Authorization' => 'Bearer ' . RBARUT33_FB_TOKEN));
    if ($d === null) { return null; }
    $out = array();
    foreach (array_slice(isset($d['data']) ? $d['data'] : array(), 0, 3) as $p) {
        $out[] = array(
            'text' => isset($p['message']) ? $p['message'] : '',
            'date' => isset($p['created_time']) ? $p['created_time'] : '',
            'link' => isset($p['permalink_url']) ? $p['permalink_url'] : 'https://www.facebook.com/RBarut33Web',
        );
    }
    return $out;
}

function rbarut33_sf_x() {
    if (!defined('RBARUT33_X_BEARER') || !RBARUT33_X_BEARER) { return null; }
    $user = defined('RBARUT33_X_USER') ? RBARUT33_X_USER : 'rbarut33';
    $h = array('Authorization' => 'Bearer ' . RBARUT33_X_BEARER);
    $u = rbarut33_sf_get('https://api.x.com/2/users/by/username/' . rawurlencode($user), $h);
    if (empty($u['data']['id'])) { return null; }
    $d = rbarut33_sf_get('https://api.x.com/2/users/' . $u['data']['id'] . '/tweets?max_results=5&tweet.fields=created_at', $h);
    if ($d === null) { return null; }
    $out = array();
    foreach (array_slice(isset($d['data']) ? $d['data'] : array(), 0, 3) as $t) {
        $out[] = array(
            'text' => isset($t['text']) ? $t['text'] : '',
            'date' => isset($t['created_at']) ? $t['created_at'] : '',
            'link' => 'https://x.com/' . $user . '/status/' . $t['id'],
        );
    }
    return $out;
}

function rbarut33_sf_tile($title, $items, $profile, $cta) {
    $o = '<article class="act-tile"><h3>' . esc_html($title) . '</h3><div class="act-body">';
    if ($items === null) {
        $o .= '<p>Paylaşımlar şu an alınamadı.</p>';
    } elseif (empty($items)) {
        $o .= '<p>Henüz paylaşım yok.</p>';
    } else {
        foreach ($items as $it) {
            $txt = wp_strip_all_tags($it['text']);
            if (mb_strlen($txt) > 120) { $txt = mb_substr($txt, 0, 120) . '…'; }
            $ts = $it['date'] ? strtotime($it['date']) : false;
            $o .= '<a href="' . esc_url($it['link']) . '" target="_blank" rel="noopener">';
            if ($ts) { $o .= '<span class="act-date">' . esc_html(date_i18n('j F Y', $ts)) . '</span>'; }
            $o .= '<p>' . esc_html($txt) . '</p></a>';
        }
    }
    $o .= '</div><a class="act-go" href="' . esc_url($profile) . '" target="_blank" rel="noopener">' . esc_html($cta) . '</a></article>';
    return $o;
}

function rbarut33_sf_shortcode() {
    $o = '<div class="act-grid">';
    $o .= rbarut33_sf_tile('Bluesky', rbarut33_sf_bsky(), 'https://bsky.app/profile/rbarut33.bsky.social', 'Profili aç');
    $o .= rbarut33_sf_tile('Facebook', rbarut33_sf_fb(), 'https://www.facebook.com/RBarut33Web', 'Sayfayı aç');
    $o .= rbarut33_sf_tile('X', rbarut33_sf_x(), 'https://x.com/rbarut33', 'Profili aç');
    $o .= '<article class="act-tile"><h3>Blog</h3><div class="act-body"><p>Yeni içerikler, araştırmalar ve dijital çalışmalar üzerinde çalışıyorum.</p></div><a class="act-go" href="https://rbarut33.blogspot.com/" target="_blank" rel="noopener">Bloga git</a></article>';
    return $o . '</div>';
}
add_shortcode('rbarut33_sosyal', 'rbarut33_sf_shortcode');

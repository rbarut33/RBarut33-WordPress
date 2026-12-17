<?php
/**
 * Hakkımda sayfasındaki beğeni düğmesinin sunucu tarafı.
 * Sayfa metni (portföy tasarımı, fotoğraf, düğme ve betik) WordPress sayfa editörüne elle yapıştırılır.
 * Bu dosya yalnızca beğeni kaydını tutar: giriş yapmış her üye bir kez beğenir, tekrar basınca geri alır.
 * Veri: seçenek 'rbarut33_port_likes' = üye kimlikleri listesi.
 */
if (!defined('ABSPATH')) { exit; }

function rbarut33_port_like_get() {
    $ids = get_option('rbarut33_port_likes', array());
    return is_array($ids) ? array_values(array_unique(array_map('intval', $ids))) : array();
}

function rbarut33_port_like_state_html() {
    $ids = rbarut33_port_like_get();
    $me = get_current_user_id();
    $liked = $me && in_array($me, $ids, true);
    $dis = $me ? '' : ' disabled';
    $html = '<div class="rb-port-like-state" data-liked="' . ($liked ? '1' : '0') . '" data-count="' . count($ids) . '">';
    $html .= '<button type="button" class="rb-port-like-b"' . $dis . '><i class="fa-' . ($liked ? 'solid' : 'regular') . ' fa-heart" aria-hidden="true"></i> <span>' . ($liked ? 'Beğenildi' : 'Beğen') . '</span> <b>' . count($ids) . '</b></button>';
    if (!$me) {
        $html .= '<p class="rb-port-like-note">Beğenmek için giriş yapmalısın.</p>';
    }
    $html .= '</div>';
    return $html;
}

function rbarut33_port_like_toggle() {
    $me = get_current_user_id();
    if (!$me) {
        wp_send_json_error(array('m' => 'Giriş gerekli.'), 403);
    }
    $ids = rbarut33_port_like_get();
    if (in_array($me, $ids, true)) {
        $ids = array_values(array_diff($ids, array($me)));
    } else {
        $ids[] = $me;
    }
    update_option('rbarut33_port_likes', $ids, false);
    wp_send_json_success(array('html' => rbarut33_port_like_state_html()));
}

function rbarut33_port_like_state() {
    wp_send_json_success(array('html' => rbarut33_port_like_state_html()));
}

add_action('wp_ajax_rbarut33_port_like', 'rbarut33_port_like_toggle');
add_action('wp_ajax_rbarut33_port_like_state', 'rbarut33_port_like_state');
add_action('wp_ajax_nopriv_rbarut33_port_like_state', 'rbarut33_port_like_state');

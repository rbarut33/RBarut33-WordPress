<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Kullanım:
 *   [rbliste id="PLxxxxxxxxxxxx"]   → oynatma listesi
 *   [rbliste video="VIDEO_ID"]      → tek video
 * Tam genişlikte oynatıcı çıkar.
 */
function rbarut33_liste_shortcode($atts) {
    $atts = shortcode_atts(array(
        'id'    => '',
        'video' => '',
        'title' => 'Oynatma listesi',
    ), $atts, 'rbliste');

    $pattern = '/^[A-Za-z0-9_-]+$/';
    $src = '';

    if ($atts['id'] !== '' && preg_match($pattern, $atts['id'])) {
        $src = 'https://www.youtube-nocookie.com/embed/videoseries?list=' . rawurlencode($atts['id']);
    } elseif ($atts['video'] !== '' && preg_match($pattern, $atts['video'])) {
        $src = 'https://www.youtube-nocookie.com/embed/' . rawurlencode($atts['video']);
    }

    if ($src === '') {
        return '';
    }

    return '<div class="rb-liste" style="width:100%;max-width:none;margin:24px 0;">'
        . '<div style="position:relative;width:100%;padding-top:56.25%;">'
        . '<iframe src="' . esc_url($src) . '" title="' . esc_attr($atts['title']) . '" loading="lazy" allowfullscreen'
        . ' style="position:absolute;inset:0;width:100%;height:100%;border:0;"></iframe>'
        . '</div></div>';
}
add_shortcode('rbliste', 'rbarut33_liste_shortcode');

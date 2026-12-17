<?php
/**
 * Arama: yazı başlıkları, özetleri VE yazı içeriklerinin tamamı aranır (WordPress'in kendi araması).
 * Bu dosya sonuç sayfasına şunları ekler: aranan kelimelerin vurgulanması, eşleşen cümleden alıntı ve "Başlıkta / İçerikte N yerde" rozetleri.
 * Türkçe harfler (İ/ı, ş, ğ, ü, ö, ç) vurgulamada birbirinin yerine sayılır.
 */
if (!defined('ABSPATH')) { exit; }

/* Sonuçlar yalnızca yazılardan gelir (içindekiler listesiyle aynı görünüm) */
add_action('pre_get_posts', function ($q) {
    if (!is_admin() && $q->is_main_query() && $q->is_search()) {
        $q->set('post_type', 'post');
    }
});

function rbarut33_tr_fold($s) {
    $map = array('İ' => 'i', 'I' => 'i', 'ı' => 'i', 'Ş' => 's', 'ş' => 's', 'Ğ' => 'g', 'ğ' => 'g', 'Ü' => 'u', 'ü' => 'u',
                 'Ö' => 'o', 'ö' => 'o', 'Ç' => 'c', 'ç' => 'c', 'Â' => 'a', 'â' => 'a', 'Î' => 'i', 'î' => 'i', 'Û' => 'u', 'û' => 'u');
    return mb_strtolower(strtr((string) $s, $map), 'UTF-8');
}

function rbarut33_search_terms() {
    $q = trim((string) get_search_query(false));
    if ($q === '') { return array(); }
    $t = preg_split('/\s+/u', $q, -1, PREG_SPLIT_NO_EMPTY);
    return array_values(array_unique(array_filter($t, function ($x) { return mb_strlen($x) > 0; })));
}

/* Eşleşen aralıkları bulur: [[başlangıç, bitiş], ...] */
function rbarut33_match_ranges($text, $terms) {
    $f = rbarut33_tr_fold($text);
    if (mb_strlen($f) !== mb_strlen($text)) { return array(); }
    $r = array();
    foreach ($terms as $t) {
        $ft = rbarut33_tr_fold($t); $l = mb_strlen($ft);
        if (!$l) { continue; }
        $off = 0;
        while (($p = mb_strpos($f, $ft, $off)) !== false) { $r[] = array($p, $p + $l); $off = $p + $l; }
    }
    usort($r, function ($a, $b) { return $a[0] <=> $b[0]; });
    $m = array();
    foreach ($r as $x) {
        if ($m && $x[0] <= $m[count($m) - 1][1]) { $m[count($m) - 1][1] = max($m[count($m) - 1][1], $x[1]); }
        else { $m[] = $x; }
    }
    return $m;
}

/* Metni güvenli biçimde yazar, eşleşen kısımları <mark> içine alır */
function rbarut33_mark($text, $terms) {
    $text = (string) $text;
    $ranges = $terms ? rbarut33_match_ranges($text, $terms) : array();
    if (!$ranges) { return esc_html($text); }
    $out = ''; $pos = 0;
    foreach ($ranges as $r) {
        $out .= esc_html(mb_substr($text, $pos, $r[0] - $pos)) . '<mark>' . esc_html(mb_substr($text, $r[0], $r[1] - $r[0])) . '</mark>';
        $pos = $r[1];
    }
    return $out . esc_html(mb_substr($text, $pos));
}

function rbarut33_plain_content($post_id) {
    $c = (string) get_post_field('post_content', $post_id);
    $c = strip_shortcodes($c);
    $c = wp_strip_all_tags($c);
    $c = html_entity_decode($c, ENT_QUOTES, 'UTF-8');
    return trim(preg_replace('/\s+/u', ' ', $c));
}

/**
 * Arama sonucu bilgisi: ['snippet' => vurgulu HTML, 'in_title' => bool, 'in_content' => int (kaç yerde)]
 */
function rbarut33_search_info($post_id, $terms) {
    $title = html_entity_decode(get_the_title($post_id), ENT_QUOTES, 'UTF-8');
    $content = rbarut33_plain_content($post_id);
    $in_title = $terms ? (bool) rbarut33_match_ranges($title, $terms) : false;
    $ranges = $terms ? rbarut33_match_ranges($content, $terms) : array();
    $n = count($ranges);
    $len = 230;
    if ($n) {
        $start = max(0, $ranges[0][0] - 90);
        if ($start > 0) {
            $sp = mb_strpos($content, ' ', $start);
            if ($sp !== false && $sp < $ranges[0][0]) { $start = $sp + 1; }
        }
        $piece = mb_substr($content, $start, $len);
        $html = ($start > 0 ? '… ' : '') . rbarut33_mark($piece, $terms) . (mb_strlen($content) > $start + $len ? ' …' : '');
    } else {
        $ex = trim(wp_strip_all_tags((string) get_post_field('post_excerpt', $post_id)));
        $piece = $ex !== '' ? $ex : $content;
        $html = esc_html(mb_substr($piece, 0, $len)) . (mb_strlen($piece) > $len ? ' …' : '');
    }
    return array('snippet' => $html, 'in_title' => $in_title, 'in_content' => $n);
}

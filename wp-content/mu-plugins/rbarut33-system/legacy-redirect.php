<?php
/**
 * Eski Blogger adreslerini otomatik olarak doğru yazıya yönlendirir. ELLE HİÇBİR AYAR GEREKMEZ.
 *
 * Blogger adres üretirken Türkçe harfleri yer (dalında -> dalnda, koparıp -> koparp). Gelen adres
 * bulunamazsa (404) burada, yayımlanmış tüm yazı ve sayfa adresleriyle harf harf karşılaştırılır:
 * Blogger'ın yediği harfler tamamlanır, kısaltılmış adresler uzun haline çevrilir ve 301 ile yönlendirilir.
 * Desteklenen biçimler: /2026/12/adres.html, /2026/adres/, /p/adres.html, /adres.html
 * Adaylar: adres yolundaki ad + eski site (Blogger teması) ?b= ile gönderdiği özgün Blogger adı.
 */
if (!defined('ABSPATH')) { exit; }

/** Adres metnini sade biçime getirir: küçük harf, Türkçe harfler ASCII, tire */
function rbarut33_lr_norm($t) {
    $t = rawurldecode((string) $t);
    $t = str_replace(array('İ', 'I', 'ı'), array('i', 'i', 'i'), $t);
    $t = function_exists('mb_strtolower') ? mb_strtolower($t, 'UTF-8') : strtolower($t);
    $t = strtr($t, array('ç' => 'c', 'ğ' => 'g', 'ö' => 'o', 'ş' => 's', 'ü' => 'u', 'â' => 'a', 'î' => 'i', 'û' => 'u'));
    $t = sanitize_title($t);
    return trim($t, '-');
}

/** a'nın harfleri b içinde sırayla geçiyor mu? (Blogger harf siler, ekleme yapmaz) */
function rbarut33_lr_subseq($a, $b) {
    $la = strlen($a); $lb = strlen($b); $i = 0;
    for ($j = 0; $j < $lb && $i < $la; $j++) { if ($a[$i] === $b[$j]) { $i++; } }
    return $i === $la;
}

/** Blogger adresi $b ile gerçek adres $r ne kadar uyuşuyor? Küçük sayı iyi; null = uyuşmaz */
function rbarut33_lr_score($b, $r) {
    if ($b === $r) { return 0; }
    $bw = explode('-', $b); $rw = explode('-', $r);
    $bs = str_replace('-', '', $b); $rs = str_replace('-', '', $r);
    if (strlen($bs) < 4) { return null; }
    /* 1) kelime kelime: her Blogger kelimesi, aynı sıradaki gerçek kelimenin harf eksiltilmiş hali */
    if (count($bw) <= count($rw)) {
        $extra = 0; $ok = true;
        foreach ($bw as $i => $w) {
            if ($w === '' || !rbarut33_lr_subseq($w, $rw[$i])) { $ok = false; break; }
            $extra += strlen($rw[$i]) - strlen($w);
        }
        if ($ok) { return $extra + (count($rw) - count($bw)) * 8 + 1; }
    }
    /* 2) bütün olarak: bir kelime tamamen yok olmuş olabilir (ör. tek harfli "ı") */
    if (strlen($bs) >= 0.6 * strlen($rs) && rbarut33_lr_subseq($bs, $rs)) {
        return 1000 + strlen($rs) - strlen($bs);
    }
    return null;
}

/** Yayımlanmış yazı + sayfa dizini (önbellekli) */
function rbarut33_lr_index() {
    $idx = get_transient('rbarut33_lr_index');
    if (is_array($idx)) { return $idx; }
    global $wpdb;
    $rows = $wpdb->get_results("SELECT ID, post_name, post_type, YEAR(post_date) AS y FROM {$wpdb->posts} WHERE post_status = 'publish' AND post_type IN ('post','page') AND post_name <> ''", ARRAY_A);
    $idx = array();
    foreach ((array) $rows as $r) {
        $idx[] = array((int) $r['ID'], rbarut33_lr_norm($r['post_name']), (string) $r['y'], $r['post_type']);
    }
    set_transient('rbarut33_lr_index', $idx, 12 * HOUR_IN_SECONDS);
    return $idx;
}
function rbarut33_lr_flush() { delete_transient('rbarut33_lr_index'); }
add_action('save_post', 'rbarut33_lr_flush');
add_action('deleted_post', 'rbarut33_lr_flush');
add_action('trashed_post', 'rbarut33_lr_flush');
add_action('untrashed_post', 'rbarut33_lr_flush');

/** Adaylara göre en uygun yazı/sayfa kimliğini bulur (0 = bulunamadı) */
function rbarut33_lr_find($cands, $year, $want) {
    $idx = rbarut33_lr_index();
    $best = 0; $best_score = null; $tie = false;
    foreach ($cands as $c) {
        if ($c === '') { continue; }
        foreach ($idx as $e) {
            $s = rbarut33_lr_score($c, $e[1]);
            if ($s === null) { continue; }
            if ($year !== '' && $e[2] !== $year) { $s += 500; }        /* yıl uymuyorsa geri plana at */
            if ($want !== '' && $e[3] !== $want) { $s += 300; }        /* tür uymuyorsa geri plana at */
            if ($best_score === null || $s < $best_score) { $best = $e[0]; $best_score = $s; $tie = false; }
            elseif ($s === $best_score && $e[0] !== $best) { $tie = true; }
        }
        if ($best_score !== null && $best_score < 500 && !$tie) { break; }   /* ilk adayla iyi eşleşme yeter */
    }
    if ($best_score === null || $best_score >= 1500) { return 0; }
    return $best;
}

add_action('template_redirect', function () {
    if (is_admin() || (function_exists('wp_doing_ajax') && wp_doing_ajax()) || !is_404()) { return; }
    $path = (string) parse_url(isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '/', PHP_URL_PATH);
    $base = trim((string) parse_url(home_url('/'), PHP_URL_PATH), '/');
    $path = trim(rawurldecode($path), '/');
    if ($base !== '' && strpos($path, $base) === 0) { $path = trim(substr($path, strlen($base)), '/'); }

    $year = ''; $slug = ''; $want = '';
    if (preg_match('~^(\d{4})/(?:\d{1,2}/)?([^/]+?)(?:\.html)?/?$~u', $path, $m)) { $year = $m[1]; $slug = $m[2]; $want = 'post'; }
    elseif (preg_match('~^p/([^/]+?)(?:\.html)?/?$~u', $path, $m))                  { $slug = $m[1]; $want = 'page'; }
    elseif (preg_match('~^([^/]+)\.html$~u', $path, $m))                            { $slug = $m[1]; }
    else { return; }

    $cands = array(rbarut33_lr_norm($slug));
    if (!empty($_GET['b'])) { $cands[] = rbarut33_lr_norm(wp_unslash($_GET['b'])); }
    $id = rbarut33_lr_find(array_values(array_unique(array_filter($cands))), $year, $want);
    if (!$id) { return; }
    $url = get_permalink($id);
    if (!$url) { return; }
    /* Blogger el sıkışması bilgisi (hoş geldiniz kartı için) yönlendirmede korunur */
    foreach (array('kaynak', 't', 'b', 'k', 'hg') as $q) {
        if (isset($_GET[$q]) && is_scalar($_GET[$q])) { $url = add_query_arg($q, rawurlencode((string) wp_unslash($_GET[$q])), $url); }
    }
    wp_safe_redirect($url, 301);
    exit;
}, 1);

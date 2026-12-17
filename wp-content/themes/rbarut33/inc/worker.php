<?php
/**
 * Cloudflare worker (gizli panel) verisi: sayılar, canlı yayın durumu, profil görselleri.
 * Adres yalnızca burada (sunucuda) durur; tarayıcıya sadece sonuç gider.
 * Adres değişirse wp-config.php içine  define('RB_WORKER_URL', 'https://...');  yazılabilir.
 */
if (!defined('ABSPATH')) { exit; }

function rbarut33_worker_url() {
    return defined('RB_WORKER_URL') ? RB_WORKER_URL : 'https://web.rbarut33.workers.dev/x7k2mq';
}

/** Panel sayfasındaki düz yazıyı çözer: YouTube / Twitch / Kick / Facebook blokları */
function rbarut33_worker_parse($html) {
    $html = preg_replace('~<(script|style)\b.*?</\1>~is', ' ', $html);
    $txt = preg_replace('~<img\b[^>]*\bsrc=["\']([^"\']+)["\'][^>]*>~i', "\nIMG: $1\n", $html);
    $txt = preg_replace('~<a\b[^>]*\bhref=["\']([^"\']+)["\'][^>]*>~i', "\nLNK: $1\n", $txt);
    $txt = preg_replace('~<(br|/p|/div|/li|/tr|/h\d|/section|/span)\b[^>]*>~i', "\n", $txt);
    $txt = html_entity_decode(wp_strip_all_tags($txt), ENT_QUOTES, 'UTF-8');
    $out = array('sayilar' => array(), 'profil' => array(), 'canli' => array(), 'gecmis' => array());
    $names = array('youtube' => 'YouTube', 'twitch' => 'Twitch', 'kick' => 'Kick', 'facebook' => 'Facebook');
    $pos = array();
    foreach ($names as $k => $n) {
        if (preg_match('~(^|\n)\s*' . $n . '\s*(\n|$)~u', $txt, $m, PREG_OFFSET_CAPTURE)) { $pos[$k] = $m[0][1]; }
    }
    asort($pos);
    $keys = array_keys($pos);
    foreach ($keys as $i => $k) {
        $seg = substr($txt, $pos[$k], (isset($keys[$i + 1]) ? $pos[$keys[$i + 1]] : strlen($txt)) - $pos[$k]);
        if (preg_match('~ÜYE\s*:?\s*([\d.,]+)~iu', $seg, $m)) { $out['sayilar'][$k] = (int) preg_replace('~\D~', '', $m[1]); }
        if (preg_match('~GÖRSEL\s*:?\s*(https?://\S+)~iu', $seg, $m)) { $out['profil'][$k] = esc_url_raw($m[1]); }
        elseif (preg_match('~IMG:\s*(https?://\S+)~i', $seg, $m)) { $out['profil'][$k] = esc_url_raw($m[1]); }
        if (preg_match('~GE.M..\s+YAYIN\s*:?\s*(https?://\S+)~iu', $seg, $m)) { $out['gecmis'][$k] = esc_url_raw($m[1]); }
        $live = false; $vid = '';
        if (preg_match('~CANLI\s+YAYIN\s*:?\s*([^\n]*)~iu', $seg, $m)) {
            $v = trim($m[1]);
            $live = $v !== '' && !preg_match('~^(yok|hayır|hayir|kapalı|kapali|no|false|-|—)$~iu', $v);
            if ($live && preg_match('~(?:v=|youtu\.be/|/live/|^)([A-Za-z0-9_-]{11})(?:[&?/]|$)~', $v, $mm)) { $vid = $mm[1]; }
        }
        $out['canli'][$k] = array('live' => $live, 'videoId' => $vid);
    }
    return $out;
}

/** Worker JSON biçimi: {"sayilar":{...},"profil":{...},"platformlar":[{key,ad,img,url,canliUrl,gecmisUrl,takipci,live,videoId}]} */
function rbarut33_worker_from_json($j) {
    $out = array('sayilar' => array(), 'profil' => array(), 'canli' => array(), 'gecmis' => array());
    if (!is_array($j)) { return null; }
    $bilinen = array('youtube', 'twitch', 'kick', 'facebook');
    $say = isset($j['sayilar']) && is_array($j['sayilar']) ? $j['sayilar'] : array();
    foreach ($bilinen as $k) {
        if (isset($say[$k]) && is_numeric($say[$k])) { $out['sayilar'][$k] = (int) $say[$k]; }
    }
    if (!empty($say['youtubeId']) && is_string($say['youtubeId'])) { $out['sayilar']['youtubeId'] = $say['youtubeId']; }
    $prof = isset($j['profil']) && is_array($j['profil']) ? $j['profil'] : array();
    foreach ($bilinen as $k) {
        $v = isset($prof[$k]) ? $prof[$k] : null;
        $img = is_array($v) ? (isset($v['img']) ? (string) $v['img'] : '') : (is_string($v) ? $v : '');
        if ($img !== '' && preg_match('~^https://~i', $img)) { $out['profil'][$k] = esc_url_raw($img); }
    }
    $list = isset($j['platformlar']) && is_array($j['platformlar']) ? $j['platformlar'] : array();
    foreach ($list as $p) {
        if (!is_array($p)) { continue; }
        $k = strtolower(trim((string) (isset($p['key']) ? $p['key'] : (isset($p['ad']) ? $p['ad'] : ''))));
        if (!in_array($k, $bilinen, true)) { continue; }
        if (!isset($out['profil'][$k]) && !empty($p['img']) && preg_match('~^https://~i', (string) $p['img'])) { $out['profil'][$k] = esc_url_raw((string) $p['img']); }
        $vid = (isset($p['videoId']) && is_string($p['videoId']) && preg_match('~^[A-Za-z0-9_-]{11}$~', $p['videoId'])) ? $p['videoId'] : '';
        $can = !empty($p['canliUrl']) ? esc_url_raw((string) $p['canliUrl']) : '';
        $out['canli'][$k] = array('live' => !empty($p['live']), 'videoId' => $vid, 'url' => $can);
        if (!empty($p['gecmisUrl'])) { $out['gecmis'][$k] = esc_url_raw((string) $p['gecmisUrl']); }
    }
    return $out['sayilar'] ? $out : null;
}

/** 60 sn önbellekli; ulaşılamazsa son başarılı veri */
function rbarut33_worker_data($force = false) {
    $c = get_transient('rb_worker_data');
    if (is_array($c) && !$force) { return $c; }
    $r = wp_remote_get(rbarut33_worker_url(), array('timeout' => 6, 'redirection' => 2, 'user-agent' => 'RBarut33-Theme', 'headers' => array('Accept' => 'application/json, text/html')));
    $d = null;
    if (!is_wp_error($r) && (int) wp_remote_retrieve_response_code($r) === 200) {
        $body = wp_remote_retrieve_body($r);
        $j = json_decode($body, true);
        $p = (is_array($j) && isset($j['platformlar'])) ? rbarut33_worker_from_json($j) : rbarut33_worker_parse($body);
        if (!is_array($p)) { $p = array('sayilar' => array()); }
        if (!empty($p['sayilar'])) { $d = $p; }
    }
    if (is_wp_error($r)) { $why = 'Bağlantı kurulamadı: ' . $r->get_error_message(); }
    elseif ((int) wp_remote_retrieve_response_code($r) !== 200) { $why = 'Worker HTTP ' . (int) wp_remote_retrieve_response_code($r) . ' döndürdü'; }
    elseif (!$d) { $why = 'Sayfa okundu ama ÜYE sayıları bulunamadı (sayfa biçimi değişmiş olabilir)'; }
    else { $why = ''; }
    update_option('rb_worker_status', array('t' => time(), 'ok' => $d ? 1 : 0, 'm' => $why), false);
    if ($d) {
        $prev = get_option('rb_worker_last');
        if (is_array($prev)) {
            foreach (array('sayilar', 'profil', 'canli', 'gecmis') as $grp) {
                $d[$grp] = array_replace(isset($prev[$grp]) && is_array($prev[$grp]) ? $prev[$grp] : array(), isset($d[$grp]) ? $d[$grp] : array());
            }
        }
        update_option('rb_worker_last', $d, false);
        set_transient('rb_worker_data', $d, 60);
        return $d;
    }
    $last = get_option('rb_worker_last');
    $last = is_array($last) ? $last : array('sayilar' => array(), 'profil' => array(), 'canli' => array(), 'gecmis' => array());
    set_transient('rb_worker_data', $last, 30);
    return $last;
}

function rbarut33_worker_ajax() {
    nocache_headers();
    $d = rbarut33_worker_data();
    /* Sunucu worker'a ulaşamadıysa (ör. DNS hatası) tarayıcı doğrudan okumayı denesin */
    if (empty($d['sayilar'])) { $d['wurl'] = rbarut33_worker_url(); }
    wp_send_json($d);
}
add_action('wp_ajax_rbarut33_pf', 'rbarut33_worker_ajax');
add_action('wp_ajax_nopriv_rbarut33_pf', 'rbarut33_worker_ajax');

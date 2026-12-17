<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Yorumlara GIF: yalnızca dış bağlantı (https://…gif). Dosya yüklenmez, sunucuya kopyalanmaz;
 * görsel doğrudan kaynak adresinden gösterilir. Yalnızca giriş yapmış üyeler ekleyebilir.
 * Veri: yorum meta 'rb_gif' = https adresi
 */
function rbarut33_gif_clean($u) {
    $u = trim((string) $u);
    if ($u === '' || strlen($u) > 1000 || !preg_match('~^https://~i', $u)) {
        return '';
    }
    return esc_url_raw($u);
}

/* ===== v1.199: YouTube tarzı yorum yazma alanı =====
   [avatar] [ yuvarlak giriş kutusu ............ (GIF) (görsel) ]
            [ yüz ifadeleri ................................ ] [gönder]
   GIF / görsel arama balonu klavyenin üstünde, yazma alanının hemen üstünde açılır. */

/* Yüz ifadesi satırı: temanın kendi yüz simgeleri (her cihazda aynı görünür); tıklayınca yazıya emoji eklenir */
function rbarut33_emo_row() {
    if (!function_exists('rbarut33_react_set')) {
        return '';
    }
    $set = rbarut33_react_set();
    $o = '<div class="rb-emo" role="group" aria-label="Yüz ifadeleri">';
    for ($i = 6; $i <= 13; $i++) {
        if (!isset($set[$i])) { continue; }
        $src = get_template_directory_uri() . '/ikonlar/yuzler/y' . $i . '.svg';
        $o .= '<button type="button" class="rb-emo-b" data-emo="' . esc_attr($set[$i]) . '" aria-label="' . esc_attr($set[$i]) . ' ekle">'
            . '<img src="' . esc_url($src) . '" alt="" width="28" height="28" loading="lazy" decoding="async"></button>';
    }
    return $o . '</div>';
}

/* Yorum alanı (her iki formda da): avatar + yuvarlak giriş kutusu. "required" YOK: yalnızca görselle de gönderilebilir. */
add_filter('comment_form_field_comment', function ($field) {
    $id = 'comment';
    if (preg_match('~<textarea[^>]*\sid="([^"]+)"~i', (string) $field, $m)) {
        $id = $m[1];
    }
    $in = is_user_logged_in();
    $av = $in
        ? get_avatar(get_current_user_id(), 80, '', '', array('class' => 'rb-cmp-img'))
        : '<span class="rb-cmp-guest"><i class="fa-solid fa-user" aria-hidden="true"></i></span>';
    return '<div class="comment-form-comment rb-cmp' . ($in ? ' has-tools' : '') . '">'
        . '<label for="' . esc_attr($id) . '">Yorumunuz</label>'
        . '<span class="rb-cmp-av">' . $av . '</span>'
        . '<div class="rb-cmp-box"><textarea id="' . esc_attr($id) . '" name="comment" rows="1" maxlength="65525" placeholder="Yorum yazın…" aria-label="Yorum yazın"></textarea></div>'
        . '</div>';
});

/* Gönder düğmesi: yuvarlak kâğıt uçak simgesi */
add_filter('comment_form_submit_button', function ($btn, $args) {
    return '<button name="' . esc_attr($args['name_submit']) . '" type="submit" id="' . esc_attr($args['id_submit']) . '" class="' . esc_attr($args['class_submit']) . '" aria-label="Yorumu gönder" title="Yorumu gönder">'
        . '<i class="fa-solid fa-paper-plane" aria-hidden="true"></i><span class="rb-send-t">Yorumu gönder</span></button>';
}, 10, 2);

/* Her arama türü kendi balonunda: GIF simgesi yalnızca GIF balonunu, görsel simgesi yalnızca görsel balonunu açar */
function rbarut33_gif_pop($type, $title, $ph, $icon) {
    return '<div class="rb-gif-pop rb-gif-pop-' . $type . '" data-type="' . $type . '" hidden role="dialog" aria-label="' . esc_attr($title) . '">'
        . '<div class="rb-gif-h"><i class="fa-solid ' . $icon . '" aria-hidden="true"></i> ' . esc_html($title) . '</div>'
        . '<div class="rb-gif-row"><input type="search" class="rb-gif-q" placeholder="' . esc_attr($ph) . '" maxlength="80" aria-label="' . esc_attr($title) . '" enterkeyhint="search">'
        . '<button type="button" class="rb-gif-go" title="Ara" aria-label="Ara"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i></button></div>'
        . '<input type="url" class="rb-gif-url" placeholder="veya https://… bağlantı yapıştır" maxlength="1000" inputmode="url" aria-label="Bağlantı yapıştır">'
        . '<div class="rb-gif-msg" role="status"></div><div class="rb-gif-grid"></div>'
        . '</div>';
}

/* Yüz ifadeleri + (üyelere) GIF / görsel araçları ve arama balonları */
add_filter('comment_form_defaults', function ($d) {
    $o = '<div class="comment-form-gif">';
    if (is_user_logged_in()) {
        $o .= '<div class="rb-gif-tools">'
            . '<button type="button" class="rb-gif-open" data-type="gif" title="GIF ara" aria-label="GIF ara" aria-expanded="false"><span class="rb-gif-ico" aria-hidden="true">GIF</span></button>'
            . '<button type="button" class="rb-gif-open" data-type="image" title="Görsel ara" aria-label="Görsel ara" aria-expanded="false"><i class="fa-solid fa-image" aria-hidden="true"></i></button>'
            . '</div>'
            . '<div class="rb-prev-wrap"><img class="rb-gif-prev" alt="" hidden>'
            . '<button type="button" class="rb-gif-clear" title="Görseli kaldır" aria-label="Görseli kaldır" hidden><i class="fa-solid fa-xmark" aria-hidden="true"></i></button></div>'
            . '<input type="hidden" id="rb-gif" name="rb_gif" value="">'
            . '<input type="hidden" id="rb-gif-src" name="rb_gif_src" value="">'
            . '<input type="hidden" class="rb-gif-n" value="' . esc_attr(wp_create_nonce('rb_media')) . '">'
            . rbarut33_gif_pop('gif', 'GIF ara', 'Bir GIF adı yaz…', 'fa-film')
            . rbarut33_gif_pop('image', 'Görsel ara', 'Bir görsel adı yaz…', 'fa-image');
    }
    $o .= '</div>';
    $d['comment_notes_after'] = $o;
    return $d;
});

/* Yorum yazısı boş ama görsel/GIF eklenmişse WordPress "yorum boş" hatası vermesin:
   görünmez tek bir karakter konur (yorumda yalnızca görsel görünür). */
add_action('init', function () {
    if (empty($_SERVER['REQUEST_METHOD']) || $_SERVER['REQUEST_METHOD'] !== 'POST') {
        return;
    }
    if (basename((string) ($_SERVER['SCRIPT_NAME'] ?? '')) !== 'wp-comments-post.php') {
        return;
    }
    if (!is_user_logged_in() || empty($_POST['rb_gif'])) {
        return;
    }
    $c = isset($_POST['comment']) ? trim((string) wp_unslash($_POST['comment'])) : '';
    if ($c !== '' || !rbarut33_gif_clean(wp_unslash($_POST['rb_gif']))) {
        return;
    }
    $_POST['comment'] = "\u{200B}";
    $_REQUEST['comment'] = "\u{200B}";
}, 1);

/* Medya araması (dış servis, anahtar Özelleştir > RBarut33 Medya bölümünden girilir) */
/* Anahtarsız, ücretsiz görsel/GIF arama: DuckDuckGo görsel araması (resmi API değildir; site değiştirirse çalışmayabilir). */
function rbarut33_ddg_images($q, $type) {
    $ua = 'Mozilla/5.0 (Linux; Android 13; Mobile) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0 Mobile Safari/537.36';
    $r = wp_remote_get('https://duckduckgo.com/?' . http_build_query(array('q' => $q, 'iax' => 'images', 'ia' => 'images')), array('timeout' => 8, 'user-agent' => $ua));
    if (is_wp_error($r)) { return array(); }
    $b = wp_remote_retrieve_body($r);
    if (!preg_match('~vqd=["\']?([0-9-]+)~', $b, $m)) { return array(); }
    $args = array('l' => 'tr-tr', 'o' => 'json', 'q' => $q, 'vqd' => $m[1], 'f' => ($type === 'gif' ? ',,,type:gif,,' : ',,,,,'), 'p' => '1');
    $r = wp_remote_get('https://duckduckgo.com/i.js?' . http_build_query($args), array('timeout' => 8, 'user-agent' => $ua,
        'headers' => array('Referer' => 'https://duckduckgo.com/', 'Accept' => 'application/json, text/javascript, */*; q=0.01')));
    if (is_wp_error($r) || (int) wp_remote_retrieve_response_code($r) !== 200) { return array(); }
    $j = json_decode(wp_remote_retrieve_body($r), true);
    $out = array();
    foreach ((array) ($j['results'] ?? array()) as $g) {
        $full = $g['image'] ?? '';
        $thumb = $g['thumbnail'] ?? '';
        $out[] = array('p' => $thumb ? $thumb : $full, 'u' => $full, 's' => $g['url'] ?? '');
        if (count($out) >= 36) { break; }
    }
    return $out;
}

function rbarut33_media_search_ajax() {
    if (!is_user_logged_in()) {
        wp_send_json_error(array('m' => 'Arama için giriş yapmalısın.'), 403);
    }
    check_ajax_referer('rb_media', 'n');
    $q = isset($_POST['q']) ? sanitize_text_field(wp_unslash($_POST['q'])) : '';
    $type = (isset($_POST['type']) && $_POST['type'] === 'image') ? 'image' : 'gif';
    if (mb_strlen($q, 'UTF-8') < 2) {
        wp_send_json_error(array('m' => 'En az 2 harf yaz.'));
    }
    $provider = get_theme_mod('rb_media_provider', 'ddg');
    $key = trim((string) get_theme_mod('rb_media_key', ''));
    $bkey = trim((string) get_theme_mod('rb_media_brave_key', ''));
    if (!in_array($provider, array('ddg', 'brave', 'giphy', 'commons'), true)) { $provider = 'ddg'; }
    /* Anahtarı girilmemiş servis yerine anahtarsız DuckDuckGo kullanılır */
    if (($provider === 'brave' && $bkey === '') || ($provider === 'giphy' && $key === '')) { $provider = 'ddg'; }
    $ck = 'rb_ms_' . md5($provider . '|' . $type . '|' . mb_strtolower($q, 'UTF-8'));
    $cached = get_transient($ck);
    if (is_array($cached)) {
        wp_send_json_success(array('items' => $cached));
    }
    $items = array();
    if ($provider === 'ddg') {
        $items = rbarut33_ddg_images($q, $type);
        if (!$items) { $provider = 'commons'; } /* DuckDuckGo yanıt vermezse Wikimedia Commons'a düşer */
    }
    if ($provider === 'brave') {
        /* Brave Görsel Arama: Türkiye + Türkçe. GIF modunda yalnızca .gif dosyaları gösterilir. */
        $args = array('q' => ($type === 'gif' ? $q . ' gif' : $q), 'country' => 'TR', 'search_lang' => 'tr', 'safesearch' => 'strict', 'count' => ($type === 'gif' ? 100 : 40));
        $r = wp_remote_get(add_query_arg($args, 'https://api.search.brave.com/res/v1/images/search'),
            array('timeout' => 10, 'headers' => array('Accept' => 'application/json', 'X-Subscription-Token' => $bkey)));
        $code = is_wp_error($r) ? 0 : (int) wp_remote_retrieve_response_code($r);
        if ($code < 200 || $code >= 300) {
            wp_send_json_error(array('m' => in_array($code, array(401, 402, 403, 422, 429), true) ? 'Brave anahtarı geçersiz ya da kullanım hakkı bitti.' : 'Arama servisine ulaşılamadı.'));
        }
        $j = json_decode(wp_remote_retrieve_body($r), true);
        foreach ((array) ($j['results'] ?? array()) as $g) {
            $full = $g['properties']['url'] ?? '';
            $thumb = $g['thumbnail']['src'] ?? '';
            if ($type === 'gif' && !preg_match('~\.gif(\?|#|$)~i', (string) $full)) { continue; }
            $items[] = array('p' => $thumb ? $thumb : $full, 'u' => $full, 's' => $g['url'] ?? '');
            if (count($items) >= 36) { break; }
        }
    } elseif ($provider === 'commons') {
        $term = $q . ($type === 'gif' ? ' filemime:gif' : ' filetype:bitmap');
        $u = add_query_arg(array('action' => 'query', 'format' => 'json', 'generator' => 'search', 'gsrnamespace' => 6, 'gsrsearch' => $term,
            'gsrlimit' => 24, 'prop' => 'imageinfo', 'iiprop' => 'url|mime', 'iiurlwidth' => ($type === 'gif' ? 250 : 800)), 'https://commons.wikimedia.org/w/api.php');
        $r = wp_remote_get($u, array('timeout' => 8, 'user-agent' => 'RBarut33Theme/1.0 (' . home_url('/') . ')'));
        $j = (!is_wp_error($r)) ? json_decode(wp_remote_retrieve_body($r), true) : null;
        $pages = (array) ($j['query']['pages'] ?? array());
        uasort($pages, function ($a, $b) { return ($a['index'] ?? 0) <=> ($b['index'] ?? 0); });
        /* Alaka filtresi: dosya adı aranan kelimelerin hepsini içermeli (yoksa rastgele görseller gelir) */
        $words = preg_split('~\s+~u', mb_strtolower($q, 'UTF-8'), -1, PREG_SPLIT_NO_EMPTY);
        foreach ($pages as $g) {
            $ii = $g['imageinfo'][0] ?? array();
            $mime = $ii['mime'] ?? '';
            if (strpos($mime, 'image/') !== 0 || $mime === 'image/svg+xml') { continue; }
            $ttl = mb_strtolower((string) ($g['title'] ?? ''), 'UTF-8');
            $okw = true;
            foreach ($words as $w) { if (mb_strpos($ttl, $w, 0, 'UTF-8') === false) { $okw = false; break; } }
            if (!$okw) { continue; }
            $thumb = $ii['thumburl'] ?? ($ii['url'] ?? '');
            $full = ($type === 'gif') ? ($ii['url'] ?? '') : $thumb;
            $items[] = array('p' => $thumb, 'u' => $full, 's' => $ii['descriptionurl'] ?? '');
        }
    } elseif ($provider === 'giphy') {
        $u = add_query_arg(array('api_key' => $key, 'q' => $q, 'limit' => 24, 'rating' => 'pg'), 'https://api.giphy.com/v1/' . ($type === 'gif' ? 'gifs' : 'stickers') . '/search');
        $r = wp_remote_get($u, array('timeout' => 8));
        $j = (!is_wp_error($r)) ? json_decode(wp_remote_retrieve_body($r), true) : null;
        foreach ((array) ($j['data'] ?? array()) as $g) {
            $items[] = array('p' => $g['images']['fixed_height_small']['url'] ?? '', 'u' => $g['images']['original']['url'] ?? '', 's' => $g['url'] ?? '');
        }
    } elseif ($provider === 'tenor') {
        $u = add_query_arg(array('key' => $key, 'q' => $q, 'limit' => 24, 'media_filter' => 'gif,tinygif'), 'https://tenor.googleapis.com/v2/search');
        $r = wp_remote_get($u, array('timeout' => 8));
        $j = (!is_wp_error($r)) ? json_decode(wp_remote_retrieve_body($r), true) : null;
        foreach ((array) ($j['results'] ?? array()) as $g) {
            $items[] = array('p' => $g['media_formats']['tinygif']['url'] ?? '', 'u' => $g['media_formats']['gif']['url'] ?? '');
        }
    } elseif ($provider === 'google' && $cx !== '') {
        $args = array('key' => $key, 'cx' => $cx, 'q' => $q, 'searchType' => 'image', 'num' => 10, 'safe' => 'active');
        if ($type === 'gif') { $args['fileType'] = 'gif'; }
        $r = wp_remote_get(add_query_arg($args, 'https://www.googleapis.com/customsearch/v1'), array('timeout' => 8));
        $j = (!is_wp_error($r)) ? json_decode(wp_remote_retrieve_body($r), true) : null;
        foreach ((array) ($j['items'] ?? array()) as $g) {
            $items[] = array('p' => $g['image']['thumbnailLink'] ?? ($g['link'] ?? ''), 'u' => $g['link'] ?? '');
        }
    }
    $items = array_values(array_filter($items, function ($it) {
        return preg_match('~^https://~i', (string) $it['p']) && preg_match('~^https://~i', (string) $it['u']);
    }));
    foreach ($items as &$it) { $it['s'] = rbarut33_gif_clean($it['s'] ?? ''); }
    unset($it);
    if (!$items) {
        wp_send_json_error(array('m' => 'Sonuç bulunamadı ya da arama servisine ulaşılamadı.'));
    }
    set_transient($ck, $items, 10 * MINUTE_IN_SECONDS);
    wp_send_json_success(array('items' => $items));
}
add_action('wp_ajax_rbarut33_media_search', 'rbarut33_media_search_ajax');

/* Yorum sahibi kendi görselini değiştirebilir ya da kaldırabilir (yanlış görsel seçilirse) */
function rbarut33_gif_own_html($c) {
    if (!is_user_logged_in() || (int) $c->user_id !== get_current_user_id()) {
        return '';
    }
    $id = (int) $c->comment_ID;
    $has = (bool) rbarut33_gif_clean(get_comment_meta($id, 'rb_gif', true));
    $lbl = $has ? 'Görseli değiştir' : 'Görsel ekle';
    return '<span class="comment-form-gif rb-gw-own" data-cid="' . $id . '">'
        . '<button type="button" class="rb-gif-open rb-own-gif" data-type="image" aria-expanded="false" title="' . $lbl . '" aria-label="' . $lbl . '"><i class="fa-solid fa-image" aria-hidden="true"></i> ' . $lbl . '</button>'
        . ($has ? '<button type="button" class="rb-gif-edit-rm rb-own-gif" data-cid="' . $id . '"><i class="fa-solid fa-trash" aria-hidden="true"></i> Görseli kaldır</button>' : '')
        . rbarut33_gif_pop('image', 'Görsel ara', 'Görsel ara…', 'fa-image')
        . '</span>';
}

/* Yorum sahibinin görseli kaydı (boş adres = görsel kaldırılır) */
add_action('wp_ajax_rbarut33_gif_set', 'rbarut33_gif_set_ajax');
function rbarut33_gif_set_ajax() {
    check_ajax_referer('rb_member', 'n');
    $cid = isset($_POST['cid']) ? (int) $_POST['cid'] : 0;
    $c = $cid ? get_comment($cid) : null;
    if (!$c || !is_user_logged_in() || (int) $c->user_id !== get_current_user_id()) {
        wp_send_json_error(array('m' => 'Yetkin yok.'));
    }
    $raw = isset($_POST['url']) ? trim(wp_unslash($_POST['url'])) : '';
    $url = rbarut33_gif_clean($raw);
    if ($raw !== '' && $url === '') {
        wp_send_json_error(array('m' => 'Bağlantı https:// ile başlamalı.'));
    }
    $src = isset($_POST['src']) ? rbarut33_gif_clean(wp_unslash($_POST['src'])) : '';
    if ($url === '') {
        delete_comment_meta($cid, 'rb_gif');
        delete_comment_meta($cid, 'rb_gif_src');
    } else {
        update_comment_meta($cid, 'rb_gif', $url);
        if ($src) { update_comment_meta($cid, 'rb_gif_src', $src); } else { delete_comment_meta($cid, 'rb_gif_src'); }
    }
    wp_send_json_success();
}

/* Özelleştir: medya arama servisi ve anahtarı */
add_action('customize_register', function ($wp_customize) {
    $wp_customize->add_section('rbarut33_medya', array('title' => 'GIF ve GÖRSEL ARAMA (yorum kutusu)', 'priority' => 2,
        'description' => 'Yorum kutusundaki GIF ve görsel simgeleri sitenin içinde arama yapar (Türkiye, Türkçe). GIF simgesi yalnızca GIF, görsel simgesi tüm görselleri gösterir. Tıklanan sonucun görsel adresi ve kaynak sayfa adresi yoruma otomatik eklenir. Varsayılan arama anahtarsız ve ücretsizdir (DuckDuckGo); hiçbir ayar gerekmez. Anahtarlar yalnızca isteğe bağlı alternatiflerdir.'));
    $wp_customize->add_setting('rb_media_provider', array('default' => 'ddg', 'sanitize_callback' => 'sanitize_key'));
    $wp_customize->add_control('rb_media_provider', array('section' => 'rbarut33_medya', 'type' => 'select', 'label' => 'Arama servisi',
        'choices' => array('ddg' => 'DuckDuckGo (anahtarsız, ücretsiz) — varsayılan', 'brave' => 'Brave (anahtar gerekir, isteğe bağlı)', 'giphy' => 'Giphy (yalnızca GIF, anahtar gerekir)', 'commons' => 'Wikimedia Commons (anahtarsız, sınırlı)')));
    $wp_customize->add_setting('rb_media_brave_key', array('default' => '', 'sanitize_callback' => 'sanitize_text_field'));
    $wp_customize->add_control('rb_media_brave_key', array('section' => 'rbarut33_medya', 'type' => 'text', 'label' => 'Brave API anahtarı (isteğe bağlı)'));
    $wp_customize->add_setting('rb_media_key', array('default' => '', 'sanitize_callback' => 'sanitize_text_field'));
    $wp_customize->add_control('rb_media_key', array('section' => 'rbarut33_medya', 'type' => 'text', 'label' => 'Giphy API anahtarı (isteğe bağlı)'));
});

/* Kaydedilen yorumun GIF bağlantısını sakla */
add_action('comment_post', function ($id) {
    if (!is_user_logged_in() || empty($_POST['rb_gif'])) {
        return;
    }
    $g = rbarut33_gif_clean(wp_unslash($_POST['rb_gif']));
    if ($g) {
        update_comment_meta($id, 'rb_gif', $g);
        $src = isset($_POST['rb_gif_src']) ? rbarut33_gif_clean(wp_unslash($_POST['rb_gif_src'])) : '';
        if ($src) { update_comment_meta($id, 'rb_gif_src', $src); }
    }
});

/* Kaynak etiketinin adı: siteye göre okunur bir ad (adres satırı gösterilmez) */
function rbarut33_source_name($url) {
    $host = (string) wp_parse_url($url, PHP_URL_HOST);
    $host = preg_replace('~^www\.~i', '', $host);
    if ($host === 'commons.wikimedia.org') { return 'Vikimedia'; }
    if ($host === 'duckduckgo.com') { return 'DuckDuckGo'; }
    return $host;
}

/* Yorumda GIF / görsel: dış bağlantıdan gösterilir; kaynak yalnızca görselin sağ üstünde isimli bağlantı olur */
function rbarut33_gif_html($cid) {
    $g = get_comment_meta((int) $cid, 'rb_gif', true);
    if (!$g) {
        return '';
    }
    $g = rbarut33_gif_clean($g);
    if (!$g) {
        return '';
    }
    $src = rbarut33_gif_clean(get_comment_meta((int) $cid, 'rb_gif_src', true));
    $tag = $src ? '<a class="rb-gif-tag" href="' . esc_url($src) . '" target="_blank" rel="nofollow noopener">' . esc_html(rbarut33_source_name($src)) . '</a>' : '';
    return '<div class="rb-gif"><div class="rb-gif-fig"><img src="' . esc_url($g) . '" alt="Görsel" loading="lazy" decoding="async" referrerpolicy="no-referrer">' . $tag . '</div></div>';
}

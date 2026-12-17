<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Yorumlara emoji tepkisi: üye başına bir tepki, tekrar basınca geri alınır.
 * Veri: yorum meta 'rb_react' = array(emoji_dizini => array(kullanıcı_id, ...))
 */
function rbarut33_react_set() {
    return array('👍', '❤️', '🎉', '😂', '😮', '🙏', '😀', '😍', '😎', '🤔', '😢', '😡', '😘', '😜');
}


/* Tepki simgesi: eski altı tepki klavye emojisi olarak kalır; yeni yüzler temanın kendi simgeleridir (her cihazda aynı görünür) */
function rbarut33_react_face($i) {
    $set = rbarut33_react_set();
    if ($i >= 6 && isset($set[$i])) {
        $src = get_template_directory_uri() . '/ikonlar/yuzler/y' . (int) $i . '.svg';
        return '<img class="rb-face" src="' . esc_url($src) . '" alt="" width="22" height="22" loading="lazy" decoding="async">';
    }
    return isset($set[$i]) ? $set[$i] : '';
}

function rbarut33_react_html($cid) {
    $cid = (int) $cid;
    $data = get_comment_meta($cid, 'rb_react', true);
    $data = is_array($data) ? $data : array();
    $me = get_current_user_id();
    $set = rbarut33_react_set();
    $out = '<div class="rb-react" data-cid="' . $cid . '">';
    foreach ($set as $i => $e) {
        $n = isset($data[$i]) ? count($data[$i]) : 0;
        if ($n < 1) { continue; }
        $on = $me && in_array($me, $data[$i], true);
        $out .= '<button type="button" class="rb-rx' . ($on ? ' on' : '') . '" data-e="' . $i . '" title="Tepki ver">' . rbarut33_react_face($i) . ' <b>' . $n . '</b></button>';
    }
    $out .= '<button type="button" class="rb-rx-add" aria-label="Tepki ver" title="Tepki ver" aria-expanded="false"><i class="fa-solid fa-heart-circle-plus" aria-hidden="true"></i></button>';
    $out .= '<span class="rb-rx-pick" hidden>';
    foreach ($set as $i => $e) {
        $out .= '<button type="button" class="rb-rx-opt" data-e="' . $i . '">' . rbarut33_react_face($i) . '</button>';
    }
    $out .= '</span></div>';
    return $out;
}

function rbarut33_react_ajax() {
    if (!is_user_logged_in() || !check_ajax_referer('rb_react', 'n', false)) {
        wp_send_json_error(array('m' => 'Tepki vermek için giriş yapmalısın.'), 403);
    }
    $cid = isset($_POST['cid']) ? (int) $_POST['cid'] : 0;
    $e = isset($_POST['e']) ? (int) $_POST['e'] : -1;
    $c = $cid ? get_comment($cid) : null;
    if (!$c || $c->comment_approved !== '1' || !isset(rbarut33_react_set()[$e])) {
        wp_send_json_error(array('m' => 'Geçersiz istek.'), 400);
    }
    $me = get_current_user_id();
    $data = get_comment_meta($cid, 'rb_react', true);
    $data = is_array($data) ? $data : array();
    $had = isset($data[$e]) && in_array($me, $data[$e], true);
    foreach ($data as $k => $list) { /* tek tepki: öncekini kaldır */
        $data[$k] = array_values(array_diff($list, array($me)));
        if (!$data[$k]) { unset($data[$k]); }
    }
    if (!$had) {
        $data[$e][] = $me;
        if ((int) $c->user_id && (int) $c->user_id !== $me && function_exists('rbarut33_notify')) {
            $u = wp_get_current_user();
            rbarut33_notify($c->user_id, 'fa-heart', $u->display_name . ' yorumuna tepki verdi ' . rbarut33_react_set()[$e], wp_trim_words(wp_strip_all_tags($c->comment_content), 10, '…'), get_comment_link($c), array('cid' => $cid));
        }
    }
    update_comment_meta($cid, 'rb_react', $data);
    wp_send_json_success(array('html' => rbarut33_react_html($cid)));
}
add_action('wp_ajax_rbarut33_react', 'rbarut33_react_ajax');


/**
 * Yazılara emoji tepkisi: yorumlardaki gibi üye başına bir tepki, tekrar basınca geri alınır.
 * Veri: yazı meta 'rb_react' = array(emoji_dizini => array(kullanıcı_id, ...)); yazının yazarına bildirim gider.
 */
function rbarut33_post_react_html($pid) {
    $pid = (int) $pid;
    $data = get_post_meta($pid, 'rb_react', true);
    $data = is_array($data) ? $data : array();
    $me = get_current_user_id();
    $set = rbarut33_react_set();
    $out = '<div class="rb-react rb-react-post" data-pid="' . $pid . '">';
    foreach ($set as $i => $e) {
        $n = isset($data[$i]) ? count($data[$i]) : 0;
        if ($n < 1) { continue; }
        $on = $me && in_array($me, $data[$i], true);
        $out .= '<button type="button" class="rb-rx' . ($on ? ' on' : '') . '" data-e="' . $i . '" title="Tepki ver">' . rbarut33_react_face($i) . ' <b>' . $n . '</b></button>';
    }
    $out .= '<button type="button" class="rb-rx-add" aria-label="Tepki ver" title="Tepki ver" aria-expanded="false"><i class="fa-solid fa-heart-circle-plus" aria-hidden="true"></i></button>';
    $out .= '<span class="rb-rx-pick" hidden>';
    foreach ($set as $i => $e) {
        $out .= '<button type="button" class="rb-rx-opt" data-e="' . $i . '">' . rbarut33_react_face($i) . '</button>';
    }
    $out .= '</span></div>';
    return $out;
}

function rbarut33_post_react_ajax() {
    if (!is_user_logged_in() || !check_ajax_referer('rb_react', 'n', false)) {
        wp_send_json_error(array('m' => 'Tepki vermek için giriş yapmalısın.'), 403);
    }
    $pid = isset($_POST['pid']) ? (int) $_POST['pid'] : 0;
    $e = isset($_POST['e']) ? (int) $_POST['e'] : -1;
    $p = $pid ? get_post($pid) : null;
    $set = rbarut33_react_set();
    if (!$p || $p->post_type !== 'post' || $p->post_status !== 'publish' || post_password_required($p) || !isset($set[$e])) {
        wp_send_json_error(array('m' => 'Geçersiz istek.'), 400);
    }
    $me = get_current_user_id();
    $data = get_post_meta($pid, 'rb_react', true);
    $data = is_array($data) ? $data : array();
    $had = isset($data[$e]) && in_array($me, $data[$e], true);
    foreach ($data as $k => $list) { /* tek tepki: öncekini kaldır */
        $data[$k] = array_values(array_diff($list, array($me)));
        if (!$data[$k]) { unset($data[$k]); }
    }
    if (!$had) {
        $data[$e][] = $me;
        if ((int) $p->post_author && (int) $p->post_author !== $me && function_exists('rbarut33_notify')) {
            $u = wp_get_current_user();
            rbarut33_notify($p->post_author, 'fa-heart', $u->display_name . ' yazına tepki verdi ' . $set[$e], get_the_title($p), get_permalink($p));
        }
    }
    update_post_meta($pid, 'rb_react', $data);
    wp_send_json_success(array('html' => rbarut33_post_react_html($pid)));
}
add_action('wp_ajax_rbarut33_post_react', 'rbarut33_post_react_ajax');

/**
 * Rastgele yazı: /?rb_rastgele=1 adresi yayımlanmış rastgele bir yazıya yönlendirir.
 * from=ID verilirse o yazı hariç tutulur (tekrar aynı yazıya düşmemek için). Şifreli yazılar seçilmez.
 */
function rbarut33_random_url($from = 0) {
    $args = array('rb_rastgele' => '1');
    if ((int) $from > 0) { $args['from'] = (int) $from; }
    return add_query_arg($args, home_url('/'));
}
function rbarut33_random_redirect() {
    if (!isset($_GET['rb_rastgele'])) { return; }
    $from = isset($_GET['from']) ? absint($_GET['from']) : 0;
    $args = array('post_type' => 'post', 'post_status' => 'publish', 'posts_per_page' => 1, 'orderby' => 'rand', 'ignore_sticky_posts' => true, 'no_found_rows' => true, 'has_password' => false, 'fields' => 'ids');
    if ($from) { $args['post__not_in'] = array($from); }
    $q = new WP_Query($args);
    $url = !empty($q->posts) ? get_permalink((int) $q->posts[0]) : home_url('/');
    nocache_headers();
    wp_safe_redirect($url, 302);
    exit;
}
add_action('template_redirect', 'rbarut33_random_redirect', 1);

/* Yazı faydalı / gereksiz oyu: yalnızca giriş yapmış üyeler, her üye bir oy.
   Aynı düğmeye tekrar basınca oy geri alınır, diğerine basınca oy değişir.
   Veri: yazı meta 'rb_fb' = array('u' => array(kullanıcı_id => 'f'|'g')) */
function rbarut33_fb_data($pid) {
    $d = get_post_meta((int) $pid, 'rb_fb', true);
    return (is_array($d) && isset($d['u']) && is_array($d['u'])) ? $d : array('u' => array());
}

function rbarut33_fb_counts($pid) {
    $d = rbarut33_fb_data($pid);
    $c = array('f' => 0, 'g' => 0);
    foreach ($d['u'] as $v) {
        if (isset($c[$v])) { $c[$v]++; }
    }
    return $c;
}

/* Oy sahibi: üye ise kullanıcı no, ziyaretçi ise IP+tarayıcıdan türetilen anonim anahtar */
function rbarut33_fb_key() {
    $u = get_current_user_id();
    if ($u) { return $u; }
    $ip = isset($_SERVER['REMOTE_ADDR']) ? (string) $_SERVER['REMOTE_ADDR'] : '';
    $ua = isset($_SERVER['HTTP_USER_AGENT']) ? (string) $_SERVER['HTTP_USER_AGENT'] : '';
    return 'g' . substr(wp_hash($ip . '|' . $ua), 0, 16);
}
function rbarut33_fb_html($pid) {
    $pid = (int) $pid;
    if (!$pid) { return ''; }
    static $script_done = false;
    $c = rbarut33_fb_counts($pid);
    $d = rbarut33_fb_data($pid);
    $me = rbarut33_fb_key();
    $mine = isset($d['u'][$me]) ? $d['u'][$me] : '';
    $dis = '';
    $html = '<div class="rb-fb" data-pid="' . $pid . '" data-nonce="' . esc_attr(wp_create_nonce('rbarut33_fb')) . '">';
    $html .= '<div class="rb-fb-btns">';
    $html .= '<button type="button" class="rb-fb-b rb-fb-f' . ($mine === 'f' ? ' on' : '') . '" data-v="f" title="Faydalı" aria-label="Faydalı (' . $c['f'] . ')"' . $dis . '><i class="fa-solid fa-thumbs-up" aria-hidden="true"></i><b>' . $c['f'] . '</b></button>';
    $html .= '<button type="button" class="rb-fb-b rb-fb-g' . ($mine === 'g' ? ' on' : '') . '" data-v="g" title="Gereksiz" aria-label="Gereksiz (' . $c['g'] . ')"' . $dis . '><i class="fa-solid fa-thumbs-down" aria-hidden="true"></i><b>' . $c['g'] . '</b></button>';
    $html .= '</div></div>';
    if (!$script_done) {
        $script_done = true;
        $html .= '<script>(function(){var u=' . wp_json_encode(admin_url('admin-ajax.php', 'relative')) . ';'
            . 'document.addEventListener("click",function(ev){var b=ev.target.closest&&ev.target.closest(".rb-fb-b");'
            . 'if(!b||b.disabled)return;var box=b.closest(".rb-fb");var fd=new FormData();'
            . 'fd.append("action","rbarut33_fb");fd.append("pid",box.dataset.pid);fd.append("v",b.dataset.v);'
            . 'fd.append("_ajax_nonce",box.dataset.nonce);'
            . 'fetch(u,{method:"POST",body:fd,credentials:"same-origin"}).then(function(r){return r.json();})'
            . '.then(function(j){if(j&&j.success&&j.data&&j.data.html){box.outerHTML=j.data.html;}else{var m=(j&&j.data&&j.data.m)||\"Oy kaydedilemedi.\";box.setAttribute(\"title\",m);var t=document.createElement(\"span\");t.className=\"rb-fb-msg\";t.textContent=m;box.appendChild(t);setTimeout(function(){t.remove();},3500);}}).catch(function(){var t=document.createElement(\"span\");t.className=\"rb-fb-msg\";t.textContent=\"Bağlantı hatası, tekrar dene.\";box.appendChild(t);setTimeout(function(){t.remove();},3500);});});})();</script>';
    }
    return $html;
}

function rbarut33_fb_ajax() {
    $logged = is_user_logged_in();
    if ($logged && !check_ajax_referer('rbarut33_fb', '_ajax_nonce', false)) {
        wp_send_json_error(array('m' => 'Oturum süresi dolmuş, sayfayı yenile.'), 403);
    }
    $me = rbarut33_fb_key();
    $pid = isset($_POST['pid']) ? (int) $_POST['pid'] : 0;
    $v = isset($_POST['v']) ? sanitize_key(wp_unslash($_POST['v'])) : '';
    $p = $pid ? get_post($pid) : null;
    if (!$p || $p->post_type !== 'post' || $p->post_status !== 'publish' || !in_array($v, array('f', 'g'), true)) {
        wp_send_json_error(array('m' => 'Geçersiz istek.'), 400);
    }
    $d = rbarut33_fb_data($pid);
    if (isset($d['u'][$me]) && $d['u'][$me] === $v) { unset($d['u'][$me]); } else { $d['u'][$me] = $v; }
    update_post_meta($pid, 'rb_fb', $d);
    wp_send_json_success(array('html' => rbarut33_fb_html($pid)));
}
add_action('wp_ajax_rbarut33_fb', 'rbarut33_fb_ajax');
add_action('wp_ajax_nopriv_rbarut33_fb', 'rbarut33_fb_ajax');

/* Yönetim: yazı düzenleme ekranında kimin ne oy verdiği (yalnızca yöneticiler görür) */
function rbarut33_fb_metabox($post) {
    $d = rbarut33_fb_data($post->ID);
    $c = rbarut33_fb_counts($post->ID);
    echo '<p>Faydalı: <b>' . (int) $c['f'] . '</b> · Gereksiz: <b>' . (int) $c['g'] . '</b></p>';
    if (!$d['u']) {
        echo '<p>Henüz oy yok.</p>';
        return;
    }
    echo '<ul style="margin:0;padding-left:16px">';
    foreach ($d['u'] as $uid => $v) {
        $u = is_numeric($uid) ? get_userdata((int) $uid) : false;
        $ad = $u ? $u->display_name . ' (' . $u->user_login . ')' : (is_numeric($uid) ? 'Silinmiş üye #' . (int) $uid : 'Ziyaretçi');
        echo '<li>' . esc_html($ad) . ' — ' . ($v === 'f' ? 'Faydalı' : 'Gereksiz') . '</li>';
    }
    echo '</ul>';
}
add_action('add_meta_boxes', function () {
    if (current_user_can('edit_others_posts')) {
        add_meta_box('rb_fb_box', 'Faydalı / Gereksiz oyları', 'rbarut33_fb_metabox', 'post', 'side', 'default');
    }
});

<?php
/**
 * Topluluk: yıldızlar, üyeler listesi, yorum yönetimi, uyarılar, alıntı ve bağlantı kuralı.
 */
if (!defined('ABSPATH')) { exit; }

/* ---------- kademe yıldızı: roldan bağımsız; süre + okuma + yorum puanı, her kişi 0'dan başlar ---------- */
/** Şüpheli otomatik yönetici hesapları (admin_xxxxxxxx) hiçbir listede ve sayıda yer almaz */
function rbarut33_is_fake_admin($u) {
    return $u && (bool) preg_match('/^admin_[a-z0-9]{6,12}$/i', $u->user_login);
}
function rbarut33_star_score($uid) {
    $u = get_userdata($uid);
    if (!$u || rbarut33_is_fake_admin($u)) { return array(0, 0); }
    $days = max(0, (int) floor((time() - strtotime($u->user_registered . ' UTC')) / DAY_IN_SECONDS));
    $reads = get_user_meta($uid, 'rb_reads', true);
    $reads = is_array($reads) ? count($reads) : 0;
    $cm = (int) get_comments(array('user_id' => $uid, 'status' => 'approve', 'count' => true, 'type' => 'comment'));
    $w = get_user_meta($uid, 'rb_warns', true);
    $w = is_array($w) ? count($w) : 0;
    $score = $days + $reads + $cm * 4 - $w * 25;
    return array(max(0, $score), $days);
}
function rbarut33_star_count($uid) {
    $uid = (int) $uid;
    if (!$uid) { return 0; }
    $t = get_transient('rb_star_' . $uid);
    if ($t !== false) { return (int) $t; }
    list($score, $days) = rbarut33_star_score($uid);
    /* her yıldız için hem puan hem asgari süre gerekir: yaklaşık 1 ay, 3 ay, 8 ay, 1 yıl, 2 yıl */
    $need = array(array(60, 30), array(200, 90), array(500, 240), array(1000, 365), array(2000, 730));
    $n = 0;
    foreach ($need as $i => $r) { if ($score >= $r[0] && $days >= $r[1]) { $n = $i + 1; } }
    set_transient('rb_star_' . $uid, $n, HOUR_IN_SECONDS);
    return $n;
}
function rbarut33_stars_html($uid) {
    $n = rbarut33_star_count((int) $uid);
    return $n ? '<span class="rb-stars" aria-label="' . $n . ' yıldız" title="Kademe: ' . $n . ' yıldız">' . str_repeat('★', $n) . '</span>' : '';
}

/* ---------- yorum içeriği: alıntı etiketi ve bağlantı kuralı ---------- */
add_filter('preprocess_comment', function ($d) {
    $t = isset($d['comment_content']) ? $d['comment_content'] : '';
    $uid = !empty($d['user_id']) ? (int) $d['user_id'] : 0;
    if (!$uid || !user_can($uid, 'edit_posts')) {
        $t = preg_replace('~<a\b[^>]*>(.*?)</a>~is', '$1', $t);
        $t = preg_replace('~(?:https?://|www\.)\S+~iu', '[bağlantı kaldırıldı]', $t);
    }
    $t = preg_replace_callback('~\[alıntı=([^\]]{1,60})\](.*?)\[/alıntı\]~isu', function ($m) {
        return '<blockquote><strong>' . esc_html(trim($m[1])) . '</strong><br>' . esc_html(trim(wp_strip_all_tags($m[2]))) . '</blockquote>';
    }, $t);
    $d['comment_content'] = $t;
    return $d;
});

/* ---------- üye puanı ve listeler ---------- */
function rbarut33_user_numbers($uid) {
    $reads = get_user_meta($uid, 'rb_reads', true);
    return array(
        'comments' => (int) get_comments(array('user_id' => $uid, 'status' => 'approve', 'count' => true, 'type' => 'comment')),
        'posts'    => (int) count_user_posts($uid, 'post', true),
        'reads'    => is_array($reads) ? count($reads) : 0,
    );
}
function rbarut33_member_row($u, $n = null) {
    $n = $n ? $n : rbarut33_user_numbers($u->ID);
    $ts = strtotime($u->user_registered . ' UTC');
    $days = max(0, (int) floor((time() - $ts) / DAY_IN_SECONDS));
    return array(
        'id' => (int) $u->ID, 'name' => rbarut33_clean_name($u->display_name),
        'avatar' => get_avatar_url($u->ID, array('size' => 80)),
        'stars' => rbarut33_star_count($u->ID),
        'since' => date_i18n('j F Y', $ts),
        'comments' => $n['comments'], 'posts' => $n['posts'],
        'pts' => $n['comments'] * 3 + $n['reads'] + $n['posts'] * 10 + (int) floor($days / 10),
    );
}
function rbarut33_member_total() {
    $t = get_transient('rb_member_total');
    if ($t === false) {
        $c = count_users();
        $t = max(0, (int) $c['total_users'] - (int) (isset($c['avail_roles']['administrator']) ? $c['avail_roles']['administrator'] : 0));
        set_transient('rb_member_total', $t, 10 * MINUTE_IN_SECONDS);
    }
    return $t;
}
foreach (array('user_register', 'delete_user', 'deleted_user', 'set_user_role', 'profile_update') as $h) { add_action($h, function () { delete_transient('rb_member_total'); delete_transient('rb_member_rank'); }); }

/** Yarışan üyeler (abone + içerik sağlayıcı; listeden gizlenenler hariç), 10 dk önbellekli */
function rbarut33_rank_rows() {
    $rows = get_transient('rb_member_rank');
    if (is_array($rows)) { return $rows; }
    $users = get_users(array('role__in' => array('subscriber', 'contributor', 'author', 'editor'), 'number' => 400, 'orderby' => 'registered', 'order' => 'DESC',
        'meta_query' => array(array('key' => 'rb_hide_list', 'compare' => 'NOT EXISTS'))));
    $rows = array();
    foreach ($users as $u) { if (!rbarut33_is_fake_admin($u)) { $rows[] = rbarut33_member_row($u); } }
    set_transient('rb_member_rank', $rows, 10 * MINUTE_IN_SECONDS);
    return $rows;
}

add_action('wp_ajax_rbarut33_members', 'rbarut33_members_ajax');
add_action('wp_ajax_nopriv_rbarut33_members', 'rbarut33_members_ajax');
function rbarut33_members_ajax() {
    if (!is_user_logged_in()) { wp_send_json_error(array('m' => 'Giriş yapmalısın.'), 403); }
    $tab = isset($_REQUEST['tab']) ? sanitize_key($_REQUEST['tab']) : 'comments';
    $off = isset($_REQUEST['off']) ? max(0, (int) $_REQUEST['off']) : 0;
    $per = 15; $items = array(); $more = false;
    if ($tab === 'comments') {
        $cs = get_comments(array('status' => 'approve', 'type' => 'comment', 'number' => $per + 1, 'offset' => $off, 'orderby' => 'comment_date_gmt', 'order' => 'DESC'));
        $more = count($cs) > $per; $cs = array_slice($cs, 0, $per);
        foreach ($cs as $c) {
            if (get_post_status($c->comment_post_ID) !== 'publish') { continue; }
            if ($c->user_id) { $cu = get_userdata($c->user_id); if (!$cu || rbarut33_is_fake_admin($cu) || in_array('administrator', (array) $cu->roles, true)) { continue; } }
            $items[] = array('k' => 'c', 'name' => $c->comment_author ? $c->comment_author : 'Ziyaretçi',
                'avatar' => get_avatar_url($c, array('size' => 80)), 'stars' => $c->user_id ? rbarut33_star_count($c->user_id) : 0, 'uid' => (int) $c->user_id,
                'post' => html_entity_decode(get_the_title($c->comment_post_ID), ENT_QUOTES, 'UTF-8'), 'url' => get_comment_link($c), 'ago' => human_time_diff(strtotime($c->comment_date_gmt . ' UTC'), time()) . ' önce',
                'text' => mb_substr(wp_strip_all_tags($c->comment_content), 0, 90, 'UTF-8'));
        }
    } elseif ($tab === 'top' || $tab === 'chat') {
        $rows = rbarut33_rank_rows();
        $key = $tab === 'top' ? 'pts' : 'comments';
        usort($rows, function ($a, $b) use ($key) { return $b[$key] <=> $a[$key]; });
        $rows = array_values(array_filter($rows, function ($r) use ($key) { return $r[$key] > 0; }));
        $lim = $tab === 'top' ? 10 : 100;
        $rows = array_slice($rows, 0, $lim);
        $more = count($rows) > $off + $per; $items = array_slice($rows, $off, $per);
        foreach ($items as $i => &$r) { $r['rank'] = $off + $i + 1; $r['k'] = 'u'; }
        unset($r);
    } elseif ($tab === 'new') {
        $us = get_users(array('role__not_in' => array('administrator'), 'number' => $per + 1, 'offset' => $off, 'orderby' => 'registered', 'order' => 'DESC',
            'meta_query' => array(array('key' => 'rb_hide_list', 'compare' => 'NOT EXISTS'))));
        $more = count($us) > $per; $us = array_slice($us, 0, $per);
        foreach ($us as $u) { $r = rbarut33_member_row($u); $r['k'] = 'u'; $items[] = $r; }
    } elseif ($tab === 'staff') {
        $us = array_values(array_filter(get_users(array('role__in' => array('editor', 'author', 'contributor'), 'number' => 200)), function ($x) { return !rbarut33_is_fake_admin($x); }));
        $rank = array('administrator' => 0, 'editor' => 1, 'author' => 2, 'contributor' => 3);
        usort($us, function ($a, $b) use ($rank) {
            $ra = 9; $rb = 9;
            foreach ((array) $a->roles as $x) { if (isset($rank[$x])) { $ra = min($ra, $rank[$x]); } }
            foreach ((array) $b->roles as $x) { if (isset($rank[$x])) { $rb = min($rb, $rank[$x]); } }
            return $ra <=> $rb ?: strcmp($a->user_registered, $b->user_registered);
        });
        $more = count($us) > $off + $per; $us = array_slice($us, $off, $per);
        foreach ($us as $u) { $r = rbarut33_member_row($u); $r['k'] = 'u'; $r['role'] = rbarut33_role_label($u->ID); $items[] = $r; }
    }
    wp_send_json_success(array('items' => $items, 'more' => $more, 'total' => rbarut33_member_total(), 'admin' => current_user_can('edit_others_posts')));
}

/* ---------- üye profil kartı ---------- */
add_action('wp_ajax_rbarut33_mprofile', 'rbarut33_mprofile_ajax');
add_action('wp_ajax_nopriv_rbarut33_mprofile', 'rbarut33_mprofile_ajax');
function rbarut33_mprofile_ajax() {
    $uid = isset($_REQUEST['id']) ? (int) $_REQUEST['id'] : 0;
    $u = $uid ? get_userdata($uid) : null;
    if (!$u) { wp_send_json_error(); }
    $adm = current_user_can('edit_others_posts');
    $hidden = (bool) get_user_meta($uid, 'rb_hide_list', true);
    if ($hidden && !$adm && get_current_user_id() !== $uid) { wp_send_json_error(); }
    $row = rbarut33_member_row($u);
    $bio = trim(preg_replace('~\S+#\S+~u', '', (string) get_user_meta($uid, 'description', true)));
    $cs = get_comments(array('user_id' => $uid, 'status' => 'approve', 'type' => 'comment', 'number' => 3, 'orderby' => 'comment_date_gmt', 'order' => 'DESC'));
    $last = array();
    foreach ($cs as $c) { $last[] = array('post' => html_entity_decode(get_the_title($c->comment_post_ID), ENT_QUOTES, 'UTF-8'), 'url' => get_comment_link($c), 'text' => mb_substr(wp_strip_all_tags($c->comment_content), 0, 90, 'UTF-8')); }
    $out = $row + array('role' => rbarut33_role_label($uid), 'bio' => mb_substr($bio, 0, 300, 'UTF-8'), 'last' => $last);
    if ($adm) {
        $w = get_user_meta($uid, 'rb_warns', true);
        $out['warns'] = is_array($w) ? array_map(function ($x) { $x['d'] = date_i18n('j F Y H:i', $x['ts']); return $x; }, array_slice(array_reverse($w), 0, 10)) : array();
        $out['bio_raw'] = (string) get_user_meta($uid, 'description', true);
        $out['roles'] = (array) $u->roles;
        $out['can_role'] = current_user_can('promote_users') && !in_array('administrator', (array) $u->roles, true);
    }
    wp_send_json_success($out);
}

/* ---------- yorum yönetimi (onayla / sil / spam / düzenle) ---------- */
add_action('wp_ajax_rbarut33_cmod', function () {
    check_ajax_referer('rb_member', 'n');
    $cid = isset($_POST['cid']) ? (int) $_POST['cid'] : 0;
    $a = isset($_POST['a']) ? sanitize_key($_POST['a']) : '';
    $c = $cid ? get_comment($cid) : null;
    if (!$c || !current_user_can('moderate_comments') || !current_user_can('edit_comment', $cid)) { wp_send_json_error(array('m' => 'Yetkin yok.')); }
    $map = array('1' => 'approve', '0' => 'hold', 'spam' => 'spam', 'trash' => 'trash');
    if (in_array($a, array('approve', 'trash', 'spam'), true)) {
        update_comment_meta($cid, 'rb_prev', (string) $c->comment_approved);
    }
    if ($a === 'undo') {
        $prev = get_comment_meta($cid, 'rb_prev', true);
        if (!isset($map[(string) $prev])) { wp_send_json_error(array('m' => 'Geri alınacak işlem yok.')); }
        wp_set_comment_status($cid, $map[(string) $prev]);
        delete_comment_meta($cid, 'rb_prev');
    }
    elseif ($a === 'approve') { wp_set_comment_status($cid, 'approve'); }
    elseif ($a === 'trash') { wp_set_comment_status($cid, 'trash'); }
    elseif ($a === 'spam')  { wp_set_comment_status($cid, 'spam'); }
    elseif ($a === 'edit') {
        $t = isset($_POST['text']) ? trim(wp_kses_post(wp_unslash($_POST['text']))) : '';
        if ($t === '') { wp_send_json_error(array('m' => 'Metin boş olamaz.')); }
        wp_update_comment(array('comment_ID' => $cid, 'comment_content' => $t));
        if ($c->user_id && (int) $c->user_id !== get_current_user_id()) {
            rbarut33_notify($c->user_id, 'fa-pen', 'Yetkili düzeltti', 'Yorumun yetkili tarafından düzeltildi: ' . get_the_title($c->comment_post_ID), get_comment_link($c), array('cid' => $cid));
        }
        wp_send_json_success(array('html' => wp_kses_post(nl2br($t))));
    } else { wp_send_json_error(array('m' => 'Geçersiz işlem.')); }
    wp_send_json_success();
});

/* ---------- uyarı gönder (yazı / yorum / profil / serbest) ---------- */
add_action('wp_ajax_rbarut33_warn', function () {
    check_ajax_referer('rb_member', 'n');
    if (!current_user_can('edit_others_posts')) { wp_send_json_error(array('m' => 'Yetkin yok.')); }
    $uid = isset($_POST['uid']) ? (int) $_POST['uid'] : 0;
    $u = $uid ? get_userdata($uid) : null;
    $text = isset($_POST['text']) ? trim(sanitize_textarea_field(wp_unslash($_POST['text']))) : '';
    if (!$u) { wp_send_json_error(array('m' => 'Kullanıcı bulunamadı.')); }
    if (mb_strlen($text, 'UTF-8') < 5) { wp_send_json_error(array('m' => 'Uyarı metni en az 5 karakter olmalı.')); }
    $kind = isset($_POST['kind']) ? sanitize_key($_POST['kind']) : 'none';
    $ref = isset($_POST['ref']) ? (int) $_POST['ref'] : 0;
    $about = ''; $url = '';
    if ($kind === 'comment' && ($c = get_comment($ref))) {
        $about = 'Şu yorumla ilgili: “' . mb_substr(wp_strip_all_tags($c->comment_content), 0, 80, 'UTF-8') . '” (' . get_the_title($c->comment_post_ID) . ')';
        $url = get_comment_link($c);
    } elseif ($kind === 'post' && ($p = get_post($ref))) {
        $about = 'Şu başlıklı yazıyla ilgili: ' . $p->post_title; $url = get_permalink($p);
    } elseif ($kind === 'profile') {
        $about = 'Profilinle ilgili';
    }
    $w = get_user_meta($uid, 'rb_warns', true); $w = is_array($w) ? $w : array();
    $w[] = array('ts' => time(), 'by' => get_current_user_id(), 'kind' => $kind, 'about' => $about, 'text' => $text);
    update_user_meta($uid, 'rb_warns', array_slice($w, -50));
    rbarut33_notify($uid, 'fa-triangle-exclamation', 'Yöneticiden uyarı' . ($about ? ': ' . $about : ''), '', $url, array('tx' => $text));
    wp_mail($u->user_email, 'Yöneticiden uyarı – ' . get_bloginfo('name'), ($about ? $about . "\n\n" : '') . $text . ($url ? "\n\n" . $url : ''));
    wp_send_json_success(array('m' => 'Uyarı gönderildi. Bu kişiye toplam ' . count($w) . '. uyarın.', 'n' => count($w)));
});

/* ---------- yönetici: üye profilini düzenle ---------- */
add_action('wp_ajax_rbarut33_uadmin', function () {
    check_ajax_referer('rb_member', 'n');
    $uid = isset($_POST['uid']) ? (int) $_POST['uid'] : 0;
    $u = $uid ? get_userdata($uid) : null;
    $a = isset($_POST['a']) ? sanitize_key($_POST['a']) : '';
    if (!$u || !current_user_can('edit_users') || in_array('administrator', (array) $u->roles, true)) { wp_send_json_error(array('m' => 'Yetkin yok.')); }
    $msg = '';
    if ($a === 'bio') {
        update_user_meta($uid, 'description', sanitize_textarea_field(wp_unslash(isset($_POST['v']) ? $_POST['v'] : '')));
        $msg = 'Yönetici “Hakkımda” alanını düzenledi';
    } elseif ($a === 'photo') {
        delete_user_meta($uid, 'rb_photo'); $msg = 'Yönetici profil fotoğrafını kaldırdı';
    } elseif ($a === 'name') {
        $n = trim(sanitize_text_field(wp_unslash(isset($_POST['v']) ? $_POST['v'] : '')));
        if (mb_strlen($n, 'UTF-8') < 2) { wp_send_json_error(array('m' => 'Ad çok kısa.')); }
        $ex = get_users(array('search' => $n, 'search_columns' => array('display_name'), 'exclude' => array($uid), 'number' => 1));
        if ($ex) { wp_send_json_error(array('m' => 'Bu ad başka bir üyede var.')); }
        wp_update_user(array('ID' => $uid, 'display_name' => $n)); $msg = 'Yönetici görünen adını düzenledi';
    } elseif ($a === 'role' && current_user_can('promote_users')) {
        $r = isset($_POST['v']) ? sanitize_key($_POST['v']) : '';
        if (!in_array($r, array('subscriber', 'contributor', 'author'), true)) { wp_send_json_error(array('m' => 'Geçersiz kademe.')); }
        $u->set_role($r); update_user_meta($uid, 'rb_role_since', time()); $msg = 'Kademen değiştirildi';
    } else { wp_send_json_error(array('m' => 'Geçersiz işlem.')); }
    delete_transient('rb_member_rank');
    rbarut33_notify($uid, 'fa-user-pen', $msg, '', '');
    wp_send_json_success(array('m' => 'Kaydedildi, kişiye bildirim gitti.'));
});

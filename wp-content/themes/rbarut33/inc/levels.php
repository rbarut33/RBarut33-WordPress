<?php
/**
 * Üyelik kademeleri: Üye → İçerik sağlayıcı → Yazar
 * - Başvuru, eşikler dolunca açılır; yönetici e-postadaki bağlantıyla onaylar/reddeder.
 * - Yeni üyeye hoş geldin bildirimi, okunan yazı sayacı, yanıt yazma yetkisi.
 */
if (!defined('ABSPATH')) { exit; }

function rbarut33_levels() {
    return array(
        'subscriber'  => array('to' => 'contributor', 'label' => 'İçerik sağlayıcı', 'days' => 60, 'comments' => 150, 'reads' => 150, 'posts' => 0),
        'contributor' => array('to' => 'author',      'label' => 'Yazar',            'days' => 365, 'comments' => 0, 'reads' => 0,  'posts' => 500),
    );
}

/** Sayılan yorum: onaylı, en az 20 karakter; aynı yazı bir kez sayılır.
 *  Yanıtlar da sayılır: toplam en fazla 50, aynı kişiye en fazla 3. */
function rbarut33_count_comments($uid) {
    $cs = get_comments(array('user_id' => $uid, 'status' => 'approve', 'number' => 3000, 'fields' => '', 'type' => 'comment', 'orderby' => 'comment_date_gmt', 'order' => 'ASC'));
    $seen = array(); $perTarget = array();
    $n = 0; $rep = 0;
    foreach ($cs as $c) {
        if (mb_strlen(trim(wp_strip_all_tags($c->comment_content)), 'UTF-8') < 20) { continue; }
        $pid = (int) $c->comment_post_ID;
        if (isset($seen[$pid])) { continue; }
        if ((int) $c->comment_parent) {
            $par = get_comment($c->comment_parent);
            $tk = $par ? ($par->user_id ? 'u' . $par->user_id : 'e' . $par->comment_author_email) : 'x';
            $perTarget[$tk] = isset($perTarget[$tk]) ? $perTarget[$tk] + 1 : 1;
            if ($perTarget[$tk] > 3 || $rep >= 50) { continue; }
            $rep++;
        }
        $seen[$pid] = true;
        $n++;
    }
    return $n;
}

function rbarut33_user_stats($uid) {
    $u = get_userdata($uid);
    $since = (int) get_user_meta($uid, 'rb_role_since', true);
    if (!$since) { $since = $u ? strtotime($u->user_registered . ' UTC') : time(); }
    $reads = get_user_meta($uid, 'rb_reads', true);
    return array(
        'days'     => (int) floor((time() - $since) / DAY_IN_SECONDS),
        'comments' => rbarut33_count_comments($uid),
        'reads'    => is_array($reads) ? count($reads) : 0,
        'posts'    => (int) count_user_posts($uid, 'post', true),
    );
}

/** Kullanıcının bir üst kademe için durumu; null = başvuru kademesi yok */
function rbarut33_level_state($uid) {
    $u = get_userdata($uid);
    if (!$u) { return null; }
    $lv = rbarut33_levels();
    foreach ($lv as $role => $rule) {
        if (in_array($role, (array) $u->roles, true)) {
            $st = rbarut33_user_stats($uid);
            $rows = array();
            $ok = true;
            foreach (array('days' => 'Bu kademede geçen süre (gün)', 'comments' => 'Onaylı yorum (en az 20 karakter, yazı başına 1; yanıtlar en çok 50)', 'reads' => 'Sonuna kadar okunan yazı', 'posts' => 'Yayınlanan yazı') as $k => $name) {
                if ($rule[$k] > 0) {
                    $rows[] = array($name, min($st[$k], $rule[$k]), $rule[$k]);
                    if ($st[$k] < $rule[$k]) { $ok = false; }
                }
            }
            $pend = get_user_meta($uid, 'rb_apply', true);
            return array('role' => $role, 'to' => $rule['to'], 'label' => $rule['label'], 'rows' => $rows, 'ok' => $ok, 'pending' => is_array($pend) ? $pend : null);
        }
    }
    return null;
}

/* ---- yeni üyeye hoş geldin ---- */
add_action('user_register', function ($uid) {
    $u = get_userdata($uid);
    if (!$u) { return; }
    update_user_meta($uid, 'rb_role_since', time());
    $d = date_i18n('j F Y', strtotime($u->user_registered . ' UTC'));
    rbarut33_notify($uid, 'fa-hand-sparkles', 'Hoş geldin ' . $u->display_name . '! ' . $d . ' tarihinde aramıza katıldın.', 'Yorum yapabilir, yanıt yazabilir, yazıları okuyarak üst kademeye başvuru hakkı kazanabilirsin.', home_url('/'));
}, 20);

/* ---- okunan yazı sayacı ---- */
add_action('wp_ajax_rbarut33_read', function () {
    if (!is_user_logged_in()) { wp_send_json_error(); }
    check_ajax_referer('rb_member', 'n');
    $pid = isset($_POST['id']) ? (int) $_POST['id'] : 0;
    if (!$pid || get_post_status($pid) !== 'publish' || get_post_type($pid) !== 'post') { wp_send_json_error(); }
    $uid = get_current_user_id();
    $l = get_user_meta($uid, 'rb_reads', true);
    $l = is_array($l) ? $l : array();
    if (!in_array($pid, $l, true)) {
        $l[] = $pid;
        update_user_meta($uid, 'rb_reads', array_slice($l, -1000));
    }
    wp_send_json_success(array('n' => count($l)));
});

/* ---- yanıt yazmak yalnızca üyelere ---- */
add_action('pre_comment_on_post', function () {
    if (!empty($_POST['comment_parent']) && (int) $_POST['comment_parent'] > 0 && !is_user_logged_in()) {
        wp_die('<p>Yanıt yazmak için üye girişi gerekir. Ziyaretçiler yalnızca yorum yazabilir.</p>', 'Giriş gerekli', array('response' => 403, 'back_link' => true));
    }
});

/* ---- başvuru ---- */
add_action('wp_ajax_rbarut33_apply', function () {
    if (!is_user_logged_in()) { wp_send_json_error(array('m' => 'Giriş yapmalısın.')); }
    check_ajax_referer('rb_member', 'n');
    $uid = get_current_user_id();
    $s = rbarut33_level_state($uid);
    if (!$s) { wp_send_json_error(array('m' => 'Bu hesap için başvuru kademesi yok.')); }
    if ($s['pending']) { wp_send_json_error(array('m' => 'Başvurun zaten inceleniyor.')); }
    if (!$s['ok']) { wp_send_json_error(array('m' => 'Başvuru koşulları henüz tamamlanmadı.')); }
    $note = isset($_POST['note']) ? sanitize_textarea_field(wp_unslash($_POST['note'])) : '';
    update_user_meta($uid, 'rb_apply', array('to' => $s['to'], 'ts' => time(), 'note' => mb_substr($note, 0, 600, 'UTF-8')));
    $u = wp_get_current_user();
    $ok = wp_nonce_url(admin_url('admin-post.php?action=rbarut33_apply&uid=' . $uid . '&do=ok'), 'rb_apply_' . $uid);
    $no = wp_nonce_url(admin_url('admin-post.php?action=rbarut33_apply&uid=' . $uid . '&do=no'), 'rb_apply_' . $uid);
    wp_mail(get_option('admin_email'), 'Kademe başvurusu: ' . $u->display_name . ' → ' . $s['label'],
        $u->display_name . ' (' . $u->user_login . ') "' . $s['label'] . '" kademesine başvurdu.' . "\n\nNot: " . ($note ?: '-') . "\n\nONAYLA: " . $ok . "\nREDDET: " . $no);
    foreach (rbarut33_admin_ids() as $a) {
        rbarut33_notify($a, 'fa-user-graduate', 'Kademe başvurusu: ' . $u->display_name . ' → ' . $s['label'], '', admin_url('users.php?role=' . $s['role']));
    }
    rbarut33_notify($uid, 'fa-hourglass-half', 'Başvurun alındı', $s['label'] . ' kademesi için başvurun yönetici onayında.', '');
    wp_send_json_success(array('m' => 'Başvurun alındı. Yönetici inceleyince bildirim gelecek.'));
});

add_action('admin_post_rbarut33_apply', function () {
    $uid = isset($_GET['uid']) ? (int) $_GET['uid'] : 0;
    check_admin_referer('rb_apply_' . $uid);
    if (!current_user_can('promote_users')) { wp_die('Yetkin yok.'); }
    $ap = get_user_meta($uid, 'rb_apply', true);
    $u = get_userdata($uid);
    if (!$u || !is_array($ap)) { wp_die('Başvuru bulunamadı veya zaten sonuçlandı.'); }
    if (isset($_GET['do']) && $_GET['do'] === 'ok') {
        $u->set_role($ap['to']);
        update_user_meta($uid, 'rb_role_since', time());
        $lb = rbarut33_levels();
        $name = $ap['to'] === 'author' ? 'Yazar' : 'İçerik sağlayıcı';
        rbarut33_notify($uid, 'fa-award', 'Tebrikler! Artık ' . $name . ' kademesindesin.', '', home_url('/'));
    } else {
        rbarut33_notify($uid, 'fa-circle-info', 'Başvurun bu sefer onaylanmadı', 'Katkılarını sürdürüp tekrar başvurabilirsin.', '');
    }
    delete_user_meta($uid, 'rb_apply');
    wp_safe_redirect(admin_url('users.php'));
    exit;
});

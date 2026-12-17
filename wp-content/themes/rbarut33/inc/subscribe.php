<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Yazı takibi (e-posta ile abone ol).
 *  - Ziyaretçi "Takip et" panelinden e-postasını yazar; onay bağlantısı e-postayla gider (çifte onay).
 *  - Yeni bir yazı yayınlanınca onaylı abonelere e-posta gönderilir (WP-Cron, 40'ar kişilik gruplar).
 *  - Her e-postada tek tıkla abonelikten çıkma bağlantısı vardır.
 *  - Aboneler: Araçlar > Yazı Aboneleri.
 */

define('RBARUT33_SUBS_OPT', 'rbarut33_subscribers');

function rbarut33_subs_get() {
    $s = get_option(RBARUT33_SUBS_OPT, array());
    return is_array($s) ? $s : array();
}
function rbarut33_subs_save($s) {
    update_option(RBARUT33_SUBS_OPT, $s, false);
    delete_transient('rb_subcount');
}
/* Onaylı abone sayısı (sitede gösterilir; e-posta adresleri açığa çıkmaz) */
function rbarut33_ajax_subcount() {
    $n = get_transient('rb_subcount');
    if ($n === false) {
        $n = 0;
        foreach (rbarut33_subs_get() as $s) { if (isset($s['s']) && $s['s'] === 'ok') { $n++; } }
        set_transient('rb_subcount', $n, 5 * MINUTE_IN_SECONDS);
    }
    wp_send_json_success(array('n' => (int) $n));
}
add_action('wp_ajax_nopriv_rbarut33_subcount', 'rbarut33_ajax_subcount');
add_action('wp_ajax_rbarut33_subcount', 'rbarut33_ajax_subcount');
function rbarut33_sub_key($email) {
    return md5(strtolower(trim($email)));
}
function rbarut33_sub_link($action, $key, $token) {
    return add_query_arg(array('rb_sub' => $action, 'k' => $key, 't' => $token), home_url('/'));
}

function rbarut33_ajax_subscribe() {
    $email = isset($_POST['email']) ? sanitize_email(wp_unslash($_POST['email'])) : '';
    if (!empty($_POST['website'])) { // bal küpü: botlar doldurur
        wp_send_json_success(array('message' => 'Teşekkürler!'));
    }
    if (!is_email($email)) {
        wp_send_json_error(array('message' => 'Geçerli bir e-posta adresi yazın.'), 400);
    }
    $ip = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '';
    $tkey = 'rb_sub_rl_' . md5($ip);
    $n = (int) get_transient($tkey);
    if ($n >= 6) {
        wp_send_json_error(array('message' => 'Çok fazla deneme yapıldı. Biraz sonra tekrar deneyin.'), 429);
    }
    set_transient($tkey, $n + 1, HOUR_IN_SECONDS);

    $subs = rbarut33_subs_get();
    $key = rbarut33_sub_key($email);
    if (isset($subs[$key]) && $subs[$key]['s'] === 'ok') {
        wp_send_json_success(array('message' => 'Bu e-posta zaten takip ediyor. Yeni yazılar e-postana gelecek.', 'done' => true));
    }
    $token = wp_generate_password(24, false, false);
    $subs[$key] = array('e' => $email, 's' => 'pending', 't' => $token, 'd' => time());
    rbarut33_subs_save($subs);

    $name = get_bloginfo('name');
    $body = "Merhaba,\n\n" . $name . " sitesindeki yeni yazılardan e-postayla haberdar olmak için aşağıdaki bağlantıya tıkla:\n\n" . rbarut33_sub_link('ok', $key, $token) . "\n\nBu isteği sen yapmadıysan bu e-postayı yok sayabilirsin; abonelik başlamaz.\n";
    $sent = wp_mail($email, $name . ' – takibi onayla', $body);
    if (!$sent) {
        wp_send_json_error(array('message' => 'Onay e-postası gönderilemedi. Lütfen daha sonra tekrar deneyin.'), 500);
    }
    wp_send_json_success(array('message' => 'Onay e-postası gönderildi. Gelen kutunu (ve istenmeyenler klasörünü) kontrol edip bağlantıya tıkla.'));
}
add_action('wp_ajax_nopriv_rbarut33_subscribe', 'rbarut33_ajax_subscribe');
add_action('wp_ajax_rbarut33_subscribe', 'rbarut33_ajax_subscribe');

/** Onay / abonelikten çıkma sonucu: tema başlığı ve altlığı arasında, tema renkleriyle düz bir sayfa */
function rbarut33_sub_page($title, $text, $kind = 'ok') {
    status_header(200);
    get_header();
    $ring  = 'display:inline-block;padding:10px 18px;border-radius:8px;font-weight:700;text-decoration:none;margin:4px 8px 4px 0;';
    $solid = $ring . 'background:#800020;color:#fbf3e4;border:2px solid #800020;';
    $line  = $ring . 'background:transparent;color:#800020;border:2px solid #800020;';
    $h3    = 'margin:22px 0 8px;color:#800020;font-size:1.2rem;';
    $home  = esc_url(home_url('/'));
    $reg   = get_option('users_can_register') ? wp_registration_url() : wp_login_url();

    echo '<div class="post-title-container item-page"><h1 class="entry-title">' . esc_html($title) . '</h1></div>';
    echo '<div class="post-body entry-content rb-sub-page" style="padding:6px 4px 20px;color:#2b1b1b;line-height:1.7">';
    echo '<p style="margin:0 0 6px;font-size:1.05rem">' . esc_html($text) . '</p>';

    if ($kind === 'ok') {
        echo '<p style="margin:0 0 6px">Yeni bir yazı yayınlandığında bu adrese kısa bir e-posta gelecek. Yazıyı okumak için bağlantıya tıklaman yeterli.</p>';
        echo '<h3 style="' . $h3 . '">Sitede neler var?</h3><ul style="padding-left:20px">'
            . '<li><b>Yazılar:</b> kategorilere ve etiketlere göre gezebilirsin; her yazının altında yorum ve paylaşım düğmeleri var.</li>'
            . '<li><b>Canlı yayın paneli:</b> sağdaki YouTube, Twitch, Kick ve Facebook düğmeleriyle yayınları izleyip takip edebilirsin.</li>'
            . '<li><b>Yorumlar:</b> her yazının yorum panelinde tartışmaya katılabilir, alıntı yapabilirsin.</li>'
            . '<li><b>Üyeler:</b> son yorumları, en iyi üyeleri ve yeni katılanları görebilirsin (giriş yapan üyeler için).</li>'
            . '<li><b>Çeviri:</b> sağdaki çeviri düğmesiyle sayfayı başka dillerde okuyabilirsin.</li></ul>';
        echo '<h3 style="' . $h3 . '">Nasıl kullanırım?</h3><ol style="padding-left:20px">'
            . '<li>Bir yazıyı açtığında altındaki <b>Yorumlar</b> düğmesiyle tartışmayı görürsün.</li>'
            . '<li>Yorum yazmak için üye olup giriş yapman yeterli.</li>'
            . '<li>Sağdaki zil düğmesiyle yorum yanıtlarını ve yazı onaylarını takip edebilirsin.</li>'
            . '<li>Profilindeki <b>Hakkımda</b> alanına kod ekleyerek burcunu, takımını ve bağlantılarını gösterebilirsin.</li></ol>';
        if (!is_user_logged_in()) {
            echo '<h3 style="' . $h3 . '">Üye olmak ister misin?</h3><ul style="padding-left:20px">'
                . '<li>Yorum yazabilir ve yorumlara yanıt verebilirsin.</li>'
                . '<li>Yorumuna yanıt geldiğinde ve yazın onaylandığında bildirim alırsın.</li>'
                . '<li>Kendi yazını gönderebilirsin; onaylanınca sitede yayınlanır.</li>'
                . '<li>Okuma ve katkıların kademe yıldızı kazandırır.</li>'
                . '<li>Profilini düzenleyip üyeler listesinde görünebilirsin.</li></ul>';
            echo '<p style="margin:14px 0 0"><a href="' . esc_url($reg) . '" style="' . $solid . '">Üye ol</a>'
                . '<a href="' . esc_url(wp_login_url()) . '" style="' . $line . '">Giriş yap</a></p>';
        }
        echo '<p style="margin:16px 0 4px;font-weight:700;color:#800020">Teşekkür ederiz, iyi okumalar dileriz!</p>';
    }

    echo '</div>';
    get_footer();
    exit;
}

/** Onay / abonelikten çıkma bağlantıları */
function rbarut33_sub_actions() {
    if (empty($_GET['rb_sub']) || empty($_GET['k']) || empty($_GET['t'])) {
        return;
    }
    $act = sanitize_key($_GET['rb_sub']);
    $key = sanitize_key($_GET['k']);
    $tok = sanitize_text_field(wp_unslash($_GET['t']));
    $subs = rbarut33_subs_get();
    $home = '<p><a href="' . esc_url(home_url('/')) . '">Ana sayfaya dön</a></p>';
    if (!isset($subs[$key]) || !hash_equals($subs[$key]['t'], $tok)) {
        rbarut33_sub_page('Bağlantı geçersiz', 'Bu bağlantı geçersiz ya da süresi dolmuş.', 'bad');
    }
    if ($act === 'ok') {
        $subs[$key]['s'] = 'ok';
        rbarut33_subs_save($subs);
        rbarut33_sub_page('Takip onaylandı', 'Teşekkürler, yazı takibin başladı.', 'ok');
    }
    if ($act === 'off') {
        unset($subs[$key]);
        rbarut33_subs_save($subs);
        rbarut33_sub_page('Takipten çıkıldı', 'Artık e-posta almayacaksın. Fikrin değişirse ana sayfadaki takip panelinden yeniden takip edebilirsin.', 'off');
    }
}
add_action('template_redirect', 'rbarut33_sub_actions', 1);

/** Yeni yazı yayınlanınca bildirim kuyruğuna al */
function rbarut33_queue_notify($new, $old, $post) {
    if ($new === 'publish' && $old !== 'publish' && $post->post_type === 'post' && !get_post_meta($post->ID, '_rb_notified', true)) {
        update_post_meta($post->ID, '_rb_notified', 'queued');
        update_post_meta($post->ID, '_rb_notify_sent', array());
        wp_schedule_single_event(time() + 45, 'rbarut33_notify_post', array($post->ID));
    }
}
add_action('transition_post_status', 'rbarut33_queue_notify', 10, 3);

function rbarut33_notify_post($post_id) {
    $post = get_post($post_id);
    if (!$post || $post->post_status !== 'publish') {
        return;
    }
    $sent = (array) get_post_meta($post_id, '_rb_notify_sent', true);
    $subs = rbarut33_subs_get();
    $todo = array();
    foreach ($subs as $key => $s) {
        if ($s['s'] === 'ok' && !in_array($key, $sent, true)) {
            $todo[$key] = $s;
        }
    }
    $batch = array_slice($todo, 0, 40, true);
    $name = get_bloginfo('name');
    $title = wp_strip_all_tags(get_the_title($post));
    $excerpt = wp_strip_all_tags(get_the_excerpt($post));
    foreach ($batch as $key => $s) {
        $link = get_permalink($post);
        $unsub = rbarut33_sub_link('off', $key, $s['t']);
        $img = get_the_post_thumbnail_url($post, 'large');
        $tag_list = get_the_tags($post);
        $tags_html = '';
        if ($tag_list) {
            $parts = array();
            foreach ($tag_list as $tg) { $parts[] = '<span style="display:inline-block;margin:0 6px 6px 0;padding:2px 8px;background:#f0e6d2;border-radius:4px;color:#5a0018">' . esc_html($tg->name) . '</span>'; }
            $tags_html = implode('', $parts);
        }
        $html = '<div style="font-family:Arial,Helvetica,sans-serif;text-align:left;color:#222;max-width:600px">'
            . '<h2 style="margin:0 0 12px;font-size:20px;line-height:1.3"><a href="' . esc_url($link) . '" style="color:#7a0019;text-decoration:none">' . esc_html($title) . '</a></h2>'
            . ($img ? '<p style="margin:0 0 12px"><a href="' . esc_url($link) . '"><img src="' . esc_url($img) . '" alt="" style="max-width:100%;height:auto;display:block;border:0"></a></p>' : '')
            . '<p style="margin:0 0 12px"><a href="' . esc_url($link) . '" style="color:#7a0019;font-weight:bold">Yazıyı oku</a></p>'
            . ($tags_html ? '<p style="margin:0 0 12px">' . $tags_html . '</p>' : '')
            . '<hr style="border:0;border-top:1px solid #ddd;margin:16px 0">'
            . '<p style="font-size:12px;color:#666;margin:0">' . esc_html($name) . ' yazı takibinden çıkmak için <a href="' . esc_url($unsub) . '" style="color:#666">buraya tıklayın</a>.</p>'
            . '</div>';
        wp_mail($s['e'], $name . ' – yeni yazı: ' . $title, $html, array('Content-Type: text/html; charset=UTF-8', 'List-Unsubscribe: <' . $unsub . '>'));
        $sent[] = $key;
    }
    update_post_meta($post_id, '_rb_notify_sent', $sent);
    if (count($todo) > count($batch)) {
        wp_schedule_single_event(time() + 120, 'rbarut33_notify_post', array($post_id));
    } else {
        update_post_meta($post_id, '_rb_notified', 'done');
    }
}
add_action('rbarut33_notify_post', 'rbarut33_notify_post');

/** Yönetim: Araçlar > Yazı Aboneleri */
function rbarut33_subs_menu() {
    add_management_page('Yazı Aboneleri', 'Yazı Aboneleri', 'manage_options', 'rbarut33-aboneler', 'rbarut33_subs_page');
}
add_action('admin_menu', 'rbarut33_subs_menu');

function rbarut33_subs_page() {
    if (!current_user_can('manage_options')) {
        return;
    }
    $subs = rbarut33_subs_get();
    if (!empty($_GET['sil']) && isset($_GET['_wpnonce']) && wp_verify_nonce($_GET['_wpnonce'], 'rb_sub_del')) {
        unset($subs[sanitize_key($_GET['sil'])]);
        rbarut33_subs_save($subs);
        echo '<div class="notice notice-success"><p>Abone silindi.</p></div>';
    }
    $ok = 0;
    foreach ($subs as $s) { if ($s['s'] === 'ok') { $ok++; } }
    echo '<div class="wrap"><h1>Yazı Aboneleri</h1><p>Onaylı: <strong>' . (int) $ok . '</strong> · Onay bekleyen: <strong>' . (int) (count($subs) - $ok) . '</strong></p>';
    echo '<table class="widefat striped"><thead><tr><th>E-posta</th><th>Durum</th><th>Tarih</th><th></th></tr></thead><tbody>';
    foreach ($subs as $key => $s) {
        $del = wp_nonce_url(add_query_arg(array('page' => 'rbarut33-aboneler', 'sil' => $key), admin_url('tools.php')), 'rb_sub_del');
        echo '<tr><td>' . esc_html($s['e']) . '</td><td>' . ($s['s'] === 'ok' ? 'Onaylı' : 'Onay bekliyor') . '</td><td>' . esc_html(wp_date('d.m.Y H:i', $s['d'])) . '</td><td><a href="' . esc_url($del) . '">Sil</a></td></tr>';
    }
    if (!$subs) { echo '<tr><td colspan="4">Henüz abone yok.</td></tr>'; }
    echo '</tbody></table></div>';
}

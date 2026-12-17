<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Üyelik: giriş sayfasını siteye uyarlar, e-postaları biçimli gönderir,
 * site içi profil düzenleme (AJAX) ve kalıcı bildirim listesi.
 */

/* ---------- 1) Giriş / şifre sayfası görünümü (WordPress izi olmadan) ---------- */
function rbarut33_login_css() {
    $logo = esc_url(rbarut33_logo_url());
    ?>
<style>
body.login { background: #d2b48c url() ; background-color: #d9bf94; font-family: "Times New Roman", Times, serif; }
body.login #login { width: min(380px, 92vw); padding-top: 4vh; }
body.login h1 a { background-image: url('<?php echo $logo; ?>'); background-size: contain; background-position: center; background-repeat: no-repeat; width: 206px; height: 78px; margin: 0 auto 18px; }
body.login form, body.login .message, body.login .notice, body.login #login_error { background: #faf3e0; border: 2px solid #800020; border-radius: 10px; box-shadow: 0 8px 24px rgba(0,0,0,.2); }
body.login .message, body.login .notice { border-left: 6px solid #006400; color: #1f1f1f; }
body.login #login_error { border-left: 6px solid #b91c1c; }
body.login label { color: #800020; font-weight: 700; font-size: 14px; }
body.login input[type=text], body.login input[type=password], body.login input[type=email] { border: 1.5px solid rgba(128,0,32,.45); border-radius: 6px; background: #fffdf6; color: #1f1f1f; font-size: 17px; }
body.login input:focus { border-color: #800020; box-shadow: 0 0 0 2px rgba(128,0,32,.25); outline: 0; }
body.login .button-primary, body.login .button { background: #800020; border-color: #800020; color: #fff; border-radius: 6px; font-weight: 800; text-shadow: none; box-shadow: none; }
body.login .button-primary:hover, body.login .button:hover { background: #006400; border-color: #006400; color: #fff; }
body.login .button.wp-hide-pw { background: transparent; border: 0; color: #800020; }
body.login #nav a, body.login #backtoblog a, body.login .privacy-policy-page-link a { color: #800020; font-weight: 700; }
body.login #nav a:hover, body.login #backtoblog a:hover { color: #006400; }
body.login .language-switcher { display: none; }
body.login .pw-weak { display: block; }
/* Bağlantı gizleme (kısaltma) eklentisi WordPress'in kendi giriş stilini engellese de sayfa bozulmasın */
body.login { margin: 0; min-height: 100vh; color: #1f1f1f; font-size: 14px; line-height: 1.5; }
body.login #login { margin: 0 auto; padding: 4vh 0 24px; box-sizing: border-box; }
body.login .screen-reader-text { position: absolute !important; width: 1px; height: 1px; margin: -1px; padding: 0; overflow: hidden; clip: rect(0,0,0,0); white-space: nowrap; border: 0; }
body.login h1 { margin: 0 0 14px; text-align: center; font-size: 0; line-height: 0; }
body.login h1 a { display: block; margin: 0 auto 8px; overflow: hidden; text-indent: -9999px; white-space: nowrap; outline: 0; }
body.login form { margin-top: 12px; padding: 22px 20px 18px; box-sizing: border-box; }
body.login form p { margin: 0 0 14px; }
body.login label { display: block; margin-bottom: 4px; }
body.login input[type=text], body.login input[type=password], body.login input[type=email] { display: block; width: 100%; box-sizing: border-box; padding: 8px 10px; font-size: 16px; line-height: 1.4; margin: 0; }
body.login .wp-pwd { position: relative; }
body.login .wp-pwd input { padding-right: 44px; }
body.login .wp-pwd .button.wp-hide-pw { position: absolute; right: 0; top: 0; height: 100%; min-width: 40px; padding: 0; }
body.login .forgetmenot { float: left; margin: 0; }
body.login .forgetmenot label { display: inline; }
body.login .submit { margin: 0; }
body.login .button-primary { float: right; padding: 8px 18px; font-size: 15px; cursor: pointer; border-width: 1px; border-style: solid; }
body.login .submit::after, body.login form::after { content: ''; display: table; clear: both; }
body.login .message, body.login .notice, body.login #login_error { margin: 0 0 12px; padding: 10px 12px; box-sizing: border-box; }
body.login #nav, body.login #backtoblog { margin: 14px 0 0; padding: 0; text-align: center; }
body.login #nav a, body.login #backtoblog a { text-decoration: none; }
</style>
    <?php
}
add_action('login_enqueue_scripts', 'rbarut33_login_css');
add_filter('login_headerurl', function () { return home_url('/'); });
add_filter('login_headertext', function () { return get_bloginfo('name'); });
add_filter('login_display_language_dropdown', '__return_false');
add_filter('login_title', function ($t, $title) { return $title ? $title . ' – ' . get_bloginfo('name') : get_bloginfo('name'); }, 10, 2);
add_action('login_head', function () { echo '<link rel="icon" href="' . esc_url(get_template_directory_uri() . '/assets/img/icon-32.png') . '">'; });

/* ---------- 2) Biçimli e-postalar ---------- */
function rbarut33_mail_html($title, $intro, $url, $label, $note) {
    $logo = esc_url(rbarut33_logo_url());
    $home = esc_url(home_url('/'));
    $name = esc_html(get_bloginfo('name'));
    $btn  = $url ? '<p style="text-align:center;margin:26px 0"><a href="' . esc_url($url) . '" style="display:inline-block;background:#800020;color:#ffffff;text-decoration:none;font-weight:bold;font-size:17px;padding:13px 28px;border-radius:8px">' . esc_html($label) . '</a></p>'
          . '<p style="font-size:13px;color:#555;margin:0 0 6px">Düğme çalışmazsa bu adresi tarayıcına yapıştır:</p><p style="font-size:12px;word-break:break-all;margin:0"><a href="' . esc_url($url) . '" style="color:#003366">' . esc_html($url) . '</a></p>' : '';
    return '<!doctype html><html><body style="margin:0;padding:0;background:#d9bf94"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#d9bf94;padding:24px 10px"><tr><td align="center">'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:520px;background:#faf3e0;border:2px solid #800020;border-radius:12px;font-family:Georgia,\'Times New Roman\',serif;color:#1f1f1f">'
        . '<tr><td align="center" style="padding:22px 20px 6px"><a href="' . $home . '"><img src="' . $logo . '" alt="' . $name . '" width="206" height="78" style="display:block;border:0;max-width:100%;height:auto"></a></td></tr>'
        . '<tr><td style="padding:10px 26px 6px"><h1 style="margin:10px 0 12px;font-size:23px;color:#800020">' . esc_html($title) . '</h1><p style="font-size:16px;line-height:1.6;margin:0">' . $intro . '</p>' . $btn . '</td></tr>'
        . '<tr><td style="padding:14px 26px 22px"><p style="font-size:13px;line-height:1.5;color:#555;margin:0;border-top:1px solid #d6c9a8;padding-top:12px">' . $note . '</p></td></tr>'
        . '</table><p style="font-size:12px;color:#5a4a2a;margin:14px 0 0">' . $name . ' · <a href="' . $home . '" style="color:#5a4a2a">' . esc_html(wp_parse_url(home_url(), PHP_URL_HOST)) . '</a></p></td></tr></table></body></html>';
}

/* yeni üye: "şifreni belirle" e-postası */
add_filter('wp_new_user_notification_email', function ($mail, $user) {
    $key = get_password_reset_key($user);
    if (is_wp_error($key)) {
        return $mail;
    }
    $url = network_site_url('wp-login.php?action=rp&key=' . $key . '&login=' . rawurlencode($user->user_login), 'login');
    $mail['subject'] = 'Hesabını etkinleştir – ' . wp_specialchars_decode(get_bloginfo('name'), ENT_QUOTES);
    $mail['message'] = rbarut33_mail_html(
        'Hoş geldin, ' . $user->display_name . '!',
        '<strong>' . esc_html(get_bloginfo('name')) . '</strong> sitesinde hesabın açıldı. Kullanıcı adın: <strong>' . esc_html($user->user_login) . '</strong>. Hesabını kullanmaya başlamak için aşağıdaki düğmeyle şifreni belirle.',
        $url, 'Şifremi belirle',
        'Bu bağlantı sınırlı bir süre geçerlidir. Hesabı sen açmadıysan bu e-postayı yok sayabilirsin, hiçbir işlem yapılmaz.'
    );
    $mail['headers'] = array('Content-Type: text/html; charset=UTF-8');
    return $mail;
}, 10, 2);

/* şifre sıfırlama e-postası */
add_filter('retrieve_password_notification_email', function ($mail, $key, $login, $data) {
    $url = network_site_url('wp-login.php?action=rp&key=' . $key . '&login=' . rawurlencode($login), 'login');
    $mail['subject'] = 'Şifreni sıfırla – ' . wp_specialchars_decode(get_bloginfo('name'), ENT_QUOTES);
    $mail['message'] = rbarut33_mail_html(
        'Şifreni sıfırla',
        '<strong>' . esc_html($login) . '</strong> hesabı için şifre sıfırlama isteği aldık. Yeni şifre belirlemek için aşağıdaki düğmeye tıkla.',
        $url, 'Yeni şifre belirle',
        'Bu isteği sen yapmadıysan bu e-postayı yok sayabilirsin, şifren değişmez. Bağlantı sınırlı bir süre geçerlidir.'
    );
    $mail['headers'] = array('Content-Type: text/html; charset=UTF-8');
    return $mail;
}, 10, 4);

/* ---------- 3) Yönetim çubuğu / panel: okuyucu (abone) ve içerik sağlayıcı hesaplarını panele sokmama (yazar, editör, yönetici girebilir) ---------- */
add_filter('show_admin_bar', function ($show) { return current_user_can('publish_posts') ? $show : false; });
add_action('admin_init', function () {
    if (wp_doing_ajax() || (defined('DOING_CRON') && DOING_CRON) || !is_user_logged_in()) {
        return;
    }
    $f = basename(isset($_SERVER['PHP_SELF']) ? $_SERVER['PHP_SELF'] : '');
    if ($f === 'admin-post.php' || current_user_can('publish_posts')) {
        return;
    }
    wp_safe_redirect(wp_login_url(admin_url(), true));
    exit;
});

/* giriş sonrası: okuyucu ve içerik sağlayıcı siteye döner, panele gitmez */
add_filter('login_redirect', function ($to, $req, $user) {
    if ($user instanceof WP_User && !user_can($user, 'publish_posts')) {
        return home_url('/');
    }
    return $to;
}, 10, 3);

/* ---------- Üye fotoğrafları: uploads/uye-fotograflari/ klasörü, dosya adı = kullanıcı adı ---------- */
function rbarut33_photo_upload_dir($d) {
    $d['subdir'] = '/uye-fotograflari';
    $d['path']   = $d['basedir'] . '/uye-fotograflari';
    $d['url']    = $d['baseurl'] . '/uye-fotograflari';
    if (!is_dir($d['path'])) { wp_mkdir_p($d['path']); }
    if (is_dir($d['path']) && !file_exists($d['path'] . '/index.html')) { @file_put_contents($d['path'] . '/index.html', ''); }
    return $d;
}
function rbarut33_photo_slug($uid) {
    $u = get_userdata((int) $uid);
    $slug = $u ? sanitize_title($u->user_login) : '';
    return $slug !== '' ? $slug : 'uye-' . (int) $uid;
}
/** Üyenin klasördeki eski fotoğrafını (farklı uzantı dahil) sil; böylece klasörde üye başına tek dosya kalır */
function rbarut33_photo_cleanup($uid, $slug, $keep = '') {
    $up = wp_get_upload_dir();
    $dir = $up['basedir'] . '/uye-fotograflari';
    if (!is_dir($dir)) { return; }
    foreach (array('jpg', 'jpeg', 'jpe', 'png', 'webp', 'gif') as $x) {
        $f = $dir . '/' . $slug . '.' . $x;
        if ($slug . '.' . $x !== $keep && is_file($f)) { @unlink($f); }
    }
}
/** Tek seferlik: eski yüklemeleri (profil.jpg, profil-1.jpg ...) uye-fotograflari klasörüne kullanıcı adıyla taşı */
add_action('admin_init', function () {
    if (!current_user_can('manage_options') || get_option('rbarut33_photo_moved_v1')) { return; }
    $up = wp_get_upload_dir();
    if (!empty($up['error'])) { return; }
    $users = get_users(array('meta_key' => 'rb_photo', 'fields' => 'ID', 'number' => 500));
    foreach ($users as $uid) {
        $url = (string) get_user_meta($uid, 'rb_photo', true);
        $clean = strtok($url, '?');
        if (strpos($clean, $up['baseurl'] . '/') !== 0 || strpos($clean, '/uye-fotograflari/') !== false) { continue; }
        $rel = substr($clean, strlen($up['baseurl']));
        $src = $up['basedir'] . $rel;
        if (!is_file($src)) { continue; }
        $ext = strtolower(pathinfo($src, PATHINFO_EXTENSION));
        if (!in_array($ext, array('jpg', 'jpeg', 'jpe', 'png', 'webp', 'gif'), true)) { continue; }
        $dir = $up['basedir'] . '/uye-fotograflari';
        wp_mkdir_p($dir);
        if (!file_exists($dir . '/index.html')) { @file_put_contents($dir . '/index.html', ''); }
        $slug = rbarut33_photo_slug($uid);
        $dst = $dir . '/' . $slug . '.' . $ext;
        if (@rename($src, $dst)) {
            update_user_meta($uid, 'rb_photo', $up['baseurl'] . '/uye-fotograflari/' . $slug . '.' . $ext . '?v=' . time());
        }
    }
    update_option('rbarut33_photo_moved_v1', 1, false);
});

/* ---------- 4) Site içi profil düzenleme (AJAX) ---------- */
function rbarut33_profile_ajax() {
    if (!is_user_logged_in()) {
        wp_send_json_error(array('m' => 'Önce giriş yapmalısın.'), 403);
    }
    if (empty($_POST) && !empty($_SERVER['CONTENT_LENGTH'])) {
        wp_send_json_error(array('m' => 'Dosya sunucunun yükleme sınırını aşıyor. Daha küçük bir fotoğraf seç.'));
    }
    check_ajax_referer('rb_member', 'n');
    $uid  = get_current_user_id();
    $name = isset($_POST['display_name']) ? trim(sanitize_text_field(wp_unslash($_POST['display_name']))) : '';
    if (mb_strlen($name, 'UTF-8') < 2 || mb_strlen($name, 'UTF-8') > 40) {
        wp_send_json_error(array('m' => 'Görünen ad 2-40 karakter olmalı.'));
    }
    $dup = get_users(array('search' => $name, 'search_columns' => array('display_name'), 'exclude' => array($uid), 'fields' => 'ID', 'number' => 1));
    if ($dup) {
        wp_send_json_error(array('m' => 'Bu görünen ad başka bir üyede var, farklı bir ad seç.'));
    }
    $upd = array('ID' => $uid, 'display_name' => $name);
    if (isset($_POST['description'])) {
        $upd['description'] = sanitize_textarea_field(wp_unslash($_POST['description']));
    }
    if (isset($_POST['hide_list_f'])) {
        if (!empty($_POST['hide_list'])) { update_user_meta($uid, 'rb_hide_list', 1); } else { delete_user_meta($uid, 'rb_hide_list'); }
    }
    if (isset($_POST['mail_notes_f'])) { /* e-posta izni: üye açıkça işaretlerse bildirimler e-postayla da gider */
        if (!empty($_POST['mail_notes'])) { update_user_meta($uid, 'rb_mail_notes', 1); } else { delete_user_meta($uid, 'rb_mail_notes'); }
    }
    $r = wp_update_user($upd);
    if (is_wp_error($r)) {
        wp_send_json_error(array('m' => 'Kaydedilemedi.'));
    }
    if (!empty($_FILES['photo']['name'])) {
        /* herkes (okuyucu dahil) yalnızca profil fotoğrafı için görsel yükleyebilir; medya kitaplığına girmez */
        $f = $_FILES['photo'];
        if (!empty($f['error']) || $f['size'] > 2 * 1024 * 1024) {
            rbarut33_notify($uid, 'fa-triangle-exclamation', 'Profil fotoğrafı yüklenemedi', 'Dosya çok büyük veya sunucu sınırını aştı.', '');
            wp_send_json_error(array('m' => 'Fotoğraf çok büyük. Daha küçük bir görsel seç (en fazla 5 MB).'));
        }
        require_once ABSPATH . 'wp-admin/includes/file.php';
        $slug = rbarut33_photo_slug($uid);
        add_filter('upload_dir', 'rbarut33_photo_upload_dir');
        $res = wp_handle_upload($f, array(
            'test_form' => false,
            'mimes'     => array('jpg|jpeg|jpe' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp', 'gif' => 'image/gif'),
            'unique_filename_callback' => function ($dir, $name, $ext) use ($slug) { return $slug . strtolower($ext); },
        ));
        remove_filter('upload_dir', 'rbarut33_photo_upload_dir');
        if (!empty($res['url'])) { $res['url'] .= '?v=' . time(); }
        if (!empty($res['error']) || empty($res['url'])) {
            rbarut33_notify($uid, 'fa-triangle-exclamation', 'Profil fotoğrafı yüklenemedi', 'Yalnızca JPG, PNG, WEBP veya GIF görsel yükleyebilirsin.', '');
            wp_send_json_error(array('m' => 'Yalnızca JPG, PNG, WEBP veya GIF görsel yükleyebilirsin.'));
        }
        rbarut33_photo_cleanup($uid, $slug, basename(strtok($res['url'], '?')));
        update_user_meta($uid, 'rb_photo', esc_url_raw($res['url']));
    } elseif (!empty($_POST['remove_photo'])) {
        /* "Profil fotoğrafını sil": meta ve klasördeki dosya kaldırılır, avatar varsayılana döner */
        delete_user_meta($uid, 'rb_photo');
        rbarut33_photo_cleanup($uid, rbarut33_photo_slug($uid));
    } elseif (isset($_POST['photo_url'])) {
        $u = esc_url_raw(trim(wp_unslash($_POST['photo_url'])));
        if ($u) { update_user_meta($uid, 'rb_photo', $u); } else { delete_user_meta($uid, 'rb_photo'); }
    }
    wp_send_json_success(array('m' => 'Profilin kaydedildi.', 'name' => $name));
}
add_action('wp_ajax_rbarut33_profile', 'rbarut33_profile_ajax');

/* Ana sayfadaki giriş paneli: WordPress'in giriş sayfasına gitmeden, panelin içinde giriş yapar */
function rbarut33_login_ajax() {
    check_ajax_referer('rb_login', 'n');
    $log = isset($_POST['log']) ? sanitize_text_field(wp_unslash($_POST['log'])) : '';
    $pwd = isset($_POST['pwd']) ? (string) wp_unslash($_POST['pwd']) : '';
    if ($log === '' || $pwd === '') {
        wp_send_json_error(array('m' => 'Kullanıcı adı ve şifreni gir.'));
    }
    $user = wp_signon(array(
        'user_login'    => $log,
        'user_password' => $pwd,
        'remember'      => !empty($_POST['rememberme']),
    ), is_ssl());
    if (is_wp_error($user)) {
        $m = $user->get_error_code() === 'too_many_retries'
            ? 'Çok fazla deneme yapıldı. Bir süre sonra tekrar dene.'
            : 'Kullanıcı adı, e-posta veya şifre hatalı.';
        wp_send_json_error(array('m' => $m));
    }
    $to = isset($_POST['redirect_to']) ? wp_validate_redirect(esc_url_raw(wp_unslash($_POST['redirect_to'])), home_url('/')) : home_url('/');
    wp_send_json_success(array('m' => 'Giriş yapıldı, yönlendiriliyorsun…', 'to' => $to));
}
add_action('wp_ajax_nopriv_rbarut33_login', 'rbarut33_login_ajax');
add_action('wp_ajax_rbarut33_login', 'rbarut33_login_ajax');

/* v1.192b: Panelden kayıt, E-POSTA DOĞRULAMALI. Hesap, doğrulama bağlantısına tıklanana kadar OLUŞTURULMAZ.
   E-posta gönderilemezse hiçbir şey kaydedilmez. Bağlantı 48 saat geçerlidir; tıklanınca hesap açılır, şifre belirleme sayfasına gidilir. */
function rbarut33_register_ajax() {
    check_ajax_referer('rb_login', 'n');
    if (!get_option('users_can_register')) {
        wp_send_json_error(array('m' => 'Şu an yeni üye kaydı kapalı.'));
    }
    $login = isset($_POST['user_login']) ? sanitize_user(wp_unslash($_POST['user_login']), true) : '';
    $email = isset($_POST['user_email']) ? sanitize_email(wp_unslash($_POST['user_email'])) : '';
    if ($login === '' || $email === '') {
        wp_send_json_error(array('m' => 'Kullanıcı adı ve e-posta adresini gir.'));
    }
    if (!validate_username($login) || strlen($login) > 60) {
        wp_send_json_error(array('m' => 'Kullanıcı adı geçersiz. Harf, rakam ve _ . - karakterlerini kullan.'));
    }
    if (!is_email($email)) {
        wp_send_json_error(array('m' => 'E-posta adresi geçersiz görünüyor.'));
    }
    if (username_exists($login)) {
        wp_send_json_error(array('m' => 'Bu kullanıcı adı alınmış. Başka bir ad dene.'));
    }
    if (email_exists($email)) {
        wp_send_json_error(array('m' => 'Bu e-posta ile zaten bir hesap var. Giriş yap ya da şifremi unuttum de.'));
    }
    $ip   = isset($_SERVER['REMOTE_ADDR']) ? (string) $_SERVER['REMOTE_ADDR'] : '';
    $k_ip = 'rb_regrl_' . md5($ip);
    $k_em = 'rb_regrl_' . md5(strtolower($email));
    if (get_transient($k_em) || (int) get_transient($k_ip) >= 5) {
        wp_send_json_error(array('m' => 'Çok sık deneme yapıldı. Biraz bekleyip tekrar dene.'));
    }
    $token = wp_generate_password(40, false, false);
    $url   = add_query_arg('rb_verify', $token, home_url('/'));
    $html  = rbarut33_mail_html(
        'E-posta adresini doğrula',
        '<strong>' . esc_html(get_bloginfo('name')) . '</strong> sitesine <strong>' . esc_html($login) . '</strong> adıyla kayıt isteği aldık. Hesabın, aşağıdaki düğmeye tıkladığında açılır ve şifreni belirlersin.',
        $url, 'Adresimi doğrula',
        'Bu bağlantı 48 saat geçerlidir. Kaydı sen istemediysen bu e-postayı yok sayabilirsin; tıklamazsan hesap açılmaz.'
    );
    $sent = wp_mail($email, 'E-posta adresini doğrula – ' . wp_specialchars_decode(get_bloginfo('name'), ENT_QUOTES), $html, array('Content-Type: text/html; charset=UTF-8'));
    if (!$sent) {
        wp_send_json_error(array('m' => 'Doğrulama e-postası gönderilemedi, bu yüzden kayıt yapılmadı. Biraz sonra tekrar dene ya da siteyle iletişime geç.'));
    }
    set_transient('rb_pend_' . hash('sha256', $token), array('l' => $login, 'e' => $email), 2 * DAY_IN_SECONDS);
    set_transient($k_em, 1, 60);
    set_transient($k_ip, (int) get_transient($k_ip) + 1, HOUR_IN_SECONDS);
    wp_send_json_success(array('m' => 'Doğrulama bağlantısını ' . $email . ' adresine gönderdik. Bağlantıya tıklayınca hesabın açılır ve şifreni belirlersin. Gelmezse gereksiz/spam klasörüne bak.'));
}
add_action('wp_ajax_nopriv_rbarut33_register', 'rbarut33_register_ajax');
add_action('wp_ajax_rbarut33_register', 'rbarut33_register_ajax');

/* doğrulama bağlantısı: hesabı şimdi oluşturur, şifre belirleme sayfasına yollar */
add_action('init', function () {
    if (empty($_GET['rb_verify']) || !is_string($_GET['rb_verify'])) {
        return;
    }
    $token = preg_replace('/[^A-Za-z0-9]/', '', wp_unslash($_GET['rb_verify']));
    $key   = 'rb_pend_' . hash('sha256', $token);
    $d     = $token !== '' ? get_transient($key) : false;
    $opt   = array('response' => 200, 'link_url' => home_url('/'), 'link_text' => 'Ana sayfaya dön');
    if (!is_array($d) || empty($d['l']) || empty($d['e'])) {
        wp_die('Bu doğrulama bağlantısı geçersiz ya da süresi dolmuş. Kayıt olmayı yeniden dene.', 'Doğrulama', array_merge($opt, array('response' => 410)));
    }
    if (username_exists($d['l']) || email_exists($d['e'])) {
        delete_transient($key);
        wp_die('Bu hesap zaten oluşturulmuş. Giriş yapabilir ya da “Şifremi unuttum” diyebilirsin.', 'Doğrulama', $opt);
    }
    $uid = wp_insert_user(array(
        'user_login' => $d['l'],
        'user_email' => $d['e'],
        'user_pass'  => wp_generate_password(32, true, true),
        'role'       => get_option('default_role', 'subscriber'),
    ));
    if (is_wp_error($uid)) {
        wp_die('Hesap açılamadı. Biraz sonra tekrar dene.', 'Doğrulama', array_merge($opt, array('response' => 500)));
    }
    delete_transient($key);
    $user = get_userdata($uid);
    $rk   = $user ? get_password_reset_key($user) : null;
    if (!$user || is_wp_error($rk)) {
        wp_safe_redirect(wp_lostpassword_url());
        exit;
    }
    wp_safe_redirect(network_site_url('wp-login.php?action=rp&key=' . $rk . '&login=' . rawurlencode($user->user_login), 'login'));
    exit;
});

/* WordPress'in kendi kayıt sayfası doğrulamayı atlar: site paneline yönlendirilir */
add_action('login_form_register', function () {
    wp_safe_redirect(home_url('/'));
    exit;
});


/* ---------- 5) Kalıcı kişisel bildirimler (kullanıcı başına, okunana kadar kalır) ----------
   Yeni yazı bildirimi YOKTUR: yalnızca yorum/yanıt, yazı onay-red durumu, uyarı ve hatalar. */
function rbarut33_notify($uid, $icon, $label, $title, $url = '', $extra = array()) {
    $uid = (int) $uid;
    if (!$uid || !get_userdata($uid)) {
        return;
    }
    $list = get_user_meta($uid, 'rb_notes', true);
    $list = is_array($list) ? $list : array();
    array_unshift($list, array('id' => wp_generate_password(8, false), 'ts' => time(), 'ic' => $icon, 'lb' => $label, 'ti' => html_entity_decode(wp_strip_all_tags($title), ENT_QUOTES, 'UTF-8'), 'url' => $url ? esc_url_raw($url) : '', 'r' => 0) + (is_array($extra) ? $extra : array()));
    update_user_meta($uid, 'rb_notes', array_slice($list, 0, 40));
    /* yalnızca e-posta izni veren üyelere, aynı bildirimin kısa bir e-postası da gider */
    if (get_user_meta($uid, 'rb_mail_notes', true)) {
        $u = get_userdata($uid);
        $ti = html_entity_decode(wp_strip_all_tags($title), ENT_QUOTES, 'UTF-8');
        $body = trim($label . ($ti !== '' ? ': ' . $ti : '')) . ($url ? "\n\n" . esc_url_raw($url) : '')
            . "\n\nBu e-postayı, site profilindeki \"bildirimleri e-postama da gönder\" izni verdiğin için alıyorsun. İzni profil ayarlarından kapatabilirsin.";
        wp_mail($u->user_email, get_bloginfo('name') . ' – bildirim', $body);
    }
}
function rbarut33_admin_ids() {
    return get_users(array('role' => 'administrator', 'fields' => 'ID'));
}
function rbarut33_notifications() {
    if (!is_user_logged_in()) {
        return array();
    }
    $l = get_user_meta(get_current_user_id(), 'rb_notes', true);
    return rbarut33_notes_with_status(is_array($l) ? array_values($l) : array());
}

/* Yorumla ilgili bildirimlere yorumun GÜNCEL durumu eklenir (cs): hold, approved, spam, trash, gone.
   Böylece onaylanan yorum bildirimi tekrar "Onayla / Spam / Sil" düğmeleriyle gelmez, durumu yazar. */
function rbarut33_notes_with_status($list) {
    foreach ($list as &$n) {
        if (!empty($n['cid'])) {
            $st = wp_get_comment_status((int) $n['cid']);
            $map = array('approved' => 'approved', 'unapproved' => 'hold', 'spam' => 'spam', 'trash' => 'trash');
            $n['cs'] = isset($map[$st]) ? $map[$st] : 'gone';
        }
    }
    unset($n);
    return $list;
}

/* yorumlar */
function rbarut33_comment_events($c) {
    $c = get_comment($c);
    if (!$c || get_comment_meta($c->comment_ID, '_rb_noted', true)) {
        return;
    }
    update_comment_meta($c->comment_ID, '_rb_noted', 1);
    $post = get_post($c->comment_post_ID);
    $link = get_comment_link($c);
    $who  = $c->comment_author ? $c->comment_author : 'Bir ziyaretçi';
    if ($post && (int) $post->post_author !== (int) $c->user_id) {
        rbarut33_notify($post->post_author, 'fa-comment', $who . ' yazına yorum yaptı', $post->post_title, $link, array('cid' => (int) $c->comment_ID));
    }
    if ($c->comment_parent) {
        $par = get_comment($c->comment_parent);
        if ($par && $par->user_id && (int) $par->user_id !== (int) $c->user_id && (!$post || (int) $par->user_id !== (int) $post->post_author)) {
            rbarut33_notify($par->user_id, 'fa-reply', $who . ' yorumuna yanıt verdi', $post ? $post->post_title : '', $link, array('cid' => (int) $c->comment_ID));
        }
    }
}
add_action('comment_post', function ($id, $approved) {
    if ((int) $approved === 1) {
        rbarut33_comment_events($id);
    } elseif ($approved === 0 || $approved === '0') {
        $c = get_comment($id);
        foreach (rbarut33_admin_ids() as $a) {
            rbarut33_notify($a, 'fa-hourglass-half', 'Onay bekleyen yorum: ' . $c->comment_author, get_the_title($c->comment_post_ID), get_comment_link($c), array('cid' => (int) $id));
        }
    }
}, 10, 2);
add_action('transition_comment_status', function ($new, $old, $c) {
    if ($new === 'approved' && $old !== 'approved') {
        rbarut33_comment_events($c);
        if ($c->user_id) {
            rbarut33_notify($c->user_id, 'fa-circle-check', 'Yorumun onaylandı', get_the_title($c->comment_post_ID), get_comment_link($c));
        }
    } elseif (in_array($new, array('trash', 'spam', 'unapproved'), true) && $old === 'hold' && $c->user_id) {
        rbarut33_notify($c->user_id, 'fa-circle-xmark', 'Yorumun kabul edilmedi', get_the_title($c->comment_post_ID), '');
    }
}, 10, 3);

/* yazı gönderimleri: onay bekliyor / yayınlandı / kabul edilmedi */
add_action('transition_post_status', function ($new, $old, $post) {
    if ($post->post_type !== 'post' || $new === $old) {
        return;
    }
    $me = get_current_user_id();
    $au = (int) $post->post_author;
    if ($new === 'pending') {
        foreach (rbarut33_admin_ids() as $a) {
            if ((int) $a !== $au) {
                $u = get_userdata($au);
                rbarut33_notify($a, 'fa-inbox', ($u ? $u->display_name : 'Bir üye') . ' yazı gönderdi, onayını bekliyor', $post->post_title, admin_url('post.php?post=' . $post->ID . '&action=edit'));
            }
        }
    } elseif ($new === 'publish' && in_array($old, array('pending', 'draft'), true) && $au !== $me) {
        rbarut33_notify($au, 'fa-circle-check', 'Yazın onaylandı ve yayınlandı', $post->post_title, get_permalink($post));
    } elseif (in_array($new, array('draft', 'trash'), true) && $old === 'pending' && $au !== $me) {
        rbarut33_notify($au, 'fa-circle-xmark', 'Yazın kabul edilmedi', $post->post_title, '');
    }
}, 10, 3);

/* yeni üye (yöneticilere) */
add_action('user_register', function ($uid) {
    $u = get_userdata($uid);
    foreach (rbarut33_admin_ids() as $a) {
        rbarut33_notify($a, 'fa-user-plus', 'Yeni üye katıldı: ' . ($u ? $u->user_login : ''), '', admin_url('user-edit.php?user_id=' . (int) $uid));
    }
});

/* bildirimleri okundu yap / temizle */
function rbarut33_notes_ajax() {
    if (!is_user_logged_in()) {
        wp_send_json_error();
    }
    check_ajax_referer('rb_member', 'n');
    $uid = get_current_user_id();
    if (isset($_POST['clear'])) {
        delete_user_meta($uid, 'rb_notes');
    } else {
        $l = get_user_meta($uid, 'rb_notes', true);
        if (is_array($l)) {
            foreach ($l as &$x) { $x['r'] = 1; }
            unset($x);
            update_user_meta($uid, 'rb_notes', $l);
        }
    }
    wp_send_json_success();
}
add_action('wp_ajax_rbarut33_notes', 'rbarut33_notes_ajax');

/* bildirimleri okundu işaretlemeden getir (zil sayısı ve ses için periyodik kontrol) */
function rbarut33_notes_poll_ajax() {
    if (!is_user_logged_in()) {
        wp_send_json_error();
    }
    check_ajax_referer('rb_member', 'n');
    $l = get_user_meta(get_current_user_id(), 'rb_notes', true);
    wp_send_json_success(rbarut33_notes_with_status(is_array($l) ? array_values($l) : array()));
}
add_action('wp_ajax_rbarut33_notes_poll', 'rbarut33_notes_poll_ajax');

/* ---------- 6) Site içinden yazı gönderme (içerik sağlayıcı: onaya düşer, yazar: yayınlanır) ---------- */
function rbarut33_submit_ajax() {
    if (!is_user_logged_in() || !current_user_can('edit_posts')) {
        wp_send_json_error(array('m' => 'Yazı göndermek için yetkin yok.'), 403);
    }
    check_ajax_referer('rb_member', 'n');
    $title = isset($_POST['title']) ? trim(sanitize_text_field(wp_unslash($_POST['title']))) : '';
    $body  = isset($_POST['content']) ? trim(wp_kses_post(wp_unslash($_POST['content']))) : '';
    if (mb_strlen($title, 'UTF-8') < 5 || mb_strlen($body, 'UTF-8') < 30) {
        wp_send_json_error(array('m' => 'Başlık en az 5, yazı en az 30 karakter olmalı.'));
    }
    $status = current_user_can('publish_posts') ? 'publish' : 'pending';
    $arr = array('post_title' => $title, 'post_content' => $body, 'post_status' => $status, 'post_author' => get_current_user_id());
    $cat = isset($_POST['cat']) ? (int) $_POST['cat'] : 0;
    if ($cat > 0 && term_exists($cat, 'category')) {
        $arr['post_category'] = array($cat);
    }
    $id = wp_insert_post($arr, true);
    if (is_wp_error($id)) {
        rbarut33_notify(get_current_user_id(), 'fa-triangle-exclamation', 'Yazın gönderilemedi', $title, '');
        wp_send_json_error(array('m' => 'Gönderilemedi, tekrar dene.'));
    }
    if ($status === 'pending') {
        $u = wp_get_current_user();
        wp_mail(get_option('admin_email'), 'Onay bekleyen yazı: ' . $title, $u->display_name . ' yeni bir yazı gönderdi ve onayını bekliyor:' . "\n\n" . admin_url('post.php?post=' . $id . '&action=edit'));
    }
    rbarut33_notify(get_current_user_id(), $status === 'publish' ? 'fa-circle-check' : 'fa-hourglass-half', $status === 'publish' ? 'Yazın yayınlandı' : 'Yazın alındı, onay bekliyor', $title, $status === 'publish' ? get_permalink($id) : '');
    wp_send_json_success(array('m' => $status === 'publish' ? 'Yazın yayınlandı.' : 'Yazın alındı. Yönetici onayından sonra yayınlanacak.', 'url' => $status === 'publish' ? get_permalink($id) : ''));
}
add_action('wp_ajax_rbarut33_submit', 'rbarut33_submit_ajax');

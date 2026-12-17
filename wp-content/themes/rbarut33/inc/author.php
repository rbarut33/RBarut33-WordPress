<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Yazar kutusu (yazı sayfalarında):
 *  - Ad, "Hakkımda" metni ve kodlar WordPress'in kendi alanlarından okunur. Burç, takım, meslek, hobi, sosyal medya vb.
 *    kullanıcı profilindeki "Biyografik bilgi" (Hakkımda) alanına yazılan kodlardan (br#ikizler tk#besiktas ms#gamer ...) çizilir;
 *    kodlar simgeye dönüştürülür, kod olmayan yazı "hakkında" metni olarak görünür.
 *  - Başlık, kullanıcının WordPress rolünden gelir.
 *  - Profil fotoğrafı: Gravatar yerine kendi görselini yükleyebilmesi için profile tek bir "Profil fotoğrafı" alanı eklenir.
 * Başka hiçbir profil alanı eklenmez ve Hakkımda alanına dokunulmaz.
 */

function rbarut33_role_label($user_id) {
    $user = get_userdata($user_id);
    $roles = $user ? (array) $user->roles : array();
    $map = array(
        'administrator' => 'YÖNETİCİ',
        'editor'        => 'EDİTÖR',
        'author'        => 'YAZAR',
        'contributor'   => 'İÇERİK SAĞLAYICI',
        'subscriber'    => 'ÜYE',
    );
    foreach ($map as $role => $label) {
        if (in_array($role, $roles, true)) {
            return $label;
        }
    }
    return $roles ? mb_strtoupper(translate_user_role(wp_roles()->role_names[$roles[0]] ?? $roles[0]), 'UTF-8') : 'YAZAR';
}

/** Yazar kutusunun okuduğu metin: yalnızca kullanıcının "Hakkımda" alanı, olduğu gibi */
function rbarut33_author_bio($user_id) {
    return (string) get_the_author_meta('description', $user_id);
}

/* ---------- Profil fotoğrafı ---------- */
function rbarut33_profile_photo_field($user) {
    $url = get_user_meta($user->ID, 'rb_photo', true);
    echo '<h2>Profil fotoğrafı</h2><table class="form-table" role="presentation"><tr><th><label for="rb_photo">Fotoğraf</label></th><td>';
    echo '<input type="url" class="regular-text" name="rb_photo" id="rb_photo" value="' . esc_attr($url) . '" placeholder="https://…">';
    if (current_user_can('upload_files')) {
        echo ' <button type="button" class="button" id="rb_photo_btn">Görsel seç / yükle</button>';
    }
    echo '<p class="description">Boş bırakırsan Gravatar kullanılır. Yazar kutusunda ve yorumlarda bu fotoğraf görünür.</p>';
    if ($url) { echo '<p><img src="' . esc_url($url) . '" alt="" style="max-width:120px;height:auto;border-radius:6px"></p>'; }
    echo '</td></tr></table>';
    wp_nonce_field('rbarut33_photo', 'rbarut33_photo_nonce');
    if (current_user_can('upload_files')) {
        wp_enqueue_media();
        echo '<script>jQuery(function($){var f;$("#rb_photo_btn").on("click",function(e){e.preventDefault();if(!f){f=wp.media({title:"Profil fotoğrafı",button:{text:"Kullan"},multiple:false,library:{type:"image"}});f.on("select",function(){var a=f.state().get("selection").first().toJSON();$("#rb_photo").val(a.url);});}f.open();});});</script>';
    }
}
add_action('show_user_profile', 'rbarut33_profile_photo_field');
add_action('edit_user_profile', 'rbarut33_profile_photo_field');

function rbarut33_profile_photo_save($user_id) {
    if (!current_user_can('edit_user', $user_id) || !isset($_POST['rbarut33_photo_nonce']) || !wp_verify_nonce($_POST['rbarut33_photo_nonce'], 'rbarut33_photo')) {
        return;
    }
    $u = isset($_POST['rb_photo']) ? esc_url_raw(trim(wp_unslash($_POST['rb_photo']))) : '';
    if ($u) { update_user_meta($user_id, 'rb_photo', $u); } else { delete_user_meta($user_id, 'rb_photo'); }
}
add_action('personal_options_update', 'rbarut33_profile_photo_save');
add_action('edit_user_profile_update', 'rbarut33_profile_photo_save');

/** Avatar istenen her yerde (yazar kutusu, yorumlar, admin) kendi fotoğrafını kullan */
function rbarut33_avatar_data($args, $id_or_email) {
    $uid = 0;
    if (is_numeric($id_or_email)) { $uid = (int) $id_or_email; }
    elseif ($id_or_email instanceof WP_User) { $uid = $id_or_email->ID; }
    elseif ($id_or_email instanceof WP_Post) { $uid = (int) $id_or_email->post_author; }
    elseif ($id_or_email instanceof WP_Comment) { $uid = (int) $id_or_email->user_id; }
    elseif (is_string($id_or_email) && is_email($id_or_email)) { $u = get_user_by('email', $id_or_email); $uid = $u ? $u->ID : 0; }
    if ($uid) {
        $p = get_user_meta($uid, 'rb_photo', true);
        if ($p) { $args['url'] = $p; $args['found_avatar'] = true; return $args; }
        /* fotoğrafı olmayan yazarlar (yazı yazma yetkisi olanlar): yazar varsayılan görseli */
        if (user_can($uid, 'edit_posts')) { $args['url'] = get_template_directory_uri() . '/assets/img/avatar-yazar.png'; $args['found_avatar'] = true; return $args; }
    }
    /* fotoğrafı olmayan herkes (ziyaretçiler dahil): temanın varsayılan yorumcu görseli */
    $args['url'] = get_template_directory_uri() . '/assets/img/avatar.png'; $args['found_avatar'] = true;
    return $args;
}
add_filter('pre_get_avatar_data', 'rbarut33_avatar_data', 10, 2);

/* ---------- "admin" adı görünmesin: RBarut33 olarak göster ---------- */
function rbarut33_clean_name($name) {
    return (is_string($name) && preg_match('/^\s*admin(istrator)?\s*$/i', $name)) ? 'RBarut33' : $name;
}
add_filter('the_author', 'rbarut33_clean_name', 20);
add_filter('get_the_author_display_name', 'rbarut33_clean_name', 20);
add_filter('get_the_author_user_login', 'rbarut33_clean_name', 20);
add_filter('get_the_author_nickname', 'rbarut33_clean_name', 20);
add_filter('get_comment_author', 'rbarut33_clean_name', 20);
add_filter('comment_author', 'rbarut33_clean_name', 20);

/* Kayıtlı görünen adı bir kez düzelt: yönetici hesabının görünen adı/takma adı "admin" ise RBarut33 yapılır (başka üyede aynı ad varsa dokunulmaz) */
function rbarut33_fix_admin_display_name() {
    if (get_option('rbarut33_admin_name_fixed') === '1') {
        return;
    }
    update_option('rbarut33_admin_name_fixed', '1', false);
    $taken = get_users(array('search' => 'RBarut33', 'search_columns' => array('display_name'), 'number' => 1, 'fields' => 'ID'));
    if ($taken) {
        return;
    }
    foreach (get_users(array('role' => 'administrator')) as $u) {
        if (rbarut33_clean_name($u->display_name) !== $u->display_name) {
            wp_update_user(array('ID' => $u->ID, 'display_name' => 'RBarut33', 'nickname' => 'RBarut33'));
            break;
        }
    }
}
add_action('init', 'rbarut33_fix_admin_display_name', 30);

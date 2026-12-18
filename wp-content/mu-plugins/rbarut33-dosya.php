<?php
/**
 * RBarut33 Ortam Dosya Yöneticisi.
 * Dosyaları WordPress ekleri olarak tutar; klasör bilgisi ek meta verisinde saklanır.
 * Böylece mevcut medya URL'leri ve yazı içi bağlantılar bozulmadan kategorili/klasörlü görünüm sağlanır.
 */
if (!defined('ABSPATH')) { exit; }

function rb33_media_folder_store() {
    $folders = get_option('rb33_media_folders', array());
    return is_array($folders) ? $folders : array();
}
function rb33_media_default_folder_labels() {
    return array('yazilar'=>'Yazılar','site'=>'Site dosyaları','temalar'=>'Temalar','eklentiler'=>'Eklentiler','diger'=>'Diğer');
}
function rb33_media_admin_menu_cleanup() {
    remove_submenu_page('upload.php', 'media-new.php');
    remove_submenu_page('themes.php', 'font-library.php');
}
add_action('admin_menu', 'rb33_media_admin_menu_cleanup', 1000);

function rb33_media_restrict_redundant_pages() {
    global $pagenow;
    if (!is_admin() || !current_user_can('upload_files')) return;
    if ($pagenow === 'media-new.php') {
        wp_safe_redirect(admin_url('upload.php'));
        exit;
    }
    if ($pagenow === 'font-library.php') {
        wp_safe_redirect(admin_url('themes.php?page=rb33-fonts'));
        exit;
    }
    if ($pagenow === 'theme-install.php') {
        wp_safe_redirect(admin_url('themes.php?page=rb33-theme-add'));
        exit;
    }
    if ($pagenow === 'plugin-install.php') {
        wp_safe_redirect(admin_url('plugins.php?page=rb33-plugin-add'));
        exit;
    }
}
add_action('admin_init', 'rb33_media_restrict_redundant_pages', 1);

function rb33_media_handle_folder_action() {
    if (!current_user_can('upload_files')) wp_die('Bu işlem için yetkiniz bulunmuyor.');
    check_admin_referer('rb33_media_folder_action');
    $action = sanitize_key(wp_unslash($_POST['rb33_media_action'] ?? ''));
    $folders = rb33_media_folder_store();
    if ($action === 'create') {
        $name = sanitize_text_field(wp_unslash($_POST['folder_name'] ?? ''));
        $category = sanitize_key(wp_unslash($_POST['folder_category'] ?? 'diger'));
        if ($name !== '' && isset(rb33_media_default_folder_labels()[$category])) {
            $id = sanitize_title($name);
            $base = $id; $n = 2;
            while (isset($folders[$category . ':' . $id])) { $id = $base . '-' . $n++; }
            $folders[$category . ':' . $id] = array('id'=>$id,'category'=>$category,'name'=>$name,'created'=>time());
            update_option('rb33_media_folders', $folders, false);
        }
    } elseif ($action === 'move') {
        $attachment_id = absint($_POST['attachment_id'] ?? 0);
        $folder = sanitize_text_field(wp_unslash($_POST['folder_id'] ?? ''));
        $valid = in_array($folder, array_keys(rb33_media_default_folder_labels()), true) || isset($folders[$folder]);
        if ($attachment_id && get_post_type($attachment_id) === 'attachment' && $valid) update_post_meta($attachment_id, '_rb33_media_folder', $folder);
    } elseif ($action === 'delete_folder') {
        $folder = sanitize_text_field(wp_unslash($_POST['folder_id'] ?? ''));
        if (isset($folders[$folder])) {
            $ids = get_posts(array('post_type'=>'attachment','post_status'=>'inherit','numberposts'=>-1,'fields'=>'ids','meta_key'=>'_rb33_media_folder','meta_value'=>$folder));
            if (!$ids) { unset($folders[$folder]); update_option('rb33_media_folders', $folders, false); }
        }
    }
    wp_safe_redirect(admin_url('upload.php'));
    exit;
}
add_action('admin_post_rb33_media_folder_action', 'rb33_media_handle_folder_action');

function rb33_media_handle_upload() {
    if (!current_user_can('upload_files')) wp_die('Dosya yükleme yetkiniz bulunmuyor.');
    check_admin_referer('rb33_media_upload');
    $folder = sanitize_text_field(wp_unslash($_POST['folder_id'] ?? 'diger'));
    $folders = rb33_media_folder_store();
    $valid = array_keys(rb33_media_default_folder_labels());
    if (!in_array($folder, $valid, true) && !isset($folders[$folder])) $folder = 'diger';
    if (empty($_FILES['rb33_media_file']['name'])) {
        wp_safe_redirect(admin_url('upload.php?rb33_upload=missing')); exit;
    }
    $GLOBALS['rb33_media_upload_folder'] = $folder;
    $filter = function($uploads) use ($folder, $folders) {
        $parts = explode(':', $folder, 2);
        $category = $parts[0];
        $sub = isset($parts[1]) ? $parts[1] : '';
        $path = '/rbarut33/' . $category . ($sub ? '/' . $sub : '');
        $uploads['subdir'] = $path;
        $uploads['path'] = $uploads['basedir'] . $path;
        $uploads['url'] = $uploads['baseurl'] . $path;
        if (!wp_mkdir_p($uploads['path'])) return $uploads;
        return $uploads;
    };
    add_filter('upload_dir', $filter, 99);
    require_once ABSPATH . 'wp-admin/includes/file.php';
    require_once ABSPATH . 'wp-admin/includes/media.php';
    require_once ABSPATH . 'wp-admin/includes/image.php';
    $attachment_id = media_handle_upload('rb33_media_file', 0, array(), array('test_form'=>false));
    remove_filter('upload_dir', $filter, 99);
    if (is_wp_error($attachment_id)) {
        wp_safe_redirect(add_query_arg('rb33_upload', 'error', admin_url('upload.php'))); exit;
    }
    update_post_meta($attachment_id, '_rb33_media_folder', $folder);
    wp_safe_redirect(add_query_arg('rb33_upload', 'success', admin_url('upload.php')));
    exit;
}
add_action('admin_post_rb33_media_upload', 'rb33_media_handle_upload');

function rb33_media_folder_label($id) {
    $defaults = rb33_media_default_folder_labels();
    if (isset($defaults[$id])) return $defaults[$id];
    $folders = rb33_media_folder_store();
    return isset($folders[$id]['name']) ? $folders[$id]['name'] : 'Diğer';
}
function rb33_media_manager_panel() {
    if (!current_user_can('upload_files')) return;
    $defaults = rb33_media_default_folder_labels();
    $folders = rb33_media_folder_store();
    $current = sanitize_text_field(wp_unslash($_GET['rb33_folder'] ?? ''));
    $choices = array();
    foreach ($defaults as $id=>$label) $choices[$id] = $label;
    foreach ($folders as $key=>$folder) $choices[$key] = $folder['name'] . ' — ' . ($defaults[$folder['category']] ?? 'Diğer');
    if ($current !== '' && !isset($choices[$current])) $current = '';
    $args = array('post_type'=>'attachment','post_status'=>'inherit','posts_per_page'=>100,'orderby'=>'date','order'=>'DESC');
    if ($current !== '') $args['meta_query'] = array(array('key'=>'_rb33_media_folder','value'=>$current));
    $files = get_posts($args);
    echo '<section class="rb33-media-manager"><h2>Dosya yöneticisi</h2><p>Yazı görselleri, site simgeleri ve tema/eklenti dosyaları ayrı klasörlerde düzenlenir. Klasörleme, mevcut dosya bağlantılarını bozmadan çalışır.</p>';
    if (isset($_GET['rb33_upload'])) {
        $status = sanitize_key(wp_unslash($_GET['rb33_upload']));
        echo '<div class="notice notice-' . ($status === 'success' ? 'success' : 'warning') . '"><p>' . ($status === 'success' ? 'Dosya yüklendi.' : 'Dosya yüklenemedi veya dosya seçilmedi.') . '</p></div>';
    }
    echo '<div class="rb33-media-categories">';
    echo '<a class="button" href="' . esc_url(admin_url('upload.php')) . '">Tüm dosyalar</a>';
    foreach ($choices as $id=>$label) echo '<a class="button ' . ($current === $id ? 'button-primary' : '') . '" href="' . esc_url(add_query_arg('rb33_folder',$id,admin_url('upload.php'))) . '">' . esc_html($label) . '</a>';
    echo '</div><div class="rb33-media-actions">';
    echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" enctype="multipart/form-data">';
    wp_nonce_field('rb33_media_upload');
    echo '<input type="hidden" name="action" value="rb33_media_upload"><label>Dosyayı yükle <input type="file" name="rb33_media_file" required></label><label>Hedef klasör <select name="folder_id">';
    foreach ($choices as $id=>$label) echo '<option value="' . esc_attr($id) . '" ' . selected($current ?: 'yazilar',$id,false) . '>' . esc_html($label) . '</option>';
    echo '</select></label><button class="button button-primary">Yükle</button></form>';
    echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
    wp_nonce_field('rb33_media_folder_action');
    echo '<input type="hidden" name="action" value="rb33_media_folder_action"><input type="hidden" name="rb33_media_action" value="create"><label>Yeni klasör <input type="text" name="folder_name" maxlength="80" required placeholder="Klasör adı"></label><label>Kategori <select name="folder_category">';
    foreach ($defaults as $id=>$label) echo '<option value="' . esc_attr($id) . '">' . esc_html($label) . '</option>';
    echo '</select></label><button class="button">Klasör oluştur</button></form></div>';
    echo '<div class="rb33-media-grid">';
    if (!$files) echo '<p>Bu klasörde dosya bulunmuyor.</p>';
    foreach ($files as $file) {
        $url = wp_get_attachment_url($file->ID);
        $thumb = wp_get_attachment_image($file->ID,'thumbnail');
        echo '<article class="rb33-media-file"><div class="rb33-media-thumb">' . ($thumb ?: '<span>Dosya</span>') . '</div><strong>' . esc_html(get_the_title($file)) . '</strong><small>' . esc_html(wp_basename(get_attached_file($file->ID))) . '</small>';
        echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
        wp_nonce_field('rb33_media_folder_action');
        echo '<input type="hidden" name="action" value="rb33_media_folder_action"><input type="hidden" name="rb33_media_action" value="move"><input type="hidden" name="attachment_id" value="' . (int)$file->ID . '"><select name="folder_id" aria-label="Dosya klasörü">';
        foreach ($choices as $id=>$label) echo '<option value="' . esc_attr($id) . '" ' . selected(get_post_meta($file->ID,'_rb33_media_folder',true),$id,false) . '>' . esc_html($label) . '</option>';
        echo '</select><button class="button">Taşı</button></form><a href="' . esc_url($url) . '" target="_blank" rel="noopener">Görüntüle</a></article>';
    }
    echo '</div></section>';
}
add_action('admin_notices', function() {
    $screen = function_exists('get_current_screen') ? get_current_screen() : null;
    if ($screen && $screen->id === 'upload') rb33_media_manager_panel();
}, 20);
add_action('admin_head-upload.php', function() {
    echo '<style>.rb33-media-manager{margin:16px 0 22px;padding:18px;background:#fffaf0;border:1px solid #d2b48c;border-left:5px solid #800020}.rb33-media-manager h2{margin-top:0;color:#800020}.rb33-media-categories,.rb33-media-actions{display:flex;gap:10px;flex-wrap:wrap;margin:12px 0}.rb33-media-actions form{display:flex;gap:10px;align-items:end;flex-wrap:wrap;padding:12px;background:#f4ead5;flex:1;min-width:260px}.rb33-media-actions label,.rb33-media-file form{display:flex;flex-direction:column;gap:5px}.rb33-media-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(145px,1fr));gap:12px;margin-top:16px}.rb33-media-file{display:flex;min-width:0;flex-direction:column;gap:7px;padding:10px;background:#fff;border:1px solid #d2b48c;overflow-wrap:anywhere}.rb33-media-thumb{height:105px;display:flex;align-items:center;justify-content:center;background:#f4ead5;overflow:hidden}.rb33-media-thumb img{width:100%;height:100%;object-fit:contain}.rb33-media-file small{font-size:11px}.rb33-media-file select{max-width:100%}@media(max-width:600px){.rb33-media-manager{padding:10px}.rb33-media-actions form{min-width:100%}.rb33-media-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}</style>';
});

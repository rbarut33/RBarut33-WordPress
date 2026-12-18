<?php
if (!defined('ABSPATH')) { exit; }

/** Yazı tipi dosyaları yalnızca kendi yönetim klasöründe tutulur. */
function rb33_fonts_dir() {
    $uploads = wp_upload_dir();
    $dir = trailingslashit($uploads['basedir']) . 'rbarut33-fonts';
    $url = trailingslashit($uploads['baseurl']) . 'rbarut33-fonts';
    if (!is_dir($dir)) wp_mkdir_p($dir);
    return array('dir' => $dir, 'url' => $url);
}
function rb33_fonts_list() {
    $base = rb33_fonts_dir();
    $files = glob(trailingslashit($base['dir']) . '*.{woff,woff2,ttf,otf}', GLOB_BRACE);
    $items = array();
    foreach ((array) $files as $file) {
        if (!is_file($file)) continue;
        $name = basename($file);
        $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        $items[] = array(
            'file' => $name,
            'family' => sanitize_text_field(pathinfo($name, PATHINFO_FILENAME)),
            'url' => trailingslashit($base['url']) . rawurlencode($name),
            'format' => $ext
        );
    }
    return $items;
}
function rb33_fonts_admin_menu() {
    add_theme_page('Yazı Tipleri', 'Yazı Tipleri', 'manage_options', 'rb33-fonts', 'rb33_fonts_admin_page');
}
add_action('admin_menu', 'rb33_fonts_admin_menu', 30);

function rb33_fonts_upload() {
    if (!current_user_can('manage_options')) wp_die('Bu işlem için yetkiniz bulunmuyor.');
    check_admin_referer('rb33_font_upload');
    if (empty($_FILES['rb33_font_file']['name'])) {
        wp_safe_redirect(add_query_arg('rb33_font_notice', 'missing', admin_url('themes.php?page=rb33-fonts'))); exit;
    }
    $base = rb33_fonts_dir();
    $upload_dir_filter = function($dirs) use ($base) {
        $dirs['path'] = $base['dir'];
        $dirs['url'] = $base['url'];
        $dirs['subdir'] = '/rbarut33-fonts';
        $dirs['basedir'] = dirname($base['dir']);
        $dirs['baseurl'] = dirname($base['url']);
        return $dirs;
    };
    add_filter('upload_dir', $upload_dir_filter);
    $result = wp_handle_upload($_FILES['rb33_font_file'], array(
        'test_form' => false,
        'mimes' => array(
            'woff' => 'font/woff',
            'woff2' => 'font/woff2',
            'ttf' => 'font/ttf',
            'otf' => 'font/otf'
        )
    ));
    remove_filter('upload_dir', $upload_dir_filter);
    if (!empty($result['error']) || empty($result['file'])) {
        wp_safe_redirect(add_query_arg('rb33_font_notice', 'error', admin_url('themes.php?page=rb33-fonts'))); exit;
    }
    wp_safe_redirect(add_query_arg('rb33_font_notice', 'uploaded', admin_url('themes.php?page=rb33-fonts'))); exit;
}
add_action('admin_post_rb33_font_upload', 'rb33_fonts_upload');

function rb33_fonts_delete() {
    if (!current_user_can('manage_options')) wp_die('Bu işlem için yetkiniz bulunmuyor.');
    check_admin_referer('rb33_font_delete');
    $name = isset($_POST['font_file']) ? sanitize_file_name(wp_unslash($_POST['font_file'])) : '';
    $base = rb33_fonts_dir();
    $root = realpath($base['dir']);
    $path = trailingslashit($base['dir']) . $name;
    $real = realpath($path);
    if ($name && $root && $real && strpos($real, $root . DIRECTORY_SEPARATOR) === 0 && is_file($real)) {
        if (get_option('rb33_active_font_file') === $name) delete_option('rb33_active_font_file');
        @unlink($real);
    }
    wp_safe_redirect(admin_url('themes.php?page=rb33-fonts&deleted=1')); exit;
}
add_action('admin_post_rb33_font_delete', 'rb33_fonts_delete');

function rb33_fonts_save_choice() {
    if (!current_user_can('manage_options')) wp_die('Bu işlem için yetkiniz bulunmuyor.');
    check_admin_referer('rb33_font_choice');
    $choice = isset($_POST['font_file']) ? sanitize_file_name(wp_unslash($_POST['font_file'])) : '';
    $google = isset($_POST['google_font']) ? sanitize_text_field(wp_unslash($_POST['google_font'])) : '';
    $valid = array_column(rb33_fonts_list(), 'file');
    if ($choice !== '' && in_array($choice, $valid, true)) {
        update_option('rb33_active_font_file', $choice);
        update_option('rb33_google_font', '');
    } elseif (in_array($google, array('Lora','Merriweather','Roboto','Open Sans','Montserrat','Nunito Sans','Source Sans 3','Playfair Display','PT Serif'), true)) {
        update_option('rb33_google_font', $google);
        update_option('rb33_active_font_file', '');
    } else {
        delete_option('rb33_active_font_file');
        delete_option('rb33_google_font');
    }
    wp_safe_redirect(admin_url('themes.php?page=rb33-fonts&saved=1')); exit;
}
add_action('admin_post_rb33_font_choice', 'rb33_fonts_save_choice');

function rb33_fonts_admin_page() {
    if (!current_user_can('manage_options')) return;
    $fonts = rb33_fonts_list();
    $active = (string) get_option('rb33_active_font_file', '');
    $google = (string) get_option('rb33_google_font', '');
    $notice = isset($_GET['rb33_font_notice']) ? sanitize_key($_GET['rb33_font_notice']) : '';
    echo '<div class="wrap rb33-fonts-wrap"><h1>Yazı Tipleri</h1><p>Yüklediğiniz yazı tiplerini seçebilir, Google Fonts platformundan hazır bir yazı tipi kullanabilir veya artık kullanmadığınız dosyaları silebilirsiniz.</p>';
    if ($notice === 'uploaded') echo '<div class="notice notice-success"><p>Yazı tipi yüklendi.</p></div>';
    if ($notice === 'error') echo '<div class="notice notice-error"><p>Yazı tipi yüklenemedi. WOFF, WOFF2, TTF veya OTF dosyası kullanın.</p></div>';
    if ($notice === 'missing') echo '<div class="notice notice-warning"><p>Önce bir yazı tipi dosyası seçin.</p></div>';
    if (isset($_GET['saved'])) echo '<div class="notice notice-success"><p>Yazı tipi tercihi kaydedildi.</p></div>';
    if (isset($_GET['deleted'])) echo '<div class="notice notice-success"><p>Yazı tipi dosyası silindi.</p></div>';

    echo '<section class="rb33-font-panel"><h2>Yazı tipi platformu</h2><form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
    wp_nonce_field('rb33_font_choice');
    echo '<input type="hidden" name="action" value="rb33_font_choice"></form>';
    echo '<label for="rb33-font-platform">Yazı tipi platformu</label><select id="rb33-font-platform"><option value="installed">Yüklü yazı tipleri</option><option value="google">Google Fonts</option><option value="upload">Dosyadan yükle</option></select>';
    echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" data-font-panel="installed">'; wp_nonce_field('rb33_font_choice'); echo '<input type="hidden" name="action" value="rb33_font_choice"><p><label for="rb33-local-font">Yüklü yazı tipleri</label><select id="rb33-local-font" name="font_file"><option value="">Varsayılan yazı tipi</option>';
    foreach ($fonts as $font) {
        echo '<option value="' . esc_attr($font['file']) . '" ' . selected($active, $font['file'], false) . '>' . esc_html($font['family']) . '</option>';
    }
    echo '</select></p><p><button class="button button-primary">Yazı tipini kullan</button></p></form>';
    echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" data-font-panel="google">'; wp_nonce_field('rb33_font_choice'); echo '<input type="hidden" name="action" value="rb33_font_choice"><p><label for="rb33-google-font">Google Fonts</label><select id="rb33-google-font" name="google_font"><option value="">Google Fonts kullanma</option>';
    foreach (array('Lora','Merriweather','Roboto','Open Sans','Montserrat','Nunito Sans','Source Sans 3','Playfair Display','PT Serif') as $family) {
        echo '<option value="' . esc_attr($family) . '" ' . selected($google, $family, false) . '>' . esc_html($family) . '</option>';
    }
    echo '</select></p><p><button class="button button-primary">Yazı tipini kullan</button></p></form></section>';

    echo '<section class="rb33-font-panel" data-font-panel="upload"><h2>Yeni yazı tipi yükle</h2><p>Dosyalar yalnızca yazı tipleri klasörüne kaydedilir: <code>wp-content/uploads/rbarut33-fonts/</code></p><form method="post" enctype="multipart/form-data" action="' . esc_url(admin_url('admin-post.php')) . '">';
    wp_nonce_field('rb33_font_upload');
    echo '<input type="hidden" name="action" value="rb33_font_upload"><input type="file" name="rb33_font_file" accept=".woff,.woff2,.ttf,.otf" required><button class="button button-primary">Yükle</button></form></section>';

    echo '<section class="rb33-font-panel"><h2>Yüklü yazı tipleri</h2>';
    if (!$fonts) echo '<p>Henüz yüklenmiş yazı tipi bulunmuyor.</p>';
    foreach ($fonts as $font) {
        echo '<div class="rb33-font-row"><div><strong>' . esc_html($font['family']) . '</strong><small>' . esc_html($font['file']) . '</small></div><form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
        wp_nonce_field('rb33_font_delete');
        echo '<input type="hidden" name="action" value="rb33_font_delete"><input type="hidden" name="font_file" value="' . esc_attr($font['file']) . '"><button class="button button-link-delete" onclick="return confirm(\'Bu yazı tipi dosyası silinsin mi?\')">Sil</button></form></div>';
    }
    echo '</section></div><style>
      .rb33-fonts-wrap{max-width:1000px}
      .rb33-fonts-wrap [data-font-panel][hidden]{display:none!important}
      .rb33-font-panel{margin:18px 0;padding:20px;background:#fffaf0;border:1px solid #d2b48c;border-left:5px solid #800020}
      .rb33-font-panel h2{margin-top:0;color:#800020}
      .rb33-font-panel label{display:block;margin:8px 0;color:#800020;font-weight:700}
      .rb33-font-panel select{width:100%;max-width:420px;min-height:40px}
      .rb33-font-row{display:flex;justify-content:space-between;align-items:center;gap:12px;padding:12px 0;border-top:1px solid #d2b48c}
      .rb33-font-row small{display:block;color:#5c0017}
      .rb33-font-row form{margin:0}
      @media(max-width:600px){.rb33-font-row{align-items:flex-start}}
    </style><script>(function(){var s=document.getElementById("rb33-font-platform");if(!s)return;function show(){document.querySelectorAll("[data-font-panel]").forEach(function(p){p.hidden=p.getAttribute("data-font-panel")!==s.value;});}s.addEventListener("change",show);show();})();</script>';
}

function rb33_fonts_enqueue() {
    $local = (string) get_option('rb33_active_font_file', '');
    $google = (string) get_option('rb33_google_font', '');
    $fonts = rb33_fonts_list();
    $css = '';
    if ($local !== '') {
        foreach ($fonts as $font) {
            if ($font['file'] !== $local) continue;
            $format = $font['format'] === 'woff2' ? 'woff2' : ($font['format'] === 'woff' ? 'woff' : ($font['format'] === 'ttf' ? 'truetype' : 'opentype'));
            $css .= "@font-face{font-family:'RB33SelectedFont';src:url('" . esc_url_raw($font['url']) . "') format('" . esc_attr($format) . "');font-display:swap}";
            break;
        }
    } elseif ($google !== '') {
        wp_enqueue_style('rb33-google-font', 'https://fonts.googleapis.com/css2?family=' . rawurlencode(str_replace(' ', '+', $google)) . '&display=swap', array(), null);
        $css .= "body,button,input,select,textarea{font-family:'" . esc_attr($google) . "',serif!important}";
    }
    if ($local !== '' && $css !== '') $css .= "body,button,input,select,textarea{font-family:'RB33SelectedFont',serif!important}";
    if ($css !== '') {
        wp_register_style('rb33-selected-font', false, array(), null);
        wp_enqueue_style('rb33-selected-font');
        wp_add_inline_style('rb33-selected-font', $css);
    }
}
add_action('wp_enqueue_scripts', 'rb33_fonts_enqueue', 110);
add_action('admin_enqueue_scripts', 'rb33_fonts_enqueue', 110);

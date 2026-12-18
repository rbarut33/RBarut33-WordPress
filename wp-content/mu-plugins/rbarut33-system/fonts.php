<?php
if (!defined('ABSPATH')) { exit; }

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

/** Google Fonts metadata includes script subsets; latin-ext is required for Turkish characters. */
function rb33_fonts_remote_catalog($api_key, $provider) {
    if ($api_key === '') return new WP_Error('rb33_font_api_key', 'Google Fonts kataloğunu listelemek için Google Fonts API anahtarı girilmelidir.');
    $cache_key = 'rb33_font_catalog_' . md5($api_key);
    $items = get_transient($cache_key);
    if (false === $items) {
        $url = add_query_arg(array('key' => $api_key, 'sort' => 'popularity', 'capability' => 'WOFF2'), 'https://www.googleapis.com/webfonts/v1/webfonts');
        $response = wp_remote_get($url, array('timeout' => 15));
        if (is_wp_error($response) || 200 !== (int) wp_remote_retrieve_response_code($response)) {
            return new WP_Error('rb33_font_catalog_failed', 'Yazı tipi kataloğuna ulaşılamadı. API anahtarını ve bağlantıyı kontrol edin.');
        }
        $data = json_decode(wp_remote_retrieve_body($response), true);
        $items = isset($data['items']) && is_array($data['items']) ? $data['items'] : array();
        set_transient($cache_key, $items, 12 * HOUR_IN_SECONDS);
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
        wp_safe_redirect(add_query_arg('font_notice', 'missing', admin_url('themes.php?page=rb33-fonts'))); exit;
    }
    $base = rb33_fonts_dir();
    $filter = function($dirs) use ($base) {
        $dirs['path'] = $base['dir'];
        $dirs['url'] = $base['url'];
        $dirs['subdir'] = '/rbarut33-fonts';
        $dirs['basedir'] = dirname($base['dir']);
        $dirs['baseurl'] = dirname($base['url']);
        return $dirs;
    };
    add_filter('upload_dir', $filter);
    $result = wp_handle_upload($_FILES['rb33_font_file'], array(
        'test_form' => false,
        'mimes' => array('woff' => 'font/woff', 'woff2' => 'font/woff2', 'ttf' => 'font/ttf', 'otf' => 'font/otf')
    ));
    remove_filter('upload_dir', $filter);
    if (!empty($result['error']) || empty($result['file'])) {
        wp_safe_redirect(add_query_arg('font_notice', 'error', admin_url('themes.php?page=rb33-fonts'))); exit;
    }
    wp_safe_redirect(add_query_arg('font_notice', 'uploaded', admin_url('themes.php?page=rb33-fonts'))); exit;
}
add_action('admin_post_rb33_font_upload', 'rb33_fonts_upload');

function rb33_fonts_delete() {
    if (!current_user_can('manage_options')) wp_die('Bu işlem için yetkiniz bulunmuyor.');
    check_admin_referer('rb33_font_delete');
    $name = isset($_POST['font_file']) ? sanitize_file_name(wp_unslash($_POST['font_file'])) : '';
    $base = rb33_fonts_dir();
    $root = realpath($base['dir']);
    $real = realpath(trailingslashit($base['dir']) . $name);
    if ($name && $root && $real && strpos($real, $root . DIRECTORY_SEPARATOR) === 0 && is_file($real)) {
        if (get_option('rb33_font_source') === 'local' && get_option('rb33_font_local_file') === $name) {
            delete_option('rb33_font_source');
            delete_option('rb33_font_local_file');
        }
        @unlink($real);
    }
    wp_safe_redirect(admin_url('themes.php?page=rb33-fonts&deleted=1')); exit;
}
add_action('admin_post_rb33_font_delete', 'rb33_fonts_delete');

function rb33_fonts_save() {
    if (!current_user_can('manage_options')) wp_die('Bu işlem için yetkiniz bulunmuyor.');
    check_admin_referer('rb33_font_save');
    $source = isset($_POST['font_source']) ? sanitize_key(wp_unslash($_POST['font_source'])) : 'local';
    $allowed = array('local', 'google', 'bunny', 'fontshare', 'adobe');
    if (!in_array($source, $allowed, true)) $source = 'local';

    $local = isset($_POST['local_file']) ? sanitize_file_name(wp_unslash($_POST['local_file'])) : '';
    $key_field = $source === 'bunny' ? 'bunny_api_key' : 'google_api_key';
    $api_key = isset($_POST[$key_field]) ? sanitize_text_field(wp_unslash($_POST[$key_field])) : '';
    $family_field = $source === 'bunny' ? 'bunny_family' : 'google_family';
    $family = isset($_POST[$family_field]) ? sanitize_text_field(wp_unslash($_POST[$family_field])) : '';
    $fontshare_css = isset($_POST['fontshare_css']) ? esc_url_raw(wp_unslash($_POST['fontshare_css'])) : '';
    $adobe_kit = isset($_POST['adobe_kit']) ? sanitize_text_field(wp_unslash($_POST['adobe_kit'])) : '';
    $language = isset($_POST['font_language']) ? sanitize_key(wp_unslash($_POST['font_language'])) : 'all';

    if ($source === 'local') {
        $valid = array_column(rb33_fonts_list(), 'file');
        if ($local !== '' && in_array($local, $valid, true)) {
            update_option('rb33_font_source', 'local');
            update_option('rb33_font_local_file', $local);
        } else {
            delete_option('rb33_font_source');
            delete_option('rb33_font_local_file');
        }
    } elseif (in_array($source, array('google', 'bunny'), true)) {
        if ($api_key === '' || $family === '') {
            wp_safe_redirect(admin_url('themes.php?page=rb33-fonts&font_notice=required')); exit;
        }
        update_option('rb33_font_google_api_key', $api_key);
        update_option('rb33_font_source', $source);
        update_option('rb33_font_remote_family', $family);
    } elseif ($source === 'fontshare') {
        $host = strtolower((string) wp_parse_url($fontshare_css, PHP_URL_HOST));
        if ($host !== 'api.fontshare.com') {
            wp_safe_redirect(admin_url('themes.php?page=rb33-fonts&font_notice=fontshare')); exit;
        }
        update_option('rb33_font_source', 'fontshare');
        update_option('rb33_fontshare_css', $fontshare_css);
    } elseif ($source === 'adobe') {
        $adobe_kit = preg_replace('/[^a-z0-9]/i', '', $adobe_kit);
        if ($adobe_kit === '') {
            wp_safe_redirect(admin_url('themes.php?page=rb33-fonts&font_notice=adobe')); exit;
        }
        update_option('rb33_font_source', 'adobe');
        update_option('rb33_adobe_kit', $adobe_kit);
    }
    update_option('rb33_font_language', $language);
    wp_safe_redirect(admin_url('themes.php?page=rb33-fonts&saved=1')); exit;
}
add_action('admin_post_rb33_font_save', 'rb33_fonts_save');

function rb33_fonts_save_catalog_key() {
    if (!current_user_can('manage_options')) wp_die('Bu işlem için yetkiniz bulunmuyor.');
    check_admin_referer('rb33_font_catalog_key');
    $key = isset($_POST['catalog_key']) ? sanitize_text_field(wp_unslash($_POST['catalog_key'])) : '';
    if ($key !== '') update_option('rb33_font_google_api_key', $key);
    wp_safe_redirect(admin_url('themes.php?page=rb33-fonts&font_platform=google')); exit;
}
add_action('admin_post_rb33_font_catalog_key', 'rb33_fonts_save_catalog_key');


function rb33_fonts_admin_page() {
    if (!current_user_can('manage_options')) return;
    $fonts = rb33_fonts_list();
    $source = isset($_GET['font_platform']) && in_array(sanitize_key(wp_unslash($_GET['font_platform'])), array('google','bunny'), true) ? sanitize_key(wp_unslash($_GET['font_platform'])) : (string) get_option('rb33_font_source', 'local');
    $local = (string) get_option('rb33_font_local_file', '');
    $api_key = (string) get_option('rb33_font_google_api_key', '');
    $family = (string) get_option('rb33_font_remote_family', '');
    $fontshare_css = (string) get_option('rb33_fontshare_css', '');
    $adobe_kit = (string) get_option('rb33_adobe_kit', '');
    $language = (string) get_option('rb33_font_language', get_locale() === 'tr_TR' ? 'tr' : 'all');
    $notice = isset($_GET['font_notice']) ? sanitize_key($_GET['font_notice']) : '';
    $catalog = null;
    if (in_array($source, array('google', 'bunny'), true) || isset($_GET['load_catalog'])) {
        $catalog = rb33_fonts_remote_catalog($api_key, $source);
    }
    $search = isset($_GET['font_search']) ? sanitize_text_field(wp_unslash($_GET['font_search'])) : '';
    echo '<div class="wrap rb33-fonts-wrap"><h1>Yazı Tipleri</h1><p>Platform seçin; platformun kataloğundaki yazı tiplerini dil desteğine göre filtreleyin. Türkçe içerikler için <strong>Latin Extended (latin-ext)</strong> desteği aranır.</p>';
    if ($notice === 'uploaded') echo '<div class="notice notice-success"><p>Yazı tipi dosyası yüklendi.</p></div>';
    if ($notice === 'error') echo '<div class="notice notice-error"><p>Yazı tipi yüklenemedi. WOFF, WOFF2, TTF veya OTF dosyası kullanın.</p></div>';
    if ($notice === 'missing') echo '<div class="notice notice-warning"><p>Önce yazı tipi dosyası seçin.</p></div>';
    if ($notice === 'required') echo '<div class="notice notice-error"><p>Google Fonts API anahtarı ve yazı tipi ailesi gereklidir.</p></div>';
    if ($notice === 'fontshare') echo '<div class="notice notice-error"><p>Fontshare platformundan aldığınız CSS adresi api.fontshare.com alan adından gelmelidir.</p></div>';
    if ($notice === 'adobe') echo '<div class="notice notice-error"><p>Adobe Fonts Web Project Kit kodunu girin.</p></div>';
    if (isset($_GET['saved'])) echo '<div class="notice notice-success"><p>Yazı tipi tercihi kaydedildi.</p></div>';
    if (isset($_GET['deleted'])) echo '<div class="notice notice-success"><p>Yazı tipi dosyası silindi.</p></div>';

    echo '<section class="rb33-font-panel"><h2>Yazı tipi platformu</h2><form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
    wp_nonce_field('rb33_font_save');
    echo '<input type="hidden" name="action" value="rb33_font_save">';
    echo '<label for="rb33-font-source">Platform</label><select id="rb33-font-source" name="font_source">';
    $providers = array('local' => 'Yüklenen yazı tiplerim', 'google' => 'Google Fonts', 'bunny' => 'Bunny Fonts', 'fontshare' => 'Fontshare', 'adobe' => 'Adobe Fonts');
    foreach ($providers as $key => $label) echo '<option value="' . esc_attr($key) . '" ' . selected($source, $key, false) . '>' . esc_html($label) . '</option>';
    echo '</select>';

    echo '<div class="rb33-font-provider" data-provider="local"><label for="rb33-local-font">Yüklü yazı tipleri</label><select id="rb33-local-font" name="local_file"><option value="">Varsayılan yazı tipi</option>';
    foreach ($fonts as $font) echo '<option value="' . esc_attr($font['file']) . '" ' . selected($local, $font['file'], false) . '>' . esc_html($font['family']) . ' (' . esc_html(strtoupper($font['format'])) . ')</option>';
    echo '</select><p class="description">Dosya tabanlı yazı tiplerinde dil desteği dosyanın içindeki karakter setine bağlıdır. Türkçe örnek: Çç Ğğ İı Öö Şş Üü.</p></div>';

    echo '<div class="rb33-font-provider" data-provider="google"><label for="rb33-google-key">Google Fonts API anahtarı</label><input id="rb33-google-key" type="password" name="google_api_key" value="' . esc_attr($api_key) . '" autocomplete="off"><label for="rb33-font-search">Katalogda yazı tipi ara</label><input id="rb33-font-search" type="search" name="font_search" value="' . esc_attr($search) . '" placeholder="Örn. Noto Sans, Lora"><label for="rb33-remote-family">Yazı tipi ailesi</label><select id="rb33-remote-family" name="google_family"><option value="">Önce katalogu yükleyin</option>';
    if (is_array($catalog)) {
        foreach ($catalog as $item) {
            $subsets = isset($item['subsets']) && is_array($item['subsets']) ? $item['subsets'] : array();
            $supports_turkish = in_array('latin-ext', $subsets, true);
            if ($language === 'tr' && !$supports_turkish) continue;
            $name = isset($item['family']) ? $item['family'] : '';
            if ($search !== '' && stripos($name, $search) === false) continue;
            $label = $name . ' — ' . ($supports_turkish ? 'Türkçe karakter desteği var' : 'Latin Extended bilgisi yok');
            echo '<option value="' . esc_attr($name) . '" ' . selected($family, $name, false) . '>' . esc_html($label) . '</option>';
        }
    }
    echo '</select><p class="description">Google Fonts kataloğunun tamamı API anahtarıyla listelenir. Türkçe filtresi latin-ext karakter alt kümesini esas alır.</p></div>';

    echo '<div class="rb33-font-provider" data-provider="bunny"><p>Bunny Fonts, Google Fonts CSS API ile uyumlu bir yazı tipi ağıdır. Aynı katalog metaverisi ve Türkçe karakter filtresi kullanılır.</p><label for="rb33-bunny-key">Katalog API anahtarı</label><input type="password" name="bunny_api_key" id="rb33-bunny-key" value="' . esc_attr($api_key) . '" autocomplete="off"><label for="rb33-bunny-family">Yazı tipi ailesi</label><select name="bunny_family" id="rb33-bunny-family"><option value="">Önce katalogu yükleyin</option>';
    if (is_array($catalog)) {
        foreach ($catalog as $item) {
            $subsets = isset($item['subsets']) && is_array($item['subsets']) ? $item['subsets'] : array();
            $supports_turkish = in_array('latin-ext', $subsets, true);
            if ($language === 'tr' && !$supports_turkish) continue;
            $name = isset($item['family']) ? $item['family'] : '';
            if ($search !== '' && stripos($name, $search) === false) continue;
            echo '<option value="' . esc_attr($name) . '" ' . selected($family, $name, false) . '>' . esc_html($name . ' — ' . ($supports_turkish ? 'Türkçe karakter desteği var' : 'Latin Extended bilgisi yok')) . '</option>';
        }
    }
    echo '</select></div>';

    echo '<div class="rb33-font-provider" data-provider="fontshare"><label for="rb33-fontshare-css">Fontshare CSS adresi</label><input type="url" id="rb33-fontshare-css" name="fontshare_css" value="' . esc_attr($fontshare_css) . '" placeholder="https://api.fontshare.com/v2/css?..."><p class="description">Fontshare kataloğunda seçtiğiniz ailelerin resmi CSS adresini buraya ekleyin. Dil desteği Fontshare ailesinin seçilen karakter kapsamına göre belirlenir.</p></div>';

    echo '<div class="rb33-font-provider" data-provider="adobe"><label for="rb33-adobe-kit">Adobe Fonts Web Project Kit kodu</label><input type="text" id="rb33-adobe-kit" name="adobe_kit" value="' . esc_attr($adobe_kit) . '" placeholder="Örn. abc1def"><p class="description">Adobe Fonts hesabınızda oluşturduğunuz Web Project Kit kodunu girin. Yazı tipi lisansı Adobe Fonts hesabınız üzerinden yönetilir.</p></div>';

    echo '<label for="rb33-font-language">Dil desteği filtresi</label><select id="rb33-font-language" name="font_language"><option value="all" ' . selected($language, 'all', false) . '>Tüm diller</option><option value="tr" ' . selected($language, 'tr', false) . '>Türkçe (Latin Extended)</option></select>';
    echo '<p><button class="button button-primary">Platform ve yazı tipi tercihini kaydet</button></p></form></section>';

    echo '<section class="rb33-font-panel"><h2>Platform kataloğunu getir</h2><p>Google Fonts ve Bunny Fonts aile listeleri Google Fonts metaverisi üzerinden alınır. API anahtarını kaydedin; ardından platform kataloğu seçtiğiniz yazı tipi bölümünde listelenir.</p><form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
wp_nonce_field('rb33_font_catalog_key');
echo '<input type="hidden" name="action" value="rb33_font_catalog_key"><label for="rb33-catalog-key">Google Fonts API anahtarı</label><input type="password" id="rb33-catalog-key" name="catalog_key" value="' . esc_attr($api_key) . '" autocomplete="off"><button class="button">API anahtarını kaydet ve kataloğu aç</button></form>';
if (is_wp_error($catalog)) echo '<p class="description">' . esc_html($catalog->get_error_message()) . '</p>';
';
    echo '</section>';

    echo '<section class="rb33-font-panel"><h2>Yazı tipi dosyası yükle</h2><p>Dosyalar yalnızca <code>wp-content/uploads/rbarut33-fonts/</code> klasörüne kaydedilir.</p><form method="post" enctype="multipart/form-data" action="' . esc_url(admin_url('admin-post.php')) . '">';
    wp_nonce_field('rb33_font_upload');
    echo '<input type="hidden" name="action" value="rb33_font_upload"><input type="file" name="rb33_font_file" accept=".woff,.woff2,.ttf,.otf" required><button class="button button-primary">Yükle</button></form></section>';

    echo '<section class="rb33-font-panel"><h2>Yüklenmiş yazı tipleri</h2>';
    if (!$fonts) echo '<p>Henüz yüklenmiş yazı tipi bulunmuyor.</p>';
    foreach ($fonts as $font) {
        echo '<div class="rb33-font-row"><div><strong>' . esc_html($font['family']) . '</strong><small>' . esc_html($font['file']) . ' · Türkçe karakter kontrolü: Çç Ğğ İı Öö Şş Üü</small></div><form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
        wp_nonce_field('rb33_font_delete');
        echo '<input type="hidden" name="action" value="rb33_font_delete"><input type="hidden" name="font_file" value="' . esc_attr($font['file']) . '"><button class="button button-link-delete" onclick="return confirm(\'Bu yazı tipi dosyası silinsin mi?\')">Sil</button></form></div>';
    }
    echo '</section></div><style>
      .rb33-fonts-wrap{max-width:1050px}.rb33-font-panel{margin:18px 0;padding:20px;background:#fffaf0;border:1px solid #d2b48c;border-left:5px solid #800020}
      .rb33-font-panel h2{margin-top:0;color:#800020}.rb33-font-panel label{display:block;margin:10px 0 5px;color:#800020;font-weight:700}
      .rb33-font-panel input[type=text],.rb33-font-panel input[type=password],.rb33-font-panel input[type=url],.rb33-font-panel input[type=search],.rb33-font-panel select{width:100%;max-width:650px;min-height:40px}
      .rb33-font-provider{display:none;margin-top:14px;padding:14px;background:#fff;border:1px solid #e1d2b5}.rb33-font-row{display:flex;justify-content:space-between;align-items:center;gap:12px;padding:12px 0;border-top:1px solid #d2b48c}.rb33-font-row small{display:block;color:#5c0017}.rb33-font-row form{margin:0}
      @media(max-width:600px){.rb33-font-row{align-items:flex-start;flex-direction:column}}
    </style><script>(function(){var s=document.getElementById("rb33-font-source");if(!s)return;function show(){document.querySelectorAll(".rb33-font-provider").forEach(function(p){p.style.display=p.getAttribute("data-provider")===s.value?"block":"none";});}s.addEventListener("change",show);show();})();</script>';
}

function rb33_fonts_enqueue() {
    $source = (string) get_option('rb33_font_source', '');
    $css_url = '';
    if ($source === 'local') {
        $local = (string) get_option('rb33_font_local_file', '');
        foreach (rb33_fonts_list() as $font) {
            if ($font['file'] !== $local) continue;
            $format = $font['format'] === 'woff2' ? 'woff2' : ($font['format'] === 'woff' ? 'woff' : ($font['format'] === 'ttf' ? 'truetype' : 'opentype'));
            $css = "@font-face{font-family:'RB33SelectedFont';src:url('" . esc_url_raw($font['url']) . "') format('" . esc_attr($format) . "');font-display:swap}body,button,input,select,textarea{font-family:'RB33SelectedFont',serif!important}";
            wp_register_style('rb33-selected-font', false, array(), null);
            wp_enqueue_style('rb33-selected-font');
            wp_add_inline_style('rb33-selected-font', $css);
            return;
        }
    } elseif (in_array($source, array('google', 'bunny'), true)) {
        $family = (string) get_option('rb33_font_remote_family', '');
        if ($family === '') return;
        if ($source === 'bunny') {
            $css_url = add_query_arg(array('family' => str_replace(' ', '+', $family) . ':400,500,600,700', 'display' => 'swap'), 'https://fonts.bunny.net/css');
        } else {
            $css_url = add_query_arg(array('family' => str_replace(' ', '+', $family) . ':wght@400;500;600;700', 'display' => 'swap'), 'https://fonts.googleapis.com/css2');
        }
    } elseif ($source === 'fontshare') {
        $css_url = (string) get_option('rb33_fontshare_css', '');
    } elseif ($source === 'adobe') {
        $kit = (string) get_option('rb33_adobe_kit', '');
        if ($kit !== '') $css_url = 'https://use.typekit.net/' . rawurlencode($kit) . '.css';
    }
    if ($css_url !== '') wp_enqueue_style('rb33-selected-font-provider', esc_url($css_url), array(), null);
}
add_action('wp_enqueue_scripts', 'rb33_fonts_enqueue', 110);
add_action('admin_enqueue_scripts', 'rb33_fonts_enqueue', 110);

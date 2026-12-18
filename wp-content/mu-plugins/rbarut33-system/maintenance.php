<?php
if (!defined('ABSPATH')) {
    exit;
}


/** Kullanıcının yüklediği özel bakım/yönlendirme HTML dosyaları ve bağlantı listesi. */
function rbarut33_custom_page_path($kind) {
    $kind = $kind === 'redirect' ? 'redirect' : 'maintenance';
    $upload = wp_upload_dir();
    return trailingslashit($upload['basedir']) . 'rbarut33-custom-pages/' . $kind . '.html';
}
function rbarut33_custom_page_upload($kind) {
    $field = $kind === 'redirect' ? 'rb33_redirect_html' : 'rb33_maintenance_html';
    $remove = $kind === 'redirect' ? 'rb33_remove_redirect_html' : 'rb33_remove_maintenance_html';
    $path = rbarut33_custom_page_path($kind);
    if (!empty($_POST[$remove])) {
        if (is_file($path)) @unlink($path);
        return;
    }
    if (empty($_FILES[$field]) || !isset($_FILES[$field]['error']) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) return;
    $file = $_FILES[$field];
    if ((int)$file['error'] !== UPLOAD_ERR_OK || (int)$file['size'] < 1 || (int)$file['size'] > 1048576) {
        add_settings_error('rb33_custom_html', 'rb33_upload_size', 'HTML dosyası yüklenemedi. Dosya en fazla 1 MB olmalıdır.', 'error'); return;
    }
    $ext = strtolower(pathinfo((string)$file['name'], PATHINFO_EXTENSION));
    $data = file_get_contents($file['tmp_name']);
    if ($ext !== 'html' || !is_string($data) || strpos($data, '<?php') !== false || strpos($data, '<?=') !== false || !preg_match('//u', $data)) {
        add_settings_error('rb33_custom_html', 'rb33_upload_invalid', 'Yalnızca geçerli UTF-8 kodlamalı, PHP kodu içermeyen .html dosyası yükleyebilirsiniz.', 'error'); return;
    }
    $dir = dirname($path);
    if (!wp_mkdir_p($dir)) { add_settings_error('rb33_custom_html', 'rb33_upload_dir', 'Özel tasarım klasörü oluşturulamadı.', 'error'); return; }
    $tmp = $path . '.tmp-' . wp_generate_password(8, false, false);
    if (file_put_contents($tmp, $data, LOCK_EX) === false || !@rename($tmp, $path)) {
        @unlink($tmp); add_settings_error('rb33_custom_html', 'rb33_upload_write', 'HTML dosyası kaydedilemedi; önceki tasarım korundu.', 'error'); return;
    }
}
function rbarut33_contacts_clean($raw) {
    $out = array();
    if (!is_array($raw)) return $out;
    foreach ($raw as $item) {
        if (!is_array($item)) continue;
        $label = sanitize_text_field(wp_unslash($item['label'] ?? ''));
        $url = trim((string) wp_unslash($item['url'] ?? ''));
        if ($label === '' || $url === '') continue;
        if (preg_match('/^(mailto:|tel:)/i', $url)) {
            $scheme = strtolower(substr($url, 0, strpos($url, ':') + 1));
            $tail = preg_replace('/[\r\n\s]+/', '', substr($url, strlen($scheme)));
            if ($tail === '') continue;
            $url = $scheme . sanitize_text_field($tail);
        } else {
            $url = esc_url_raw($url, array('http', 'https'));
            if (!$url || !preg_match('~^https?://~i', $url)) continue;
        }
        $out[] = array('label' => $label, 'url' => $url);
    }
    return $out;
}
function rbarut33_contacts_html($kind) {
    $key = $kind === 'redirect' ? 'rb_yon_contacts' : 'rb_bakim_contacts';
    $items = get_option($key, array());
    if (!is_array($items)) return '';
    $html = '';
    foreach ($items as $item) {
        $label = esc_html($item['label'] ?? '');
        $url = esc_url($item['url'] ?? '', array('http','https','mailto','tel'));
        if ($label && $url) $html .= '<a class="rb33-contact-link" href="' . $url . '" target="_blank" rel="noopener noreferrer">' . $label . '</a>';
    }
    return $html;
}
function rbarut33_admin_contacts_field($kind) {
    $key = $kind === 'redirect' ? 'rb_yon_contacts' : 'rb_bakim_contacts';
    $items = get_option($key, array());
    if (!is_array($items)) $items = array();
    $id = 'rb33-' . $kind . '-contacts';
    echo '<div class="rb33-contact-editor" id="' . esc_attr($id) . '" data-next="' . count($items) . '"><div class="rb33-contact-grid">';
    foreach ($items as $i => $item) {
        echo '<div class="rb33-contact-row"><label>Bağlantı adı<input type="text" name="rb33_contacts[' . (int)$i . '][label]" value="' . esc_attr($item['label'] ?? '') . '" placeholder="Örn. WhatsApp"></label><label>Bağlantı adresi<input type="text" name="rb33_contacts[' . (int)$i . '][url]" value="' . esc_attr($item['url'] ?? '') . '" placeholder="https://, tel: veya mailto:"></label><button type="button" class="button rb33-contact-remove">Sil</button></div>';
    }
    echo '</div><button type="button" class="button rb33-contact-add">＋ Bağlantı ekle</button><p class="description">İsteğe bağlıdır. WhatsApp, telefon, e-posta, Telegram, Instagram, Facebook, X veya başka bir bağlantı ekleyebilirsiniz. Hiç eklemek istemiyorsanız boş bırakın.</p></div>';
    static $assets = false;
    if ($assets) return;
    $assets = true;
    echo '<style>
    .rb33-contact-editor{max-width:1040px;margin:14px auto 8px;padding:18px;background:#fffaf0;border:1px solid #dfd2bd;border-top:4px solid #800020;border-radius:12px;box-shadow:0 5px 18px rgba(50,25,10,.06)}
    .rb33-contact-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px;max-width:100%;margin:0 auto 14px}
    .rb33-contact-row{min-width:0;display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1.4fr) auto;align-items:end;gap:9px;padding:13px;background:#fff;border:1px solid #e5d9c7;border-radius:9px}
    .rb33-contact-row label{display:block;min-width:0;font-weight:600;color:#4b2630}.rb33-contact-row input{display:block;width:100%;max-width:100%;margin-top:6px;min-height:38px}
    .rb33-contact-remove{color:#800020!important;border-color:#c9aab3!important}.rb33-contact-add{background:#800020!important;border-color:#800020!important;color:#fff!important}
    @media(max-width:900px){.rb33-contact-grid{grid-template-columns:1fr}.rb33-contact-row{grid-template-columns:1fr 1.3fr auto}}
    @media(max-width:520px){.rb33-contact-editor{padding:12px}.rb33-contact-row{grid-template-columns:1fr;gap:8px}.rb33-contact-remove{justify-self:start}}
    </style><script>
    document.addEventListener("click",function(e){
      var add=e.target.closest(".rb33-contact-add"),del=e.target.closest(".rb33-contact-remove");
      if(add){var root=add.closest(".rb33-contact-editor"),grid=root.querySelector(".rb33-contact-grid"),i=parseInt(root.dataset.next||"0",10);root.dataset.next=String(i+1);
        var row=document.createElement("div");row.className="rb33-contact-row";
        row.innerHTML=\'<label>Bağlantı adı<input type="text" name="rb33_contacts[\'+i+\'][label]" placeholder="Örn. WhatsApp"></label><label>Bağlantı adresi<input type="text" name="rb33_contacts[\'+i+\'][url]" placeholder="https://, tel: veya mailto:"></label><button type="button" class="button rb33-contact-remove">Sil</button>\';
        grid.appendChild(row);row.querySelector("input").focus();
      }
      if(del){del.closest(".rb33-contact-row").remove();}
    });
    </script>';
}
function rbarut33_custom_page_render($kind, $vars) {
    $path = rbarut33_custom_page_path($kind);
    if (!is_file($path) || !is_readable($path)) return false;
    $html = file_get_contents($path);
    if (!is_string($html)) return false;
    foreach ($vars as $key => $value) $html = str_replace('{{' . $key . '}}', (string)$value, $html);
    if ($kind === 'redirect' && empty($vars['PREVIEW'])) {
        $target = wp_json_encode((string)($vars['TARGET_URL'] ?? ''), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
        $script = '<script>(function(){var go=' . $target . ',left=3,t=document.getElementById("rb-countdown");var tick=window.setInterval(function(){left--;if(t)t.textContent=left>0?left:"";if(left<=0){window.clearInterval(tick);window.location.replace(go);}},1000);})();</script>';
        if (stripos($html, '</body>') !== false) $html = str_ireplace('</body>', $script . '</body>', $html);
        else $html .= $script;
    }
    echo $html;
    exit;
}

/**
 * RBarut33 - Logo/simge yardımcıları ve bakım modu.
 * Ayarlar: Görünüm > Özelleştir > RBarut33 Bakım Modu
 */

define('RBARUT33_LOGO_YEDEK', 'https://blogger.googleusercontent.com/img/b/R29vZ2xl/AVvXsEhZIOsty4frs7P_1pwyxemtCm-ApbDBpcJZwynkFCGMUX5QN9K9JKZDFkngI7PjsUr9yHEJQ50fAPXCyxNBAxNWUEL_0_q-56YNJdTg8RKDeXrXfKSPDODGhhTWVumZ3DD7wJUHnN8zCoBQ32A7lQZT5FewzghCjQ2zqLuxsnrR9fn_Lalduo1GomlI-b-z/s1600/1000062521.png');
define('RBARUT33_SIMGE_YEDEK', 'https://blogger.googleusercontent.com/img/b/R29vZ2xl/AVvXsEjZSdHZYib8jww8R-SFJ-i76POFOLe0L28-V7rktvKca4L1Ni3gkFEkFP-1DgY2YnMo0Olzt0ybbHRTIPLOLDnmHcdifewznF5XOBlner0PQCHr-72Y5PJ5X0p0vuC4VMWLC8vsOy91SR5L53iBKudRiOCmt3kmRAZB8Z1qAMEOGakejjRmwCts6TSrEXLJ/s512/1000062571.png');

/** Logo: Özelleştir'deki logo > temadaki assets/img/logo.png > yedek bağlantı */
function rbarut33_logo_url() {
    $stored = get_option('rbarut33_site_logo_url');
    if ($stored) { return esc_url_raw($stored); }
    $id = get_theme_mod('custom_logo');
    if ($id) {
        $src = wp_get_attachment_image_url($id, 'full');
        if ($src) {
            return $src;
        }
    }
    if (file_exists(get_template_directory() . '/assets/img/logo.png')) {
        return get_template_directory_uri() . '/assets/img/logo.png';
    }
    return RBARUT33_LOGO_YEDEK;
}

/** Simge: Site Simgesi > temadaki assets/img/icon.png > yedek bağlantı */
function rbarut33_icon_url() {
    $site = get_site_icon_url(512);
    if ($site) {
        return $site;
    }
    if (file_exists(get_template_directory() . '/assets/img/icon.png')) {
        return get_template_directory_uri() . '/assets/img/icon.png';
    }
    return RBARUT33_SIMGE_YEDEK;
}

function rbarut33_icon_tags() {
    $d = get_template_directory_uri();
    echo '<link rel="icon" href="' . esc_url($d . '/favicon.ico') . '" sizes="any">' . "\n";
    echo '<link rel="icon" type="image/png" sizes="32x32" href="' . esc_url($d . '/assets/img/icon-32.png') . '">' . "\n";
    echo '<link rel="icon" type="image/png" sizes="192x192" href="' . esc_url($d . '/assets/img/icon-192.png') . '">' . "\n";
    echo '<link rel="apple-touch-icon" sizes="180x180" href="' . esc_url($d . '/assets/img/icon-180.png') . '">' . "\n";
}
add_action('wp_head', 'rbarut33_icon_tags', 2);
add_action('admin_head', 'rbarut33_icon_tags', 2);

/* ---------- Bakım modu ---------- */

function rbarut33_maintenance_customizer($wp_customize) {
    $wp_customize->add_section('rbarut33_bakim', array(
        'title'    => 'RBarut33 Bakım Modu',
        'priority' => 30,
    ));
    // Bakım aç/kapat anahtarı yalnızca Ayarlar > Bakım Modu ekranında bulunur.
    // Özelleştir alanı yalnızca bakım sayfası metinlerini ve bağlantılarını düzenler.
    $wp_customize->add_setting('rb_bakim_baslik', array('default' => 'Bakımdayız, Onarımdayız', 'type' => 'option', 'sanitize_callback' => 'sanitize_text_field'));
    $wp_customize->add_control('rb_bakim_baslik', array('section' => 'rbarut33_bakim', 'type' => 'text', 'label' => 'Başlık'));
    $wp_customize->add_setting('rb_bakim_mesaj', array('default' => 'Şu anda sitemizde planlı bir bakım, onarım ve iyileştirme çalışması yürütüyoruz. Daha hızlı, daha temiz ve daha keyifli bir deneyim için kısa bir süreliğine kapılarımızı kapattık. Anlayışınız için teşekkür ederiz.', 'type' => 'option', 'sanitize_callback' => 'sanitize_textarea_field'));
    $wp_customize->add_control('rb_bakim_mesaj', array('section' => 'rbarut33_bakim', 'type' => 'textarea', 'label' => 'Mesaj'));
    $wp_customize->add_setting('rb_bakim_bitis', array('default' => '', 'type' => 'option', 'sanitize_callback' => 'sanitize_text_field'));
    $wp_customize->add_control('rb_bakim_bitis', array(
        'section' => 'rbarut33_bakim', 'type' => 'datetime-local',
        'label'   => 'Tahmini bitiş (isteğe bağlı)',
        'description' => 'Doldurursan sayfada geri sayım görünür.',
    ));
    foreach (array(
        'micup' => array('MicUp bağlantısı', 'https://micup.gg/invite/NZVBy1Vz'),
        'facebook' => array('Facebook bağlantısı', 'https://www.facebook.com/RBarut33Web'),
        'x' => array('X bağlantısı', 'https://x.com/RBarut33'),
        'email' => array('İletişim e-posta adresi', 'mailto:rbarut33@gmail.com'),
    ) as $key => $social) {
        $setting = 'rb_bakim_sosyal_' . $key;
        $wp_customize->add_setting($setting, array('default' => $social[1], 'type' => 'option', 'sanitize_callback' => 'esc_url_raw'));
        $wp_customize->add_control($setting, array('section' => 'rbarut33_bakim', 'type' => 'url', 'label' => $social[0], 'description' => 'Boş bırakırsanız bakım sayfasında gösterilmez.'));
    }
}
add_action('customize_register', 'rbarut33_maintenance_customizer');

/* Bakım modu ayarları: Özelleştir'e ek olarak doğrudan yönetim panelinden de açılır. */
function rbarut33_maintenance_admin_save() {
    if (!is_admin() || !current_user_can('manage_options') || empty($_POST['rb33_save_maintenance'])) return;
    check_admin_referer('rb33_save_maintenance_action');
    $enabled = !empty($_POST['rb_bakim_acik']);
    $redirect_enabled = function_exists('rbarut33_feature_enabled') && rbarut33_feature_enabled(get_option('rbmu_yon_acik', false));
    update_option('rb_bakim_acik', $enabled && !$redirect_enabled);
    update_option('rb_bakim_bitis', sanitize_text_field(wp_unslash($_POST['rb_bakim_bitis'] ?? '')));
    update_option('rb_bakim_contacts', rbarut33_contacts_clean($_POST['rb33_contacts'] ?? array()));
    rbarut33_custom_page_upload('maintenance');
    set_transient('rb33_maintenance_saved_' . get_current_user_id(), 1, MINUTE_IN_SECONDS);
    wp_safe_redirect(admin_url('options-general.php?page=rb33-maintenance'));
    exit;
}
add_action('admin_init', 'rbarut33_maintenance_admin_save');

function rbarut33_maintenance_admin_page() {
    if (!current_user_can('manage_options')) return;
    $enabled = rbarut33_maintenance_active();
    $custom = is_file(rbarut33_custom_page_path('maintenance'));
    ?>
    <div class="wrap rb33-admin-wrap">
      <h1>Bakım Modu</h1>
      <p>Bakım ekranı için RBarut33 tasarımı varsayılan olarak kullanılır. İsterseniz kendi HTML tasarımınızı yükleyebilirsiniz.</p>
      <?php settings_errors('rb33_custom_html'); ?>
      <?php if (get_transient('rb33_maintenance_saved_' . get_current_user_id())) : delete_transient('rb33_maintenance_saved_' . get_current_user_id()); ?><div class="notice notice-success is-dismissible"><p>Bakım modu ayarları kaydedildi.</p></div><?php endif; ?>
      <form method="post" enctype="multipart/form-data">
        <?php wp_nonce_field('rb33_save_maintenance_action'); ?>
        <table class="form-table" role="presentation">
          <tr><th scope="row">Bakım durumu</th><td><label class="rb33-mode-switch"><input class="rb33-mode-switch-input" type="checkbox" name="rb_bakim_acik" value="1" <?php checked($enabled); ?>><span class="rb33-mode-switch-track" aria-hidden="true"></span><span class="rb33-mode-switch-text">Bakım modunu <strong><?php echo $enabled ? "açık" : "kapalı"; ?></strong> tut</span></label></td></tr>
          <tr><th scope="row"><label for="rb_bakim_bitis">Tahmini bitiş</label></th><td><input type="datetime-local" id="rb_bakim_bitis" name="rb_bakim_bitis" value="<?php echo esc_attr((string)get_option('rb_bakim_bitis','')); ?>"></td></tr>
        </table>
        <h2>İsteğe bağlı iletişim bağlantıları</h2>
        <?php rbarut33_admin_contacts_field('maintenance'); ?>
        <h2>Özel HTML tasarımı</h2>
        <p>Başlangıçta RBarut33 tasarımı kullanılır. Bir HTML dosyası yüklerseniz yalnızca bakım sayfasında bu tasarım gösterilir.</p>
        <p><input type="file" name="rb33_maintenance_html" accept=".html,text/html"></p>
        <p><?php echo $custom ? '<strong>Özel bakım tasarımı yüklü.</strong> ' : '<strong>Varsayılan RBarut33 tasarımı etkin.</strong> '; ?><label><input type="checkbox" name="rb33_remove_maintenance_html" value="1"> Özel tasarımı kaldır ve varsayılana dön</label></p>
        <?php submit_button('Bakım ayarlarını kaydet', 'primary', 'rb33_save_maintenance'); ?>
      </form>
      <p><a class="button" href="<?php echo esc_url(add_query_arg('rbtest', 'bakim', home_url('/'))); ?>" target="_blank" rel="noopener">Bakım sayfasını önizle</a></p>
    </div>
    <?php
}
add_action('admin_menu', function () {
    add_options_page('Bakım Modu', 'Bakım Modu', 'manage_options', 'rb33-maintenance', 'rbarut33_maintenance_admin_page');
}, 24);


function rbarut33_maintenance_active() {
    return function_exists('rbarut33_feature_enabled') ? rbarut33_feature_enabled(get_option('rb_bakim_acik', false)) : in_array(strtolower(trim((string) get_option('rb_bakim_acik', false))), array('1', 'true', 'yes', 'on'), true);
}

/**
 * Bakım modu açıldığında yönlendirmeyi kapatır.
 * Böylece ziyaretçilere aynı anda yalnızca tek bir geçiş/bilgilendirme sayfası gösterilir.
 */
function rbarut33_maintenance_exclusive_mode($old_value, $new_value) {
    if ((function_exists('rbarut33_feature_enabled') ? rbarut33_feature_enabled($new_value) : rest_sanitize_boolean($new_value))
        && (function_exists('rbarut33_feature_enabled') ? rbarut33_feature_enabled(get_option('rbmu_yon_acik', false)) : rest_sanitize_boolean(get_option('rbmu_yon_acik', false)))) {
        update_option('rb_bakim_acik', false);
    }
}
add_action('update_option_rb_bakim_acik', 'rbarut33_maintenance_exclusive_mode', 10, 2);
function rbarut33_maintenance_exclusive_mode_added($option, $value) {
    if ((function_exists('rbarut33_feature_enabled') ? rbarut33_feature_enabled($value) : rest_sanitize_boolean($value))
        && (function_exists('rbarut33_feature_enabled') ? rbarut33_feature_enabled(get_option('rbmu_yon_acik', false)) : rest_sanitize_boolean(get_option('rbmu_yon_acik', false)))) {
        update_option('rb_bakim_acik', false);
    }
}
add_action('add_option_rb_bakim_acik', 'rbarut33_maintenance_exclusive_mode_added', 10, 2);

/* Yönlendirme başka bir ekrandan veya Customizer'dan açılırsa da bakım kesin kapatılır. */
function rbarut33_redirect_exclusive_mode($old_value, $new_value) {
    if ((function_exists('rbarut33_feature_enabled') ? rbarut33_feature_enabled($new_value) : rest_sanitize_boolean($new_value))
        && rbarut33_maintenance_active()) {
        update_option('rb_bakim_acik', false);
    }
}
add_action('update_option_rbmu_yon_acik', 'rbarut33_redirect_exclusive_mode', 10, 2);
function rbarut33_redirect_exclusive_mode_added($option, $value) {
    if (function_exists('rbarut33_feature_enabled') ? rbarut33_feature_enabled($value) : rest_sanitize_boolean($value)) {
        update_option('rb_bakim_acik', false);
    }
}
add_action('add_option_rbmu_yon_acik', 'rbarut33_redirect_exclusive_mode_added', 10, 2);

function rbarut33_maintenance_gate() {
    // Yönlendirme etkinse öncelik daima yönlendirme ekranındadır; bakım durumu otomatik kapatılır.
    $redirect_on = function_exists('rbarut33_feature_enabled')
        ? rbarut33_feature_enabled(get_option('rbmu_yon_acik', false))
        : in_array(strtolower(trim((string) get_option('rbmu_yon_acik', false))), array('1', 'true', 'yes', 'on'), true);
    if ($redirect_on) {
        if (rbarut33_maintenance_active()) update_option('rb_bakim_acik', false);
        return;
    }
    // Yönlendirme önizlemesi, bakım modu açık olsa bile kendi ekranına ulaşabilmelidir.
    $yonlendirme_onizleme = isset($_GET['rbtest']) && $_GET['rbtest'] === 'yonlendirme' && current_user_can('manage_options');
    if ($yonlendirme_onizleme) return;
    $onizleme = isset($_GET['rbtest']) && $_GET['rbtest'] === 'bakim' && current_user_can('manage_options');
    if (!$onizleme && (!rbarut33_maintenance_active() || current_user_can('edit_posts') || is_customize_preview())) {
        return;
    }
    if (!$onizleme && (is_admin() || wp_doing_ajax() || wp_doing_cron() || (defined('REST_REQUEST') && REST_REQUEST))) {
        return;
    }
    $baslik = get_option('rb_bakim_baslik', 'Bakımdayız, Onarımdayız');
    $mesaj  = get_option('rb_bakim_mesaj', 'Şu anda sitemizde planlı bir bakım, onarım ve iyileştirme çalışması yürütüyoruz. Daha hızlı, daha temiz ve daha keyifli bir deneyim için kısa bir süreliğine kapılarımızı kapattık. Anlayışınız için teşekkür ederiz.');
    $bitis  = get_option('rb_bakim_bitis', '');
    $contact_html = rbarut33_contacts_html('maintenance');

    if (!$onizleme) { status_header(503); header('Retry-After: 3600'); }
    nocache_headers();
    rbarut33_custom_page_render('maintenance', array(
        'TITLE' => esc_html(get_bloginfo('name') . ' bakım çalışmasında'),
        'MESSAGE' => 'Sitemizde bakım ve iyileştirme çalışması yürütülüyor.',
        'LOGO_URL' => esc_url(rbarut33_logo_url()),
        'TARGET_URL' => esc_url(home_url('/')),
        'COUNTDOWN' => '',
        'YEAR' => esc_html(wp_date('Y')),
        'SOCIAL_LINKS' => rbarut33_contacts_html('maintenance'),
        'END_DATE' => esc_html((string)$bitis),
    ));
    ?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo('charset'); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<meta name="theme-color" content="#800020">
<?php if (function_exists('rbarut33_print_head_tags')) { rbarut33_print_head_tags(); } ?>
<title><?php echo esc_html($baslik . ' - ' . get_bloginfo('name')); ?></title>
<link rel="icon" href="<?php echo esc_url(rbarut33_icon_url()); ?>">
<style>
*{box-sizing:border-box;margin:0;padding:0}
:root{--kitap-renk:#800020;--koyu-yesil:#006400;--sayfa-renk:#FAF3E0;--cizgi-renk:#A8A29E;--yazi-renk:#1f1f1f}
body{font-family:"Times New Roman",Times,serif;background-color:#f2d4a7;background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='8' height='30'%3E%3Crect width='8' height='28' fill='%23d9b78c'/%3E%3Crect y='28' width='8' height='2' fill='%23caa97b'/%3E%3C/svg%3E");color:var(--yazi-renk);min-height:100vh;display:block;padding:20px 16px 40px;overflow-x:hidden}
.ana-kapsayici{position:relative;width:100%;max-width:850px;margin:0 auto;display:flex;flex-direction:column;align-items:center;text-align:center}
.logo-alani{margin-bottom:6px;width:100%;display:flex;justify-content:center}
.logo-alani img{width:100%;max-width:340px;height:auto;display:block}
.ust-etiket{display:inline-block;font-size:.8rem;font-weight:700;letter-spacing:3px;text-transform:uppercase;color:var(--sayfa-renk);background:var(--kitap-renk);padding:5px 18px;margin:24px 0 14px;border-radius:0}
h1{font-size:clamp(1.8rem,5vw,2.8rem);color:var(--kitap-renk);line-height:1.2;margin-bottom:10px;text-shadow:1px 1px 0 rgba(255,255,255,.5)}
.alt-baslik{font-size:clamp(1.1rem,2.8vw,1.3rem);color:var(--koyu-yesil);font-weight:700;margin-bottom:18px}
.ayrac{display:flex;align-items:center;gap:15px;margin:10px auto 20px;width:100%;max-width:400px}
.ayrac span{flex:1;height:2px;background:linear-gradient(to right,transparent,var(--kitap-renk),transparent)}
.ayrac i{color:var(--kitap-renk);font-style:normal}
.mesaj{font-size:1.1rem;line-height:1.8;max-width:750px}
.sayac{display:flex;gap:12px;justify-content:center;flex-wrap:wrap;margin:24px auto 0}
.sayac div{background:rgba(128,0,32,.1);border:1px solid var(--kitap-renk);border-radius:0;padding:10px 12px;min-width:68px}
.sayac b{display:block;font-size:1.5rem;color:var(--kitap-renk)}
.sayac span{font-size:.85rem;color:var(--koyu-yesil)}
.bilgi-kutular{display:flex;flex-wrap:wrap;gap:15px;justify-content:center;margin:30px auto 10px;width:100%}
.bilgi-kutu{flex:1 1 200px;border:1.5px solid var(--cizgi-renk);background:rgba(255,255,255,.5);padding:18px 15px;border-radius:0}
.bilgi-kutu .ik{display:block;font-size:1.4rem;margin-bottom:8px}
.bilgi-kutu b{display:block;color:var(--kitap-renk);margin-bottom:4px}
.bilgi-kutu small{font-size:.85rem;color:#555;line-height:1.5;display:block}
.alt-bilgi{margin-top:30px;padding-top:20px;border-top:1px dashed var(--cizgi-renk);width:100%;font-size:.9rem;color:#666;line-height:1.6}
.duyuru-baslik{font-size:1.05rem;font-weight:700;color:var(--kitap-renk);letter-spacing:.5px;margin-bottom:4px}
.duyuru-not{font-size:.88rem;color:#555;margin-bottom:10px}
.sosyal{display:flex;flex-wrap:wrap;gap:14px;justify-content:center;margin:0 0 12px}
.sosyal a{display:inline-flex;align-items:center;justify-content:center;line-height:1}
.sosyal svg{width:30px;height:30px;flex:none}
@media (max-width:600px){
  body{padding:8px 16px 16px}
  .ust-etiket{margin:12px 0 8px;font-size:.68rem;letter-spacing:2px;padding:4px 12px}
  h1{font-size:1.55rem;margin-bottom:4px}
  .alt-baslik{font-size:.98rem;margin-bottom:8px}
  .mesaj{font-size:.9rem;line-height:1.5}
  .bilgi-kutular{flex-wrap:nowrap;gap:12px;margin:14px auto 4px}
  .bilgi-kutu{flex:1 1 0;min-width:0;padding:10px 5px;border-radius:0}
  .bilgi-kutu .ik{font-size:1.15rem;margin-bottom:4px}
  .bilgi-kutu b{font-size:.8rem;margin-bottom:2px}
  .bilgi-kutu small{font-size:.68rem;line-height:1.35}
  .alt-bilgi{margin-top:12px;padding-top:10px;font-size:.78rem;line-height:1.5}
  .duyuru-baslik{font-size:.9rem}
  .duyuru-not{font-size:.74rem;margin-bottom:6px}
  .sosyal{gap:5px;margin-bottom:8px}
}
/* ŞANTİYE: iki katman. Alttaki sabit zemin bir kez çizilir, üstteki katman sadece hareketli parçaları çizer.
   Kutu kendi katmanında izole edilir; sayfanın geri kalanı animasyondan etkilenmez (karıncalanma önlemi). */
.sahne-kutu { position: relative; width: 100%; max-width: 680px; margin: 0 auto; contain: layout paint; isolation: isolate; }
.sahne-kutu::before { content: ""; display: block; padding-top: 38.44%; }
.sahne-kutu svg { position: absolute; left: 0; top: 0; width: 100%; height: 100%; display: block; overflow: hidden;
  transform: translateZ(0); backface-visibility: hidden; -webkit-backface-visibility: hidden; }

/* YÜKLENİYOR */
.ilerleme { width: 100%; max-width: 560px; margin: 4px auto 0; }
.etiket { display: flex; justify-content: space-between; gap: 10px; font-size: .85rem; font-weight: 700; letter-spacing: 1px; text-transform: uppercase; color: var(--kitap-renk); margin-bottom: 6px; }
#durum { font-size: .74rem; letter-spacing: .4px; white-space: nowrap; text-align: right; }
.ray { position: relative; height: 16px; border: 1px solid var(--kitap-renk); background: rgba(128,0,32,.1); border-radius: 999px; overflow: hidden; isolation: isolate; transform: translateZ(0); }
.dolu { position: relative; height: 100%; width: 100%; background-color: var(--koyu-yesil); overflow: hidden; }
/* Çizgiler background-position yerine transform ile kayar: yeniden boyama yok, sadece GPU kaydırır */
.dolu::before { content: ""; position: absolute; top: 0; bottom: 0; left: -28px; width: calc(100% + 56px);
  background-image: linear-gradient(45deg, rgba(255,255,255,.28) 25%, transparent 25%, transparent 50%, rgba(255,255,255,.28) 50%, rgba(255,255,255,.28) 75%, transparent 75%);
  background-size: 28px 28px; animation: seri .8s linear infinite; will-change: transform; }
@keyframes seri { from { transform: translateX(0); } to { transform: translateX(28px); } }
@media (prefers-reduced-motion: reduce) { .dolu::before { animation: none; } }
.rb33-setup-key{position:absolute;z-index:20;top:4px;right:4px}.rb33-key-button{font-size:21px;line-height:1;padding:0;background:transparent;color:var(--kitap-renk);border:0;box-shadow:none;cursor:pointer}.rb33-setup-key form:not([hidden]){position:fixed;inset:0;z-index:30;display:flex;align-items:center;justify-content:center;background:rgba(62,39,35,.28)}.rb33-setup-key form:not([hidden]) .rb33-login-frame{display:flex;align-items:center;gap:6px;padding:8px;background:var(--sayfa-renk);border:2px solid var(--kitap-renk)}.rb33-setup-key form input{width:min(58vw,300px);padding:13px;border:1px solid var(--kitap-renk);border-radius:0;background:#fff;font-size:18px}.rb33-setup-key form .rb33-clear,.rb33-setup-key form .rb33-close{padding:10px 12px;background:var(--kitap-renk);color:#fff;border:0;border-radius:0;font-size:16px;line-height:1;cursor:pointer}</style>
</head>
<body>
<div class="ana-kapsayici">
  <div class="sahne-kutu" id="sahneKutu">
    <svg id="zemin" viewBox="0 0 640 246" aria-hidden="true"></svg>
    <svg id="sahne" viewBox="0 0 640 246" role="img" aria-label="Site bakımda ve onarılıyor: işçiler çalışıyor, vinç ve kepçe iş başında"></svg>
  </div>
  <div class="ilerleme" role="status">
    <div class="etiket"><span>Onarım Durumu</span><span id="durum">Devam Ediyor</span></div>
    <div class="ray"><div class="dolu"></div></div>
  </div>

  <span class="ust-etiket">Bakım &amp; Onarım</span>
  <h1><?php echo esc_html($baslik); ?></h1>
  <p class="alt-baslik">En yakın zamanda yeniden buradayız</p>
  <div class="ayrac" aria-hidden="true"><span></span><i>❖</i><span></span></div>

  <p class="mesaj"><?php echo nl2br(esc_html($mesaj)); ?></p>

  <?php if ($bitis) : ?>
  <div class="sayac" id="sayac" data-bitis="<?php echo esc_attr($bitis); ?>">
    <div><b id="g">0</b><span>gün</span></div><div><b id="s">0</b><span>saat</span></div><div><b id="d">0</b><span>dakika</span></div><div><b id="sn">0</b><span>saniye</span></div>
  </div>
  <script>
  (function(){var e=document.getElementById('sayac'),t=new Date(e.dataset.bitis).getTime();if(isNaN(t))return;
  function f(){var k=Math.max(0,t-Date.now())/1000;document.getElementById('g').textContent=Math.floor(k/86400);document.getElementById('s').textContent=Math.floor(k%86400/3600);document.getElementById('d').textContent=Math.floor(k%3600/60);document.getElementById('sn').textContent=Math.floor(k%60);if(k<=0){clearInterval(i);setTimeout(function(){location.reload()},3000);}}
  var i=setInterval(f,1000);f();})();
  </script>
  <?php endif; ?>

  <div class="bilgi-kutular" role="list">
    <div class="bilgi-kutu" role="listitem"><span class="ik" aria-hidden="true">🛠️</span><b>Neler oluyor?</b><small>Altyapı güncellemesi, tasarım iyileştirmesi ve onarım yapılıyor.</small></div>
    <div class="bilgi-kutu" role="listitem"><span class="ik" aria-hidden="true">🚧</span><b>Ne kadar sürer?</b><small>Tahmini süre kısa; en kısa sürede geri döneceğiz.</small></div>
    <div class="bilgi-kutu" role="listitem"><span class="ik" aria-hidden="true">📬</span><b>İletişim</b><small>Sorularınız için sosyal medya hesaplarımızdan ulaşabilirsiniz.</small></div>
  </div>

  <div class="alt-bilgi">
    <div class="duyuru-baslik">📢 Bizimle iletişime geçin</div>
    <div class="duyuru-not">Konu hakkında detaylı bilgi almak ya da iletişime geçmek için bu platformlardan bize ulaşabilirsiniz.</div>
    <nav class="sosyal" aria-label="İletişim bağlantıları"><?php echo $contact_html; ?></nav>
    Bu, sitemizin bakım duyurusudur · <b>RBarut33</b>
  </div>
</div>
<script>
/* ==========================================================================
   ŞANTİYE SAHNESİ
   - SMIL (<animate>) yok. Tek bir requestAnimationFrame döngüsü, 30 kare/sn.
   - Sabit zemin (#zemin) bir kez çizilir; yalnızca hareketli parçalar (#sahne) güncellenir.
   - Sekme gizliyken / ekran dışındayken durur. "Hareketi azalt" ayarında tek kare gösterir.
   Zaman çizelgeleri:
     İŞÇİ + KEPÇE  : TW saniyelik döngü (tahta getir -> el arabası al -> kepçeden toprak doldur
                      -> dışarı boşalt -> boş el arabasını yerine bırak -> tahta almaya git)
     KAMYON + VİNÇ : TT saniyelik döngü (dolu gelir -> vinç 9 tuğlayı tek tek duvara dizer
                      -> boş çıkar -> yeni sefer)
   ========================================================================== */
(function () {
  'use strict';
  var NS = 'http://www.w3.org/2000/svg';
  var OY = -40;
  var bg = Gp(document.getElementById('zemin'), 'translate(0,' + OY + ')'), svg = Gp(document.getElementById('sahne'), 'translate(0,' + OY + ')');
  var LOGO = 'https://blogger.googleusercontent.com/img/b/R29vZ2xl/AVvXsEhZIOsty4frs7P_1pwyxemtCm-ApbDBpcJZwynkFCGMUX5QN9K9JKZDFkngI7PjsUr9yHEJQ50fAPXCyxNBAxNWUEL_0_q-56YNJdTg8RKDeXrXfKSPDODGhhTWVumZ3DD7wJUHnN8zCoBQ32A7lQZT5FewzghCjQ2zqLuxsnrR9fn_Lalduo1GomlI-b-z/s1600/1000062521.png';
  var G = '#800020', D = '#5a0016', Y = '#FFD700', W = '#FAF3E0', KR = '#9a7a22', BR = '#b96f4b', SK = '#f3cfa8';
  var GR = 224, LANE = 234, FRONT = 244, ROAD = 274, INS = 222, S = 1.12, PI = Math.PI;
  var FONT = 'Times New Roman,Times,serif';

  /* ---------- yardımcılar ---------- */
  function E(tag, a, p) { var e = document.createElementNS(NS, tag); for (var k in a) e.setAttribute(k, a[k]); if (p) p.appendChild(e); return e; }
  function Gp(p, t) { return E('g', t ? { transform: t } : {}, p); }
  function n1(v) { return Math.round(v * 10) / 10; }
  function n3(v) { return Math.round(v * 1000) / 1000; }
  function T(e, s) { if (e._t !== s) { e._t = s; e.setAttribute('transform', s); } }
  function V(e, on) { on = !!on; if (e._v !== on) { e._v = on; e.setAttribute('display', on ? 'inline' : 'none'); } }
  function O(e, v) { v = Math.round(v * 40) / 40; if (e._o !== v) { e._o = v; e.setAttribute('opacity', v); } }
  function c01(u) { return u < 0 ? 0 : u > 1 ? 1 : u; }
  function sm(u) { u = c01(u); return u * u * (3 - 2 * u); }
  function lerp(a, b, u) { return a + (b - a) * u; }
  function txt(p, x, y, sz, fill, s) {
    var t = E('text', { x: x, y: y, 'text-anchor': 'middle', 'font-family': FONT, 'font-size': sz, 'font-weight': 700, fill: fill }, p);
    t.textContent = s; return t;
  }

  /* ==========================================================================
     1) SABİT ZEMİN KATMANI
     ========================================================================== */
  var defs = E('defs', {}, bg);
  var pat = E('pattern', { id: 'tehlike', width: 12, height: 12, patternUnits: 'userSpaceOnUse', patternTransform: 'rotate(45)' }, defs);
  E('rect', { width: 12, height: 12, fill: Y }, pat);
  E('rect', { width: 6, height: 12, fill: '#2b2b2b' }, pat);

  /* çit + tehlike şeridi (en arkada) */
  var fence = Gp(bg); fence.setAttribute('opacity', '.55');
  E('line', { x1: 0, y1: 206, x2: 640, y2: 206, stroke: G, 'stroke-width': 1.2 }, fence);
  E('line', { x1: 0, y1: 216, x2: 640, y2: 216, stroke: G, 'stroke-width': 1.2 }, fence);
  for (var fx = 8; fx < 640; fx += 40) E('line', { x1: fx, y1: 198, x2: fx, y2: GR, stroke: G, 'stroke-width': 2 }, fence);
  E('rect', { x: 0, y: 196, width: 640, height: 4, fill: 'url(#tehlike)', opacity: .85 }, bg);

  /* zemin çizgisi ve yol */
  E('rect', { x: 0, y: GR, width: 640, height: 2.5, fill: G, opacity: .5 }, bg);
  E('line', { x1: 0, y1: ROAD + 2, x2: 640, y2: ROAD + 2, stroke: G, 'stroke-width': 2, opacity: .5 }, bg);
  E('line', { x1: 0, y1: 281, x2: 640, y2: 281, stroke: G, 'stroke-width': 3, 'stroke-dasharray': '14 9', opacity: .4 }, bg);

  /* temel çukuru (kepçenin kazdığı yer) */
  E('path', { d: 'M96 224Q117 246 138 224Z', fill: '#a9825a', stroke: '#7b5a3a', 'stroke-width': 1 }, bg);
  E('circle', { cx: 104, cy: 227, r: 1.6, fill: '#7b5a3a' }, bg);
  E('circle', { cx: 130, cy: 228, r: 1.4, fill: '#7b5a3a' }, bg);

  /* trafik konileri */
  function cone(x, y) {
    var c = Gp(bg, 'translate(' + x + ',' + y + ')');
    E('path', { d: 'M-5.5 0L-2.6 -14H2.6L5.5 0Z', fill: '#ff6a13', stroke: D, 'stroke-width': .8 }, c);
    E('rect', { x: -3.7, y: -9, width: 7.4, height: 2.6, fill: '#fff' }, c);
    E('rect', { x: -7, y: -1, width: 14, height: 2, fill: D }, c);
  }
  cone(12, 230); cone(26, 231);

  /* uyarı levhaları */
  function sign(x, y, kind) {
    var s = Gp(bg, 'translate(' + x + ',' + y + ')');
    E('line', { x1: 0, y1: 46, x2: 0, y2: GR - y, stroke: '#555', 'stroke-width': 2.4 }, s);
    var col = { baret: '#1f5fa8', dikkat: Y, yasak: '#fff', yuk: Y, guv: '#1b7f3b' }[kind];
    E('rect', { x: -21, y: 0, width: 42, height: 48, rx: 3, fill: col, stroke: D, 'stroke-width': 1.4 }, s);
    if (kind === 'baret') {
      E('path', { d: 'M-11 25A11 11 0 0 1 11 25Z', fill: '#fff' }, s);
      E('rect', { x: -14, y: 25, width: 28, height: 3.2, rx: 1.2, fill: '#fff' }, s);
      E('line', { x1: 0, y1: 14, x2: 0, y2: 25, stroke: '#1f5fa8', 'stroke-width': 1.6 }, s);
      txt(s, 0, 41, 8.6, '#fff', 'BARET TAK');
    } else if (kind === 'dikkat') {
      E('path', { d: 'M0 5L16 31H-16Z', fill: 'none', stroke: '#222', 'stroke-width': 3, 'stroke-linejoin': 'round' }, s);
      txt(s, 0, 28.5, 18, '#222', '!');
      txt(s, 0, 43, 9, '#222', 'DİKKAT');
    } else if (kind === 'yasak') {
      E('circle', { cx: 0, cy: 18, r: 13, fill: 'none', stroke: '#c1121f', 'stroke-width': 4 }, s);
      E('line', { x1: -9, y1: 9, x2: 9, y2: 27, stroke: '#c1121f', 'stroke-width': 4 }, s);
      txt(s, 0, 43, 8.6, '#c1121f', 'GİRİLMEZ');
    } else if (kind === 'yuk') {
      E('line', { x1: 0, y1: 4, x2: 0, y2: 12, stroke: '#222', 'stroke-width': 2 }, s);
      E('circle', { cx: 0, cy: 15.5, r: 3.5, fill: 'none', stroke: '#222', 'stroke-width': 2 }, s);
      E('rect', { x: -10, y: 21, width: 20, height: 11, fill: '#222' }, s);
      txt(s, 0, 43, 8.6, '#222', 'ASILI YÜK');
    } else {
      E('rect', { x: -3.5, y: 6, width: 7, height: 26, fill: '#fff' }, s);
      E('rect', { x: -13, y: 15.5, width: 26, height: 7, fill: '#fff' }, s);
      txt(s, 0, 43, 8.6, '#fff', 'GÜVENLİK');
    }
  }
  sign(46, 106, 'guv');
  sign(580, 110, 'baret');

  /* vinç kulesi (sabit kısım) */
  var lat = '';
  for (var yy = 216; yy > 86; yy -= 14) lat += 'M612 ' + yy + 'L624 ' + (yy - 14) + 'M624 ' + yy + 'L612 ' + (yy - 14);
  E('rect', { x: 604, y: 216, width: 28, height: 8, fill: '#8b5a2b', stroke: D, 'stroke-width': .8 }, bg);
  E('rect', { x: 612, y: 74, width: 12, height: 142, fill: 'none', stroke: G, 'stroke-width': 2 }, bg);
  E('path', { d: lat, fill: 'none', stroke: G, 'stroke-width': 1 }, bg);
  E('path', { d: 'M618 74V52L400 70M618 52L638 70', fill: 'none', stroke: G, 'stroke-width': 1.3 }, bg);
  E('rect', { x: 400, y: 69, width: 238, height: 5, fill: G }, bg);
  E('rect', { x: 622, y: 74, width: 18, height: 14, fill: '#444' }, bg);
  E('rect', { x: 606, y: 76, width: 18, height: 14, fill: G }, bg);
  E('circle', { cx: 613, cy: 82, r: 3.2, fill: SK, stroke: D }, bg);

  /* LOGO = BİNA: yerde duruyor, tabanı zemin çizgisinde */
  var logo = E('image', { x: 96, y: 58, width: 440, height: 166, preserveAspectRatio: 'xMidYMax meet' }, bg);
  logo.setAttribute('href', LOGO);
  logo.setAttributeNS('http://www.w3.org/1999/xlink', 'xlink:href', LOGO);

  /* dış istif alanının zemini (şeridin dışında; vinç tuğlaları buraya bırakır) */
  E('rect', { x: 534, y: GR, width: 62, height: 4, fill: '#8a8a8a', stroke: D, 'stroke-width': .8 }, bg);

  /* alçak iskele 1: marangoz logoya tahta çakar */
  E('path', { d: 'M244 224V190M276 224V190', fill: 'none', stroke: G, 'stroke-width': 2.4 }, bg);
  E('rect', { x: 238, y: 190, width: 44, height: 4, fill: '#8b5a2b', stroke: D, 'stroke-width': .8 }, bg);
  E('path', { d: 'M286 224V194M294 224V194M286 216H294M286 208H294M286 200H294', fill: 'none', stroke: '#8b5a2b', 'stroke-width': 2 }, bg);
  E('rect', { x: 269, y: 164, width: 5, height: 26, fill: '#9a673d', stroke: D, 'stroke-width': .7 }, bg);

  /* alçak iskele 2: sıvacı logoya harç sürer */
  E('path', { d: 'M326 224V190M358 224V190', fill: 'none', stroke: G, 'stroke-width': 2.4 }, bg);
  E('rect', { x: 320, y: 190, width: 44, height: 4, fill: '#8b5a2b', stroke: D, 'stroke-width': .8 }, bg);
  E('path', { d: 'M368 224V194M376 224V194M368 216H376M368 208H376M368 200H376', fill: 'none', stroke: '#8b5a2b', 'stroke-width': 2 }, bg);
  E('path', { d: 'M349 190L351 181H361L363 190Z', fill: '#777', stroke: D, 'stroke-width': .7 }, bg);
  E('rect', { x: 351, y: 180, width: 10, height: 2.4, fill: '#c9c2b2' }, bg);

  /* ==========================================================================
     2) HAREKETLİ KATMAN – ortak parçalar
     ========================================================================== */
  function limb(p, x, y, len, w) {
    var l = Gp(p); l._x = x; l._y = y;
    E('line', { x1: 0, y1: 0, x2: 0, y2: len, stroke: D, 'stroke-width': w, 'stroke-linecap': 'round' }, l);
    return l;
  }
  function R(l, a) { T(l, 'translate(' + l._x + ',' + l._y + ') rotate(' + n1(a) + ')'); }
  function man(p, hat) {
    var m = { root: Gp(p) };
    m.inn = Gp(m.root);
    m.legA = limb(m.inn, 0, -18, 19, 3); m.legB = limb(m.inn, 0, -18, 19, 3);
    E('line', { x1: 0, y1: -34, x2: 0, y2: -18, stroke: D, 'stroke-width': 3.4, 'stroke-linecap': 'round' }, m.inn);
    m.props = Gp(m.inn);
    m.armA = limb(m.inn, 0, -31, 14, 2.6); m.armB = limb(m.inn, 0, -31, 14, 2.6);
    E('circle', { cx: 0, cy: -39.5, r: 5.2, fill: SK, stroke: D, 'stroke-width': 1.4 }, m.inn);
    E('path', { d: 'M-6.8 -41.5a6.8 6.8 0 0 1 13.6 0z', fill: hat, stroke: '#8a6d00', 'stroke-width': .9 }, m.inn);
    E('line', { x1: -8, y1: -41.5, x2: 8, y2: -41.5, stroke: '#8a6d00', 'stroke-width': 1.5 }, m.inn);
    return m;
  }
  function drawBundle(p) {
    var b = Gp(p);
    for (var i = 0; i < 3; i++) E('rect', { x: -22, y: -21.9 + 3.6 * i, width: 45, height: 3.4, fill: '#9a673d', stroke: D, 'stroke-width': .9 }, b);
    E('line', { x1: -19, y1: -20.3, x2: 20, y2: -20.3, stroke: '#d9b78c', 'stroke-width': .8 }, b);
    return b;
  }
  function drawBarrow(p) {
    var b = Gp(p);
    E('line', { x1: 8, y1: -21, x2: 28, y2: -16, stroke: D, 'stroke-width': 2.4, 'stroke-linecap': 'round' }, b);
    E('line', { x1: 31, y1: -13, x2: 31, y2: 0, stroke: D, 'stroke-width': 2.2, 'stroke-linecap': 'round' }, b);
    E('path', { d: 'M24 -27L54 -27L48 -12L28 -12Z', fill: '#b08968', stroke: D, 'stroke-width': 1.4, 'stroke-linejoin': 'round' }, b);
    var s1 = E('path', { d: 'M26.5 -27Q39 -34 51.5 -27Z', fill: '#7b5a3a' }, b);
    var s2 = E('path', { d: 'M26 -27Q39 -42 52 -27Z', fill: '#6b4c2f' }, b);
    var wh = Gp(b, 'translate(51,-7)');
    E('circle', { r: 7, fill: '#333', stroke: '#bbb', 'stroke-width': 1.2 }, wh);
    E('line', { x1: -6, y1: 0, x2: 6, y2: 0, stroke: '#bbb', 'stroke-width': 1.2 }, wh);
    V(s1, false); V(s2, false);
    return { g: b, s1: s1, s2: s2, wh: wh };
  }

  /* ---------- duvar tuğlaları (başta hepsi gizli) ---------- */
  var DST = [[0,0],[1,0],[2,0],[0,1],[1,1],[2,1],[0,2],[1,2],[2,2]];   // duvara dizilme sırası: alttan üste, soldan sağa
  var SRC = [[2,2],[1,2],[0,2],[2,1],[1,1],[0,1],[2,0],[1,0],[2,0]];   // (aşağıda düzeltilir)
  SRC[8] = [0,0];                                                      // kasadan alınma sırası: üstten alta, sağdan sola
  var NB = 9;
  /* logonun önünde tehlike şeritli çit */
  E('rect', { x: 100, y: 212, width: 436, height: 3.5, fill: 'url(#tehlike)' }, svg);
  [100, 208, 316, 424].forEach(function (fx2) {
    E('line', { x1: fx2, y1: 204, x2: fx2, y2: 226, stroke: '#555', 'stroke-width': 2.4 }, svg);
    E('rect', { x: fx2 - 2, y: 202, width: 4, height: 3, fill: Y }, svg);
  });
  var wallG = Gp(svg), wallB = [];
  /* vincin bıraktığı tuğlalar: şeridin dışındaki istif alanına konur; taşıyıcı alıp şeridin içine götürür */
  for (var wi = 0; wi < NB; wi++) {
    var r = E('rect', { x: 538 + 18 * (wi % 3), y: GR - 9, width: 18, height: 9, fill: BR, stroke: D, 'stroke-width': .8 }, wallG);
    V(r, false); wallB.push(r);
  }
  /* şeridin içinde, logonun yanındaki ara istif: taşıyıcı buraya bırakır, duvar ustası buradan alır */
  var inG = Gp(svg), stB = [];
  for (var ii = 0; ii < NB; ii++) {
    var ir = E('rect', { x: 430 + 18 * (ii % 3), y: GR - 9, width: 18, height: 9, fill: BR, stroke: D, 'stroke-width': .8 }, inG);
    V(ir, false); stB.push(ir);
  }
  /* logonun önüne örülen duvar: 3 sütun x 3 sıra */
  var NP = 9, plG = Gp(svg), plB = [];
  for (var pq = 0; pq < NP; pq++) {
    var pcl = pq % 3, prw = Math.floor(pq / 3);
    var pr2 = E('rect', { x: 402 - 18 * pcl, y: GR - 9 * (prw + 1), width: 18, height: 9, fill: BR, stroke: D, 'stroke-width': .8 }, plG);
    V(pr2, false); plB.push(pr2);
  }

  /* ---------- tahta yığını ve park edilmiş el arabası ---------- */
  var pile = Gp(svg, 'translate(270,' + INS + ') scale(' + S + ') translate(0,5.9)');
  drawBundle(pile); V(pile, false);
  var parked = Gp(svg, 'translate(190,' + LANE + ') scale(' + (-S) + ',' + S + ')');
  var parkedB = drawBarrow(parked);

  /* ---------- KEPÇE ---------- */
  var ex = Gp(svg, 'translate(28,' + GR + ')');
  E('rect', { x: 0, y: -12, width: 72, height: 12, rx: 6, fill: D }, ex);
  E('line', { x1: 9, y1: -6, x2: 63, y2: -6, stroke: W, 'stroke-width': 3, 'stroke-dasharray': '5 3', opacity: .7 }, ex);
  E('rect', { x: 10, y: -19, width: 52, height: 8, fill: G }, ex);
  E('rect', { x: 2, y: -28, width: 14, height: 12, fill: D }, ex);
  E('rect', { x: 14, y: -42, width: 34, height: 24, rx: 3, fill: G }, ex);
  E('rect', { x: 30, y: -38, width: 15, height: 13, fill: W }, ex);
  E('circle', { cx: 37, cy: -31, r: 3.3, fill: SK, stroke: D }, ex);
  E('rect', { x: 16, y: -47, width: 5, height: 7, fill: '#555' }, ex);
  var exPuff = [];
  for (var pi = 0; pi < 3; pi++) exPuff.push(E('circle', { cx: 0, cy: 0, r: 3, fill: '#8a7f72', opacity: 0 }, ex));
  var boom = Gp(ex);
  E('line', { x1: 0, y1: 0, x2: 60, y2: 0, stroke: G, 'stroke-width': 7, 'stroke-linecap': 'round' }, boom);
  var stick = Gp(boom);
  E('line', { x1: 0, y1: 0, x2: 48, y2: 0, stroke: G, 'stroke-width': 5.5, 'stroke-linecap': 'round' }, stick);
  var bucket = Gp(stick);
  E('path', { d: 'M0 -5L15 -3L12 9L-4 6z', fill: D }, bucket);
  var soilB = E('ellipse', { cx: 6, cy: 2, rx: 6.5, ry: 4, fill: '#7b5a3a' }, bucket);

  /* kepçe duruşları: sapın ucu (x,y) ve kovanın mutlak açısı; eklem açıları ters kinematikle hesaplanır */
  var PX = 74, PY = 194, L1 = 60, L2 = 48, POSE = {};
  function ik(tx, ty) {
    var dx = tx - PX, dy = ty - PY, d = Math.min(Math.hypot(dx, dy), L1 + L2 - 0.5);
    var gm = Math.acos((L1 * L1 + d * d - L2 * L2) / (2 * L1 * d));
    var a1 = Math.atan2(dy, dx) - gm;
    var exx = PX + L1 * Math.cos(a1), eyy = PY + L1 * Math.sin(a1);
    var a2 = Math.atan2(ty - eyy, tx - exx);
    return [a1 * 180 / PI, (a2 - a1) * 180 / PI];
  }
  function pose(name, x, y, abs3) { var k = ik(x, y); POSE[name] = [k[0], k[1], abs3 - (k[0] + k[1])]; }
  pose('rest', 104, 221, 65);
  pose('dig', 114, 233, 78);
  pose('scoop', 108, 229, 12);
  pose('lift', 122, 168, -30);
  pose('over', 142, 193, -20);
  pose('dump', 142, 193, 84);

  var TW = 45.7;
  /* kepçe 6 kova doldurur: her kova ~2.85 sn; işçi tahta taşıyıp dönene kadar araba dolmaz */
  var NDUMP = 6, EC = 2.85, E0 = 0.9;
  var EK = [[0, 'rest'], [E0 - 0.2, 'rest']];
  for (var ek = 0; ek < NDUMP; ek++) {
    var es = E0 + ek * EC;
    EK.push([es, 'lift'], [es + 0.6, 'dig'], [es + 1.0, 'scoop'], [es + 1.5, 'lift'], [es + 2.0, 'over'], [es + 2.3, 'dump'], [es + 2.55, 'dump']);
  }
  EK.push([E0 + NDUMP * EC - 0.1, 'lift'], [E0 + NDUMP * EC + 1.3, 'rest'], [TW, 'rest']);

  /* ---------- İŞÇİLER ---------- */
  var cp = man(svg, Y);  T(cp.root, 'translate(258,190)');                         // iskelede çivi çakan
  E('rect', { x: -4.5, y: 11, width: 9, height: 5, fill: '#444' }, cp.armB);
  R(cp.legA, 5); R(cp.legB, -5); R(cp.armA, -75);
  var spark = Gp(svg, 'translate(272,171)');
  [[5, -4], [6, 1], [4, 5]].forEach(function (q) { E('line', { x1: 0, y1: 0, x2: q[0], y2: q[1], stroke: '#e0a800', 'stroke-width': 1.6 }, spark); });
  V(spark, false);

  var pl = man(svg, '#ff8c00'); T(pl.root, 'translate(340,190)');                  // sıvacı
  E('rect', { x: -5, y: 12, width: 10, height: 3, fill: '#c9c2b2', stroke: D, 'stroke-width': .6 }, pl.armB);
  R(pl.legA, 5); R(pl.legB, -5);

  var tz = man(svg, '#1f5fa8');                                                    // tuğla taşıyıcı (dışarıdan içeri)
  var cbT = E('rect', { x: 2, y: -26, width: 18, height: 9, fill: BR, stroke: D, 'stroke-width': .8 }, tz.props);
  V(cbT, false);
  var ms = man(svg, Y);                                                            // taban duvarı ustası
  var cb1 = E('rect', { x: 2, y: -26, width: 18, height: 9, fill: BR, stroke: D, 'stroke-width': .8 }, ms.props);
  var cb2 = E('rect', { x: 2, y: -35, width: 18, height: 9, fill: BR, stroke: D, 'stroke-width': .8 }, ms.props);
  V(cb1, false); V(cb2, false);
  E('path', { d: 'M-2.5 13L2.5 13L0 20Z', fill: '#999', stroke: D, 'stroke-width': .6 }, ms.armB);



  /* taşıyıcı işçi */
  var wk = man(svg, '#ff8c00');
  var bundleW = drawBundle(wk.props);
  var barrowW = drawBarrow(wk.props);

  /* ---------- KAMYON ---------- */
  var tk = Gp(svg);
  E('rect', { x: -54, y: -15, width: 102, height: 5, fill: D }, tk);
  E('rect', { x: -52, y: -16, width: 64, height: 2, fill: KR, stroke: D, 'stroke-width': .6 }, tk);
  E('rect', { x: -52, y: -27, width: 3, height: 12, fill: KR, stroke: D, 'stroke-width': .8 }, tk);
  E('rect', { x: 11, y: -33, width: 3, height: 18, fill: KR, stroke: D, 'stroke-width': .8 }, tk);
  E('path', { d: 'M18 -15V-36H34L46 -24V-15z', fill: G }, tk);
  E('path', { d: 'M24 -32H33L40 -25H24z', fill: W }, tk);
  E('rect', { x: 44, y: -20, width: 4, height: 4, fill: Y }, tk);
  E('rect', { x: 16, y: -46, width: 3, height: 10, fill: '#555' }, tk);
  var truckB = [];
  SRC.forEach(function (s) {
    var r = E('rect', { x: -46 + 18 * s[0], y: -24 - 9 * s[1], width: 18, height: 9, fill: BR, stroke: D, 'stroke-width': .8 }, tk);
    truckB.push(r);
  });
  function wheel(x) {
    var w = Gp(tk, 'translate(' + x + ',-8)');
    E('circle', { r: 8, fill: '#222' }, w); E('circle', { r: 3.3, fill: '#bbb' }, w);
    E('line', { x1: -8, y1: 0, x2: 8, y2: 0, stroke: '#bbb', 'stroke-width': 1.6 }, w);
    return w;
  }
  var wh1 = wheel(-34), wh2 = wheel(30);
  var tkPuff = [];
  for (var pj = 0; pj < 3; pj++) tkPuff.push(E('circle', { cx: 0, cy: 0, r: 3, fill: '#8a7f72', opacity: 0 }, tk));

  /* ---------- VİNÇ ARABASI + KANCA + TUĞLA ---------- */
  var HH = 100;
  var trol = Gp(svg);
  E('rect', { x: -7, y: 74, width: 14, height: 6, fill: D }, trol);
  var cable = E('line', { x1: 0, y1: 80, x2: 0, y2: HH, stroke: D, 'stroke-width': 1.3 }, trol);
  var hk = Gp(trol);
  E('path', { d: 'M-3 0h6l-1 4h-4z', fill: D }, hk);
  var carryB = E('rect', { x: -9, y: 3, width: 18, height: 9, fill: BR, stroke: D, 'stroke-width': .8 }, hk);

  /* ==========================================================================
     3) ZAMAN ÇİZELGELERİ
     ========================================================================== */
  /* işçi: [saniye, x, y, yön(1 sağ / -1 sol)] */
  var WK = [
    [0,    190, LANE,  -1],   // boş arabayı kepçenin yanına getirmiş, bırakır
    [0.9,  190, LANE,  -1],
    [1.5,  172, FRONT, -1],   // arabanın önünden geçip
    [6.3,  -70, FRONT, -1],   // soldan dışarı tahta almaya gider (kepçe bu sırada doldurur)
    [8.3,  -70, FRONT,  1],   // tahtayı alır
    [14.07, 232, FRONT, 1],   // şeride yaklaşır
    [14.8, 270, INS,    1],   // şeridin içine girip tahtayı iskelenin dibine getirir
    [16.0, 270, INS,    1],   // bırakır
    [16.4, 270, INS,   -1],   // döner
    [18.0, 190, LANE,  -1],   // dolmuş arabanın sapına yürür
    [18.9, 190, LANE,  -1],   // arabayı tutar
    [19.4, 190, LANE,   1],   // döner
    [32.5, 720, LANE,   1],   // dolu arabayı sağdan dışarı taşır
    [35.5, 720, LANE,  -1],   // dışarıda boşaltır
    [TW,   190, LANE,  -1]    // boş arabayla kepçenin yanına geri gelir
  ];
  function wstate(t) {
    var i = 0; while (i < WK.length - 2 && t >= WK[i + 1][0]) i++;
    var a = WK[i], b = WK[i + 1], u = c01((t - a[0]) / (b[0] - a[0]));
    return { x: lerp(a[1], b[1], u), y: lerp(a[2], b[2], u), f: a[3] === b[3] ? a[3] : lerp(a[3], b[3], sm(u)),
             v: a[1] === b[1] ? 0 : Math.abs(b[1] - a[1]) / (b[0] - a[0]) };
  }

  /* kamyon + vinç */
  var TT = 62, TS = 545, CS = 9.6, CT = 4.8, CEND = CS + NB * CT, TOUT = CEND + 1.0;
  function truckX(t) {
    if (t < 9) return -120 + 665 * Math.sin(c01(t / 9) * PI / 2);
    if (t < TOUT) return TS;
    var s = t - TOUT; return TS + 9 * s * s;
  }
  function srcX(i) { return TS - 37 + 18 * SRC[i][0]; }
  function srcY(i) { return ROAD - 19.5 - 9 * SRC[i][1] - 7.5; }
  function dstX(i) { return 547 + 18 * (i % 3); }
  function dstY(i) { return GR - 4.5 - 7.5; }

  /* taşıyıcı: dış istiften tuğla alır, şeridin içine girip ara istife bırakır.
     usta: ara istiften alır, logonun önündeki duvara alçıyla örer */
  var PA = 528, DA = 486, PB = 424, SPD = 62;
  var MTA = 0, MKA = [[0, PA, 1]], MPA = [], MT = 0, MK = [[0, PB, 1]], MP = [];
  for (var mk = 0; mk < NB; mk++) {
    var tk0 = CS + mk * CT + 0.72 * CT + 0.2, ra = {}, rec = {};
    var dA = (PA - DA) / SPD, msx = 392 - 18 * (mk % 3), mdd = (PB - msx) / SPD;
    if (MTA < tk0) { MKA.push([tk0, PA, 1]); MTA = tk0; }
    MKA.push([MTA + 0.45, PA, 1]); MTA += 0.45; ra.pe = MTA;
    MKA.push([MTA + 0.3, PA, -1]); MTA += 0.3;
    MKA.push([MTA + dA, DA, -1]); MTA += dA;
    MKA.push([MTA + 0.45, DA, -1]); MTA += 0.45; ra.pl = MTA;
    MKA.push([MTA + 0.3, DA, 1]); MTA += 0.3;
    MKA.push([MTA + dA, PA, 1]); MTA += dA;
    MPA.push(ra);
    var tb = ra.pl + 0.1;
    if (MT < tb) { MK.push([tb, PB, 1]); MT = tb; }
    MK.push([MT + 0.45, PB, 1]); MT += 0.45; rec.pe = MT;
    MK.push([MT + 0.3, PB, -1]); MT += 0.3;
    MK.push([MT + mdd, msx, -1]); MT += mdd;
    MK.push([MT + 0.4, msx, 1]); MT += 0.4;
    rec.l1s = MT; MK.push([MT + 0.6, msx, 1]); MT += 0.6; rec.l1e = MT;
    MK.push([MT + mdd, PB, 1]); MT += mdd;
    MP.push(rec);
  }
  var MEND = MT;
  function mstate(MK, t) {
    var L = MK.length;
    if (t <= MK[0][0]) return { x: MK[0][1], f: MK[0][2], v: 0 };
    if (t >= MK[L - 1][0]) return { x: MK[L - 1][1], f: MK[L - 1][2], v: 0 };
    var i = 0; while (i < L - 2 && t >= MK[i + 1][0]) i++;
    var a = MK[i], b = MK[i + 1], u = c01((t - a[0]) / (b[0] - a[0]));
    return { x: lerp(a[1], b[1], u), f: a[2] === b[2] ? a[2] : lerp(a[2], b[2], sm(u)),
             v: a[1] === b[1] ? 0 : Math.abs(b[1] - a[1]) / (b[0] - a[0]) };
  }

  var durumEl = document.getElementById('durum'), durumMsg = '';
  var MSG = ['Yeni içerikler geliyor…', 'Altyapı güçlendiriliyor…', 'Site onarılıyor…', 'Site bakımda, onarım sürüyor…', 'Bakım çalışması yapılıyor…', 'Site kodları onarılıyor…', 'Bakım devam ediyor…', 'Site bakımda, onarılıyor…', 'Onarım çalışması sürüyor…', 'Site yeniden güçlendiriliyor…'];
  var msgNow = '', msgSince = 0;

  var amp = 0, ampM = 0, ampT = 0;

  /* ==========================================================================
     4) KARE GÜNCELLEME
     ========================================================================== */
  function frame(vt) {
    var tw = vt % TW, tt = vt % TT, i, a, b, u;

    /* --- kepçe --- */
    i = 0; while (i < EK.length - 2 && tw >= EK[i + 1][0]) i++;
    a = EK[i]; b = EK[i + 1]; u = sm((tw - a[0]) / (b[0] - a[0]));
    var pa = POSE[a[1]], pb = POSE[b[1]];
    T(boom,   'translate(46,-30) rotate(' + n1(lerp(pa[0], pb[0], u)) + ')');
    T(stick,  'translate(60,0) rotate(' + n1(lerp(pa[1], pb[1], u)) + ')');
    T(bucket, 'translate(48,0) rotate(' + n1(lerp(pa[2], pb[2], u)) + ')');
    var inB = false, nd = 0;
    for (i = 0; i < NDUMP; i++) {
      var ds = E0 + i * EC;
      if (tw >= ds + 1.0 && tw < ds + 2.3) inB = true;
      if (tw >= ds + 2.35) nd++;
    }
    V(soilB, inB);
    for (i = 0; i < 3; i++) {
      var pp = (vt / 2.4 + i / 3) % 1;
      T(exPuff[i], 'translate(' + n1(18 + 4 * Math.sin(pp * 6 + i)) + ',' + n1(-49 - 26 * pp) + ') scale(' + n1(1 + 1.4 * pp) + ')');
      O(exPuff[i], 0.5 * Math.sin(pp * PI));
    }

    /* --- taşıyıcı işçi --- */
    var s = wstate(tw), fs = s.f >= 0 ? 1 : -1, show = s.x > -80 && s.x < 706;
    V(wk.root, show);
    if (show) {
      amp += ((s.v > 2 ? 1 : 0) - amp) * 0.35;
      var ph = fs * s.x * (2 * PI / 40), sw = Math.sin(ph) * 28 * amp;
      R(wk.legA, sw); R(wk.legB, -sw);
      var hold = (tw >= 8 && tw < 15.5) || tw >= 18.4 || tw < 0.45;
      if (hold) { R(wk.armA, -38); R(wk.armB, -33); }
      else { var as = Math.sin(ph) * 26 * amp, rs = 6 * (1 - amp); R(wk.armA, -as + rs); R(wk.armB, as + rs); }
      T(wk.inn, 'translate(0,' + n1(-Math.abs(Math.sin(ph)) * 1.3 * amp) + ')');
      var fv = Math.abs(s.f) < 0.03 ? 0.03 * fs : s.f;
      T(wk.root, 'translate(' + n1(s.x) + ',' + n1(s.y) + ') scale(' + n3(fv * S) + ',' + S + ')');
      V(bundleW, tw >= 8 && tw < 15.7);
      T(bundleW, 'translate(0,' + n1(5.9 * sm((tw - 14.9) / 0.8)) + ')');
      V(barrowW.g, tw >= 18.4 || tw < 0.45);
      V(barrowW.s1, false);
      V(barrowW.s2, tw >= 18.4 && tw < 33);
      T(barrowW.wh, 'translate(51,-7) rotate(' + n1((fs * s.x / 7 * 57.3) % 360) + ')');
    }
    V(pile, tw >= 15.7 || tw < 8);
    var pk = tw >= 0.45 && tw < 18.4;
    V(parked, pk);
    var lv = pk ? nd / NDUMP : 0;
    V(parkedB.s1, false); V(parkedB.s2, lv > 0);
    T(parkedB.s2, 'translate(0,-27) scale(1,' + n3(lv) + ') translate(0,27)');

    /* --- kamyon --- */
    var tx = truckX(tt), tvis = tx > -130 && tx < 740;
    V(tk, tvis);
    if (tvis) {
      T(tk, 'translate(' + n1(tx) + ',' + ROAD + ')');
      var wa = n1((tx / 8 * 57.3) % 360);
      T(wh1, 'translate(-34,-8) rotate(' + wa + ')'); T(wh2, 'translate(30,-8) rotate(' + wa + ')');
      for (i = 0; i < 3; i++) {
        var tp = (vt / 2.2 + i / 3) % 1;
        T(tkPuff[i], 'translate(' + n1(17 + 4 * Math.sin(tp * 6 + i)) + ',' + n1(-48 - 24 * tp) + ') scale(' + n1(1 + 1.3 * tp) + ')');
        O(tkPuff[i], 0.5 * Math.sin(tp * PI));
      }
    }

    /* --- vinç: kamyon kasasından tek tek tuğla alır, duvara bırakır --- */
    var tc = tt - CS, hx = srcX(0), hy = HH, carry = false, removed = 0, placed = 0, cu = -1;
    if (tc >= NB * CT) { removed = NB; placed = NB; }
    else if (tc >= 0) {
      var k = Math.floor(tc / CT); cu = (tc - k * CT) / CT;
      var sx = srcX(k), sy = srcY(k), dx = dstX(k), dy = dstY(k), nx = k + 1 < NB ? srcX(k + 1) : srcX(0);
      if (cu < .15)      { hx = sx; hy = lerp(HH, sy, sm(cu / .15)); }
      else if (cu < .20) { hx = sx; hy = sy; }
      else if (cu < .32) { hx = sx; hy = lerp(sy, HH, sm((cu - .20) / .12)); }
      else if (cu < .54) { hx = lerp(sx, dx, sm((cu - .32) / .22)); hy = HH; }
      else if (cu < .69) { hx = dx; hy = lerp(HH, dy, sm((cu - .54) / .15)); }
      else if (cu < .74) { hx = dx; hy = dy; }
      else if (cu < .84) { hx = dx; hy = lerp(dy, HH, sm((cu - .74) / .10)); }
      else               { hx = lerp(dx, nx, sm((cu - .84) / .16)); hy = HH; }
      carry = cu >= .18 && cu < .72;
      removed = k + (cu >= .18 ? 1 : 0);
      placed = k + (cu >= .72 ? 1 : 0);
    }
    var wallOp = 1;
    if (tt >= 58.5) { wallOp = c01(1 - (tt - 58.5) / 2); if (tt >= 61) placed = 0; }
    O(wallG, wallOp);
    for (i = 0; i < NB; i++) V(truckB[i], i >= removed);
    T(trol, 'translate(' + n1(hx) + ',0)');
    var hyv = n1(hy);
    if (cable._y !== hyv) { cable._y = hyv; cable.setAttribute('y2', hyv); }
    T(hk, 'translate(0,' + hyv + ')');
    V(carryB, carry);

    /* --- iskelede çivi çakan --- */
    var hc = Math.cos(vt * 9);
    R(cp.armB, -95 - 55 * hc);
    V(spark, hc < -0.9);

    /* --- sıvacı --- */
    R(pl.armB, -85 + 28 * Math.sin(vt * 5.2));
    R(pl.armA, -60 + 4 * Math.sin(vt * 1.5));

    /* --- taşıyıcı: dış istiften alır, şeridin içine götürüp ara istife bırakır --- */
    var ta = mstate(MKA, tt), tf = ta.f >= 0 ? 1 : -1, tcar = 0, ttaken = 0, tdel = 0;
    ampT += ((ta.v > 2 ? 1 : 0) - ampT) * 0.35;
    var tph = tf * ta.x * (2 * PI / 40), tsw = Math.sin(tph) * 28 * ampT;
    R(tz.legA, tsw); R(tz.legB, -tsw);
    for (i = 0; i < MPA.length; i++) {
      var qa = MPA[i];
      if (tt >= qa.pe && tt < qa.pl) tcar = 1;
      if (tt >= qa.pe) ttaken++;
      if (tt >= qa.pl) tdel++;
    }
    if (tcar) { R(tz.armA, -38); R(tz.armB, -33); }
    else { var tas = Math.sin(tph) * 26 * ampT, trs = 6 * (1 - ampT); R(tz.armA, -tas + trs); R(tz.armB, tas + trs); }
    V(cbT, tcar);
    T(tz.inn, 'translate(0,' + n1(-Math.abs(Math.sin(tph)) * 1.3 * ampT) + ')');
    var tfv = Math.abs(ta.f) < 0.03 ? 0.03 * tf : ta.f;
    T(tz.root, 'translate(' + n1(ta.x) + ',' + INS + ') scale(' + n3(tfv * S) + ',' + S + ')');

    /* --- usta: ara istiften alır, logonun önüne alçıyla örer --- */
    var ms0 = mstate(MK, tt), mf = ms0.f >= 0 ? 1 : -1, mcar = 0, mbusy = 0, mplaced = 0, mtaken = 0;
    ampM += ((ms0.v > 2 ? 1 : 0) - ampM) * 0.35;
    var mph = mf * ms0.x * (2 * PI / 40), msw = Math.sin(mph) * 28 * ampM;
    R(ms.legA, msw); R(ms.legB, -msw);
    for (i = 0; i < MP.length; i++) {
      var q2 = MP[i];
      if (tt >= q2.pe && tt < q2.l1e) mcar = 1;
      if (tt >= q2.l1s && tt < q2.l1e) mbusy = 1;
      if (tt >= q2.pe) mtaken++;
      if (tt >= q2.l1e) mplaced++;
    }
    if (mbusy) { R(ms.armB, -62 + 22 * Math.sin(vt * 13.8)); R(ms.armA, -45); }
    else if (mcar) { R(ms.armA, -38); R(ms.armB, -33); }
    else { var mas = Math.sin(mph) * 26 * ampM, mrs = 6 * (1 - ampM); R(ms.armA, -mas + mrs); R(ms.armB, mas + mrs); }
    V(cb1, mcar >= 1); V(cb2, false);
    T(ms.inn, 'translate(0,' + n1(-Math.abs(Math.sin(mph)) * 1.3 * ampM) + ')');
    var mfv = Math.abs(ms0.f) < 0.03 ? 0.03 * mf : ms0.f;
    T(ms.root, 'translate(' + n1(ms0.x) + ',' + INS + ') scale(' + n3(mfv * S) + ',' + S + ')');
    if (tt >= 61) { mplaced = 0; tdel = 0; }
    O(plG, wallOp); O(inG, wallOp);
    for (i = 0; i < NP; i++) V(plB[i], i < mplaced);
    for (i = 0; i < NB; i++) { V(wallB[i], i < placed && i >= ttaken); V(stB[i], i < tdel && i >= mtaken); }

    /* --- durum yazısı: o an olan işler sırayla yazılır, hiçbiri takılı kalmaz --- */
    var act = [];
    if (tt < CS) act.push(MSG[0]);
    if (tw >= E0 && tw < 18) act.push(MSG[1]);
    if (tc >= 0 && tc < NB * CT) { act.push(MSG[2]); act.push(MSG[3]); }
    if (tw >= 8.3 && tw < 16) act.push(MSG[4]);
    if (tw >= 19.4 && tw < 35.5) act.push(MSG[5]);
    if (tt >= TOUT && tt < TT) act.push(MSG[6]);
    act.push(MSG[8]); act.push(MSG[9]);
    if (tt >= 4 && tt < MEND) act.push(MSG[10]);
    if (act.length < 4) act.push(MSG[7]);
    var held = vt - msgSince, want = msgNow;
    if (!msgNow) want = act[0];
    else if (held >= (act.indexOf(msgNow) >= 0 ? 4 : 3)) {
      want = act[0];
      var at = MSG.indexOf(msgNow);
      for (var q = 1; q <= MSG.length; q++) { var cand = MSG[(at + q) % MSG.length]; if (act.indexOf(cand) >= 0) { want = cand; break; } }
    }
    if (want !== msgNow) { msgNow = want; msgSince = vt; durumEl.textContent = want; }
  }

  /* ==========================================================================
     5) DÖNGÜ: 30 kare/sn, gizliyken ve ekran dışındayken durur
     ========================================================================== */
  var reduce = window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches;
  frame(reduce ? 15 : 0);
  if (reduce) return;

  var vt = 0, last = 0, raf = 0, running = false, inView = true;
  function tick(now) {
    raf = requestAnimationFrame(tick);
    if (!last) { last = now; return; }
    var dt = now - last;
    if (dt < 30) return;
    last = now;
    vt += Math.min(dt, 100) / 1000;
    frame(vt);
  }
  function start() { if (running || document.hidden || !inView) return; running = true; last = 0; raf = requestAnimationFrame(tick); }
  function stop() { running = false; cancelAnimationFrame(raf); }
  document.addEventListener('visibilitychange', function () { document.hidden ? stop() : start(); });
  if ('IntersectionObserver' in window) {
    new IntersectionObserver(function (es) { inView = es[0].isIntersecting; inView ? start() : stop(); }, { threshold: 0.01 })
      .observe(document.getElementById('sahneKutu'));
  }
  start();
})();


</script>
</body>
</html><?php
    exit;
}
add_action('template_redirect', 'rbarut33_maintenance_gate', 0);

/** Bakım durumu yalnızca RBarut33 üst çubuğundaki simgeyle gösterilir; metin düğmesi eklenmez. */

/** Üye panelindeki tik kutusu: bakım modunu aç/kapat (yalnızca yöneticiler) */
function rbarut33_bakim_toggle() {
    if (!current_user_can('manage_options') || !check_ajax_referer('rb_bakim', 'n', false)) {
        wp_send_json_error(array('m' => 'Yetkin yok.'), 403);
    }
    $on = !empty($_POST['on']) && $_POST['on'] !== '0';
    update_option('rb_bakim_acik', $on);
    wp_send_json_success(array('on' => $on));
}
add_action('wp_ajax_rbarut33_bakim', 'rbarut33_bakim_toggle');

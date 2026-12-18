<?php
if (!defined('ABSPATH')) { exit; }
if (get_option('rb33_font_google_api_key', false) !== false) delete_option('rb33_font_google_api_key');
function rb33_fonts_remote_catalog() {
    $key = 'rb33_google_fonts_public_catalog_v1';
    $items = get_transient($key);
    if (false !== $items) return $items;
    $response = wp_remote_get('https://fonts.google.com/metadata/fonts', array('timeout'=>20,'headers'=>array('Accept'=>'application/json','User-Agent'=>'RBarut33-WordPress-Font-Catalog')));
    if (is_wp_error($response) || 200 !== (int)wp_remote_retrieve_response_code($response)) return new WP_Error('rb33_font_catalog_failed','Google Fonts kataloğuna şu anda ulaşılamıyor.');
    $raw = trim(wp_remote_retrieve_body($response));
    $raw = preg_replace("/^\\)\\]}'\\s*/", '', $raw);
    $data = json_decode($raw,true);
    $items = isset($data['familyMetadataList']) && is_array($data['familyMetadataList']) ? $data['familyMetadataList'] : array();
    if (!$items) return new WP_Error('rb33_font_catalog_empty','Google Fonts kataloğundan geçerli yazı tipi listesi alınamadı.');
    set_transient($key,$items,12*HOUR_IN_SECONDS);
    return $items;
}
function rb33_fonts_admin_menu() { add_theme_page('Font','Font','manage_options','rb33-fonts','rb33_fonts_admin_page'); }
add_action('admin_menu','rb33_fonts_admin_menu',30);
function rb33_fonts_save() {
    if (!current_user_can('manage_options')) wp_die('Bu işlem için yetkiniz bulunmuyor.');
    check_admin_referer('rb33_font_save');
    $family = isset($_POST['font_family']) ? sanitize_text_field(wp_unslash($_POST['font_family'])) : '';
    $catalog = rb33_fonts_remote_catalog();
    if (is_wp_error($catalog)) wp_die(esc_html($catalog->get_error_message()));
    $valid = false;
    foreach ($catalog as $item) if (isset($item['family']) && $item['family'] === $family) { $valid=true; break; }
    if (!$valid) wp_die('Seçilen yazı tipi Google Fonts kataloğunda bulunamadı.');
    update_option('rb33_font_source','google');
    update_option('rb33_font_remote_family',$family);
    wp_safe_redirect(admin_url('themes.php?page=rb33-fonts&saved=1')); exit;
}
add_action('admin_post_rb33_font_save','rb33_fonts_save');
function rb33_fonts_reset() {
    if (!current_user_can('manage_options')) wp_die('Bu işlem için yetkiniz bulunmuyor.');
    check_admin_referer('rb33_font_reset');
    delete_option('rb33_font_source');
    delete_option('rb33_font_remote_family');
    wp_safe_redirect(admin_url('themes.php?page=rb33-fonts&reset=1'));
    exit;
}
add_action('admin_post_rb33_font_reset','rb33_fonts_reset');
function rb33_fonts_admin_page() {
    if (!current_user_can('manage_options')) return;
    $catalog=rb33_fonts_remote_catalog();
    $family=(string)get_option('rb33_font_remote_family','Lora');
    $search=isset($_GET['font_search'])?sanitize_text_field(wp_unslash($_GET['font_search'])):'';
    $language=isset($_GET['font_language'])?sanitize_key(wp_unslash($_GET['font_language'])):'tr';
    echo '<div class="wrap rb33-fonts-wrap"><h1>Font</h1><p>Google Fonts kataloğu otomatik yüklenir. Yazı tipini arayıp seçin; API anahtarı veya ücretli token gerekmez.</p>';
    if(isset($_GET['saved'])) echo '<div class="notice notice-success"><p>Yazı tipi tercihi kaydedildi.</p></div>';
    if(is_wp_error($catalog)){echo '<div class="notice notice-error"><p>'.esc_html($catalog->get_error_message()).'</p></div></div>';return;}
    echo '<section class="rb33-font-panel"><form method="get"><input type="hidden" name="page" value="rb33-fonts"><label for="rb33-font-search">Google Fonts kataloğunda ara</label><input type="search" id="rb33-font-search" name="font_search" value="'.esc_attr($search).'" placeholder="Örn. Noto Sans, Lora"><label for="rb33-font-language">Dil desteği</label><select id="rb33-font-language" name="font_language"><option value="tr" '.selected($language,'tr',false).'>Türkçe karakter desteği</option><option value="all" '.selected($language,'all',false).'>Tüm yazı tipleri</option></select><button class="button">Filtrele</button></form>';
    echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'">';
    wp_nonce_field('rb33_font_save');
    echo '<input type="hidden" name="action" value="rb33_font_save"><label for="rb33-font-family">Yazı tipi</label><select id="rb33-font-family" name="font_family" size="12" style="width:100%;max-width:680px">';
    $shown=0;
    foreach($catalog as $item){
        $name=isset($item['family'])?(string)$item['family']:'';
        if($name===''||($search!==''&&stripos($name,$search)===false))continue;
        $subsets=isset($item['subsets'])&&is_array($item['subsets'])?$item['subsets']:array();
        $supports=in_array('latin-ext',$subsets,true);
        if($language==='tr'&&!$supports)continue;
        echo '<option value="'.esc_attr($name).'" '.selected($family,$name,false).'>'.esc_html($name.($supports?' — Türkçe destekli':'')).'</option>';
        $shown++;
    }
    if(!$shown)echo '<option value="">Filtreye uygun yazı tipi bulunamadı.</option>';
    echo '</select><p><button class="button button-primary">Seçimi kaydet</button></p></form>';
    echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'">';
    wp_nonce_field('rb33_font_reset');
    echo '<input type="hidden" name="action" value="rb33_font_reset"><button class="button button-link-delete" type="submit" onclick="return confirm(\'Seçili yazı tipi kaldırılıp varsayılan yazı tipine dönülsün mü?\')">Seçili yazı tipini kaldır</button></form></section>';
    echo '<style>.rb33-fonts-wrap{max-width:900px}.rb33-font-panel{margin:18px 0;padding:20px;background:#fffaf0;border:1px solid #d2b48c;border-left:5px solid #800020}.rb33-font-panel label{display:block;margin:12px 0 5px;color:#800020;font-weight:700}.rb33-font-panel input,.rb33-font-panel select{max-width:100%;min-height:40px}@media(max-width:600px){.rb33-font-panel{padding:12px}.rb33-font-panel select[size]{height:48vh}}</style></div>';
}
function rb33_fonts_enqueue() {
    $family=(string)get_option('rb33_font_remote_family','');
    if($family==='')return;
    $url=add_query_arg(array('family'=>str_replace(' ','+',$family).':wght@400;500;600;700','display'=>'swap'),'https://fonts.googleapis.com/css2');
    wp_enqueue_style('rb33-google-font-selected',$url,array(),null);
    $stack='"'.esc_attr($family).'", Georgia, serif';
    $css='body,h1,h2,h3,h4,h5,h6,input,select,textarea,button,table,#adminmenu,#wpadminbar .ab-item,#wpadminbar .ab-label{font-family:'.$stack.' !important}';
    wp_add_inline_style('rb33-google-font-selected',$css);
}
add_action('wp_enqueue_scripts','rb33_fonts_enqueue',30);
add_action('admin_enqueue_scripts','rb33_fonts_enqueue',30);

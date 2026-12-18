<?php
/**
 * Üst menü düğmelerinin bağlantıları: Görünüm → Özelleştir → "Menü bağlantıları" bölümünden değiştirilir.
 * Boş bırakılan alan varsayılan bağlantıya döner.
 */
if (!defined('ABSPATH')) { exit; }

function rbarut33_menu_defaults() {
    return array(
        'kategoriler' => array('3) Kategoriler (tablo simgesi)', '/kategoriler/'),
        'kurallar'   => array('4) Kurallar (terazi simgesi)', '/kurallar/'),
        'hakkimda'   => array('5) Hakkımda (kimlik kartı simgesi)', '/hakkimda/'),
        'iletisim'   => array('6) İletişim (zarf simgesi)', 'https://m.me/RBarut33Web'),
        'destek'     => array('7) Destek Ol (para simgesi ve "Destekle" düğmesi)', '/destek/'),
        'soru'       => array('8) Soru Sor (soru işareti simgesi)', '/soru-sor/'),
    );
}
function rbarut33_menu_link($key) {
    $d = rbarut33_menu_defaults();
    if (!isset($d[$key])) { return home_url('/'); }
    $v = trim((string) get_theme_mod('rb_menu_' . $key, ''));
    if ($v === '') { $v = $d[$key][1]; }
    if ($v[0] === '/') { return esc_url(home_url($v)); }
    return esc_url($v);
}
add_action('customize_register', function ($wp_customize) {
    $wp_customize->add_section('rbarut33_menu', array('title' => 'ÜST MENÜ BAĞLANTILARI (logonun altındaki simgeler)', 'priority' => 1,
        'description' => 'Logonun altındaki menü simgelerinin gideceği adresler burada, soldan sağa sırayla. 1) İçindekiler, 2) Rastgele yazı ve sondaki Ara düğmesi sabittir, değişmez. "/destek/" gibi site içi yol ya da tam adres yazabilirsin; boş bırakırsan varsayılan adres (kutudaki soluk yazı) kullanılır. Not: WordPress\'in kendi "Menüler" bölümü bu temada kullanılmadığı için gizlendi.'));
    foreach (rbarut33_menu_defaults() as $k => $v) {
        $wp_customize->add_setting('rb_menu_' . $k, array('default' => '', 'sanitize_callback' => 'sanitize_text_field'));
        $wp_customize->add_control('rb_menu_' . $k, array('section' => 'rbarut33_menu', 'type' => 'text', 'label' => $v[0], 'input_attrs' => array('placeholder' => $v[1])));
    }
});

/* Temanın üst menüsü WordPress menüleriyle çalışmaz; boşa menü eklemeyi önlemek için Özelleştir'deki Menüler paneli gizlenir.
   (Geri açmak için aşağıdaki bloğu sil.) */
add_action('customize_register', function ($wp_customize) {
    $wp_customize->remove_panel('nav_menus');
}, 100);

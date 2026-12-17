<?php
/**
 * Site doğrulama etiketleri (Yandex, Bing, Google, Pinterest, Facebook) ve özel <meta>/<link> etiketleri.
 *
 * Temayı düzenlemeden, WordPress'ten girilir:
 *   Görünüm > Özelleştir > "Site etiketleri (Yandex, Bing, Google…)"
 *
 * Her kutuya yalnızca KODU yazmanız yeterli (örn. ad33cdd4e5b76862).
 * Etiketin tamamını yapıştırırsanız da olur; kod içinden otomatik ayıklanır.
 * "Özel etiketler" kutusuna ise tam <meta ...> veya <link ...> satırları yazılır.
 * Güvenlik için <script> gibi çalıştırılabilir kodlar bu kutuda kabul edilmez.
 */
if (!defined('ABSPATH')) {
    exit;
}

/** Hazır doğrulama alanları: ayar anahtarı => [etiket adı, etiket türü, Özelleştir'de görünen ad, varsayılan kod] */
function rbarut33_tag_fields() {
    return array(
        'rb_tag_yandex'    => array('yandex-verification',            'Yandex Webmaster doğrulama kodu', 'ad33cdd4e5b76862'),
        'rb_tag_bing'      => array('msvalidate.01',                  'Bing Webmaster doğrulama kodu',   '58AF5AAFCCCEF6B292C6C9F1742AB1F6'),
        'rb_tag_google'    => array('google-site-verification',       'Google Search Console doğrulama kodu', ''),
        'rb_tag_pinterest' => array('p:domain_verify',                'Pinterest doğrulama kodu',        ''),
        'rb_tag_facebook'  => array('facebook-domain-verification',   'Facebook alan adı doğrulama kodu', ''),
    );
}

/** Girilen değerden yalnızca kodu alır (tam etiket yapıştırılmışsa content="..." içini çeker). */
function rbarut33_clean_tag_code($v) {
    $v = trim((string) $v);
    if ($v === '') {
        return '';
    }
    if (preg_match('/content\s*=\s*["\']([^"\']+)["\']/i', $v, $m)) {
        $v = $m[1];
    }
    return preg_replace('/[^A-Za-z0-9_\-.:=+\/]/', '', $v);
}

/** Özel kutu: yalnızca <meta> ve <link> etiketleri kalır. */
function rbarut33_clean_custom_tags($v) {
    $allowed = array(
        'meta' => array('name' => true, 'content' => true, 'property' => true, 'http-equiv' => true, 'itemprop' => true, 'charset' => true),
        'link' => array('rel' => true, 'href' => true, 'hreflang' => true, 'type' => true, 'sizes' => true, 'media' => true, 'title' => true),
    );
    return trim(wp_kses((string) $v, $allowed));
}

/** Etiketleri yazar (wp_head'den ve bakım sayfasından çağrılır). */
function rbarut33_print_head_tags() {
    foreach (rbarut33_tag_fields() as $key => $f) {
        $code = rbarut33_clean_tag_code(get_theme_mod($key, $f[2]));
        if ($code !== '') {
            echo '<meta name="' . esc_attr($f[0]) . '" content="' . esc_attr($code) . '" />' . "\n";
        }
    }
    $custom = rbarut33_clean_custom_tags(get_theme_mod('rb_tag_custom', ''));
    if ($custom !== '') {
        echo $custom . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput -- wp_kses ile süzüldü
    }
}
add_action('wp_head', 'rbarut33_print_head_tags', 1);

add_action('customize_register', function ($wp_customize) {
    $wp_customize->add_section('rbarut33_etiketler', array(
        'title'       => 'Site etiketleri (Yandex, Bing, Google…)',
        'description' => 'Arama motoru ve site doğrulama etiketleri. Sadece kodu yazın (ör. ad33cdd4e5b76862); etiketin tamamını yapıştırırsanız kod otomatik ayıklanır. Boş bırakılan alan sayfaya eklenmez.',
        'priority'    => 181,
    ));
    foreach (rbarut33_tag_fields() as $key => $f) {
        $wp_customize->add_setting($key, array('default' => $f[2], 'sanitize_callback' => 'rbarut33_clean_tag_code'));
        $wp_customize->add_control($key, array('section' => 'rbarut33_etiketler', 'type' => 'text', 'label' => $f[1],
            'description' => 'Oluşan etiket: &lt;meta name=&quot;' . $f[0] . '&quot; content=&quot;KOD&quot;&gt;'));
    }
    $wp_customize->add_setting('rb_tag_custom', array('default' => '', 'sanitize_callback' => 'rbarut33_clean_custom_tags'));
    $wp_customize->add_control('rb_tag_custom', array('section' => 'rbarut33_etiketler', 'type' => 'textarea', 'label' => 'Özel etiketler (head)',
        'description' => 'Başka bir servisin &lt;meta ...&gt; veya &lt;link ...&gt; satırlarını buraya yapıştırın; her satıra bir etiket. &lt;script&gt; kabul edilmez.'));
});

<?php
/**
 * v1.224: SEO ve PageSpeed katmanı.
 * Kapatmak için wp-config.php'ye: define('RB_NO_PERF', true);  (yalnızca hız ayarları)  /  define('RB_NO_DEFER', true); (defer)
 */
if (!defined('ABSPATH')) { exit; }

/* ---------- küçültülmüş (min) dosyalar: yalnızca sürüm eşleşiyorsa kullanılır, aksi hâlde kaynak dosya ---------- */
function rbarut33_min_ok() {
    static $ok = null;
    if ($ok !== null) { return $ok; }
    $ok = false;
    if ((defined('SCRIPT_DEBUG') && SCRIPT_DEBUG) || (defined('RB_NO_MIN') && RB_NO_MIN)) { return $ok; }
    $f = get_template_directory() . '/assets/min/manifest.json';
    if (is_readable($f)) {
        $m = json_decode((string) file_get_contents($f), true);
        $ok = is_array($m) && isset($m['version']) && $m['version'] === wp_get_theme()->get('Version');
    }
    return $ok;
}
/** $rel: 'style.css' ya da 'assets/js/x.js' -> varsa küçültülmüş adres/yol */
function rbarut33_asset_rel($rel) {
    if (!rbarut33_min_ok()) { return $rel; }
    $min = 'assets/min/' . str_replace(array('/', '.css', '.js'), array('-', '', ''), $rel) . (substr($rel, -4) === '.css' ? '.min.css' : '.min.js');
    return is_readable(get_template_directory() . '/' . $min) ? $min : $rel;
}

/* ---------- PageSpeed ---------- */
add_action('init', function () {
    if (defined('RB_NO_PERF') && RB_NO_PERF) { return; }
    remove_action('wp_head', 'print_emoji_detection_script', 7);
    remove_action('wp_print_styles', 'print_emoji_styles');
    remove_action('admin_print_scripts', 'print_emoji_detection_script');
    remove_action('admin_print_styles', 'print_emoji_styles');
    remove_filter('the_content_feed', 'wp_staticize_emoji');
    remove_filter('comment_text_rss', 'wp_staticize_emoji');
    remove_filter('wp_mail', 'wp_staticize_emoji_for_email');
    remove_action('wp_head', 'wp_shortlink_wp_head', 10);
    remove_action('wp_head', 'wp_oembed_add_discovery_links');
    remove_action('wp_head', 'wp_oembed_add_host_js');
    remove_action('wp_head', 'feed_links_extra', 3);
});
add_filter('tiny_mce_plugins', function ($p) { return is_array($p) ? array_diff($p, array('wpemoji')) : $p; });
add_filter('emoji_svg_url', '__return_false');

add_action('wp_enqueue_scripts', function () {
    if (defined('RB_NO_PERF') && RB_NO_PERF) { return; }
    wp_dequeue_script('wp-embed');
    /* blok stilleri yalnızca blok içeren yazılarda yüklenir */
    if (!is_singular() || !has_blocks()) {
        wp_dequeue_style('wp-block-library');
        wp_dequeue_style('wp-block-library-theme');
        wp_dequeue_style('classic-theme-styles');
    }
    if (!is_user_logged_in()) { wp_deregister_script('heartbeat'); }
}, 100);
add_action('wp_default_scripts', function ($s) {
    if (!is_admin() && isset($s->registered['jquery'])) {
        $s->registered['jquery']->deps = array_diff($s->registered['jquery']->deps, array('jquery-migrate'));
    }
});

/* tema betikleri defer ile yüklenir: sayfa çizimini engellemez, sıra korunur */
add_filter('script_loader_tag', function ($tag, $handle) {
    if ((defined('RB_NO_DEFER') && RB_NO_DEFER) || is_admin() || strpos($tag, ' defer') !== false) { return $tag; }
    if (strpos($handle, 'rb-') === 0 || strpos($handle, 'rbarut33-') === 0) {
        return str_replace(' src=', ' defer src=', $tag);
    }
    return $tag;
}, 10, 2);

/* WordPress 6.8+ kendi "speculation rules" çıktısını verir; daha eski sürümlerde bağlantılar üzerine gelince önceden getirilir */
add_action('wp_footer', function () {
    if (function_exists('wp_get_speculation_rules') || is_user_logged_in()) { return; }
    echo '<script type="speculationrules">{"prefetch":[{"source":"document","where":{"and":[{"href_matches":"/*"},{"not":{"href_matches":["/wp-admin/*","/wp-login.php","/wp-json/*","/*?*"]}}]},"eagerness":"moderate"}]}</script>' . "\n";
}, 99);

/* ---------- SEO ---------- */
/* arama sonucu, 404, yanıt bağlantıları ve ek sayfalar dizine girmez; diğerlerinde zengin önizleme serbest */
add_filter('wp_robots', function ($r) {
    if (is_search() || is_404() || is_attachment() || isset($_GET['replytocom'])) {
        $r['noindex'] = true; $r['follow'] = true; unset($r['max-image-preview']);
    } else {
        $r['max-image-preview'] = 'large'; $r['max-snippet'] = '-1'; $r['max-video-preview'] = '-1';
    }
    return $r;
});

/* robots.txt: site haritası + gereksiz adresler */
add_filter('robots_txt', function ($out, $public) {
    if (!$public) { return $out; }
    $out .= "\nDisallow: /?s=\nDisallow: /search/\nDisallow: /*?replytocom=\nSitemap: " . home_url('/wp-sitemap.xml') . "\n";
    return $out;
}, 20, 2);

/* içerik: eksik alt metni (yazı başlığıyla), dış bağlantılara güvenlik/SEO öznitelikleri, görsellere eşzamansız çözme */
add_filter('the_content', function ($c) {
    if (!is_singular() || is_admin() || strpos($c, '<') === false) { return $c; }
    $title = esc_attr(wp_strip_all_tags(get_the_title()));
    $c = preg_replace_callback('~<img\b([^>]*)>~i', function ($m) use ($title) {
        $a = $m[1];
        if (!preg_match('~\balt\s*=~i', $a)) { $a .= ' alt="' . $title . '"'; }
        if (!preg_match('~\bdecoding\s*=~i', $a)) { $a .= ' decoding="async"'; }
        return '<img' . $a . '>';
    }, $c);
    $host = strtolower((string) wp_parse_url(home_url(), PHP_URL_HOST));
    $c = preg_replace_callback('~<a\b([^>]*\bhref\s*=\s*["\']https?://([^/"\']+)[^>]*)>~i', function ($m) use ($host) {
        $h = strtolower($m[2]);
        if ($h === $host || $h === 'www.' . $host || 'www.' . $h === $host) { return $m[0]; }
        $a = $m[1];
        if (preg_match('~\brel\s*=\s*(["\'])(.*?)\1~i', $a, $r)) {
            $rel = $r[2];
            foreach (array('noopener', 'noreferrer') as $k) { if (stripos($rel, $k) === false) { $rel .= ' ' . $k; } }
            $a = str_replace($r[0], 'rel="' . trim($rel) . '"', $a);
        } else { $a .= ' rel="noopener noreferrer"'; }
        return '<a' . $a . '>';
    }, $c);
    return $c;
}, 99);

/* hreflang + yazar bilgisi */
add_action('wp_head', function () {
    if (is_404() || is_search()) { return; }
    $u = is_singular() ? get_permalink() : home_url('/');
    if (is_string($u) && $u) { echo '<link rel="alternate" hreflang="tr" href="' . esc_url($u) . '">' . "\n"; }
    if (is_singular('post')) { echo '<meta name="author" content="' . esc_attr(get_the_author_meta('display_name', get_queried_object()->post_author)) . '">' . "\n"; }
}, 5);

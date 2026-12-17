<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * SEO yedek katmanı: başlık, meta açıklama, canonical, Open Graph/Twitter ve Schema.org (JSON-LD).
 * Bir SEO eklentisi (AIOSEO, Rank Math...) bunları zaten yazdıysa tekrar yazılmaz; sadece eksik olanlar eklenir.
 * Ayrıca www ve www'siz adres tek adrese yönlendirilir (301).
 */

function rbarut33_seo_ctx() {
    $name = get_bloginfo('name');
    $desc = trim((string) get_bloginfo('description'));
    $url = home_url('/');
    $title = '';
    $type = 'website';
    $image = '';
    $extra = array();
    if (is_singular()) {
        $post = get_queried_object();
        $url = get_permalink($post);
        $title = get_the_title($post);
        $d = has_excerpt($post) ? $post->post_excerpt : wp_strip_all_tags(strip_shortcodes($post->post_content));
        $desc = wp_trim_words(trim(preg_replace('/\s+/', ' ', $d)), 32, '…') ?: $desc;
        $type = is_singular('post') ? 'article' : 'website';
        if (has_post_thumbnail($post)) { $image = get_the_post_thumbnail_url($post, 'large'); }
        if ($type === 'article') {
            $extra = array('published' => get_post_time('c', true, $post), 'modified' => get_post_modified_time('c', true, $post), 'author' => get_the_author_meta('display_name', $post->post_author));
        }
    } elseif (is_category() || is_tag() || is_tax()) {
        $t = get_queried_object();
        $url = get_term_link($t);
        $title = single_term_title('', false);
        $td = trim(wp_strip_all_tags(term_description()));
        if ($td) { $desc = $td; }
    } elseif (is_author()) {
        $url = get_author_posts_url(get_queried_object_id());
        $title = get_the_author_meta('display_name', get_queried_object_id());
    } elseif (is_search()) {
        $title = 'Arama: ' . get_search_query();
    }
    if (!is_wp_error($url) && get_query_var('paged') > 1) { $url = get_pagenum_link((int) get_query_var('paged')); }
    if (!$title) { $title = $name; }
    if (!$desc) { $desc = $name . ' – oyun, teknoloji, yazılım ve daha fazlası hakkında konu anlatımları ve rehberler.'; }
    if (!$image) { $image = function_exists('rbarut33_icon_url') ? rbarut33_icon_url() : get_site_icon_url(512); }
    return array('name' => $name, 'desc' => $desc, 'url' => is_wp_error($url) ? home_url('/') : $url, 'title' => $title, 'type' => $type, 'image' => $image, 'extra' => $extra);
}

add_action('wp_head', function () { ob_start(); }, 0);
add_action('wp_head', function () {
    $out = ob_get_clean();
    echo $out; // phpcs:ignore WordPress.Security.EscapeOutput
    if (is_404() || is_feed() || is_robots() || is_embed()) { return; }
    $c = rbarut33_seo_ctx();
    $has = function ($needle) use ($out) { return stripos($out, $needle) !== false; };
    $e = 'esc_attr';
    if (!$has('<title')) { echo '<title>' . esc_html(is_front_page() ? $c['name'] : $c['title'] . ' – ' . $c['name']) . "</title>\n"; }
    if (!$has('name="description"') && !$has("name='description'")) { echo '<meta name="description" content="' . $e($c['desc']) . "\">\n"; }
    if (!$has('rel="canonical"') && !$has("rel='canonical'")) { echo '<link rel="canonical" href="' . esc_url($c['url']) . "\">\n"; }
    if (!$has('og:title')) {
        echo '<meta property="og:locale" content="tr_TR">' . "\n";
        echo '<meta property="og:type" content="' . $e($c['type']) . "\">\n";
        echo '<meta property="og:title" content="' . $e($c['title']) . "\">\n";
        echo '<meta property="og:description" content="' . $e($c['desc']) . "\">\n";
        echo '<meta property="og:url" content="' . esc_url($c['url']) . "\">\n";
        echo '<meta property="og:site_name" content="' . $e($c['name']) . "\">\n";
        if ($c['image']) { echo '<meta property="og:image" content="' . esc_url($c['image']) . "\">\n"; }
        if ($c['image']) { echo '<meta property="og:image:alt" content="' . $e($c['title']) . "\">\n"; }
        if ($c['type'] === 'article' && is_singular('post')) {
            $cats = get_the_category(get_queried_object_id());
            if ($cats) { echo '<meta property="article:section" content="' . $e($cats[0]->name) . "\">\n"; }
            foreach ((array) get_the_tags(get_queried_object_id()) as $tg) { if ($tg && !is_wp_error($tg)) { echo '<meta property="article:tag" content="' . $e($tg->name) . "\">\n"; } }
        }
        if ($c['type'] === 'article' && $c['extra']) {
            echo '<meta property="article:published_time" content="' . $e($c['extra']['published']) . "\">\n";
            echo '<meta property="article:modified_time" content="' . $e($c['extra']['modified']) . "\">\n";
        }
    }
    if (!$has('twitter:card')) {
        echo '<meta name="twitter:card" content="' . ($c['image'] && is_singular() ? 'summary_large_image' : 'summary') . "\">\n";
        echo '<meta name="twitter:title" content="' . $e($c['title']) . "\">\n";
        echo '<meta name="twitter:description" content="' . $e($c['desc']) . "\">\n";
        if ($c['image']) { echo '<meta name="twitter:image" content="' . esc_url($c['image']) . "\">\n"; }
    }
    if (!$has('application/ld+json')) {
        $logo = $c['image'];
        $graph = array();
        $graph[] = array('@type' => 'Organization', '@id' => home_url('/#org'), 'name' => $c['name'], 'url' => home_url('/'), 'logo' => $logo ? array('@type' => 'ImageObject', 'url' => $logo) : null);
        $graph[] = array('@type' => 'WebSite', '@id' => home_url('/#site'), 'url' => home_url('/'), 'name' => $c['name'], 'inLanguage' => 'tr-TR', 'publisher' => array('@id' => home_url('/#org')),
            'potentialAction' => array('@type' => 'SearchAction', 'target' => home_url('/?s={search_term_string}'), 'query-input' => 'required name=search_term_string'));
        if (is_singular('post')) {
            $rb_pid = get_queried_object_id(); $rb_cats = get_the_category($rb_pid);
            $bc = array(array('@type' => 'ListItem', 'position' => 1, 'name' => $c['name'], 'item' => home_url('/')));
            if ($rb_cats) { $bc[] = array('@type' => 'ListItem', 'position' => 2, 'name' => $rb_cats[0]->name, 'item' => get_category_link($rb_cats[0]->term_id)); }
            $bc[] = array('@type' => 'ListItem', 'position' => count($bc) + 1, 'name' => $c['title'], 'item' => $c['url']);
            $graph[] = array('@type' => 'BreadcrumbList', '@id' => $c['url'] . '#breadcrumb', 'itemListElement' => $bc);
            $rb_kw = wp_get_post_tags($rb_pid, array('fields' => 'names'));
            $graph[] = array_filter(array('@type' => 'BlogPosting', '@id' => $c['url'] . '#post', 'mainEntityOfPage' => $c['url'], 'headline' => $c['title'], 'description' => $c['desc'],
                'datePublished' => $c['extra']['published'], 'dateModified' => $c['extra']['modified'], 'inLanguage' => 'tr-TR',
                'author' => array('@type' => 'Person', 'name' => $c['extra']['author'], 'url' => get_author_posts_url((int) get_queried_object()->post_author)), 'publisher' => array('@id' => home_url('/#org')), 'image' => $c['image'] ?: null,
                'commentCount' => (int) get_comments_number($rb_pid), 'articleSection' => $rb_cats ? $rb_cats[0]->name : null, 'keywords' => $rb_kw ? implode(', ', $rb_kw) : null,
                'wordCount' => str_word_count(wp_strip_all_tags(get_post_field('post_content', $rb_pid)))));
        } else {
            $graph[] = array('@type' => 'WebPage', '@id' => $c['url'] . '#page', 'url' => $c['url'], 'name' => $c['title'], 'description' => $c['desc'], 'isPartOf' => array('@id' => home_url('/#site')), 'inLanguage' => 'tr-TR');
        }
        $graph = array_map(function ($g) { return array_filter($g, function ($v) { return $v !== null; }); }, $graph);
        echo '<script type="application/ld+json">' . wp_json_encode(array('@context' => 'https://schema.org', '@graph' => $graph), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "</script>\n";
    }
}, 9999);

/** www / www'siz adresleri tek adrese (Ayarlar > Genel'deki adres) yönlendir */
add_action('template_redirect', function () {
    if (is_admin() || (defined('DOING_AJAX') && DOING_AJAX) || empty($_SERVER['HTTP_HOST']) || (defined('WP_CLI') && WP_CLI)) { return; }
    $want = strtolower((string) wp_parse_url(home_url(), PHP_URL_HOST));
    $have = strtolower(preg_replace('/:\d+$/', '', $_SERVER['HTTP_HOST']));
    if ($want && $have !== $want && ($have === 'www.' . $want || 'www.' . $have === $want)) {
        wp_redirect(set_url_scheme(home_url(add_query_arg(array())), is_ssl() ? 'https' : 'http'), 301);
        exit;
    }
}, 0);

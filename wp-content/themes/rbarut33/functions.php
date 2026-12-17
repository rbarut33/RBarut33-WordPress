<?php
if (!defined('ABSPATH')) {
    exit;
}

function rbarut33_setup() {
    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
    add_theme_support('automatic-feed-links');
    add_theme_support('html5', array('search-form', 'gallery', 'caption', 'comment-list', 'comment-form'));
    add_theme_support('responsive-embeds');
    add_theme_support('custom-logo', array(
        'height'      => 78,
        'width'       => 412,
        'flex-height' => true,
        'flex-width'  => true,
    ));
}
add_action('after_setup_theme', 'rbarut33_setup');

function rbarut33_assets() {
    $version = wp_get_theme()->get('Version') . '.' . (int) @filemtime(get_template_directory() . '/style.css');
    $rb_css = rbarut33_asset_rel('style.css');
    wp_enqueue_style('rbarut33-style', $rb_css === 'style.css' ? get_stylesheet_uri() : get_template_directory_uri() . '/' . $rb_css, array(), $version);
    wp_enqueue_style('font-awesome', get_template_directory_uri() . '/ikonlar/fa.css', array(), $version);

    $previous = array();
    foreach (array('rb-main-1', 'rb-main-2', 'rb-main-3', 'rb-main-5', 'rb-reading-1', 'rb-reading-2', 'rb-reading-3') as $handle) {
        wp_enqueue_script($handle, get_template_directory_uri() . '/' . rbarut33_asset_rel('assets/js/' . $handle . '.js'), $previous, $version, true);
        $previous = array($handle);
    }
    wp_enqueue_script('rbarut33-consent', get_template_directory_uri() . '/' . rbarut33_asset_rel('assets/js/rb-consent.js'), array(), $version, true);
    wp_enqueue_script('rbarut33-wp-ui', get_template_directory_uri() . '/' . rbarut33_asset_rel('assets/js/rb-wp-ui.js'), $previous, $version, true);
    wp_enqueue_script('rbarut33-actions', get_template_directory_uri() . '/' . rbarut33_asset_rel('assets/js/rb-actions.js'), array(), $version, true);
    wp_enqueue_script('rbarut33-community', get_template_directory_uri() . '/' . rbarut33_asset_rel('assets/js/rb-community.js'), array('rbarut33-wp-ui'), $version, true);
    wp_localize_script('rbarut33-wp-ui', 'rbWpUi', array(
        'ajaxUrl' => admin_url('admin-ajax.php'),
        'spinner' => includes_url('images/spinner-2x.gif'),
        'swUrl' => rbarut33_pwa_url('sw'),
        'memberNonce' => wp_create_nonce('rb_member'),
        'reactNonce' => wp_create_nonce('rb_react'),
        'commentUrl' => site_url('/wp-comments-post.php'),
        'postId' => is_singular('post') ? get_the_ID() : 0,
        'mod' => current_user_can('moderate_comments'),
        'adm' => current_user_can('edit_others_posts'),
        'avatar' => get_avatar_url(0, array('size' => 96)),
        'likeNonce' => wp_create_nonce('rbarut33_like_nonce'),
        'restUrl' => esc_url_raw(rest_url('wp/v2/posts')),
        'siteIcon' => rbarut33_icon_url(),
    ));
}
add_action('wp_enqueue_scripts', 'rbarut33_assets');



/** Çerezi SameSite=Lax ile yazar (PHP 7.3+; eskisinde klasik imza) */
function rbarut33_set_cookie($name, $value, $expires) {
    $path = COOKIEPATH ?: '/';
    if (PHP_VERSION_ID >= 70300) {
        setcookie($name, $value, array('expires' => $expires, 'path' => $path, 'domain' => COOKIE_DOMAIN, 'secure' => is_ssl(), 'httponly' => true, 'samesite' => 'Lax'));
    } else {
        setcookie($name, $value, $expires, $path . '; samesite=Lax', COOKIE_DOMAIN, is_ssl(), true);
    }
}

function rbarut33_like_post() {
    check_ajax_referer('rbarut33_like_nonce', 'nonce');
    $post_id = isset($_POST['post_id']) ? absint($_POST['post_id']) : 0;
    $liked = !empty($_POST['liked']);
    if (!$post_id || get_post_type($post_id) !== 'post') {
        wp_send_json_error(array('message' => 'Geçersiz konu.'), 400);
    }
    $meta_key = '_rbarut33_likes';
    $count = max(0, (int) get_post_meta($post_id, $meta_key, true));
    $cookie = 'rb_like_' . $post_id;
    $already = isset($_COOKIE[$cookie]) && $_COOKIE[$cookie] === '1';
    if ($liked && !$already) {
        $count++;
        rbarut33_set_cookie($cookie, '1', time() + YEAR_IN_SECONDS);
    } elseif (!$liked && $already) {
        $count = max(0, $count - 1);
        rbarut33_set_cookie($cookie, '0', time() + YEAR_IN_SECONDS);
    }
    update_post_meta($post_id, $meta_key, $count);
    wp_send_json_success(array('count' => $count, 'liked' => $liked));
}
add_action('wp_ajax_rbarut33_like_post', 'rbarut33_like_post');
add_action('wp_ajax_nopriv_rbarut33_like_post', 'rbarut33_like_post');

function rbarut33_per_page($q) {
    if (!is_admin() && $q->is_main_query() && ($q->is_home() || $q->is_archive() || $q->is_search())) {
        $q->set('posts_per_page', 15);
    }
}
add_action('pre_get_posts', 'rbarut33_per_page');


/** Yorumlar: onaylananlar (+ yazarın kendi onay bekleyen yorumu), eskiden yeniye */
function rbarut33_get_comments($post_id) {
    $args = array('post_id' => $post_id, 'status' => current_user_can('moderate_comments') ? 'all' : 'approve', 'order' => 'ASC', 'orderby' => 'comment_date_gmt');
    $commenter = wp_get_current_commenter();
    if (is_user_logged_in()) {
        $args['include_unapproved'] = array(get_current_user_id());
    } elseif (!empty($commenter['comment_author_email'])) {
        $args['include_unapproved'] = array($commenter['comment_author_email']);
    }
    return get_comments($args);
}

/** Yorum ağacını Blogger yorum tasarımıyla (li.comment > avatar + .comment-block) yazar */
/* [alıntı=Ad]metin[/alıntı] kodunu alıntı kutusuna çevirir */
function rbarut33_alinti_html($html) {
    return preg_replace_callback('/\[alıntı=([^\]]{1,60})\](.*?)\[\/alıntı\]/su', function ($m) {
        return '<blockquote class="rb-alinti"><cite>' . esc_html($m[1]) . ' yazdı</cite>' . $m[2] . '</blockquote>';
    }, $html);
}

/* Yorumlar iki katmanlıdır: 1. katman ana yorumlar, 2. katman o yorumun altındaki tüm yanıtlar (yanıta yanıtlar dahil) tarih sırasıyla alt alta. */
function rbarut33_render_comments($comments, $parent = 0, $depth = 1, $tree = null, $list = null) {
    if ($tree === null) {
        $tree = array();
        foreach ($comments as $c) {
            $tree[(int) $c->comment_parent][] = $c;
        }
        $ids = array();
        foreach ($comments as $c) { $ids[(int) $c->comment_ID] = true; }
        // Üst yorumu görünmeyen yanıtlar en üstte gösterilir
        foreach ($tree as $p => $orphans) {
            if ($p && !isset($ids[$p])) {
                $tree[0] = array_merge(isset($tree[0]) ? $tree[0] : array(), $orphans);
            }
        }
    }
    $items = $list !== null ? $list : (isset($tree[$parent]) ? $tree[$parent] : array());
    if (empty($items)) {
        return '';
    }
    $tz_label = (wp_timezone_string() === 'Europe/Istanbul' || (int) get_option('gmt_offset') === 3) ? ' TSİ' : '';
    $out = '';
    foreach ($items as $c) {
        $id = (int) $c->comment_ID;
        $author = get_comment_author($c);
        $url = get_comment_author_url($c);
        $name_html = $url ? '<a href="' . esc_url($url) . '" rel="nofollow ugc noopener" target="_blank">' . esc_html($author) . '</a>' : esc_html($author);
        if ($c->user_id) { $name_html .= ' ' . rbarut33_stars_html($c->user_id); }
        $is_mod = current_user_can('moderate_comments');
        $avatar = get_avatar_url($c, array('size' => 96, 'default' => 'mystery'));
        $to_html = ''; $yanit_of = '';
        if ((int) $c->comment_parent && ($pc = get_comment($c->comment_parent))) {
            $snip = wp_trim_words(wp_strip_all_tags(get_comment_text($pc)), 12, '…');
            $yanit_of = '<blockquote class="rb-alinti rb-yanit-of"><cite>' . esc_html(get_comment_author($pc)) . ' yorumuna yanıt</cite>' . esc_html($snip) . '</blockquote>';
            $to_html = '<a class="rb-to" href="#comment-' . (int) $pc->comment_ID . '" data-to="' . (int) $pc->comment_ID . '" title="Yanıtladığı yoruma git"><i class="fa-solid fa-turn-up fa-rotate-270" aria-hidden="true"></i> ' . esc_html(get_comment_author($pc)) . '</a>';
        }
        $date = date_i18n('j F Y l H:i:s', strtotime($c->comment_date)) . $tz_label;
        $flat = array();
        if ($depth === 1 && !empty($tree[$id])) {
            $stack = array($id);
            while ($stack) {
                $cur = array_pop($stack);
                if (empty($tree[$cur])) { continue; }
                foreach ($tree[$cur] as $k) { $flat[] = $k; $stack[] = (int) $k->comment_ID; }
            }
            usort($flat, function ($a, $b) {
                $c = strcmp($a->comment_date_gmt, $b->comment_date_gmt);
                return $c !== 0 ? $c : ((int) $a->comment_ID - (int) $b->comment_ID);
            });
        }
        $open = comments_open($c->comment_post_ID);
        $reply = '';
        if ($depth === 1 && ($open || $flat)) {
            /* ana yorum: sol alttaki "Cevap" düğmesi konuşma balonunu açar; cevap varsa sayı başta */
            $reply = '<button type="button" class="rb-cv" data-id="' . $id . '" data-name="' . esc_attr($author) . '" aria-expanded="false"><i class="fa-solid fa-comment" aria-hidden="true"></i> ' . ($flat ? count($flat) . ' Cevap' : 'Cevap') . '</button>';
        } elseif ($depth > 1 && $open) {
            $reply = '<button type="button" class="rb-reply comment-reply" data-id="' . $id . '" data-name="' . esc_attr($author) . '"><i class="fa-solid fa-reply" aria-hidden="true"></i> Cevap</button>';
        }
        $out .= '<li class="comment" id="comment-' . $id . '">';
        $profile = $c->user_id ? get_author_posts_url((int) $c->user_id) : $url;
        /* isme tıklanınca yazar bölümüne git; görsele tıklanınca büyük görsel açılır (rb-community.js) */
        if ($c->user_id && $profile) {
            $name_html = '<a class="rb-name-link" href="' . esc_url($profile) . '" title="' . esc_attr($author) . ' yazar bölümü">' . esc_html($author) . '</a> ' . rbarut33_stars_html($c->user_id);
        }
        $zoom = get_avatar_url($c, array('size' => 512, 'default' => 'mystery'));
        $img = '<img class="comment-avatar-img" src="' . esc_url($avatar) . '" alt="' . esc_attr($author) . '" width="48" height="48" loading="lazy" decoding="async">';
        $out .= '<div class="avatar-image-container"><a class="rb-av-link rb-av-zoom" href="' . esc_url($zoom) . '" title="Fotoğrafı büyüt" data-zoom="' . esc_url($zoom) . '">' . $img . '</a></div>';
        $out .= '<div class="comment-block" id="div-comment-' . $id . '" data-cid="' . $id . '" data-pid="' . (int) $c->comment_post_ID . '" data-uid="' . (int) $c->user_id . '" data-name="' . esc_attr($author) . '">';
        $out .= $yanit_of . '<div class="comment-header"><cite class="user">' . $name_html . '</cite>' . $to_html . '<span class="datetime"><a href="#comment-' . $id . '"><span class="dt-l">' . esc_html($date) . '</span><span class="dt-s">' . esc_html(date_i18n('j M Y H:i', strtotime($c->comment_date))) . '</span></a></span></div>';
        $rb_txt_empty = (trim(str_replace("\u{200B}", '', wp_strip_all_tags((string) get_comment_text($c)))) === '');
        if (!$rb_txt_empty || $c->comment_approved === '0') {
          $out .= '<p class="comment-content">' . ($c->comment_approved === '0' ? '<em class="rb-pend">' . ($is_mod ? 'Onay bekliyor.' : 'Yorumunuz onay bekliyor.') . '</em><br>' : '') . rbarut33_alinti_html(wp_kses_post(nl2br(get_comment_text($c)))) . '</p>';
        }
        $out .= rbarut33_gif_html($id);
        $out .= rbarut33_react_html($id);
        $quote = '<button type="button" class="rb-quote"><i class="fa-solid fa-quote-left" aria-hidden="true"></i> Alıntıla</button>';
        $mod = '';
        if ($is_mod) {
            if ($c->comment_approved === '0') { $mod .= '<button type="button" class="rb-mod" data-a="approve"><i class="fa-solid fa-check" aria-hidden="true"></i> Onayla</button>'; }
            $mod .= '<button type="button" class="rb-mod" data-a="edit"><i class="fa-solid fa-pen" aria-hidden="true"></i> Düzenle</button><button type="button" class="rb-mod" data-a="spam"><i class="fa-solid fa-ban" aria-hidden="true"></i> Spam</button><button type="button" class="rb-mod rb-mod-del" data-a="trash"><i class="fa-solid fa-trash" aria-hidden="true"></i> Sil</button>';
            if ($c->user_id && current_user_can('edit_others_posts')) { $mod .= '<button type="button" class="rb-warn" data-kind="comment" data-ref="' . $id . '" data-uid="' . (int) $c->user_id . '" data-name="' . esc_attr($author) . '"><i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i> Uyar</button>'; }
        }
        $out .= '<div class="comment-actions">' . $reply . $quote . '<button type="button" class="cmt-copy-link" data-url="' . esc_url(get_comment_link($c)) . '"><i class="fa-solid fa-link" aria-hidden="true"></i> Kopyala</button>' . $mod . rbarut33_gif_own_html($c) . '</div>';
        $out .= '</div>';
        if ($depth === 1 && ($flat || $open)) {
            $out .= '<div class="comment-replies rb-bal" data-for="' . $id . '" hidden><i class="rb-bal-ptr" aria-hidden="true"></i><div class="rb-bal-head"><b><i class="fa-solid fa-comment" aria-hidden="true"></i> <span class="rb-bal-n">' . ($flat ? count($flat) . ' Cevap' : 'Cevap') . '</span></b><button type="button" class="rb-bal-x" aria-label="Kapat">×</button></div><ol class="thread-chrome">' . rbarut33_render_comments($comments, $id, 2, $tree, $flat) . '</ol><div class="rb-bal-form"></div></div>';
        }
        $out .= '</li>';
    }
    return $out;
}


require_once get_template_directory() . '/inc/security.php';
require_once get_template_directory() . '/inc/author.php';
require_once get_template_directory() . '/inc/pwa.php';
require_once get_template_directory() . '/inc/member.php';
require_once get_template_directory() . '/inc/levels.php';
require_once get_template_directory() . '/inc/community.php';
require_once get_template_directory() . '/inc/worker.php';
require_once get_template_directory() . '/inc/consent.php';
require_once get_template_directory() . '/inc/menulinks.php';
require_once get_template_directory() . '/inc/subscribe.php';
require_once get_template_directory() . '/inc/head-tags.php';
require_once get_template_directory() . '/inc/seo.php';
require_once get_template_directory() . '/inc/perf-seo.php';
require_once get_template_directory() . '/inc/shortcodes.php';
require_once get_template_directory() . '/inc/blogger-feed.php';
// Bakım modu WordPress mu-plugin sisteminden yüklenir.
require_once get_template_directory() . '/inc/search.php';
require_once get_template_directory() . '/inc/image-fit.php';
require_once get_template_directory() . '/inc/pages.php';
// Eski adres yönlendirmesi WordPress mu-plugin sisteminden yüklenir.
// 404 ve hata ekranı WordPress mu-plugin sisteminden yüklenir; tema içinde tekrar yüklenmez.
require_once get_template_directory() . '/inc/welcome.php';
require_once get_template_directory() . '/inc/reactions.php';
require_once get_template_directory() . '/inc/gif.php';
require_once get_template_directory() . '/inc/about-portfolio.php';
require_once get_template_directory() . '/inc/social-feed.php';

/* Sürüm bilgisini sayfa kaynağından ve RSS'ten kaldır */
remove_action('wp_head', 'wp_generator');
add_filter('the_generator', '__return_empty_string');
remove_action('wp_head', 'wlwmanifest_link');
remove_action('wp_head', 'rsd_link');


/** Paylaş menüsünün tam listesi (Blogger temasındaki gibi 14 seçenek); tek yerden, tüm şablonlarda aynı */
function rbarut33_share_buttons($url, $title, $img = '') {
    $ue = rawurlencode($url); $te = rawurlencode($title);
    $U = '&utm_source=rbarut33&utm_medium=social&utm_campaign=share';
    $b = function ($c, $href, $t, $ic, $x = '') { return '<a class="social-button ' . $c . '" ' . $x . ' href="' . $href . '" title="' . esc_attr($t) . '">' . $ic . '</a>'; };
    $su = function ($u) { return 'data-surl="' . esc_attr($u) . '"'; };
    $o  = $b('email', esc_attr('mailto:?subject=' . $title . '&body=' . $url), 'E-posta ile Gönder', '<i class="fas fa-envelope"></i>');
    $o .= $b('pocket', '#', "Pocket'a Kaydet", '<i class="fab fa-get-pocket"></i>', $su('https://getpocket.com/save?url=' . $ue . '&title=' . $te . $U));
    $o .= $b('reddit', '#', "Reddit'te Paylaş", '<i class="fab fa-reddit-alien"></i>', $su('https://www.reddit.com/submit?url=' . $ue . '&title=' . $te . $U));
    $o .= $b('linkedin', '#', "LinkedIn'de Paylaş", '<i class="fab fa-linkedin-in"></i>', $su('https://www.linkedin.com/shareArticle?mini=true&url=' . $ue . '&title=' . $te . $U));
    $o .= $b('pinterest', '#', "Pinterest'te Paylaş", '<i class="fab fa-pinterest"></i>', $su('https://www.pinterest.com/pin/create/button/?url=' . $ue . '&media=' . rawurlencode($img) . '&description=' . $te . $U));
    $o .= $b('telegram', '#', "Telegram'da Paylaş", '<i class="fab fa-telegram"></i>', $su('https://t.me/share/url?url=' . $ue . '&text=' . $te . ' — RBarut33' . $U));
    $o .= $b('facebook', '#', "Facebook'ta Paylaş", '<i class="fab fa-facebook-f"></i>', $su('https://www.facebook.com/sharer/sharer.php?u=' . $ue . $U));
    $o .= $b('x', '#', "X'te Paylaş", '<i class="fab fa-x-twitter"></i>', $su('https://twitter.com/intent/tweet?url=' . $ue . '&text=' . $te . ' via @RBarut33' . $U));
    $o .= $b('bluesky', '#', "Bluesky'de Paylaş", '<svg style="width:14px;height:14px;fill:currentColor;display:block;" viewBox="0 0 568 501" xmlns="http://www.w3.org/2000/svg"><path d="M123.121 33.664C188.241 82.553 258.281 181.68 284 234.873c25.719-53.192 95.759-152.32 160.879-201.209C491.866-1.611 568-28.906 568 57.947c0 17.346-9.945 145.713-15.778 166.555-20.275 72.453-94.155 90.933-159.875 79.748C507.222 323.8 536.444 372.6 473.333 415.5c-116 74.1-166.667-18.556-180-57.667-13.333 39.111-64 131.767-180 57.667C50.222 372.6 79.444 323.8 175.653 304.25 109.933 315.435 36.053 296.955 15.778 224.502 9.945 203.66 0 75.293 0 57.947 0-28.906 76.134-1.611 123.121 33.664z"/></svg>', $su('https://bsky.app/intent/compose?text=' . $te . ' — ' . $ue));
    $o .= $b('whatsapp', '#', "WhatsApp'ta Paylaş", '<i class="fab fa-whatsapp"></i>', $su('https://api.whatsapp.com/send?text=' . $te . ' — ' . $ue . $U));
    $o .= $b('copy-link', '#', 'Bağlantıyı Kopyala', '<i class="fas fa-copy"></i>', 'data-url="' . esc_url($url) . '"');
    $o .= $b('print-post', '#', 'PDF Olarak Kaydet / Yazdır', '<svg style="width:21px;height:21px;display:block;" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path style="fill:currentColor" d="M5 1h9l6 6v15a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V2a1 1 0 0 1 1-1z"/><path style="fill:#FAF3E0;opacity:.55" d="M14 1l6 6h-5a1 1 0 0 1-1-1z"/><text x="12" y="18" text-anchor="middle" style="fill:#FAF3E0;font:900 7.6px Arial,Helvetica,sans-serif">PDF</text></svg>');
    $o .= $b('qr-post', '#', 'QR Kod', '<i class="fas fa-qrcode"></i>');
    $o .= $b('native-share', '#', 'Uygulamalarla Paylaş', '<i class="fas fa-circle-nodes"></i>', 'data-title="' . esc_attr($title) . '" data-url="' . esc_url($url) . '"');
    return $o;
}

/** Ana sayfa yorum paneli: yazının yorum listesi + yorum formu (site içi) */
function rbarut33_cm_ajax() {
    $pid = isset($_REQUEST['id']) ? (int) $_REQUEST['id'] : 0;
    $p = $pid ? get_post($pid) : null;
    if (!$p || $p->post_status !== 'publish' || post_password_required($p)) {
        wp_send_json_error(array('m' => 'Yazı bulunamadı.'));
    }
    $cs = rbarut33_get_comments($pid);
    $list = $cs ? '<ol class="comment-thread">' . rbarut33_render_comments($cs) . '</ol>' : '';
    $open = comments_open($pid);
    $cm = wp_get_current_commenter();
    wp_send_json_success(array('list' => $list, 'n' => count($cs), 'open' => (bool) $open, 'url' => get_permalink($pid),
        'me' => array('in' => is_user_logged_in(), 'name' => is_user_logged_in() ? wp_get_current_user()->display_name : $cm['comment_author'], 'email' => $cm['comment_author_email'])));
}
/** Ana sayfa kartından yorum yazma: WordPress'in kendi yorum işleyicisi (denetimler, spam, onay) kullanılır */
function rbarut33_cm_post() {
    $pid = isset($_POST['comment_post_ID']) ? (int) $_POST['comment_post_ID'] : 0;
    $p = $pid ? get_post($pid) : null;
    if (!$p || $p->post_status !== 'publish' || post_password_required($p) || !comments_open($pid)) {
        wp_send_json_error(array('m' => 'Bu konuda yorumlar kapalı.'));
    }
    $c = wp_handle_comment_submission(wp_unslash($_POST));
    if (is_wp_error($c)) { wp_send_json_error(array('m' => wp_strip_all_tags($c->get_error_message()))); }
    $user = wp_get_current_user();
    do_action('set_comment_cookies', $c, $user, !empty($_POST['wp-comment-cookies-consent']));
    $cs = rbarut33_get_comments($pid);
    $list = $cs ? '<ol class="comment-thread">' . rbarut33_render_comments($cs) . '</ol>' : '';
    wp_send_json_success(array('list' => $list, 'n' => count($cs), 'ok' => (string) $c->comment_approved === '1'));
}
add_action('wp_ajax_rbarut33_cm_post', 'rbarut33_cm_post');
add_action('wp_ajax_nopriv_rbarut33_cm_post', 'rbarut33_cm_post');
add_action('wp_ajax_rbarut33_cm', 'rbarut33_cm_ajax');
add_action('wp_ajax_nopriv_rbarut33_cm', 'rbarut33_cm_ajax');

/* Action Scheduler "gecikmiş eylem" uyarısı: ücretsiz hostingde arka plan işleri geç çalıştığı için yalnızca çok fazla birikince göster */
add_filter('action_scheduler_pastdue_actions_min', function () { return 1000; });

/** Jetpack "İlgili" (Related Posts) kutusu temada gösterilmez: hem istek düzeyinde kapatılır hem içerik filtresi kaldırılır */
add_filter('jetpack_relatedposts_filter_enabled_for_request', '__return_false');
add_action('wp', function () {
    if (class_exists('Jetpack_RelatedPosts')) {
        $rb_jprp = Jetpack_RelatedPosts::init();
        remove_filter('the_content', array($rb_jprp, 'filter_add_target_to_dom'), 40);
    }
}, 20);

/* Yönetim paneli balonu: WordPress'in kendi yönetim simgeleri (dashicons, aynı site) */
add_action('wp_enqueue_scripts', function () {
    if (is_user_logged_in() && current_user_can('edit_others_posts')) {
        wp_enqueue_style('dashicons');
    }
}, 30);

/* v1.224: yorum formu — misafir alanları sadeleşir (web sitesi alanı yok: bağlantılar zaten kaldırılıyor), otomatik doldurma ve yer tutucu eklenir */
add_filter('comment_form_default_fields', function ($f) {
    unset($f['url']);
    if (isset($f['author'])) {
        $f['author'] = '<p class="comment-form-author"><label for="author">Adınız <span class="required">*</span></label><input id="author" name="author" type="text" value="' . esc_attr(wp_get_current_commenter()['comment_author']) . '" size="30" maxlength="245" autocomplete="name" placeholder="Adınız" required="required" /></p>';
    }
    if (isset($f['email'])) {
        $f['email'] = '<p class="comment-form-email"><label for="email">E-posta (yayımlanmaz) <span class="required">*</span></label><input id="email" name="email" type="email" value="' . esc_attr(wp_get_current_commenter()['comment_author_email']) . '" size="30" maxlength="100" autocomplete="email" placeholder="E-posta" required="required" /></p>';
    }
    return $f;
});

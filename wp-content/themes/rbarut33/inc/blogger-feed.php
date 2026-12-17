<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Blogger'ın /feeds/... JSON adreslerini WordPress verisiyle yanıtlar.
 * Okuma listesi, yorumlar, popüler yazılar ve yazar fotoğrafı bu adresleri kullanır.
 *  - /feeds/posts/summary?alt=json&max-results=N&start-index=S
 *  - /feeds/posts/default?alt=json
 *  - /feeds/posts/default/{ID}?alt=json
 *  - /feeds/{ID}/comments/default?alt=json
 */
function rbarut33_feed_route() {
    $path = wp_parse_url(isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '/', PHP_URL_PATH);
    if (!is_string($path) || strpos($path, '/feeds/') !== 0) {
        return;
    }
    $rest = trim(substr($path, strlen('/feeds/')), '/');
    $max = isset($_GET['max-results']) ? max(1, min(150, (int) $_GET['max-results'])) : 25;
    $start = isset($_GET['start-index']) ? max(1, (int) $_GET['start-index']) : 1;

    if ($rest === 'posts/summary' || $rest === 'posts/default') {
        rbarut33_feed_send(rbarut33_feed_posts($max, $start));
    }
    if (preg_match('#^posts/default/(\d+)$#', $rest, $m)) {
        rbarut33_feed_send(rbarut33_feed_post_one((int) $m[1]));
    }
    if (preg_match('#^(\d+)/comments/default$#', $rest, $m)) {
        rbarut33_feed_send(rbarut33_feed_comments((int) $m[1], $max));
    }
    rbarut33_feed_send(array('feed' => array('entry' => array())));
}
add_action('template_redirect', 'rbarut33_feed_route', 0);

function rbarut33_feed_send($data) {
    nocache_headers();
    header('Content-Type: application/json; charset=utf-8');
    echo wp_json_encode($data);
    exit;
}

function rbarut33_feed_entry($post) {
    $author_email = get_the_author_meta('user_email', $post->post_author);
    $cats = array();
    $seen = array();
    foreach (get_the_category($post->ID) as $c) {
        if (isset($seen[$c->name])) { continue; }
        $seen[$c->name] = true;
        $cats[] = array('term' => $c->name, 'href' => get_category_link($c->term_id));
    }
    $post_tags = get_the_tags($post->ID);
    if ($post_tags) {
        foreach ($post_tags as $t) {
            if (isset($seen[$t->name])) { continue; }
            $seen[$t->name] = true;
            $cats[] = array('term' => $t->name, 'href' => get_tag_link($t->term_id));
        }
    }
    $thumb = get_the_post_thumbnail_url($post->ID, 'medium');
    return array(
        'id'          => array('$t' => 'tag:rbarut33.post-' . $post->ID),
        'title'       => array('$t' => get_the_title($post)),
        'summary'     => array('$t' => wp_strip_all_tags(get_the_excerpt($post))),
        'published'   => array('$t' => mysql2date('c', $post->post_date_gmt, false)),
        'link'        => array(array('rel' => 'alternate', 'href' => get_permalink($post))),
        'category'    => $cats,
        'thr$total'   => array('$t' => (int) get_comments_number($post->ID)),
        'media$thumbnail' => $thumb ? array('url' => $thumb) : null,
        'author'      => array(array(
            'name'     => array('$t' => get_the_author_meta('display_name', $post->post_author)),
            'uri'      => array('$t' => get_author_posts_url($post->post_author)),
            'gd$image' => array('src' => $author_email ? get_avatar_url($author_email, array('size' => 96)) : ''),
        )),
    );
}

function rbarut33_feed_posts($max, $start) {
    $q = new WP_Query(array(
        'post_type'           => 'post',
        'post_status'         => 'publish',
        'posts_per_page'      => $max,
        'offset'              => $start - 1,
        'orderby'             => 'date',
        'order'               => 'DESC',
        'ignore_sticky_posts' => true,
        'no_found_rows'       => false,
    ));
    $entries = array();
    foreach ($q->posts as $p) {
        $entries[] = rbarut33_feed_entry($p);
    }
    return array('feed' => array(
        'openSearch$totalResults' => array('$t' => (int) $q->found_posts),
        'entry' => $entries,
    ));
}

function rbarut33_feed_post_one($id) {
    $p = get_post($id);
    if (!$p || $p->post_status !== 'publish') {
        return array('entry' => null, 'feed' => array('entry' => array()));
    }
    $e = rbarut33_feed_entry($p);
    return array('entry' => $e, 'feed' => array('entry' => array($e)));
}

function rbarut33_feed_comments($post_id, $max) {
    $comments = get_comments(array(
        'post_id' => $post_id,
        'status'  => 'approve',
        'orderby' => 'comment_date_gmt',
        'order'   => 'ASC',
        'number'  => $max,
    ));
    $permalink = get_permalink($post_id);
    $entries = array();
    foreach ($comments as $c) {
        $parent_href = $c->comment_parent ? $permalink . '#c' . (int) $c->comment_parent : $permalink;
        $entries[] = array(
            'id'        => array('$t' => 'tag:rbarut33.comment-' . $c->comment_ID),
            'author'    => array(array(
                'name'     => array('$t' => $c->comment_author),
                'uri'      => array('$t' => $c->comment_author_url),
                'gd$image' => array('src' => get_avatar_url($c->comment_author_email, array('size' => 96))),
            )),
            'content'   => array('$t' => $c->comment_content),
            'published' => array('$t' => mysql2date('c', $c->comment_date_gmt, false)),
            'link'      => array(array('rel' => 'related', 'href' => $parent_href)),
        );
    }
    return array('feed' => array('entry' => $entries));
}

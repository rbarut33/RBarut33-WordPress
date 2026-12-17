<?php
/**
 * RBarut33 WordPress site kimliği.
 * Logoyu temadan bağımsız olarak WordPress uploads alanına taşır
 * ve WordPress'in Özel Logo ayarına tanımlar.
 */
if (!defined('ABSPATH')) {
    exit;
}

function rbarut33_register_site_logo() {
    $uploads = wp_upload_dir();
    if (!empty($uploads['error'])) {
        return;
    }

    $filename = 'rbarut33-logo.png';
    $target = trailingslashit($uploads['path']) . $filename;
    $url = trailingslashit($uploads['url']) . $filename;
    $source = get_template_directory() . '/assets/img/logo.png';

    if (!file_exists($target) && file_exists($source)) {
        wp_mkdir_p(dirname($target));
        @copy($source, $target);
    }

    if (!file_exists($target)) {
        return;
    }

    $existing = get_posts(array(
        'post_type' => 'attachment',
        'post_status' => 'inherit',
        'posts_per_page' => 1,
        'meta_key' => '_rbarut33_site_logo',
        'meta_value' => '1',
        'fields' => 'ids',
    ));

    if ($existing) {
        $attachment_id = (int) $existing[0];
    } else {
        require_once ABSPATH . 'wp-admin/includes/image.php';
        $filetype = wp_check_filetype($filename, null);
        $attachment_id = wp_insert_attachment(array(
            'post_mime_type' => $filetype['type'] ?: 'image/png',
            'post_title' => 'RBarut33 Logo',
            'post_content' => '',
            'post_status' => 'inherit',
            'guid' => $url,
        ), $target);

        if (is_wp_error($attachment_id)) {
            return;
        }

        $metadata = wp_generate_attachment_metadata($attachment_id, $target);
        if ($metadata) {
            wp_update_attachment_metadata($attachment_id, $metadata);
        }
        update_post_meta($attachment_id, '_rbarut33_site_logo', '1');
    }

    $theme = wp_get_theme();
    if ($theme && $theme->exists()) {
        set_theme_mod('custom_logo', $attachment_id);
    }

    update_option('rbarut33_site_logo_url', wp_get_attachment_url($attachment_id));
}
add_action('after_setup_theme', 'rbarut33_register_site_logo', 20);
add_action('after_switch_theme', 'rbarut33_register_site_logo', 20);

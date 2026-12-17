<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Uygulama olarak yükleme (PWA): gerçek manifest dosyası ve servis çalışanı.
 * Manifest ve servis çalışanı site adresinden sunulur; böylece Chrome telefonda "uygulamayı yükle" (WebAPK),
 * bilgisayarda "uygulamayı yükle" seçeneğini sunar, kısayol olarak eklemez.
 */
function rbarut33_pwa_url($what) {
    /* Bazı ücretsiz hostingler (ör. InfinityFree) servis çalışanı isteğine bot doğrulama sayfası (text/html) döndürür.
       Ana klasörde gerçek bir sw.js dosyası varsa o kullanılır; yoksa eski PHP adresi kullanılır. */
    if ($what === 'sw' && defined('ABSPATH') && file_exists(ABSPATH . 'sw.js')) {
        return home_url('/sw.js');
    }
    return home_url('/?rb_pwa=' . $what);
}

add_action('template_redirect', function () {
    if (empty($_GET['rb_pwa'])) {
        return;
    }
    $what = sanitize_key($_GET['rb_pwa']);
    nocache_headers();
    if ($what === 'manifest') {
        $img  = get_template_directory_uri() . '/assets/img/';
        $name = wp_specialchars_decode(get_bloginfo('name'), ENT_QUOTES);
        $m = array(
            'id'               => home_url('/'),
            'name'             => $name,
            'short_name'       => mb_substr($name, 0, 12, 'UTF-8'),
            'description'      => wp_specialchars_decode(get_bloginfo('description'), ENT_QUOTES),
            'start_url'        => home_url('/'),
            'scope'            => home_url('/'),
            'display'          => 'standalone',
            'orientation'      => 'any',
            'lang'             => 'tr',
            'background_color' => '#d9b78c',
            'theme_color'      => '#d9b78c',
            'prefer_related_applications' => false,
            'related_applications' => array(array('platform' => 'webapp', 'url' => rbarut33_pwa_url('manifest'))),
            'icons'            => array(
                array('src' => $img . 'icon-192.png', 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any'),
                array('src' => $img . 'icon.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any'),
                array('src' => $img . 'icon.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable'),
            ),
        );
        header('Content-Type: application/manifest+json; charset=utf-8');
        echo wp_json_encode($m, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        exit;
    }
    if ($what === 'sw') {
        header('Content-Type: application/javascript; charset=utf-8');
        header('Service-Worker-Allowed: /');
        echo "self.addEventListener('install',function(){self.skipWaiting();});\n"
           . "self.addEventListener('activate',function(e){e.waitUntil(self.clients.claim());});\n"
           . "self.addEventListener('fetch',function(){});\n"
           . "self.addEventListener('notificationclick',function(e){e.notification.close();var u=(e.notification.data&&e.notification.data.url)||'/';e.waitUntil(self.clients.matchAll({type:'window'}).then(function(cs){for(var i=0;i<cs.length;i++){if('focus' in cs[i]){cs[i].navigate(u);return cs[i].focus();}}return self.clients.openWindow(u);}));});\n";
        exit;
    }
}, 0);

add_action('wp_head', function () {
    echo '<link rel="manifest" href="' . esc_url(rbarut33_pwa_url('manifest')) . '">' . "\n";
}, 2);

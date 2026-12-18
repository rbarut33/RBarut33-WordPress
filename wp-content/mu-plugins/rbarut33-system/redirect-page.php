<?php
if (!defined('ABSPATH')) { exit; }

/**
 * RBarut33 otomatik yönlendirme ekranı.
 * Görsel düzen, kullanıcının sağladığı rbarut33-otomatik-yonlendirme.html tasarımından uyarlanmıştır.
 */
function rbarut33_redirect_page() {
    $preview = isset($_GET['rbtest']) && $_GET['rbtest'] === 'yonlendirme' && current_user_can('manage_options');
    $redirect_enabled = function_exists('rbarut33_feature_enabled')
        ? rbarut33_feature_enabled(get_option('rbmu_yon_acik', false))
        : in_array(strtolower(trim((string) get_option('rbmu_yon_acik', false))), array('1', 'true', 'yes', 'on'), true);
    if ((!$redirect_enabled && !$preview) || is_admin() || (current_user_can('edit_posts') && !$preview) || is_customize_preview()) return;
    if ((function_exists('wp_doing_ajax') && wp_doing_ajax()) || (function_exists('wp_doing_cron') && wp_doing_cron()) || (defined('REST_REQUEST') && REST_REQUEST)) return;
    if (is_feed() || is_trackback()) return;

    $base = untrailingslashit((string) get_option('rbmu_yon_adres', 'https://rbarut33.wordpress.com'));
    $host = strtolower(preg_replace('/^www\\./i', '', rtrim((string) wp_parse_url($base, PHP_URL_HOST), '.')));
    $current_host = strtolower(preg_replace('/^www\\./i', '', rtrim((string) wp_parse_url(home_url(), PHP_URL_HOST), '.')));
    if (!$host || $host === $current_host) return;

    $request_path = (string) wp_parse_url(isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '/', PHP_URL_PATH);
    $path = '/' . ltrim($request_path, '/');
    $base_path = untrailingslashit((string) wp_parse_url(home_url('/'), PHP_URL_PATH));
    if ($base_path && strpos($path, $base_path . '/') === 0) $path = substr($path, strlen($base_path));

    $target = $base . '/';
    $title = '';
    $page_map = array('bagis' => 'destek', 'bagis-yap' => 'destek', 'destek-ol' => 'destek');
    if (preg_match('~^/(\d{4})/(?:[^/]+/)*([^/]+?)\.html/?$~u', $path, $match)) {
        $slug = sanitize_title($match[2]);
        $heading = isset($_GET['baslik']) ? sanitize_text_field(wp_unslash($_GET['baslik'])) : '';
        if ($heading !== '') $slug = sanitize_title($heading);
        $target = $base . '/' . $match[1] . '/' . $slug . '/';
        $title = $heading;
    } elseif (preg_match('~^/p/([^/]+?)(?:\.html)?/?$~u', $path, $match)) {
        $slug = sanitize_title($match[1]);
        $target = $base . '/' . (isset($page_map[$slug]) ? $page_map[$slug] : $slug) . '/';
    } elseif ($path !== '/') {
        $target = $base . $path;
    }

    $source_host = preg_replace('/^www\./i', '', (string) wp_parse_url(home_url(), PHP_URL_HOST));
    $go = add_query_arg('kaynak', rawurlencode($source_host ?: 'RBarut33'), $target);
    $heading = (string)get_option('rb_yon_baslik', 'Yeni adresimize taşındık!');
    $message = (string)get_option('rb_yon_mesaj', 'Web sitemiz yeni adresine taşınmıştır. Birazdan yeni sitemize aktarılacaksınız.');
    if ($title !== '') $heading = $title;
    $logo = function_exists('rbarut33_logo_url') ? rbarut33_logo_url() : '';
    status_header(200);
    nocache_headers();
    rbarut33_custom_page_render('redirect', array(
        'TITLE' => esc_html($heading),
        'MESSAGE' => esc_html($message),
        'LOGO_URL' => esc_url($logo),
        'TARGET_URL' => esc_url($go),
        'COUNTDOWN' => '3',
        'YEAR' => esc_html(wp_date('Y')),
        'SOCIAL_LINKS' => rbarut33_contacts_html('redirect'),
        'PREVIEW' => $preview,
    ));
    $social_html = rbarut33_contacts_html('redirect');
    ?><!doctype html>
<html lang="tr"><head><meta charset="<?php bloginfo('charset'); ?>"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="theme-color" content="#800020"><meta name="robots" content="noindex,nofollow"><meta name="description" content="RBarut33 yeni adresine taşındı."><title>RBarut33 Yeni Adresine Taşındı</title><?php if (!$preview) : ?><meta http-equiv="refresh" content="3;url=<?php echo esc_attr($go); ?>"><?php endif; ?>
<style>
html,body{margin:0;padding:0;min-height:100%;background:#FAF3E0}body{font-family:"Times New Roman",Times,serif;color:#1f1f1f;overflow-x:hidden}
#rb-redirect-screen{position:fixed;inset:0;z-index:9999999;overflow:auto;box-sizing:border-box;border-left:10px solid #800020;background:#FAF3E0;animation:rbFade .4s ease both}
#rb-wrap{box-sizing:border-box;width:100%;min-height:100vh;display:flex;flex-direction:column;background-color:#FAF3E0;background-image:linear-gradient(rgba(168,162,158,.7) 1px,transparent 1px);background-size:100% 32px;background-position:0 -1px}
#rb-head{flex:0 0 auto;box-sizing:border-box;min-height:128px;display:flex;align-items:flex-end;justify-content:center;padding:12px 16px;background:#FAF3E0;border-bottom:2px solid #800020}
#rb-redirect-logo{display:block;height:auto;width:auto;max-width:min(320px,calc(100vw - 60px));max-height:100px;object-fit:contain}
#rb-frame{flex:0 0 auto;padding:32px 16px 0}#rb-page{width:100%;max-width:760px;margin:0 auto;text-align:center;line-height:32px;animation:rbUp .5s ease both}
#rb-redirect-title{margin:0 0 32px;padding:16px;border-radius:12px;font-size:clamp(1.3rem,4.6vw,1.8rem);font-weight:bold;line-height:32px;color:#800020;background:linear-gradient(90deg,rgba(0,100,0,.1),rgba(128,0,32,.1));border-left:3px solid #006400;border-right:3px solid #800020;overflow-wrap:anywhere}
#rb-redirect-message{margin:0;color:#1f1f1f;font-size:19px;line-height:32px;white-space:pre-line}
#rb-redirect-ring{position:relative;width:128px;height:128px;margin:16px auto}#rb-redirect-ring svg{width:100%;height:100%;transform:rotate(-90deg)}
#rb-redirect-ring .rb-track{fill:none;stroke:rgba(128,0,32,.14);stroke-width:7}#rb-redirect-ring .rb-bar{fill:none;stroke:#800020;stroke-width:7;stroke-linecap:round;stroke-dasharray:326.7;stroke-dashoffset:326.7;animation:rbRing 3s linear forwards}
#rb-redirect-num{position:absolute;inset:0;display:flex;align-items:center;justify-content:center;color:#800020;font-size:64px;font-weight:bold;line-height:1}
#rb-redirect-count{margin:0;color:#006400;font-size:17px;font-weight:bold;line-height:32px}
#rb-redirect-target{margin:0;line-height:32px}#rb-redirect-target span,#rb-redirect-target b{display:block;line-height:32px;overflow-wrap:anywhere}
#rb-target-label{font-size:16px}#rb-target-name{color:#003366;font-size:17px;word-break:break-all}
#rb-btns{min-height:64px;margin:0;display:flex;align-items:center;justify-content:center}
#rb-redirect-link{position:relative;display:inline-flex;align-items:center;justify-content:center;gap:8px;min-height:42px;padding:0 38px;border-radius:999px;overflow:hidden;z-index:1;color:#fff;font-family:"Times New Roman",Times,serif;font-size:18px;font-weight:bold;line-height:1;text-decoration:none;background:linear-gradient(to right,transparent,rgba(128,0,32,.3) 8%,#800020 15% 85%,rgba(128,0,32,.3) 92%,transparent);transition:transform .3s ease}
#rb-redirect-link:before{content:'';position:absolute;inset:0 10%;z-index:-1;background:linear-gradient(to right,rgba(0,100,0,.3),#006400,rgba(0,100,0,.3));transform:scale(0);transition:transform .4s ease}
#rb-redirect-link:hover:before{transform:scale(1.5)}#rb-redirect-link:hover{transform:scale(1.04);color:#fff}#rb-redirect-link:visited{color:#fff}
#rb-redirect-link svg{width:20px;height:20px;fill:#fff}
#rb-redirect-regards{margin:0;font-size:16px;line-height:32px}#rb-redirect-regards b{display:block;color:#800020;letter-spacing:.06em;line-height:32px}
#rb-contacts{display:flex;flex-wrap:wrap;gap:12px;justify-content:center;margin:12px 0 18px}#rb-contacts a{color:#800020;text-decoration:underline;text-underline-offset:3px;font-weight:bold;display:inline-flex;align-items:center;padding:7px 12px;border:1px solid rgba(128,0,32,.2);border-radius:999px;background:rgba(255,255,255,.45)}#rb-foot{margin-top:auto;box-sizing:border-box;width:100%;padding:0 16px;text-align:center;font-size:13px;line-height:32px}#rb-foot a{color:#800020;text-decoration:underline}#rb-foot a:hover{color:#006400}
@keyframes rbFade{from{opacity:0}to{opacity:1}}@keyframes rbUp{from{opacity:0;transform:translateY(14px)}to{opacity:1;transform:none}}@keyframes rbRing{to{stroke-dashoffset:0}}
@media(prefers-reduced-motion:reduce){#rb-redirect-screen,#rb-page{animation:none}#rb-redirect-ring .rb-bar{animation:none;stroke-dashoffset:0}}
@media(max-width:600px){#rb-frame{padding:22px 12px 0}#rb-redirect-title{margin-bottom:20px;padding:12px;font-size:1.3rem}#rb-redirect-message{font-size:17px;line-height:28px}#rb-redirect-link{padding:0 22px;font-size:16px}}
</style></head><body><div id="rb-redirect-screen" role="alertdialog" aria-live="polite"><div id="rb-wrap">
<header id="rb-head"><?php if ($logo) : ?><img alt="RBarut33 logosu" id="rb-redirect-logo" src="<?php echo esc_url($logo); ?>"><?php endif; ?></header>
<main id="rb-frame"><div id="rb-page"><h1 id="rb-redirect-title"><?php echo esc_html($heading); ?></h1>
<p id="rb-redirect-message"><?php echo esc_html($message); ?></p>
<div id="rb-redirect-ring"><svg viewBox="0 0 120 120" aria-hidden="true"><circle class="rb-track" cx="60" cy="60" r="52"/><circle class="rb-bar" cx="60" cy="60" r="52"/></svg><div id="rb-redirect-num">3</div></div>
<p id="rb-redirect-count"><?php echo $preview ? 'Önizleme modu: yönlendirme yapılmadı.' : '3 saniye içinde yönlendirileceksiniz.'; ?></p>
<div id="rb-redirect-target"><span id="rb-target-label">Şu adrese yönlendiriliyorsunuz:</span><b id="rb-target-name"><?php echo esc_html($target); ?></b></div>
<div id="rb-btns"><a href="<?php echo esc_url($go); ?>" id="rb-redirect-link"><svg aria-hidden="true" viewBox="3 3 18 14"><path d="M3 13H5V11H3V13ZM3 17H5V15H3V17ZM3 9H5V7H3V9ZM7 13H21V11H7V13ZM7 17H21V15H7V17ZM7 9H21V7H7V9ZM3 5H21V3H3V5Z"/></svg><span>Yeni web sitesine git</span></a></div>
<div id="rb-redirect-regards">Saygılarımızla,<b>RBARUT33</b></div>
<nav id="rb-contacts" aria-label="İletişim bağlantıları"><?php echo $social_html; ?></nav>
</div></main><footer id="rb-foot">© <?php echo esc_html(wp_date('Y')); ?> <a href="<?php echo esc_url($base . '/'); ?>">RBarut33</a>. Tüm Hakları Saklıdır.</footer>
</div></div>
<script>
(function(){var go=<?php echo wp_json_encode($go); ?>,preview=<?php echo $preview ? 'true' : 'false'; ?>,left=3;
if(preview)return;
var num=document.getElementById('rb-redirect-num'),count=document.getElementById('rb-redirect-count');
var timer=window.setInterval(function(){left--;if(left>0){num.textContent=left;count.textContent=left+' saniye içinde yönlendirileceksiniz.';}else{window.clearInterval(timer);num.textContent='✓';count.textContent='Yönlendiriliyorsunuz...';window.setTimeout(function(){window.location.replace(go);},350);}},1000);
})();
</script></body></html><?php
    exit;
}
add_action('template_redirect', 'rbarut33_redirect_page', 0);

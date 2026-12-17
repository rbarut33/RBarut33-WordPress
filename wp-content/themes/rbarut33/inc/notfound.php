<?php
/**
 * Eski blogdan gelen bulunamayan adres: ana sayfaya yönlenir ve hangi adresin bulunamadığı yazılır.
 * Eski Blogger adresleri önce inc/legacy-redirect.php ile doğru yazıya çevrilir; orada da bulunamazsa bu dosya çalışır.
 */
if (!defined('ABSPATH')) { exit; }

/** Bulunamayan sayfanın adı: yönlendirme sayfasının gönderdiği başlık (?baslik=) ya da adresin son parçası */
function rbarut33_nf_name() {
    if (!empty($_GET['baslik']) && is_string($_GET['baslik'])) {
        return mb_substr(sanitize_text_field(wp_unslash($_GET['baslik'])), 0, 120, 'UTF-8');
    }
    $path  = (string) parse_url(isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '/', PHP_URL_PATH);
    $parts = array_values(array_filter(explode('/', trim(rawurldecode($path), '/')), 'strlen'));
    $last  = $parts ? (string) end($parts) : '';
    $last  = preg_replace('~\.html?$~i', '', $last);
    $name  = trim(preg_replace('~[-_]+~u', ' ', $last));
    if ($name === '' || preg_match('~^\d+$~', $name)) { return ''; }
    $words = preg_split('~\s+~u', $name);
    foreach ($words as $i => $w) {
        $first = mb_substr($w, 0, 1, 'UTF-8');
        $rest  = mb_substr($w, 1, null, 'UTF-8');
        $first = ($first === 'i') ? 'İ' : mb_strtoupper($first, 'UTF-8');
        $words[$i] = $first . $rest;
    }
    return mb_substr(implode(' ', $words), 0, 120, 'UTF-8');
}

/* Bulunamayan adres → ana sayfaya 302 yönlendirme (404 sayfası gösterilmez) */
add_action('template_redirect', function () {
    if (is_admin() || (function_exists('wp_doing_ajax') && wp_doing_ajax()) || (defined('REST_REQUEST') && REST_REQUEST)) { return; }
    if (!is_404() || isset($_GET['rb_nf'])) { return; }
    /* Yalnızca eski blogdan gelenler (adreste ?kaynak= var). Site içi ve diğer adresler temanın 404 sayfasını görür. */
    if (empty($_GET['kaynak'])) { return; }
    $path = (string) parse_url(isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '/', PHP_URL_PATH);
    $path = trim(rawurldecode($path), '/');
    /* Sistem adresleri ve dosyalar (wp-json, feed, .png, .js, .xml…) olduğu gibi kalır; yalnızca sayfa adresleri yönlenir */
    if (preg_match('~^(wp-|feed|xmlrpc|sitemap|robots\.txt|sw\.js|manifest)~i', $path)) { return; }
    if (preg_match('~\.[a-z0-9]{2,5}$~i', $path) && !preg_match('~\.html?$~i', $path)) { return; }
    $name = rbarut33_nf_name();
    if ($name === '') { $name = 'sayfa'; }
    wp_safe_redirect(add_query_arg('rb_nf', $name, home_url('/')), 302);
    exit;
}, 2);

/* Ana sayfada uyarı: "Aradığınız "…" bulunamadığı için Ana sayfaya yönlendirildiniz." */
add_action('wp_footer', function () {
    if (!isset($_GET['rb_nf']) || !is_string($_GET['rb_nf']) || !(is_front_page() || is_home())) { return; }
    $name = sanitize_text_field(wp_unslash($_GET['rb_nf']));
    if ($name === '') { return; }
    ?>
<div id="rb-nf-notice" role="status" aria-live="polite">
  <span>Aradığınız <b>&ldquo;<?php echo esc_html($name); ?>&rdquo;</b> bulunamadığı için Ana sayfaya yönlendirildiniz.</span>
  <button type="button" aria-label="Uyarıyı kapat">&times;</button>
</div>
<style>
#rb-nf-notice{position:fixed;top:50%;left:50%;transform:translate(-50%,-50%);z-index:10010;width:min(420px,calc(100vw - 32px));box-sizing:border-box;padding:46px 20px 22px;text-align:center;color:#800020;border:2px solid #800020;border-radius:12px;box-shadow:0 10px 30px rgba(0,0,0,.3);background:#FAF3E0 linear-gradient(rgba(168,162,158,.4) 1px,transparent 1px) 0 0/100% 28px;font:500 18px/28px "Times New Roman",Times,serif}
#rb-nf-notice::before{content:"RBarut33";position:absolute;top:0;left:0;right:0;height:34px;line-height:34px;border-radius:9px 9px 0 0;border-bottom:2px solid #006400;background:#800020;color:#FAF3E0;font-weight:700}
#rb-nf-notice span{display:block}
#rb-nf-notice b{color:#1f1f1f}
#rb-nf-notice button{position:absolute;top:3px;right:8px;background:none;border:0;color:#FAF3E0;font-size:24px;line-height:1;cursor:pointer;padding:2px 6px}
</style>
<script>
(function () {
  var n = document.getElementById('rb-nf-notice'); if (!n) return;
  try { var u = new URL(location.href); u.searchParams.delete('rb_nf'); history.replaceState(null, '', u.pathname + u.search + u.hash); } catch (e) {}
  n.querySelector('button').addEventListener('click', function () { n.remove(); });
  setTimeout(function () { if (n.parentNode) n.remove(); }, 15000);
})();
</script>
    <?php
}, 1);

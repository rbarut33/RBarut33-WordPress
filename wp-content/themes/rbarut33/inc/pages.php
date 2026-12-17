<?php
/**
 * Bağımsız sayfalar: şimdilik yalnızca Bir Sorun Oluştu (hata) sayfası.
 * Bu sayfalar YEDEKTİR: WordPress'te aynı adreste (slug) yayımlanmış bir sayfa varsa o kullanılır, buradaki dosya hiç devreye girmez.
 * Yalnızca o adreste senin sayfan yoksa sunulur. Gizlilik Politikası bu listede YOKTUR; o hep WordPress sayfandır.
 * Metinleri değiştirmek için temadaki  pages/  klasöründeki ilgili dosyayı düzenle (yalnızca yazı kısmı; tasarım style.css içindedir).
 * Yeni sayfa eklemek için: pages/ içine dosya koy, aşağıdaki listeye adını yaz.
 */
if (!defined('ABSPATH')) { exit; }

function rbarut33_static_pages() {
    return array(
        'hata'                              => 'Bir Sorun Oluştu',
    );
}

add_action('template_redirect', function () {
    if (is_admin() || (function_exists('wp_doing_ajax') && wp_doing_ajax())) { return; }
    $path = (string) parse_url(isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '/', PHP_URL_PATH);
    $base = trim((string) parse_url(home_url('/'), PHP_URL_PATH), '/');
    $path = trim(rawurldecode($path), '/');
    if ($base !== '' && strpos($path, $base) === 0) { $path = trim(substr($path, strlen($base)), '/'); }
    $pages = rbarut33_static_pages();
    if (!isset($pages[$path])) { return; }
    /* Kendi WordPress sayfan bu adreste yayımlandıysa tema karışmaz */
    $own = get_page_by_path($path, OBJECT, 'page');
    if ($own && $own->post_status === 'publish') { return; }
    $file = get_template_directory() . '/pages/' . $path . '.php';
    if (!is_readable($file)) { return; }
    status_header(200);
    nocache_headers();
    global $wp_query;
    if ($wp_query) { $wp_query->is_404 = false; }
    $rb_pg = array('title' => $pages[$path], 'desc' => '', 'updated' => '');
    ob_start();
    include $file;
    $body = ob_get_clean();
    $canon = home_url('/' . $path . '/');
    $title = $rb_pg['title'] . ' – RBarut33';
    add_filter('pre_get_document_title', function () use ($title) { return $title; }, 99);
    add_action('wp_head', function () use ($rb_pg, $canon) {
        echo '<meta name="description" content="' . esc_attr($rb_pg['desc']) . "\">\n";
        echo '<link rel="canonical" href="' . esc_url($canon) . "\">\n";
        echo '<meta name="robots" content="index,follow">' . "\n";
    }, 1);
    get_header();
    ?>
  <article class="hentry post-outer rb-legal">
    <div class="post-title-container item-page">
      <h1 class="entry-title"><?php echo esc_html($rb_pg['title']); ?></h1>
    </div>
    <div class="post-body entry-content">
      <?php if ($rb_pg['updated']) : ?><p class="sy-tarih">Son güncelleme: <?php echo esc_html($rb_pg['updated']); ?></p><?php endif; ?>
      <?php echo $body; // phpcs:ignore ?>
      <div class="sy-btnlar">
        <a class="pager-home-link sy-home" href="<?php echo esc_url(home_url('/')); ?>" title="Ana sayfaya dön"><svg height="24" viewBox="0 0 24 24" width="24" aria-hidden="true"><path d="M3 13H5V11H3V13ZM3 17H5V15H3V17ZM3 9H5V7H3V9ZM7 13H21V11H7V13ZM7 17H21V15H7V17ZM7 9H21V7H7V9ZM3 5H21V3H3V5Z"></path></svg><span>Ana sayfaya dön</span></a>
      </div>
    </div>
  </article>
<?php
    get_footer();
    exit;
}, 0);

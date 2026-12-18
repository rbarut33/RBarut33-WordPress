<?php
/**
 * RBarut33 tema ve eklenti katalogları.
 * Kurulu içerikler WordPress'in kendi ekranlarında; ekleme ve yükleme ayrı akışlardadır.
 */
if (!defined('ABSPATH')) { exit; }

function rb33_catalog_menu() {
    add_submenu_page(null, 'Tema Ekle', 'Tema Ekle', 'install_themes', 'rb33-theme-catalog', 'rb33_catalog_page');
    add_submenu_page(null, 'Eklenti Ekle', 'Eklenti Ekle', 'install_plugins', 'rb33-plugin-catalog', 'rb33_catalog_page');
}
add_action('admin_menu', 'rb33_catalog_menu', 99);

function rb33_catalog_github_results($section, $platform, $query) {
    $kind = $section === 'themes' ? 'wordpress-theme' : 'wordpress-plugin';
    $terms = trim($query);
    $search = ($terms !== '' ? $terms . ' ' : '') . ($section === 'themes' ? 'wordpress theme' : 'wordpress plugin');
    $url = add_query_arg(array('q' => $search, 'sort' => 'stars', 'order' => 'desc', 'per_page' => 24), 'https://api.github.com/search/repositories');
    $cache_key = 'rb33_catalog_' . md5($section . '|' . $platform . '|' . strtolower($terms));
    $cached = get_transient($cache_key);
    if (false !== $cached) return $cached;
    $response = wp_remote_get($url, array('timeout' => 12, 'headers' => array('Accept' => 'application/vnd.github+json', 'User-Agent' => 'RBarut33-WordPress-Catalog')));
    if (is_wp_error($response) || 200 !== (int) wp_remote_retrieve_response_code($response)) return new WP_Error('rb33_catalog_remote', 'Platform sonuçlarına şu anda ulaşılamıyor.');
    $data = json_decode(wp_remote_retrieve_body($response), true);
    $items = isset($data['items']) && is_array($data['items']) ? $data['items'] : array();
    set_transient($cache_key, $items, 10 * MINUTE_IN_SECONDS);
    return $items;
}

/** WordPress.org dil paketlerini her tema/eklenti için ayrı sorgular ve önbelleğe alır. */
function rb33_catalog_language_names($section, $slug, $version) {
    if (!$slug || !$version) return array();
    $type = $section === 'themes' ? 'themes' : 'plugins';
    $key = 'rb33_catalog_lang_' . md5($type . '|' . $slug . '|' . $version);
    $names = get_transient($key);
    if (false !== $names) return $names;
    if (!function_exists('translations_api')) {
        $api_file = ABSPATH . 'wp-admin/includes/translation-install.php';
        if (is_file($api_file)) require_once $api_file;
    }
    if (!function_exists('translations_api')) return array();
    $result = translations_api($type, array('slug' => $slug, 'version' => $version));
    $names = array();
    if (!is_wp_error($result) && !empty($result['translations']) && is_array($result['translations'])) {
        foreach ($result['translations'] as $translation) {
            $native = isset($translation['native_name']) ? $translation['native_name'] : '';
            $english = isset($translation['english_name']) ? $translation['english_name'] : '';
            $code = isset($translation['language']) ? $translation['language'] : '';
            $label = $native ?: ($english ?: $code);
            if ($label !== '') $names[] = $label . ($code !== '' ? ' (' . $code . ')' : '');
        }
    }
    $names = array_values(array_unique($names));
    usort($names, function($a, $b) { $at = stripos($a, 'tr_TR') !== false ? 0 : 1; $bt = stripos($b, 'tr_TR') !== false ? 0 : 1; return $at <=> $bt; });
    set_transient($key, $names, 12 * HOUR_IN_SECONDS);
    return $names;
}

function rb33_catalog_wordpress_results($section, $query) {
    $args = array('browse' => 'popular', 'per_page' => 24);
    if (trim($query) !== '') {
        $args['search'] = $query;
        unset($args['browse']);
    }
    if ($section === 'themes') {
        $args['fields'] = array('description' => true, 'sections' => false, 'rating' => true, 'ratings' => true, 'downloaded' => true, 'downloadlink' => true, 'last_updated' => true, 'preview_url' => true, 'screenshot_url' => true);
        return themes_api('query_themes', $args);
    }
    $args['fields'] = array('description' => true, 'sections' => false, 'rating' => true, 'ratings' => true, 'downloaded' => true, 'last_updated' => true, 'icons' => true, 'active_installs' => true, 'downloadlink' => true);
    return plugins_api('query_plugins', $args);
}

function rb33_catalog_page() {
    $page = isset($_GET['page']) ? sanitize_key($_GET['page']) : 'rb33-theme-catalog';
    $section = $page === 'rb33-plugin-catalog' ? 'plugins' : 'themes';
    $capability = $section === 'themes' ? 'install_themes' : 'install_plugins';
    if (!current_user_can($capability)) wp_die('Bu sayfaya erişim izniniz bulunmuyor.');
    $platform = isset($_GET['platform']) ? sanitize_key($_GET['platform']) : 'wordpress';
    if (!in_array($platform, array('wordpress', 'github'), true)) $platform = 'wordpress';
    $query = isset($_GET['q']) ? sanitize_text_field(wp_unslash($_GET['q'])) : '';
    $language_filter = isset($_GET['language']) ? sanitize_key(wp_unslash($_GET['language'])) : (get_locale() === 'tr_TR' ? 'tr_TR' : 'all');
    $is_theme = $section === 'themes';
    $heading = $is_theme ? 'Tema Ekle' : 'Eklenti Ekle';
    $results = $platform === 'wordpress' ? rb33_catalog_wordpress_results($section, $query) : rb33_catalog_github_results($section, $platform, $query);
    ?>
    <div class="wrap rb33-catalog-wrap">
      <h1><?php echo esc_html($heading); ?></h1>
      <p class="description"><?php echo $is_theme ? 'Seçtiğiniz platformdaki temaları arayın veya popüler temalara göz atın.' : 'Seçtiğiniz platformdaki eklentileri arayın veya popüler eklentilere göz atın.'; ?></p>
      <form method="get" class="rb33-catalog-search">
        <input type="hidden" name="page" value="<?php echo esc_attr($page); ?>">
        <div class="rb33-platform-select">
          <label for="rb33-catalog-platform">Platform</label>
          <select id="rb33-catalog-platform" name="platform" aria-label="Platform seçin">
            <option value="wordpress" <?php selected($platform, 'wordpress'); ?>>WordPress</option>
            <option value="github" <?php selected($platform, 'github'); ?>>GitHub</option>
          </select>
        </div>
        <div class="rb33-platform-query">
          <label for="rb33-catalog-q"><?php echo $is_theme ? 'Tema ara' : 'Eklenti ara'; ?></label>
          <input id="rb33-catalog-q" type="search" name="q" value="<?php echo esc_attr($query); ?>" placeholder="<?php echo $is_theme ? 'Tema adı veya özellik...' : 'Eklenti adı veya özellik...'; ?>">
        </div>
        <div class="rb33-language-filter"><label for="rb33-catalog-language">Dil desteği</label><select id="rb33-catalog-language" name="language"><option value="all" <?php selected($language_filter, 'all'); ?>>Tüm diller</option><option value="tr_TR" <?php selected($language_filter, 'tr_TR'); ?>>Türkçe</option></select></div>
        <button class="button button-primary" type="submit">Ara</button>
      </form>
      <h2 class="rb33-catalog-results-title"><?php echo $query === '' ? 'Popüler ' . ($is_theme ? 'Temalar' : 'Eklentiler') : 'Arama Sonuçları'; ?></h2>
      <?php if (is_wp_error($results)) : ?>
        <div class="notice notice-warning"><p><?php echo esc_html($results->get_error_message()); ?></p></div>
      <?php elseif (empty($results)) : ?>
        <p>Bu platformda gösterilecek sonuç bulunamadı.</p>
      <?php else : ?>
        <div class="rb33-catalog-results">
          <?php foreach ($results as $item) :
            if ($platform === 'wordpress') :
              $slug = isset($item->slug) ? $item->slug : '';
              $name = isset($item->name) ? $item->name : '';
              $description = isset($item->description) ? wp_strip_all_tags($item->description) : '';
              $item_version = isset($item->version) ? (string) $item->version : '';
              $language_names = rb33_catalog_language_names($section, $slug, $item_version);
              if ($language_filter === 'tr_TR' && $platform === 'wordpress' && !array_filter($language_names, function($language_name) { return stripos($language_name, 'tr_TR') !== false; })) continue;
              $language_text = $language_names ? implode(', ', array_slice($language_names, 0, 8)) : 'WordPress.org dil paketi listesinde bilgi bulunamadı.';
              $image = '';
              $target = '';
              $install = '';
              if ($is_theme) {
                $image = isset($item->screenshot_url) ? $item->screenshot_url : '';
                $target = isset($item->preview_url) ? $item->preview_url : add_query_arg(array('theme' => $slug), admin_url('theme-install.php'));
                $install = wp_nonce_url(add_query_arg(array('action' => 'install-theme', 'theme' => $slug), admin_url('update.php')), 'install-theme_' . $slug);
              } else {
                $icons = isset($item->icons) && is_object($item->icons) ? (array) $item->icons : (isset($item->icons) && is_array($item->icons) ? $item->icons : array());
                $image = isset($icons['1x']) ? $icons['1x'] : (isset($icons['default']) ? $icons['default'] : '');
                $target = add_query_arg(array('tab' => 'plugin-information', 'plugin' => $slug, 'TB_iframe' => 'true', 'width' => 600, 'height' => 550), admin_url('plugin-install.php'));
                $install = wp_nonce_url(add_query_arg(array('action' => 'install-plugin', 'plugin' => $slug), admin_url('update.php')), 'install-plugin_' . $slug);
              }
              ?>
              <article class="rb33-catalog-item">
                <?php if ($image) : ?><img src="<?php echo esc_url($image); ?>" alt="" loading="lazy"><?php else : ?><div class="rb33-catalog-placeholder"><?php echo $is_theme ? 'Tema' : 'Eklenti'; ?></div><?php endif; ?>
                <div class="rb33-catalog-item-body">
                  <h3><?php echo esc_html($name); ?></h3>
                  <p><?php echo esc_html(wp_trim_words($description, 24)); ?></p>
                  <p class="rb33-catalog-languages"><strong>Dil desteği:</strong> <?php echo esc_html($language_text); ?></p>
                  <div class="rb33-catalog-item-actions">
                    <a class="button <?php echo !$is_theme ? 'thickbox' : ''; ?>" href="<?php echo esc_url($target); ?>" <?php echo $is_theme ? 'target="_blank" rel="noopener"' : ''; ?>>Ayrıntılar</a>
                    <a class="button button-primary" href="<?php echo esc_url($install); ?>">Kur</a>
                  </div>
                </div>
              </article>
            <?php else :
              $name = isset($item['full_name']) ? $item['full_name'] : '';
              $description = isset($item['description']) ? $item['description'] : '';
              $image = isset($item['full_name']) ? 'https://opengraph.githubassets.com/1/' . $item['full_name'] : '';
              $url = isset($item['html_url']) ? $item['html_url'] : '';
              ?>
              <article class="rb33-catalog-item rb33-github-item">
                <?php if ($image) : ?><img src="<?php echo esc_url($image); ?>" alt="" loading="lazy"><?php else : ?><div class="rb33-catalog-placeholder">GitHub</div><?php endif; ?>
                <div class="rb33-catalog-item-body">
                  <h3><?php echo esc_html($name); ?></h3>
                  <p><?php echo esc_html(wp_trim_words((string) $description, 24)); ?></p>
                  <p class="rb33-catalog-languages"><strong>Dil desteği:</strong> Depo kaydında doğrulanmış dil paketi bilgisi bulunmuyor.</p>
                  <div class="rb33-catalog-item-actions"><a class="button button-primary" href="<?php echo esc_url($url); ?>" target="_blank" rel="noopener">Depoyu Aç</a></div>
                </div>
              </article>
            <?php endif; endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
    <style>
      .rb33-catalog-wrap{max-width:1180px}
      .rb33-catalog-search{display:grid;grid-template-columns:minmax(170px,210px) minmax(200px,1fr) minmax(130px,170px) auto;align-items:end;gap:12px;margin:22px 0 26px;padding:16px;background:#fffaf0;border:1px solid #d2b48c;border-left:4px solid #800020;max-width:100%;box-sizing:border-box}
      .rb33-platform-select,.rb33-platform-query,.rb33-language-filter{display:flex;flex-direction:column;gap:6px;min-width:0}
      .rb33-catalog-search label{display:block;color:#800020;font-weight:600;font-size:13px}
      .rb33-catalog-search select{display:block;width:100%;min-width:0;max-width:100%;height:42px;border:1px solid #800020;border-radius:3px;background-color:#fffdf6;color:#222;padding:0 34px 0 11px;box-sizing:border-box}
      .rb33-catalog-search input[type=search]{display:block;width:100%;min-width:0;max-width:none;height:42px;border:1px solid #800020;border-radius:3px;background:#fffdf6;padding:0 12px;box-sizing:border-box}
      .rb33-catalog-search .button{height:42px;padding:0 24px;white-space:nowrap}
      .rb33-catalog-search select:focus,.rb33-catalog-search input[type=search]:focus{outline:2px solid #006400;outline-offset:1px}
      .rb33-catalog-results-title{margin:18px 0;color:#800020}
      .rb33-catalog-results{display:grid;grid-template-columns:repeat(auto-fill,minmax(245px,1fr));gap:16px}
      .rb33-catalog-item{min-width:0;overflow:hidden;background:#fffaf0;border:1px solid #d2b48c;border-top:5px solid #800020;display:flex;flex-direction:column}
      .rb33-catalog-item>img{display:block;width:100%;height:150px;object-fit:contain;background:#fff;padding:8px;box-sizing:border-box}
      .rb33-catalog-item .rb33-catalog-placeholder{height:150px;display:flex;align-items:center;justify-content:center;background:#f2e5ca;color:#800020;font-weight:700}
      .rb33-catalog-item-body{display:flex;flex:1;flex-direction:column;padding:14px;gap:8px}
      .rb33-catalog-item h3{margin:0;color:#800020;font-size:17px}
      .rb33-catalog-item p{margin:0;line-height:1.45}.rb33-catalog-item .rb33-catalog-languages{padding:8px;background:#f4ead5;border-left:3px solid #006400;font-size:12px;line-height:1.4;color:#3b3026}
      .rb33-catalog-item-actions{display:flex;gap:8px;flex-wrap:wrap;margin-top:auto;padding-top:8px}
      .rb33-catalog-item-actions .button-primary{background:#800020;border-color:#800020}
      .rb33-catalog-item-actions .button-primary:hover{background:#006400;border-color:#006400}
      @media(max-width:680px){.rb33-catalog-search{grid-template-columns:minmax(0,1fr) minmax(0,1.5fr);gap:10px;padding:12px}.rb33-catalog-search .button{grid-column:1/-1;width:100%}}
      @media(max-width:390px){.rb33-catalog-search{grid-template-columns:1fr}.rb33-catalog-search .button{grid-column:auto}.rb33-catalog-results{grid-template-columns:1fr}}
    </style>
    <?php
}

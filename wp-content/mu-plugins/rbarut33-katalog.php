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

/** GitLab ve Codeberg kaynaklarında popüler WordPress depolarını getir. */
function rb33_catalog_gitlab_results($section, $query) {
    $topic = $section === 'themes' ? 'wordpress-theme' : 'wordpress-plugin';
    $args = array('per_page' => 24, 'order_by' => 'star_count', 'sort' => 'desc', 'topic' => $topic, 'license' => 'true');
    if (trim($query) !== '') $args['search'] = $query;
    $url = add_query_arg($args, 'https://gitlab.com/api/v4/projects');
    $key = 'rb33_gitlab_' . md5($section . '|' . strtolower($query));
    $cached = get_transient($key);
    if (false !== $cached) return $cached;
    $response = wp_remote_get($url, array('timeout' => 12, 'headers' => array('Accept' => 'application/json', 'User-Agent' => 'RBarut33-WordPress-Catalog')));
    if (is_wp_error($response) || 200 !== (int)wp_remote_retrieve_response_code($response)) return new WP_Error('rb33_gitlab_remote', 'GitLab sonuçlarına şu anda ulaşılamıyor.');
    $items = json_decode(wp_remote_retrieve_body($response), true);
    if (!is_array($items)) $items = array();
    set_transient($key, $items, 10 * MINUTE_IN_SECONDS);
    return $items;
}

function rb33_catalog_codeberg_results($section, $query) {
    $kind_terms = $section === 'themes' ? 'wordpress theme' : 'wordpress plugin';
    $terms = trim($query) !== '' ? trim($query) . ' ' . $kind_terms : $kind_terms;
    $url = add_query_arg(array('limit' => 24, 'includeDesc' => 'true', 'q' => $terms, 'sort' => 'stars', 'order' => 'desc'), 'https://codeberg.org/api/v1/repos/search');
    $key = 'rb33_codeberg_' . md5($section . '|' . strtolower($terms));
    $cached = get_transient($key);
    if (false !== $cached) return $cached;
    $response = wp_remote_get($url, array('timeout' => 12, 'headers' => array('Accept' => 'application/json', 'User-Agent' => 'RBarut33-WordPress-Catalog')));
    if (is_wp_error($response) || 200 !== (int)wp_remote_retrieve_response_code($response)) return new WP_Error('rb33_codeberg_remote', 'Codeberg sonuçlarına şu anda ulaşılamıyor.');
    $data = json_decode(wp_remote_retrieve_body($response), true);
    $items = isset($data['data']) && is_array($data['data']) ? $data['data'] : array();
    set_transient($key, $items, 10 * MINUTE_IN_SECONDS);
    return $items;
}

/** Envato ThemeForest / CodeCanyon popüler ve arama sonuçları. Kişisel token sunucuda saklanır. */
function rb33_catalog_envato_results($section, $query, $token) {
    if ($token === '') return new WP_Error('rb33_envato_token', 'Envato kataloğunu göstermek için kişisel API anahtarınızı aşağıya kaydedin.');
    $site = $section === 'themes' ? 'themeforest' : 'codecanyon';
    if (trim($query) === '') {
        $url = 'https://api.envato.com/v1/market/popular:' . $site . '.json';
    } else {
        $url = add_query_arg(array('site' => $site, 'term' => $query), 'https://api.envato.com/v1/discovery/search/search/item');
    }
    $cache_key = 'rb33_envato_' . md5($site . '|' . strtolower($query));
    $cached = get_transient($cache_key);
    if (false !== $cached) return $cached;
    $response = wp_remote_get($url, array('timeout' => 15, 'headers' => array('Authorization' => 'Bearer ' . $token, 'Accept' => 'application/json', 'User-Agent' => 'RBarut33-WordPress-Catalog')));
    if (is_wp_error($response) || 200 !== (int) wp_remote_retrieve_response_code($response)) {
        return new WP_Error('rb33_envato_failed', 'Envato API bağlantısı başarısız. Anahtarı ve API erişim izinlerini kontrol edin.');
    }
    $data = json_decode(wp_remote_retrieve_body($response), true);
    if (!is_array($data)) return new WP_Error('rb33_envato_data', 'Envato API geçerli bir katalog yanıtı döndürmedi.');
    $items = isset($data['matches']) && is_array($data['matches']) ? $data['matches'] : (isset($data['popular']) && is_array($data['popular']) ? $data['popular'] : (isset($data['items']) && is_array($data['items']) ? $data['items'] : $data));
    if (isset($items['matches']) && is_array($items['matches'])) $items = $items['matches'];
    if (isset($items['popular']) && is_array($items['popular'])) $items = $items['popular'];
    if (!is_array($items)) $items = array();
    $items = array_values(array_filter($items, function($item) {
        if (!is_array($item)) return false;
        $classification = strtolower((string)($item['classification'] ?? ''));
        $attributes = isset($item['attributes']) && is_array($item['attributes']) ? wp_json_encode($item['attributes']) : '';
        return strpos($classification, 'wordpress') !== false || stripos((string)$attributes, 'wordpress') !== false || !empty($item['wordpress_theme_metadata']) || !empty($item['wordpress_plugin_metadata']);
    }));
    set_transient($cache_key, $items, 30 * MINUTE_IN_SECONDS);
    return $items;
}

/** GitHub'da yalnızca açık kaynak lisansı doğrulanmış depolar ücretsiz olarak sınıflandırılır. */
function rb33_catalog_github_is_free($item) {
    if (!is_array($item)) return false;
    $license = isset($item['license']) && is_array($item['license']) ? $item['license'] : array();
    $key = strtolower((string)($license['spdx_id'] ?? $license['key'] ?? $license['name'] ?? $item['license_name'] ?? ''));
    $allowed = array('mit','gpl-2.0','gpl-3.0','gpl-2.0-only','gpl-3.0-only','gpl-2.0-or-later','gpl-3.0-or-later','lgpl-2.1','lgpl-2.1-only','lgpl-3.0','lgpl-3.0-only','apache-2.0','bsd-2-clause','bsd-3-clause','bsd-3-clause-clear','mpl-2.0','agpl-3.0','agpl-3.0-only','unlicense','cc0-1.0');
    return in_array($key, $allowed, true);
}

function rb33_catalog_save_envato_token() {
    if (!current_user_can('manage_options')) wp_die('Bu işlem için yetkiniz bulunmuyor.');
    check_admin_referer('rb33_envato_token');
    $token = isset($_POST['envato_token']) ? sanitize_text_field(wp_unslash($_POST['envato_token'])) : '';
    if ($token !== '') update_option('rb33_envato_api_token', $token, false);
    elseif (!empty($_POST['remove_envato_token'])) delete_option('rb33_envato_api_token');
    $page = isset($_POST['catalog_page']) ? sanitize_key(wp_unslash($_POST['catalog_page'])) : 'rb33-theme-catalog';
    wp_safe_redirect(admin_url('admin.php?page=' . ($page === 'rb33-plugin-catalog' ? 'rb33-plugin-catalog' : 'rb33-theme-catalog') . '&platform=' . ($page === 'rb33-plugin-catalog' ? 'codecanyon' : 'themeforest')));
    exit;
}
add_action('admin_post_rb33_save_envato_token', 'rb33_catalog_save_envato_token');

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
    $is_theme = $section === 'themes';
    $allowed_platforms = $is_theme ? array('wordpress', 'github', 'gitlab', 'codeberg', 'themeforest') : array('wordpress', 'github', 'gitlab', 'codeberg', 'codecanyon');
    $platform = isset($_GET['platform']) ? sanitize_key($_GET['platform']) : 'wordpress';
    if (!in_array($platform, $allowed_platforms, true)) $platform = 'wordpress';
    $query = isset($_GET['q']) ? sanitize_text_field(wp_unslash($_GET['q'])) : '';
    $language_filter = isset($_GET['language']) ? sanitize_key(wp_unslash($_GET['language'])) : (get_locale() === 'tr_TR' ? 'tr_TR' : 'all');
    $price_filter = isset($_GET['price']) ? sanitize_key(wp_unslash($_GET['price'])) : 'free';
    if (!in_array($price_filter, array('free','paid','all'), true)) $price_filter = 'free';
    $heading = $is_theme ? 'Tema Ekle' : 'Eklenti Ekle';
    $envato_token = (string) get_option('rb33_envato_api_token', '');
    if ($platform === 'wordpress') $results = rb33_catalog_wordpress_results($section, $query);
    elseif ($platform === 'github') $results = rb33_catalog_github_results($section, $platform, $query);
    elseif ($platform === 'gitlab') $results = rb33_catalog_gitlab_results($section, $query);
    elseif ($platform === 'codeberg') $results = rb33_catalog_codeberg_results($section, $query);
    else $results = rb33_catalog_envato_results($section, $query, $envato_token);
    if (in_array($platform, array('github','gitlab','codeberg'), true) && $price_filter === 'free' && is_array($results)) {
        $results = array_values(array_filter($results, 'rb33_catalog_github_is_free'));
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['rb33_repo_install'])) {
        check_admin_referer('rb33_repo_install');
        $repo_platform = isset($_POST['rb33_repo_platform']) ? sanitize_key(wp_unslash($_POST['rb33_repo_platform'])) : '';
        $repo_identity = isset($_POST['rb33_repo_identity']) ? sanitize_text_field(wp_unslash($_POST['rb33_repo_identity'])) : '';
        if (!in_array($repo_platform, array('github','gitlab','codeberg'), true) || !function_exists('rbmu_paket') || !function_exists('rbmu_kur')) {
            wp_die('Bu depo için kurulum kaynağı geçerli değil.');
        }
        $package = rbmu_paket($repo_platform, $repo_identity);
        if (!$package) wp_die('Depo indirme adresi doğrulanamadı.');
        rbmu_kur($section === 'plugins' ? 'eklenti' : 'tema', $package);
    }
    ?>
    <div class="wrap rb33-catalog-wrap">
      <h1><?php echo esc_html($heading); ?></h1>
      <p class="description"><?php echo $is_theme ? 'Seçtiğiniz platformdaki temaları arayın veya popüler temalara göz atın.' : 'Seçtiğiniz platformdaki eklentileri arayın veya popüler eklentilere göz atın.'; ?></p>
      <form method="get" class="rb33-catalog-search">
        <input type="hidden" name="page" value="<?php echo esc_attr($page); ?>">
        <div class="rb33-platform-select">
          <label for="rb33-catalog-platform">Platform</label>
          <select id="rb33-catalog-platform" name="platform" aria-label="Platform seçin">
            <option value="wordpress" <?php selected($platform, 'wordpress'); ?>>WordPress.org</option>
            <option value="github" <?php selected($platform, 'github'); ?>>GitHub</option>
            <option value="gitlab" <?php selected($platform, 'gitlab'); ?>>GitLab</option>
            <option value="codeberg" <?php selected($platform, 'codeberg'); ?>>Codeberg</option>
            <?php if ($is_theme) : ?><option value="themeforest" <?php selected($platform, 'themeforest'); ?>>ThemeForest</option><?php else : ?><option value="codecanyon" <?php selected($platform, 'codecanyon'); ?>>CodeCanyon</option><?php endif; ?>
          </select>
        </div>
        <div class="rb33-platform-query">
          <label for="rb33-catalog-q"><?php echo $is_theme ? 'Tema ara' : 'Eklenti ara'; ?></label>
          <input id="rb33-catalog-q" type="search" name="q" value="<?php echo esc_attr($query); ?>" placeholder="<?php echo $is_theme ? 'Tema adı veya özellik...' : 'Eklenti adı veya özellik...'; ?>">
        </div>
        <div class="rb33-price-filter"><label for="rb33-catalog-price">Lisans / ücret</label><select id="rb33-catalog-price" name="price"><option value="free" <?php selected($price_filter, 'free'); ?>>Ücretsiz</option><option value="paid" <?php selected($price_filter, 'paid'); ?>>Ücretli</option><option value="all" <?php selected($price_filter, 'all'); ?>>Tümü</option></select></div>
                <div class="rb33-language-filter"><label for="rb33-catalog-language">Dil desteği</label><select id="rb33-catalog-language" name="language"><option value="all" <?php selected($language_filter, 'all'); ?>>Tüm diller</option><option value="tr_TR" <?php selected($language_filter, 'tr_TR'); ?>>Türkçe</option></select></div>
        <button class="button button-primary" type="submit">Ara</button>
      </form>
      <?php if ($platform === 'themeforest' || $platform === 'codecanyon') : ?>
        <section class="rb33-envato-connect">
          <p>ThemeForest ve CodeCanyon ürünleri ücretlidir. Beğendiğiniz ürünü pazaryerinde satın alabilir, satın aldıktan sonra indirdiğiniz ZIP dosyasını WordPress'in <a href="<?php echo esc_url(admin_url($is_theme ? 'theme-install.php?tab=upload' : 'plugin-install.php?tab=upload')); ?>">Yükle</a> ekranından kurabilirsiniz.</p>
          <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
            <?php wp_nonce_field('rb33_envato_token'); ?>
            <input type="hidden" name="action" value="rb33_save_envato_token">
            <input type="hidden" name="catalog_page" value="<?php echo esc_attr($page); ?>">
            <label for="rb33-envato-token">Envato kişisel API anahtarı</label>
            <input type="password" id="rb33-envato-token" name="envato_token" value="" autocomplete="new-password" placeholder="<?php echo $envato_token ? 'Kayıtlı anahtarı değiştirmek için yeni anahtar girin' : 'API anahtarınızı buraya girin'; ?>">
            <button class="button button-primary" type="submit">Anahtarı kaydet</button>
            <?php if ($envato_token) : ?><label class="rb33-token-remove"><input type="checkbox" name="remove_envato_token" value="1"> Kayıtlı anahtarı sil</label><?php endif; ?>
            <p class="description">Anahtar, yalnızca bu sitenin sunucusunda saklanır. <a href="https://build.envato.com/create-token/" target="_blank" rel="noopener">Envato'dan kişisel API anahtarı oluştur</a>.</p>
          </form>
        </section>
      <?php endif; ?>
      <h2 class="rb33-catalog-results-title"><?php echo $query === '' ? 'Popüler ' . ($is_theme ? 'Temalar' : 'Eklentiler') : 'Arama Sonuçları'; ?></h2>
      <?php if (is_wp_error($results)) : ?>
        <div class="notice notice-warning"><p><?php echo esc_html($results->get_error_message()); ?></p></div>
      <?php elseif (empty($results) || ($price_filter === 'paid' && !in_array($platform, array('themeforest','codecanyon'), true)) || ($price_filter === 'free' && ($platform === 'themeforest' || $platform === 'codecanyon'))) : ?>
        <p><?php
          if ($price_filter === 'paid' && $platform === 'wordpress') echo 'WordPress.org kataloğunda ücretsiz dağıtılan içerikler listelenir.';
          elseif ($price_filter === 'paid' && in_array($platform, array('github','gitlab','codeberg'), true)) echo 'Kod depoları ücretli satış fiyatını doğrulamaz; ücretli içerik kaydı bulunamadı.';
          elseif ($price_filter === 'free' && ($platform === 'themeforest' || $platform === 'codecanyon')) echo 'Bu pazaryerindeki WordPress ürünleri ücretlidir. Ücretli filtresini seçerek popüler ürünleri görüntüleyin.';
          else echo 'Bu platformda seçilen filtreye uygun sonuç bulunamadı.';
        ?></p>
      <?php else : ?>
        <div class="rb33-catalog-results">
          <?php foreach ($results as $item) :
            if ($platform === 'wordpress') :
              if ($price_filter === 'paid') continue;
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
            <?php elseif (in_array($platform, array('github','gitlab','codeberg'), true)) :
              $is_free = rb33_catalog_github_is_free($item);
              if ($price_filter === 'free' && !$is_free) continue;
              if ($price_filter === 'paid') continue;
              if ($platform === 'github') {
                $name = (string)($item['full_name'] ?? '');
                $url = (string)($item['html_url'] ?? '');
                $branch = (string)($item['default_branch'] ?? '');
                $zip_url = $name && $branch ? 'https://github.com/' . $name . '/archive/refs/heads/' . rawurlencode($branch) . '.zip' : '';
                $install_identity = $name;
                $image = $name ? 'https://opengraph.githubassets.com/1/' . $name : '';
              } elseif ($platform === 'gitlab') {
                $name = (string)($item['path_with_namespace'] ?? '');
                $url = (string)($item['web_url'] ?? '');
                $branch = (string)($item['default_branch'] ?? '');
                $zip_url = !empty($item['id']) && $branch ? 'https://gitlab.com/api/v4/projects/' . (int)$item['id'] . '/repository/archive.zip?sha=' . rawurlencode($branch) : '';
                $install_identity = (string)($item['id'] ?? '') . '|' . (string)($item['path'] ?? '');
                $image = '';
              } else {
                $name = (string)($item['full_name'] ?? '');
                $url = (string)($item['html_url'] ?? '');
                $branch = (string)($item['default_branch'] ?? '');
                $zip_url = $name && $branch ? 'https://codeberg.org/' . $name . '/archive/' . rawurlencode($branch) . '.zip' : '';
                $install_identity = $name . '|' . $branch;
                $image = '';
              }
              $description = (string)($item['description'] ?? '');
              ?>
              <article class="rb33-catalog-item rb33-github-item">
                <?php if ($image) : ?><img src="<?php echo esc_url($image); ?>" alt="" loading="lazy"><?php else : ?><div class="rb33-catalog-placeholder"><?php echo esc_html(ucfirst($platform)); ?></div><?php endif; ?>
                <div class="rb33-catalog-item-body">
                  <h3><?php echo esc_html($name); ?></h3>
                  <p><?php echo esc_html(wp_trim_words((string) $description, 24)); ?></p>
                  <p class="rb33-catalog-languages"><strong>Dil desteği:</strong> Depo kaydında doğrulanmış dil paketi bilgisi bulunmuyor.</p>
                  <p class="rb33-catalog-price"><strong><?php echo $is_free ? 'Ücretsiz · Açık kaynak lisansı doğrulandı' : 'Lisans bilgisi doğrulanmadı'; ?></strong></p>
                  <div class="rb33-catalog-item-actions">
                    <a class="button" href="<?php echo esc_url($url); ?>" target="_blank" rel="noopener">Depoyu Aç</a>
                    <?php if ($is_free && !empty($zip_url)) : ?>
                      <a class="button" href="<?php echo esc_url($zip_url); ?>" target="_blank" rel="noopener">ZIP indir</a>
                      <form method="post" class="rb33-repo-install-form">
                        <?php wp_nonce_field('rb33_repo_install'); ?>
                        <input type="hidden" name="rb33_repo_install" value="1">
                        <input type="hidden" name="rb33_repo_platform" value="<?php echo esc_attr($platform); ?>">
                        <input type="hidden" name="rb33_repo_identity" value="<?php echo esc_attr($install_identity); ?>">
                        <button class="button button-primary" type="submit">Kur</button>
                      </form>
                    <?php endif; ?>
                    <a class="button" href="<?php echo esc_url(admin_url($is_theme ? 'theme-install.php?tab=upload' : 'plugin-install.php?tab=upload')); ?>">ZIP yükle</a>
                  </div>
                </div>
              </article>
            <?php else :
              $name = (string)($item['name'] ?? '');
              $url = (string)($item['url'] ?? ($is_theme ? 'https://themeforest.net/' : 'https://codecanyon.net/'));
              $description = (string)($item['description'] ?? '');
              $image = $item['thumbnail'] ?? ($item['thumbnail_url'] ?? '');
              if (is_array($image)) $image = (string)($image['url'] ?? $image['landscape_url'] ?? '');
              $image = is_string($image) ? $image : '';
              $sales = isset($item['number_of_sales']) ? (int)$item['number_of_sales'] : 0;
              $price = $item['cost'] ?? ($item['price'] ?? '');
              if ($price === '' && isset($item['price_cents'])) $price = number_format(((float)$item['price_cents']) / 100, 2);
              if ($price_filter === 'free') continue;
              ?>
              <article class="rb33-catalog-item rb33-envato-item">
                <?php if ($image) : ?><img src="<?php echo esc_url($image); ?>" alt="" loading="lazy"><?php else : ?><div class="rb33-catalog-placeholder"><?php echo $is_theme ? 'ThemeForest' : 'CodeCanyon'; ?></div><?php endif; ?>
                <div class="rb33-catalog-item-body">
                  <h3><?php echo esc_html($name); ?></h3>
                  <p><?php echo esc_html(wp_trim_words(wp_strip_all_tags($description), 24)); ?></p>
                  <p class="rb33-catalog-price"><strong>Ücretli<?php echo $price !== '' ? ' · ' . esc_html((string)$price) : ''; ?></strong><?php echo $sales ? ' · ' . esc_html(number_format_i18n($sales)) . ' satış' : ''; ?></p>
                  <p class="rb33-catalog-languages">Satın alma ve lisans koşulları pazaryerinde görüntülenir.</p>
                  <div class="rb33-catalog-item-actions"><a class="button button-primary" href="<?php echo esc_url($url); ?>" target="_blank" rel="noopener">Satın alma sayfasına git</a></div>
                </div>
              </article>
            <?php endif; endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
    <style>
      .rb33-catalog-wrap{max-width:1180px}
      .rb33-catalog-search{display:grid;grid-template-columns:minmax(150px,190px) minmax(160px,1fr) minmax(130px,150px) minmax(130px,150px) auto;align-items:end;gap:12px;margin:22px 0 26px;padding:16px;background:#fffaf0;border:1px solid #d2b48c;border-left:4px solid #800020;max-width:100%;box-sizing:border-box}
      .rb33-platform-select,.rb33-platform-query,.rb33-language-filter,.rb33-price-filter{display:flex;flex-direction:column;gap:6px;min-width:0}
      .rb33-catalog-search label{display:block;color:#800020;font-weight:600;font-size:13px}
      .rb33-catalog-search select{display:block;width:100%;min-width:0;max-width:100%;height:42px;border:1px solid #800020;border-radius:3px;background-color:#fffdf6;color:#222;padding:0 34px 0 11px;box-sizing:border-box}
      .rb33-catalog-search input[type=search]{display:block;width:100%;min-width:0;max-width:none;height:42px;border:1px solid #800020;border-radius:3px;background:#fffdf6;padding:0 12px;box-sizing:border-box}
      .rb33-catalog-search .button{height:42px;padding:0 24px;white-space:nowrap}
      .rb33-catalog-search select:focus,.rb33-catalog-search input[type=search]:focus{outline:2px solid #006400;outline-offset:1px}
      .rb33-envato-connect{margin:14px 0;padding:16px;background:#fffaf0;border:1px solid #d2b48c;border-left:4px solid #800020}.rb33-envato-connect label{display:block;margin:8px 0 5px;color:#800020;font-weight:600}.rb33-envato-connect input[type=password]{width:min(100%,520px);min-height:40px}.rb33-envato-connect .rb33-token-remove{display:inline-block;margin-left:12px}.rb33-catalog-price{padding:7px 9px;background:#f4ead5;color:#800020;border-left:3px solid #800020;font-size:13px}.rb33-catalog-results-title{margin:18px 0;color:#800020}
      .rb33-catalog-results{display:grid;grid-template-columns:repeat(auto-fill,minmax(245px,1fr));gap:16px}
      .rb33-catalog-item{min-width:0;overflow:hidden;background:#fffaf0;border:1px solid #d2b48c;border-top:5px solid #800020;display:flex;flex-direction:column}
      .rb33-catalog-item>img{display:block;width:100%;height:150px;object-fit:contain;background:#fff;padding:8px;box-sizing:border-box}
      .rb33-catalog-item .rb33-catalog-placeholder{height:150px;display:flex;align-items:center;justify-content:center;background:#f2e5ca;color:#800020;font-weight:700}
      .rb33-catalog-item-body{display:flex;flex:1;flex-direction:column;padding:14px;gap:8px}
      .rb33-catalog-item h3{margin:0;color:#800020;font-size:17px}
      .rb33-catalog-item p{margin:0;line-height:1.45}.rb33-catalog-item .rb33-catalog-languages{padding:8px;background:#f4ead5;border-left:3px solid #006400;font-size:12px;line-height:1.4;color:#3b3026}
      .rb33-catalog-item-actions{display:flex;gap:8px;flex-wrap:wrap;margin-top:auto;padding-top:8px}.rb33-repo-install-form{display:inline-flex;margin:0}
      .rb33-catalog-item-actions .button-primary{background:#800020;border-color:#800020}
      .rb33-catalog-item-actions .button-primary:hover{background:#006400;border-color:#006400}
      @media(max-width:680px){.rb33-catalog-search{grid-template-columns:minmax(0,1fr) minmax(0,1.5fr);gap:10px;padding:12px}.rb33-catalog-search .button{grid-column:1/-1;width:100%}}
      @media(max-width:390px){.rb33-catalog-search{grid-template-columns:1fr}.rb33-catalog-search .button{grid-column:auto}.rb33-catalog-results{grid-template-columns:1fr}}
    </style>
    <?php
}

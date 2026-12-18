<?php
/**
 * RBarut33 tema ve eklenti ekleme ekranları.
 * Kurulu içerikler WordPress'in kendi ekranlarında; ekleme ve yükleme ayrı akışlardadır.
 */
if (!defined('ABSPATH')) { exit; }
if (get_option('rb33_envato_api_token', false) !== false) delete_option('rb33_envato_api_token');

add_action('admin_head-themes.php', function () {
    if (!current_user_can('install_themes')) return;
    $upload_url = esc_url(admin_url('themes.php?page=rb33-theme-upload'));
    echo '<style>.rb33-theme-upload-title{display:inline-flex;align-items:center;min-height:0;margin:0 0 0 10px;padding:0;background:transparent;border:0;border-radius:0;color:#800020;text-decoration:none;font-weight:500;vertical-align:baseline;box-shadow:none}.rb33-theme-upload-title:hover,.rb33-theme-upload-title:focus{background:transparent;border:0;color:#006400;text-decoration:underline;box-shadow:none}</style>';
    echo '<script>(function(){function add(){var h=document.querySelector(".wrap h1");if(!h||h.querySelector(".rb33-theme-upload-title"))return;var a=document.createElement("a");a.className="rb33-theme-upload-title";a.href="' . $upload_url . '";a.textContent="Yükle";h.appendChild(a);}if(document.readyState==="loading")document.addEventListener("DOMContentLoaded",add);else add();})();</script>';
});

function rb33_add_menu() {
    add_submenu_page('themes.php', 'Tema Ekle', 'Ekle', 'install_themes', 'rb33-theme-add', 'rb33_add_page');
    add_submenu_page('themes.php', 'Tema Yükle', 'Yükle', 'install_themes', 'rb33-theme-upload', 'rb33_add_page');
    add_submenu_page('plugins.php', 'Eklenti Ekle', 'Ekle', 'install_plugins', 'rb33-plugin-add', 'rb33_add_page');
    add_submenu_page('plugins.php', 'Eklenti Yükle', 'Yükle', 'install_plugins', 'rb33-plugin-upload', 'rb33_add_page');
}
add_action('admin_menu', 'rb33_add_menu', 99);
add_action('admin_menu', function () {
    remove_submenu_page('themes.php', 'theme-install.php');
    remove_submenu_page('plugins.php', 'plugin-install.php');
}, 1000);

function rb33_add_github_results($section, $platform, $query) {
    $terms = trim($query);
    $search = ($terms !== '' ? $terms . ' ' : '') . ($section === 'themes' ? 'topic:wordpress-theme' : 'topic:wordpress-plugin');
    $url = add_query_arg(array('q' => $search, 'sort' => 'stars', 'order' => 'desc', 'per_page' => 24), 'https://api.github.com/search/repositories');
    $cache_key = 'rb33_add_' . md5($section . '|' . $platform . '|' . strtolower($terms));
    $cached = get_transient($cache_key);
    if (false !== $cached) return $cached;
    $response = wp_remote_get($url, array('timeout' => 12, 'headers' => array('Accept' => 'application/vnd.github+json', 'User-Agent' => 'RBarut33-WordPress-Add')));
    if (is_wp_error($response) || 200 !== (int) wp_remote_retrieve_response_code($response)) return new WP_Error('rb33_add_remote', 'Platform sonuçlarına şu anda ulaşılamıyor.');
    $data = json_decode(wp_remote_retrieve_body($response), true);
    $items = isset($data['items']) && is_array($data['items']) ? $data['items'] : array();
    set_transient($cache_key, $items, 10 * MINUTE_IN_SECONDS);
    return $items;
}

/** GitLab ve Codeberg kaynaklarında popüler WordPress depolarını getir. */
function rb33_add_gitlab_results($section, $query) {
    $topic = $section === 'themes' ? 'wordpress-theme' : 'wordpress-plugin';
    $args = array('per_page' => 24, 'order_by' => 'star_count', 'sort' => 'desc', 'topic' => $topic, 'license' => 'true');
    if (trim($query) !== '') $args['search'] = $query;
    $url = add_query_arg($args, 'https://gitlab.com/api/v4/projects');
    $key = 'rb33_gitlab_' . md5($section . '|' . strtolower($query));
    $cached = get_transient($key);
    if (false !== $cached) return $cached;
    $response = wp_remote_get($url, array('timeout' => 12, 'headers' => array('Accept' => 'application/json', 'User-Agent' => 'RBarut33-WordPress-Add')));
    if (is_wp_error($response) || 200 !== (int)wp_remote_retrieve_response_code($response)) return new WP_Error('rb33_gitlab_remote', 'GitLab sonuçlarına şu anda ulaşılamıyor.');
    $items = json_decode(wp_remote_retrieve_body($response), true);
    if (!is_array($items)) $items = array();
    set_transient($key, $items, 10 * MINUTE_IN_SECONDS);
    return $items;
}

function rb33_add_codeberg_results($section, $query) {
    $kind_terms = $section === 'themes' ? 'wordpress theme' : 'wordpress plugin';
    $terms = trim($query) !== '' ? trim($query) . ' ' . $kind_terms : $kind_terms;
    $url = add_query_arg(array('limit' => 24, 'includeDesc' => 'true', 'q' => $terms, 'sort' => 'stars', 'order' => 'desc'), 'https://codeberg.org/api/v1/repos/search');
    $key = 'rb33_codeberg_' . md5($section . '|' . strtolower($terms));
    $cached = get_transient($key);
    if (false !== $cached) return $cached;
    $response = wp_remote_get($url, array('timeout' => 12, 'headers' => array('Accept' => 'application/json', 'User-Agent' => 'RBarut33-WordPress-Add')));
    if (is_wp_error($response) || 200 !== (int)wp_remote_retrieve_response_code($response)) return new WP_Error('rb33_codeberg_remote', 'Codeberg sonuçlarına şu anda ulaşılamıyor.');
    $data = json_decode(wp_remote_retrieve_body($response), true);
    $items = isset($data['data']) && is_array($data['data']) ? $data['data'] : array();
    set_transient($key, $items, 10 * MINUTE_IN_SECONDS);
    return $items;
}

/** WordPress.org dil paketlerini her tema/eklenti için ayrı sorgular ve önbelleğe alır. */
function rb33_add_language_names($section, $slug, $version) {
    if (!$slug || !$version) return array();
    $type = $section === 'themes' ? 'themes' : 'plugins';
    $key = 'rb33_add_lang_' . md5($type . '|' . $slug . '|' . $version);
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

function rb33_add_wordpress_results($section, $query) {
    $args = array('browse' => 'featured', 'per_page' => 24);
    if (trim($query) !== '') {
        $args['search'] = $query;
        unset($args['browse']);
    }
    if ($section === 'themes') {
        $args['fields'] = array('description' => true, 'sections' => false, 'rating' => true, 'ratings' => true, 'downloaded' => true, 'downloadlink' => true, 'last_updated' => true, 'preview_url' => true, 'screenshot_url' => true);
        $response = themes_api('query_themes', $args);
        if (is_wp_error($response)) return $response;
        return (is_object($response) && isset($response->themes) && is_array($response->themes)) ? $response->themes : array();
    }
    $args['fields'] = array('description' => true, 'sections' => false, 'rating' => true, 'ratings' => true, 'downloaded' => true, 'last_updated' => true, 'icons' => true, 'active_installs' => true, 'downloadlink' => true);
    $response = plugins_api('query_plugins', $args);
    if (is_wp_error($response)) return $response;
    return (is_object($response) && isset($response->plugins) && is_array($response->plugins)) ? $response->plugins : array();
}

function rb33_add_upload_package() {
    $is_theme = sanitize_key(wp_unslash($_POST['rb33_upload_section'] ?? 'themes')) === 'themes';
    $capability = $is_theme ? 'install_themes' : 'install_plugins';
    if (!current_user_can($capability)) wp_die('Bu işlem için yetkiniz bulunmuyor.');
    check_admin_referer('rb33_add_upload');
    if (empty($_FILES['rb33_package']['name'])) wp_die('Yüklenecek ZIP dosyasını seçin.');
    require_once ABSPATH . 'wp-admin/includes/file.php';
    require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
    $upload = wp_handle_upload($_FILES['rb33_package'], array('test_form'=>false,'mimes'=>array('zip'=>'application/zip')));
    if (isset($upload['error'])) wp_die(esc_html($upload['error']));
    $skin = new Automatic_Upgrader_Skin();
    $upgrader = $is_theme ? new Theme_Upgrader($skin) : new Plugin_Upgrader($skin);
    $installed = $upgrader->install($upload['file']);
    if (file_exists($upload['file'])) @unlink($upload['file']);
    $target_page = $is_theme ? (sanitize_key(wp_unslash($_POST['rb33_upload_section'] ?? 'themes')) === 'themes' ? 'rb33-theme-upload' : 'rb33-plugin-upload') : 'rb33-plugin-upload';
    $target = admin_url(($is_theme ? 'themes.php?page=' . $target_page : 'plugins.php?page=' . $target_page) . '&embedded=1');
    wp_safe_redirect(add_query_arg('rb33_uploaded', $installed ? '1' : '0', $target));
    exit;
}
add_action('admin_post_rb33_add_upload_package','rb33_add_upload_package');
function rb33_add_page() {
    $page = isset($_GET['page']) ? sanitize_key($_GET['page']) : 'rb33-theme-add';
    $section = in_array($page, array('rb33-plugin-add','rb33-plugin-upload'), true) ? 'plugins' : 'themes';
    $upload_only = in_array($page, array('rb33-theme-upload','rb33-plugin-upload'), true);
    $capability = $section === 'themes' ? 'install_themes' : 'install_plugins';
    if (!current_user_can($capability)) wp_die('Bu sayfaya erişim izniniz bulunmuyor.');
    $is_theme = $section === 'themes';
    $allowed_platforms = array('wordpress', 'github', 'gitlab', 'codeberg');
    $platform = isset($_GET['platform']) ? sanitize_key($_GET['platform']) : 'wordpress';
    if (!in_array($platform, $allowed_platforms, true)) $platform = 'wordpress';
    $query = isset($_GET['q']) ? sanitize_text_field(wp_unslash($_GET['q'])) : '';
    $language_filter = isset($_GET['language']) ? sanitize_key(wp_unslash($_GET['language'])) : 'all';
    $heading = $upload_only ? 'Yükle' : 'Ekle';
    if ($upload_only) {
        $results = array();
    } elseif ($platform === 'wordpress') {
        if ($section === 'themes' && !function_exists('themes_api')) require_once ABSPATH . 'wp-admin/includes/theme.php';
        if ($section === 'plugins' && !function_exists('plugins_api')) require_once ABSPATH . 'wp-admin/includes/plugin-install.php';
        $results = rb33_add_wordpress_results($section, $query);
    }
    elseif ($platform === 'github') $results = rb33_add_github_results($section, $platform, $query);
    elseif ($platform === 'gitlab') $results = rb33_add_gitlab_results($section, $query);
    elseif ($platform === 'codeberg') $results = rb33_add_codeberg_results($section, $query);
    else $results = array();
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
    <div class="wrap rb33-add-wrap">
      <h1><?php echo esc_html($heading); ?></h1>
      <p class="description"><?php echo $upload_only ? 'ZIP dosyasını seçerek yükleyebilirsiniz.' : ($is_theme ? 'Platformu seçin; temalar aşağıda listelensin.' : 'Platformu seçin; eklentiler aşağıda listelensin.'); ?></p>
      <?php if (!$upload_only) : ?><form method="get" class="rb33-add-search">
        <input type="hidden" name="page" value="<?php echo esc_attr($page); ?>">
        <?php if (!empty($_GET['embedded'])) : ?><input type="hidden" name="embedded" value="1"><?php endif; ?>
        <div class="rb33-platform-select">
          <label for="rb33-add-platform">Platform</label>
          <select id="rb33-add-platform" name="platform" aria-label="Platform seçin" onchange="this.form.submit()">
            <option value="wordpress" <?php selected($platform, 'wordpress'); ?>>WordPress.org</option>
            <option value="github" <?php selected($platform, 'github'); ?>>GitHub</option>
            <option value="gitlab" <?php selected($platform, 'gitlab'); ?>>GitLab</option>
            <option value="codeberg" <?php selected($platform, 'codeberg'); ?>>Codeberg</option>
          </select>
        </div>
        <div class="rb33-platform-query">
          <label for="rb33-add-q"><?php echo $is_theme ? 'Tema ara' : 'Eklenti ara'; ?></label>
          <input id="rb33-add-q" type="search" name="q" value="<?php echo esc_attr($query); ?>" placeholder="<?php echo $is_theme ? 'Tema adı veya özellik...' : 'Eklenti adı veya özellik...'; ?>">
        </div>
        <?php if ($query !== '' && $platform === 'wordpress') : ?><div class="rb33-language-filter"><label for="rb33-add-language">Dil</label><select id="rb33-add-language" name="language"><option value="all" <?php selected($language_filter, 'all'); ?>>Tüm diller</option><option value="tr_TR" <?php selected($language_filter, 'tr_TR'); ?>>Türkçe</option></select></div><?php endif; ?>
        <button class="button button-primary" type="submit">Ara</button>
        <button class="button" type="button" id="rb33-toggle-upload" aria-expanded="false">Yükle</button>
      </form><?php endif; ?>
      <section id="rb33-inline-upload" <?php echo $upload_only ? '' : 'hidden'; ?> class="rb33-inline-upload">
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" enctype="multipart/form-data">
          <?php wp_nonce_field('rb33_add_upload'); ?>
          <input type="hidden" name="action" value="rb33_add_upload_package">
          <input type="hidden" name="rb33_upload_section" value="<?php echo esc_attr($section); ?>">
          <label for="rb33-package-file">ZIP dosyası</label>
          <input id="rb33-package-file" type="file" name="rb33_package" accept=".zip,application/zip" required>
          <button class="button button-primary" type="submit">Yükle</button>
        </form>
      </section>
      <?php if (isset($_GET['rb33_uploaded'])) : ?><div class="notice notice-<?php echo $_GET['rb33_uploaded'] === '1' ? 'success' : 'warning'; ?>"><p><?php echo $_GET['rb33_uploaded'] === '1' ? 'Paket başarıyla yüklendi.' : 'Paket yüklenemedi; WordPress dosya ve klasör izinlerini kontrol edin.'; ?></p></div><?php endif; ?>
      <?php if (!$upload_only) : ?><h2 class="rb33-add-results-title"><?php echo $query === '' ? ($is_theme ? 'Temalar' : 'Eklentiler') : 'Arama Sonuçları'; ?></h2>
      <?php if (is_wp_error($results)) : ?>
        <div class="notice notice-warning"><p><?php echo esc_html($results->get_error_message()); ?></p></div>
      <?php elseif (empty($results)) : ?>
        <p><?php
          echo 'Bu platformda sonuç bulunamadı.';
        ?></p>
      <?php else : ?>
        <div class="rb33-add-results">
          <?php foreach ($results as $item) :
            if ($platform === 'wordpress') :
              $slug = isset($item->slug) ? $item->slug : '';
              $name = isset($item->name) ? $item->name : '';
              $description = isset($item->description) ? wp_strip_all_tags($item->description) : '';
              $item_version = isset($item->version) ? (string) $item->version : '';
              $language_names = ($language_filter === 'tr_TR') ? rb33_add_language_names($section, $slug, $item_version) : array();
              $has_turkish = (bool) array_filter($language_names, function($language_name) { return stripos($language_name, 'tr_TR') !== false; });
              if ($language_filter === 'tr_TR' && $language_names && !$has_turkish) continue;
              $language_text = $language_names ? implode(', ', array_slice($language_names, 0, 8)) : ($language_filter === 'tr_TR' ? 'Dil bilgisi alınamadı; sonuç listesi korunmuştur.' : 'Dil bilgisi ayrıntılar bölümünden kontrol edilebilir.');
              $image = '';
              $target = '';
              $install = '';
              if ($is_theme) {
                $image = isset($item->screenshot_url) ? $item->screenshot_url : '';
                $target = isset($item->preview_url) ? $item->preview_url : 'https://wordpress.org/themes/' . rawurlencode($slug) . '/';
                $install = wp_nonce_url(add_query_arg(array('action' => 'install-theme', 'theme' => $slug), admin_url('update.php')), 'install-theme_' . $slug);
              } else {
                $icons = isset($item->icons) && is_object($item->icons) ? (array) $item->icons : (isset($item->icons) && is_array($item->icons) ? $item->icons : array());
                $image = isset($icons['1x']) ? $icons['1x'] : (isset($icons['default']) ? $icons['default'] : '');
                $target = 'https://wordpress.org/plugins/' . rawurlencode($slug) . '/';
                $install = wp_nonce_url(add_query_arg(array('action' => 'install-plugin', 'plugin' => $slug), admin_url('update.php')), 'install-plugin_' . $slug);
              }
              ?>
              <article class="rb33-add-item">
                <?php if ($image) : ?><img src="<?php echo esc_url($image); ?>" alt="" loading="lazy"><?php else : ?><div class="rb33-add-placeholder"><?php echo $is_theme ? 'Tema' : 'Eklenti'; ?></div><?php endif; ?>
                <div class="rb33-add-item-body">
                  <h3><?php echo esc_html($name); ?></h3>
                  <p><?php echo esc_html(wp_trim_words($description, 24)); ?></p>
                  <p class="rb33-add-languages"><strong>Dil desteği:</strong> <?php echo esc_html($language_text); ?></p>
                  <div class="rb33-add-item-actions">
                    <a class="button" href="<?php echo esc_url($target); ?>" target="_blank" rel="noopener">Ayrıntılar</a>
                    <a class="button button-primary" href="<?php echo esc_url($install); ?>">Kur</a>
                  </div>
                </div>
              </article>
            <?php elseif (in_array($platform, array('github','gitlab','codeberg'), true)) :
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
              if ($name === '' || $url === '' || $install_identity === '' || $zip_url === '') continue;
              $description = (string)($item['description'] ?? '');
              ?>
              <article class="rb33-add-item">
                <?php if ($image) : ?><img src="<?php echo esc_url($image); ?>" alt="" loading="lazy"><?php else : ?><div class="rb33-add-placeholder"><?php echo esc_html(ucfirst($platform)); ?></div><?php endif; ?>
                <div class="rb33-add-item-body">
                  <h3><?php echo esc_html($name); ?></h3>
                  <p><?php echo esc_html(wp_trim_words((string) $description, 24)); ?></p>
                  <p class="rb33-add-languages"><strong>Dil desteği:</strong> Depo kaydında doğrulanmış dil paketi bilgisi bulunmuyor.</p>
                  <div class="rb33-add-item-actions">
                    <a class="button" href="<?php echo esc_url($url); ?>" target="_blank" rel="noopener">Depoyu Aç</a>
                    <?php if (!empty($zip_url) && $name !== '' && $url !== '' && $install_identity !== '') : ?>
                      <form method="post" class="rb33-repo-install-form">
                        <?php wp_nonce_field('rb33_repo_install'); ?>
                        <input type="hidden" name="rb33_repo_install" value="1">
                        <input type="hidden" name="rb33_repo_platform" value="<?php echo esc_attr($platform); ?>">
                        <input type="hidden" name="rb33_repo_identity" value="<?php echo esc_attr($install_identity); ?>">
                        <button class="button button-primary" type="submit">Kur</button>
                      </form>
                    <?php endif; ?>
                  </div>
                </div>
              </article>
            <?php endif; endforeach; ?>
        </div>
      <?php endif; ?><?php endif; ?>
    </div>
    <style>
      .rb33-inline-upload{margin:0 0 16px;padding:10px;background:#f4ead5;border-left:3px solid #006400}.rb33-inline-upload[hidden]{display:none}.rb33-inline-upload form{display:flex;gap:8px;align-items:center;flex-wrap:wrap}.rb33-inline-upload label{display:flex;flex-direction:column;gap:6px;color:#800020;font-weight:700}
      #rb33-toggle-upload{min-height:30px!important;height:30px!important;padding:0 8px!important;background:transparent!important;border:0!important;box-shadow:none!important;color:#800020!important;font-weight:500!important}
      #rb33-toggle-upload:hover,#rb33-toggle-upload:focus{background:transparent!important;border:0!important;box-shadow:none!important;color:#006400!important;text-decoration:underline}
      #rb33-toggle-upload[aria-expanded="true"]{background:transparent!important;color:#006400!important}
      .rb33-add-wrap{max-width:1180px}
      .rb33-add-search{display:grid;grid-template-columns:minmax(150px,190px) minmax(160px,1fr) auto auto;align-items:end;gap:12px;margin:22px 0 26px;padding:16px;background:#fffaf0;border:1px solid #d2b48c;border-left:4px solid #800020;max-width:100%;box-sizing:border-box}
      .rb33-platform-select,.rb33-platform-query,.rb33-language-filter,.rb33-price-filter{display:flex;flex-direction:column;gap:6px;min-width:0}
      .rb33-add-search label{display:block;color:#800020;font-weight:600;font-size:13px}
      .rb33-add-search select{display:block;width:100%;min-width:0;max-width:100%;height:42px;border:1px solid #800020;border-radius:3px;background-color:#fffdf6;color:#222;padding:0 34px 0 11px;box-sizing:border-box}
      .rb33-add-search input[type=search]{display:block;width:100%;min-width:0;max-width:none;height:42px;border:1px solid #800020;border-radius:3px;background:#fffdf6;padding:0 12px;box-sizing:border-box}
      .rb33-add-search .button{min-height:30px;height:30px;padding:0 12px;white-space:nowrap;line-height:28px}
      .rb33-add-search #rb33-toggle-upload{width:auto!important;grid-column:auto!important}
      .rb33-add-search select:focus,.rb33-add-search input[type=search]:focus{outline:2px solid #006400;outline-offset:1px}
rb33-add-results-title{margin:18px 0;color:#800020}
      .rb33-add-results{display:grid;grid-template-columns:repeat(auto-fill,minmax(245px,1fr));gap:16px}
      .rb33-add-item{min-width:0;overflow:hidden;background:#fffaf0;border:1px solid #d2b48c;border-top:5px solid #800020;display:flex;flex-direction:column}
      .rb33-add-item>img{display:block;width:100%;height:150px;object-fit:contain;background:#fff;padding:8px;box-sizing:border-box}
      .rb33-add-item .rb33-add-placeholder{height:150px;display:flex;align-items:center;justify-content:center;background:#f2e5ca;color:#800020;font-weight:700}
      .rb33-add-item-body{display:flex;flex:1;flex-direction:column;padding:14px;gap:8px}
      .rb33-add-item h3{margin:0;color:#800020;font-size:17px}
      .rb33-add-item p{margin:0;line-height:1.45}.rb33-add-item .rb33-add-languages{padding:8px;background:#f4ead5;border-left:3px solid #006400;font-size:12px;line-height:1.4;color:#3b3026}
      .rb33-add-item-actions{display:flex;gap:8px;flex-wrap:wrap;margin-top:auto;padding-top:8px}.rb33-repo-install-form{display:inline-flex;margin:0}
      .rb33-add-item-actions .button-primary{background:#800020;border-color:#800020}
      .rb33-add-item-actions .button-primary:hover{background:#006400;border-color:#006400}
      @media(max-width:680px){.rb33-add-search{grid-template-columns:minmax(0,1fr) minmax(0,1.5fr);gap:10px;padding:12px}.rb33-add-search .button{grid-column:auto;width:auto}}
      @media(max-width:390px){.rb33-add-search{grid-template-columns:1fr}.rb33-add-search .button{grid-column:auto;width:100%}.rb33-add-results{grid-template-columns:1fr}}
    </style>
    <script>
    (function(){var b=document.getElementById('rb33-toggle-upload'),p=document.getElementById('rb33-inline-upload');if(!b||!p)return;b.addEventListener('click',function(){var open=p.hidden;p.hidden=!open;b.setAttribute('aria-expanded',open?'true':'false');if(open){var f=p.querySelector('input[type=file]');if(f)f.focus();}});})();
    </script>
    <?php
}

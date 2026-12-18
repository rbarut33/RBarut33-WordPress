<?php
/**
 * RBarut33 tema ve eklenti katalogları.
 * Temalar Görünüm altında, eklentiler Eklentiler altında ayrı tutulur.
 */
if (!defined('ABSPATH')) { exit; }

function rb33_catalog_menu() {
    if (current_user_can('edit_themes')) {
        add_submenu_page('themes.php', 'RBarut33 Temalar', 'RBarut33 Temalar', 'edit_themes', 'rb33-theme-catalog', 'rb33_catalog_page');
    }
    if (current_user_can('activate_plugins')) {
        add_submenu_page('plugins.php', 'RBarut33 Eklentiler', 'RBarut33 Eklentiler', 'activate_plugins', 'rb33-plugin-catalog', 'rb33_catalog_page');
    }
}
/* Katalog işlemleri, tekil Tema kaynakları / Eklenti kaynakları menülerinden açılır. */

function rb33_catalog_search_url($section, $platform, $query) {
    $query = trim((string) $query);
    if ($query === '') return '';
    if ($platform === 'github') {
        return 'https://github.com/search?' . http_build_query(array('q' => $query, 'type' => 'repositories'));
    }
    if ($platform === 'rbarut33') {
        return 'https://github.com/rbarut33/' . ($section === 'themes' ? 'RBarut33-tema' : 'RBarut33-WordPress');
    }
    $path = $section === 'themes' ? 'theme-install.php' : 'plugin-install.php';
    return add_query_arg(array('tab' => 'search', 'type' => $section === 'themes' ? 'theme' : 'term', 's' => $query), admin_url($path));
}

function rb33_catalog_page() {
    if (!current_user_can('manage_options')) return;
    $page = isset($_GET['page']) ? sanitize_key($_GET['page']) : 'rb33-theme-catalog';
    $section = $page === 'rb33-plugin-catalog' ? 'plugins' : 'themes';
    $platform = isset($_GET['platform']) ? sanitize_key($_GET['platform']) : 'wordpress';
    if (!in_array($platform, array('wordpress', 'github', 'rbarut33'), true)) $platform = 'wordpress';
    $query = isset($_GET['q']) ? sanitize_text_field(wp_unslash($_GET['q'])) : '';
    $search_url = rb33_catalog_search_url($section, $platform, $query);
    $themes = wp_get_themes(array('allowed' => true));
    $plugins = get_plugins();
    $theme_page = admin_url('admin.php?page=rb33-theme-catalog');
    $plugin_page = admin_url('admin.php?page=rb33-plugin-catalog');
    ?>
    <div class="wrap rb33-catalog-wrap">
        <h1><?php echo $section === 'themes' ? 'RBarut33 Temalar' : 'RBarut33 Eklentiler'; ?></h1>
        <p class="description">Tema ve eklenti ekranları ayrı tutulur. İşlem seçenekleri bu sayfanın içindeki sekmelerden yönetilir; gereksiz alt menü oluşturulmaz.</p>
        <nav class="rb33-catalog-tabs" aria-label="Tema ve eklenti bölümleri">
            <a class="<?php echo $section === 'themes' ? 'active' : ''; ?>" href="<?php echo esc_url($theme_page); ?>">Temalar</a>
            <a class="<?php echo $section === 'plugins' ? 'active' : ''; ?>" href="<?php echo esc_url($plugin_page); ?>">Eklentiler</a>
        </nav>
        <section class="rb33-catalog-card">
            <h2><?php echo $section === 'themes' ? 'Yüklü temalar' : 'Yüklü eklentiler'; ?></h2>
            <div class="rb33-installed-grid">
            <?php if ($section === 'themes') : foreach ($themes as $theme) : ?>
                <article><strong><?php echo esc_html($theme->get('Name')); ?></strong><small>Sürüm <?php echo esc_html($theme->get('Version')); ?> · <?php echo esc_html($theme->get('Author')); ?></small><a href="<?php echo esc_url(admin_url('themes.php')); ?>">Tema ekranını aç</a></article>
            <?php endforeach; else : foreach ($plugins as $plugin) : ?>
                <article><strong><?php echo esc_html($plugin['Name']); ?></strong><small>Sürüm <?php echo esc_html($plugin['Version']); ?> · <?php echo esc_html($plugin['Author']); ?></small><a href="<?php echo esc_url(admin_url('plugins.php')); ?>">Eklenti ekranını aç</a></article>
            <?php endforeach; endif; ?>
            </div>
        </section>
        <section class="rb33-catalog-card rb33-catalog-actions">
            <h2><?php echo $section === 'themes' ? 'Tema ekle veya yükle' : 'Eklenti ekle veya yükle'; ?></h2>
            <p><?php echo $section === 'themes' ? 'Tema ZIP dosyası yükleyin veya seçtiğiniz platformda tema arayın.' : 'Eklenti ZIP dosyası yükleyin veya seçtiğiniz platformda eklenti arayın.'; ?></p>
            <a class="button button-primary" href="<?php echo esc_url($section === 'themes' ? admin_url('theme-install.php?tab=upload') : admin_url('plugin-install.php?tab=upload')); ?>">ZIP yükle</a>
            <a class="button" href="<?php echo esc_url($section === 'themes' ? admin_url('theme-install.php') : admin_url('plugin-install.php')); ?>">Katalogda ara</a>
            <form method="get" class="rb33-catalog-search">
                <input type="hidden" name="page" value="<?php echo esc_attr($page); ?>">
                <label>Platform
                    <select name="platform"><option value="wordpress" <?php selected($platform, 'wordpress'); ?>>WordPress.org</option><option value="github" <?php selected($platform, 'github'); ?>>GitHub</option><option value="rbarut33" <?php selected($platform, 'rbarut33'); ?>>RBarut33 deposu</option></select>
                </label>
                <label>Arama <input type="search" name="q" value="<?php echo esc_attr($query); ?>" placeholder="<?php echo $section === 'themes' ? 'Tema adı' : 'Eklenti adı'; ?>"></label>
                <button class="button button-primary" type="submit">Ara</button>
            </form>
            <?php if ($search_url) : ?><p><a class="button" target="_blank" rel="noopener" href="<?php echo esc_url($search_url); ?>">Platformda aramayı aç</a></p><?php endif; ?>
        </section>
    </div>
    <style>
    .rb33-catalog-wrap{max-width:1180px}.rb33-catalog-tabs{display:flex;gap:0;margin:20px 0}.rb33-catalog-tabs a{padding:12px 22px;background:#006400;color:#fff;text-decoration:none;font-weight:700;border-right:1px solid #faf3e0}.rb33-catalog-tabs a.active,.rb33-catalog-tabs a:hover{background:#5c0017;color:#fff}.rb33-catalog-card{background:#faf3e0;border:1px solid #d2b48c;border-top:6px solid #5c0017;padding:20px;margin:18px 0}.rb33-installed-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:12px}.rb33-installed-grid article{border:1px solid #d2b48c;background:#fffaf0;padding:14px;display:flex;flex-direction:column;gap:7px}.rb33-installed-grid small{color:#1f1f1f}.rb33-installed-grid a{color:#5c0017;font-weight:700}.rb33-catalog-search{display:flex;align-items:end;gap:12px;flex-wrap:wrap;margin-top:18px}.rb33-catalog-search label{display:flex;flex-direction:column;gap:5px;font-weight:700;color:#1f1f1f}.rb33-catalog-search input,.rb33-catalog-search select{min-width:230px;padding:9px;border:1px solid #5c0017;border-radius:0;color:#1f1f1f;background:#fff}.rb33-catalog-wrap .button{border-radius:0}.rb33-catalog-wrap .button-primary{background:#5c0017;border-color:#5c0017;color:#fff}.rb33-catalog-wrap .button-primary:hover{background:#006400;border-color:#006400;color:#fff}
    </style>
    <?php
}

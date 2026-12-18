<?php
/**
 * RBarut33 Tasarım / Eklenti Kataloğu
 * WordPress tema ve eklenti ekranlarını tek bir yönetim girişinde toplar.
 */
if (!defined('ABSPATH')) { exit; }

function rb33_catalog_menu() {
    add_menu_page(
        'RBarut33 Tasarım ve Eklentiler',
        'Tasarım / Eklentiler',
        'manage_options',
        'rb33-catalog',
        'rb33_catalog_page',
        'dashicons-layout',
        58
    );
}
add_action('admin_menu', 'rb33_catalog_menu', 20);

function rb33_catalog_search_url($section, $platform, $query) {
    $query = trim((string) $query);
    if ($query === '') return '';
    if ($platform === 'github') {
        return 'https://github.com/search?' . http_build_query(array('q' => $query, 'type' => 'repositories'));
    }
    if ($platform === 'rbarut33') {
        return 'https://github.com/rbarut33/' . ($section === 'themes' ? 'RBarut33-tema' : 'RBarut33-WordPress');
    }
    $type = $section === 'themes' ? 'theme' : 'term';
    $path = $section === 'themes' ? 'theme-install.php' : 'plugin-install.php';
    return add_query_arg(array('tab' => 'search', 'type' => $type, 's' => $query), admin_url($path));
}

function rb33_catalog_page() {
    if (!current_user_can('manage_options')) return;
    $section = isset($_GET['section']) && $_GET['section'] === 'plugins' ? 'plugins' : 'themes';
    $platform = isset($_GET['platform']) ? sanitize_key($_GET['platform']) : 'wordpress';
    if (!in_array($platform, array('wordpress', 'github', 'rbarut33'), true)) $platform = 'wordpress';
    $query = isset($_GET['q']) ? sanitize_text_field(wp_unslash($_GET['q'])) : '';
    $search_url = rb33_catalog_search_url($section, $platform, $query);
    $themes = wp_get_themes(array('allowed' => true));
    $plugins = get_plugins();
    ?>
    <div class="wrap rb33-catalog-wrap">
        <h1>RBarut33 Tasarım ve Eklentiler</h1>
        <p class="description">WordPress çekirdeği ayrı kalır. Bu ekran yalnızca sitenin tasarım ve eklenti yönetimini tek girişte toplar.</p>
        <nav class="rb33-catalog-tabs" aria-label="Katalog bölümleri">
            <a class="<?php echo $section === 'themes' ? 'active' : ''; ?>" href="<?php echo esc_url(admin_url('admin.php?page=rb33-catalog&section=themes')); ?>">Temalar</a>
            <a class="<?php echo $section === 'plugins' ? 'active' : ''; ?>" href="<?php echo esc_url(admin_url('admin.php?page=rb33-catalog&section=plugins')); ?>">Eklentiler</a>
        </nav>
        <section class="rb33-catalog-card">
            <h2><?php echo $section === 'themes' ? 'Yüklü temalar' : 'Yüklü eklentiler'; ?></h2>
            <div class="rb33-installed-grid">
            <?php if ($section === 'themes') : foreach ($themes as $theme) : ?>
                <article><strong><?php echo esc_html($theme->get('Name')); ?></strong><small>Sürüm <?php echo esc_html($theme->get('Version')); ?> · <?php echo esc_html($theme->get('Author')); ?></small><a href="<?php echo esc_url(admin_url('themes.php')); ?>">WordPress tema ekranını aç</a></article>
            <?php endforeach; else : foreach ($plugins as $file => $plugin) : ?>
                <article><strong><?php echo esc_html($plugin['Name']); ?></strong><small>Sürüm <?php echo esc_html($plugin['Version']); ?> · <?php echo esc_html($plugin['Author']); ?></small><a href="<?php echo esc_url(admin_url('plugins.php')); ?>">WordPress eklenti ekranını aç</a></article>
            <?php endforeach; endif; ?>
            </div>
        </section>
        <section class="rb33-catalog-card rb33-catalog-actions">
            <h2>Yükle veya ekle</h2>
            <p><strong>Yükle:</strong> WordPress’in güvenli ZIP yükleme alanını açar. <strong>Ekle:</strong> seçtiğiniz platformda arama yapar.</p>
            <a class="button button-primary" href="<?php echo esc_url($section === 'themes' ? admin_url('theme-install.php?tab=upload') : admin_url('plugin-install.php?tab=upload')); ?>">Yükle</a>
            <a class="button" href="<?php echo esc_url($section === 'themes' ? admin_url('theme-install.php') : admin_url('plugin-install.php')); ?>">Ekle</a>
            <form method="get" class="rb33-catalog-search">
                <input type="hidden" name="page" value="rb33-catalog"><input type="hidden" name="section" value="<?php echo esc_attr($section); ?>">
                <label>Platform
                    <select name="platform"><option value="wordpress" <?php selected($platform, 'wordpress'); ?>>WordPress.org (standart)</option><option value="github" <?php selected($platform, 'github'); ?>>GitHub</option><option value="rbarut33" <?php selected($platform, 'rbarut33'); ?>>RBarut33 GitHub depoları</option></select>
                </label>
                <label>Arama <input type="search" name="q" value="<?php echo esc_attr($query); ?>" placeholder="Örn. RBarut33 Tasarım"></label>
                <button class="button button-primary" type="submit">Ara</button>
            </form>
            <?php if ($search_url) : ?><p><a class="button" target="_blank" rel="noopener" href="<?php echo esc_url($search_url); ?>">Seçilen platformda aramayı aç</a></p><?php endif; ?>
        </section>
    </div>
    <style>
    .rb33-catalog-wrap{max-width:1180px}.rb33-catalog-tabs{display:flex;gap:0;margin:20px 0}.rb33-catalog-tabs a{padding:12px 22px;background:#8fbc8f;color:#800020;text-decoration:none;font-weight:700;border-right:1px solid #faf3e0}.rb33-catalog-tabs a.active,.rb33-catalog-tabs a:hover{background:#006400;color:#fff}.rb33-catalog-card{background:#faf3e0;border:1px solid #d2b48c;border-top:6px solid #800020;padding:20px;margin:18px 0}.rb33-installed-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:12px}.rb33-installed-grid article{border:1px solid #d2b48c;background:#fffaf0;padding:14px;display:flex;flex-direction:column;gap:7px}.rb33-installed-grid small{color:#5d514b}.rb33-installed-grid a{color:#800020;font-weight:700}.rb33-catalog-search{display:flex;align-items:end;gap:12px;flex-wrap:wrap;margin-top:18px}.rb33-catalog-search label{display:flex;flex-direction:column;gap:5px;font-weight:700}.rb33-catalog-search input,.rb33-catalog-search select{min-width:230px;padding:9px;border:1px solid #800020;border-radius:0}.rb33-catalog-wrap .button{border-radius:0}.rb33-catalog-wrap .button-primary{background:#800020;border-color:#800020}.rb33-catalog-wrap .button-primary:hover{background:#006400;border-color:#006400}
    </style>
    <?php
}

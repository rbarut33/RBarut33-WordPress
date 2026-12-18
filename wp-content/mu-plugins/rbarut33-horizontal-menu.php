<?php
/**
 * Plugin Name: RBarut33 Yatay Menü ve Hesap Alanı
 * Description: Web ve yönetim üst menülerini hazır sayfa seçenekleri ve sıra numaralarıyla yönetir.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

/* Hazır bağlantı kataloğu: kullanıcı yalnızca görünmesini istediği satıra sıra numarası verir. */
function rb33_horizontal_menu_catalog() {
    return array(
        'web' => array(
            'home'       => array( 'label' => 'Ana sayfa', 'url' => home_url( '/' ) ),
            'blog'       => array( 'label' => 'Yazılar', 'url' => get_post_type_archive_link( 'post' ) ?: home_url( '/' ) ),
            'pages'      => array( 'label' => 'Sayfalar', 'url' => home_url( '/?post_type=page' ) ),
            'categories' => array( 'label' => 'Kategoriler', 'url' => home_url( '/?cat=1' ) ),
            'tags'       => array( 'label' => 'Etiketler', 'url' => home_url( '/?tag=' ) ),
            'comments'   => array( 'label' => 'Yorumlar', 'url' => home_url( '/#comments' ) ),
            'admin'      => array( 'label' => 'Admin arayüzü', 'url' => admin_url() ),
            'profile'    => array( 'label' => 'Profilim', 'url' => admin_url( 'profile.php' ) ),
        ),
        'admin' => array(
            'dashboard'    => array( 'label' => 'Admin ana sayfa', 'url' => admin_url() ),
            'site'         => array( 'label' => 'Web sitesi', 'url' => home_url( '/' ) ),
            'posts'        => array( 'label' => 'Yazılar', 'url' => admin_url( 'edit.php' ) ),
            'add_post'     => array( 'label' => 'Yeni yazı', 'url' => admin_url( 'post-new.php' ) ),
            'media'        => array( 'label' => 'Medya', 'url' => admin_url( 'upload.php' ) ),
            'pages'        => array( 'label' => 'Sayfalar', 'url' => admin_url( 'edit.php?post_type=page' ) ),
            'comments'     => array( 'label' => 'Yorumlar', 'url' => admin_url( 'edit-comments.php' ) ),
            'appearance'   => array( 'label' => 'Görünüm', 'url' => admin_url( 'themes.php' ) ),
            'themes'       => array( 'label' => 'Temalar', 'url' => admin_url( 'themes.php' ) ),
            'add_theme'    => array( 'label' => 'Tema ekle', 'url' => admin_url( 'theme-install.php' ) ),
            'theme_custom' => array( 'label' => 'Tema özelleştirme', 'url' => admin_url( 'customize.php' ) ),
            'theme_editor' => array( 'label' => 'Tema dosya düzenleyicisi', 'url' => admin_url( 'theme-editor.php' ) ),
            'plugins'      => array( 'label' => 'Eklentiler', 'url' => admin_url( 'plugins.php' ) ),
            'add_plugin'   => array( 'label' => 'Eklenti ekle', 'url' => admin_url( 'plugin-install.php' ) ),
            'plugin_editor'=> array( 'label' => 'Eklenti dosya düzenleyicisi', 'url' => admin_url( 'plugin-editor.php' ) ),
            'menus'        => array( 'label' => 'Menüler', 'url' => admin_url( 'nav-menus.php' ) ),
            'widgets'      => array( 'label' => 'Bileşenler', 'url' => admin_url( 'widgets.php' ) ),
            'users'        => array( 'label' => 'Kullanıcılar', 'url' => admin_url( 'users.php' ) ),
            'tools'        => array( 'label' => 'Araçlar', 'url' => admin_url( 'tools.php' ) ),
            'settings'     => array( 'label' => 'Ayarlar', 'url' => admin_url( 'options-general.php' ) ),
            'redirect'     => array( 'label' => 'Yönlendirme / Bakım modu', 'url' => admin_url( 'options-general.php?page=rb33-redirect' ) ),
            'mcp'          => array( 'label' => 'MCP bağlantısı', 'url' => admin_url( 'options-general.php?page=rbarut33-system' ) ),
            'general_settings' => array( 'label' => 'Genel ayarlar', 'url' => admin_url( 'options-general.php' ) ),
            'reading_settings' => array( 'label' => 'Okuma ayarları', 'url' => admin_url( 'options-reading.php' ) ),
            'writing_settings' => array( 'label' => 'Yazma ayarları', 'url' => admin_url( 'options-writing.php' ) ),
            'discussion_settings' => array( 'label' => 'Tartışma ayarları', 'url' => admin_url( 'options-discussion.php' ) ),
            'permalink_settings' => array( 'label' => 'Kalıcı bağlantılar', 'url' => admin_url( 'options-permalink.php' ) ),
            'menu_manager' => array( 'label' => 'Yatay Menü Yönetimi', 'url' => admin_url( 'options-general.php?page=rb33-horizontal-menu' ) ),
            'profile'      => array( 'label' => 'Profilim', 'url' => admin_url( 'profile.php' ) ),
        ),
    );
}

function rb33_horizontal_menu_orders( $panel ) {
    $all = get_option( 'rb33_horizontal_menu_orders', array() );
    return isset( $all[ $panel ] ) && is_array( $all[ $panel ] ) ? $all[ $panel ] : array();
}

function rb33_horizontal_menu_ordered_items( $panel ) {
    $catalog = rb33_horizontal_menu_catalog();
    $options = $catalog[ $panel ] ?? array();
    $orders = rb33_horizontal_menu_orders( $panel );
    $selected = array();
    foreach ( $options as $key => $item ) {
        $number = isset( $orders[ $key ] ) ? absint( $orders[ $key ] ) : 0;
        if ( $number > 0 ) {
            $item['key'] = $key;
            $item['order'] = $number;
            $selected[] = $item;
        }
    }
    usort( $selected, function ( $a, $b ) {
        if ( $a['order'] === $b['order'] ) { return strcmp( $a['label'], $b['label'] ); }
        return $a['order'] <=> $b['order'];
    } );
    return $selected;
}

add_action( 'admin_menu', function () {
    add_options_page( 'Yatay Menü Yönetimi', 'Yatay Menü Yönetimi', 'manage_options', 'rb33-horizontal-menu', 'rb33_horizontal_menu_settings_page' );

    /* Hesap ve çıkış sol dikey menünün en altındadır. */
    add_menu_page( 'Hesap ve Çıkış', 'Hesap', 'read', 'profile.php', '', 'dashicons-admin-users', 999 );
    remove_submenu_page( 'users.php', 'profile.php' );
    global $submenu;
    if ( ! isset( $submenu['profile.php'] ) ) { $submenu['profile.php'] = array(); }
    $submenu['profile.php'][] = array( 'Çıkış yap', 'read', wp_logout_url( admin_url() ) );
}, 9999 );

add_action( 'admin_bar_menu', function ( $bar ) {
    if ( is_admin() ) {
        $bar->remove_node( 'my-account' );
        $bar->add_node( array(
            'id' => 'rb33-admin-panel',
            'title' => '<span class="ab-icon dashicons dashicons-dashboard" aria-hidden="true"></span><span class="ab-label">Admin paneli</span>',
            'href' => admin_url(),
        ) );
        foreach ( rb33_horizontal_menu_ordered_items( 'admin' ) as $item ) {
            $bar->add_node( array(
                'id' => 'rb33-admin-' . sanitize_key( $item['key'] ),
                'title' => esc_html( $item['label'] ),
                'href' => esc_url( $item['url'] ),
            ) );
        }
    } elseif ( is_user_logged_in() && current_user_can( 'manage_options' ) ) {
        $bar->add_node( array(
            'id' => 'rb33-web-panel',
            'title' => '<span class="ab-icon dashicons dashicons-admin-site-alt3" aria-hidden="true"></span><span class="ab-label">Web paneli</span>',
            'href' => home_url( '/' ),
        ) );
        foreach ( rb33_horizontal_menu_ordered_items( 'web' ) as $item ) {
            $bar->add_node( array(
                'id' => 'rb33-web-' . sanitize_key( $item['key'] ),
                'title' => esc_html( $item['label'] ),
                'href' => esc_url( $item['url'] ),
            ) );
        }
    }
}, 1000 );

function rb33_horizontal_menu_save() {
    if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'Bu işlem için yetkiniz yok.', 'Yetki gerekli', array( 'response' => 403 ) ); }
    check_admin_referer( 'rb33_horizontal_menu_save' );
    $catalog = rb33_horizontal_menu_catalog();
    $saved = array( 'web' => array(), 'admin' => array() );

    foreach ( array( 'web', 'admin' ) as $panel ) {
        $raw = isset( $_POST[ 'rb33_' . $panel ] ) && is_array( $_POST[ 'rb33_' . $panel ] ) ? wp_unslash( $_POST[ 'rb33_' . $panel ] ) : array();
        foreach ( $catalog[ $panel ] as $key => $item ) {
            $number = isset( $raw[ $key ] ) ? absint( $raw[ $key ] ) : 0;
            if ( $number > 0 ) { $saved[ $panel ][ $key ] = min( 999, $number ); }
        }
    }
    update_option( 'rb33_horizontal_menu_orders', $saved, false );
    wp_safe_redirect( add_query_arg( array( 'page' => 'rb33-horizontal-menu', 'updated' => '1' ), admin_url( 'options-general.php' ) ) );
    exit;
}
add_action( 'admin_post_rb33_horizontal_menu_save', 'rb33_horizontal_menu_save' );

function rb33_horizontal_menu_render_panel( $panel, $title, $description ) {
    $catalog = rb33_horizontal_menu_catalog()[ $panel ];
    $orders = rb33_horizontal_menu_orders( $panel );
    echo '<section class="rb33-menu-order-panel"><h2>' . esc_html( $title ) . '</h2><p>' . esc_html( $description ) . '</p>';
    echo '<table class="widefat striped"><thead><tr><th>Sayfa / bağlantı seçeneği</th><th style="width:180px">Görünme sırası</th></tr></thead><tbody>';
    foreach ( $catalog as $key => $item ) {
        $value = isset( $orders[ $key ] ) ? absint( $orders[ $key ] ) : '';
        echo '<tr><td><strong>' . esc_html( $item['label'] ) . '</strong><br><code>' . esc_html( $item['url'] ) . '</code></td>';
        echo '<td><input type="number" min="0" max="999" step="1" name="rb33_' . esc_attr( $panel ) . '[' . esc_attr( $key ) . ']" value="' . esc_attr( $value ) . '" placeholder="0 = gizli" /></td></tr>';
    }
    echo '</tbody></table><p class="description">0 veya boş: gizli. 1, 2, 3…: soldan sağa bu sırayla görünür. Aynı numara verilirse adlarına göre sıralanır.</p></section>';
}

function rb33_horizontal_menu_settings_page() {
    if ( ! current_user_can( 'manage_options' ) ) { return; }
    ?>
    <div class="wrap rb33-horizontal-menu-wrap">
      <h1>Yatay Menü Yönetimi</h1>
      <p>İki üst paneli ayrı ayrı düzenleyin. Bağlantı eklemek için adres yazmanız gerekmez; hazır seçeneklerden istediğinize sıra numarası vermeniz yeterlidir.</p>
      <?php if ( isset( $_GET['updated'] ) ) : ?><div class="notice notice-success is-dismissible"><p>Menü sıraları kaydedildi.</p></div><?php endif; ?>
      <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
        <input type="hidden" name="action" value="rb33_horizontal_menu_save"><?php wp_nonce_field( 'rb33_horizontal_menu_save' ); ?>
        <?php rb33_horizontal_menu_render_panel( 'web', '1. Web paneli', 'Sitede, giriş yapmış yöneticiye görünen üst çubukta kullanılacak bağlantılar.' ); ?>
        <?php rb33_horizontal_menu_render_panel( 'admin', '2. Admin paneli', 'WordPress yönetim ekranının üst çubuğunda kullanılacak bağlantılar.' ); ?>
        <?php submit_button( 'Sıralamayı kaydet' ); ?>
      </form>
    </div>
    <?php
}

add_action( 'admin_head', function () {
    echo '<style>
    .rb33-horizontal-menu-wrap .rb33-menu-order-panel{max-width:1100px;margin:22px 0;padding:18px;background:#fffaf0;border:1px solid #d2b48c}
    .rb33-horizontal-menu-wrap .rb33-menu-order-panel h2{margin-top:0;color:#800020}
    .rb33-horizontal-menu-wrap .rb33-menu-order-panel td{vertical-align:middle;padding:10px}
    .rb33-horizontal-menu-wrap .rb33-menu-order-panel td code{white-space:normal;overflow-wrap:anywhere}
    .rb33-horizontal-menu-wrap .rb33-menu-order-panel input[type=number]{width:100%;max-width:130px;min-height:38px}
    @media(max-width:782px){.rb33-horizontal-menu-wrap .rb33-menu-order-panel{padding:10px}.rb33-horizontal-menu-wrap .rb33-menu-order-panel th:last-child{width:105px!important}}
    </style>';
}, 100 );

/* Dikey yönetim menüsü ilk kullanımda simge modunda açılır; WordPress'in kendi aç/kapat düğmesi tercihi saklar. */
add_action( 'admin_footer', function () {
    ?>
    <script>
    (function(){
      if(!document.body || !window.getUserSetting || !window.setUserSetting)return;
      var saved=window.getUserSetting('mfold');
      if(saved===undefined || saved===null || saved===''){
        document.body.classList.add('folded');
        window.setUserSetting('mfold','f');
      }
    })();
    </script>
    <?php
}, 1 );

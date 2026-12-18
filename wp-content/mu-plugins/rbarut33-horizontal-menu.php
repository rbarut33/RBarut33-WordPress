<?php
/**
 * Plugin Name: RBarut33 Yatay Menü ve Hesap Alanı
 * Description: Yatay yönetim kısayollarını kullanıcıya bırakan boş menü düzenleyicisi; hesap bağlantılarını sol menünün altına taşır.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

/* Yatay menü başlangıçta bilerek boştur. Menü bağlantılarını site yöneticisi ekler. */
function rb33_horizontal_menu_items() {
    $items = get_option( 'rb33_horizontal_menu_items', array() );
    return is_array( $items ) ? $items : array();
}

add_action( 'admin_menu', function () {
    add_options_page(
        'Yatay Menü Yönetimi',
        'Yatay Menü Yönetimi',
        'manage_options',
        'rb33-horizontal-menu',
        'rb33_horizontal_menu_settings_page'
    );

    /* Hesap bağlantısı sol dikey menünün en altına alınır. */
    add_menu_page(
        'Hesap ve Çıkış',
        'Hesap',
        'read',
        'profile.php',
        '',
        'dashicons-admin-users',
        999
    );
    remove_submenu_page( 'users.php', 'profile.php' );
    /* Alt menüye doğrudan güvenli WordPress çıkış adresi eklenir. */
    global $submenu;
    if ( ! isset( $submenu['profile.php'] ) ) { $submenu['profile.php'] = array(); }
    $submenu['profile.php'][] = array( 'Çıkış yap', 'read', wp_logout_url( admin_url() ) );
}, 9999 );

add_action( 'admin_bar_menu', function ( $bar ) {
    /* Profil yalnızca yönetim ekranında sağ üstten kaldırılır; sol menüde Hesap altında yer alır. */
    if ( is_admin() ) { $bar->remove_node( 'my-account' ); }

    $items = rb33_horizontal_menu_items();
    if ( ! current_user_can( 'manage_options' ) || empty( $items ) ) { return; }

    $bar->add_node( array(
        'id'    => 'rb33-horizontal-shortcuts',
        'title' => '<span class="ab-icon dashicons dashicons-menu" aria-hidden="true"></span><span class="ab-label">Kısayollar</span>',
        'href'  => admin_url( 'options-general.php?page=rb33-horizontal-menu' ),
        'meta'  => array( 'class' => 'rb33-horizontal-shortcuts' ),
    ) );

    foreach ( $items as $index => $item ) {
        if ( empty( $item['label'] ) || empty( $item['url'] ) ) { continue; }
        $bar->add_node( array(
            'id'     => 'rb33-horizontal-link-' . (int) $index,
            'parent' => 'rb33-horizontal-shortcuts',
            'title'  => esc_html( $item['label'] ),
            'href'   => esc_url( $item['url'] ),
            'meta'   => array( 'class' => 'rb33-horizontal-link' ),
        ) );
    }
}, 1000 );

function rb33_horizontal_menu_save() {
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( 'Bu işlem için yetkiniz yok.', 'Yetki gerekli', array( 'response' => 403 ) );
    }
    check_admin_referer( 'rb33_horizontal_menu_save' );

    $raw = isset( $_POST['rb33_menu'] ) && is_array( $_POST['rb33_menu'] )
        ? wp_unslash( $_POST['rb33_menu'] )
        : array();
    $clean = array();

    foreach ( $raw as $item ) {
        if ( ! is_array( $item ) ) { continue; }
        $label = sanitize_text_field( $item['label'] ?? '' );
        $url   = esc_url_raw( trim( (string) ( $item['url'] ?? '' ) ), array( 'http', 'https' ) );
        if ( $label === '' || $url === '' ) { continue; }
        $scheme = strtolower( (string) wp_parse_url( $url, PHP_URL_SCHEME ) );
        if ( ! in_array( $scheme, array( 'http', 'https' ), true ) ) { continue; }
        $clean[] = array( 'label' => $label, 'url' => $url );
    }

    update_option( 'rb33_horizontal_menu_items', array_values( $clean ), false );
    wp_safe_redirect( add_query_arg( array( 'page' => 'rb33-horizontal-menu', 'updated' => '1' ), admin_url( 'options-general.php' ) ) );
    exit;
}
add_action( 'admin_post_rb33_horizontal_menu_save', 'rb33_horizontal_menu_save' );

function rb33_horizontal_menu_settings_page() {
    if ( ! current_user_can( 'manage_options' ) ) { return; }
    $items = rb33_horizontal_menu_items();
    ?>
    <div class="wrap rb33-horizontal-menu-wrap">
      <h1>Yatay Menü Yönetimi</h1>
      <p>Üst yatay yönetim çubuğunda görünmesini istediğiniz sayfaların bağlantılarını buradan kendiniz ekleyin. Liste başlangıçta boştur; sizin eklemediğiniz hiçbir sayfa bağlantısı otomatik olarak eklenmez.</p>
      <?php if ( isset( $_GET['updated'] ) ) : ?>
        <div class="notice notice-success is-dismissible"><p>Yatay menü ayarları kaydedildi.</p></div>
      <?php endif; ?>
      <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="rb33-horizontal-menu-form">
        <input type="hidden" name="action" value="rb33_horizontal_menu_save">
        <?php wp_nonce_field( 'rb33_horizontal_menu_save' ); ?>
        <div class="rb33-horizontal-menu-panel">
          <h2>Menü bağlantıları ve görünme sırası</h2>
          <p>Her satıra bir sayfa adı ve tam bağlantı adresi girin. Satırları yukarı/aşağı taşıyarak üst menüdeki sıralamayı belirleyin.</p>
          <div id="rb33-horizontal-menu-rows">
            <?php foreach ( $items as $i => $item ) : ?>
              <div class="rb33-horizontal-menu-row">
                <label><span>Görünen ad</span><input type="text" name="rb33_menu[<?php echo (int) $i; ?>][label]" value="<?php echo esc_attr( $item['label'] ?? '' ); ?>" placeholder="Örn. Tema ayarları"></label>
                <label><span>Sayfa bağlantısı</span><input type="url" name="rb33_menu[<?php echo (int) $i; ?>][url]" value="<?php echo esc_attr( $item['url'] ?? '' ); ?>" placeholder="https://..."></label>
                <div class="rb33-horizontal-menu-actions">
                  <button type="button" class="button rb33-row-up" aria-label="Yukarı taşı">↑</button>
                  <button type="button" class="button rb33-row-down" aria-label="Aşağı taşı">↓</button>
                  <button type="button" class="button rb33-row-remove">Kaldır</button>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
          <button type="button" class="button" id="rb33-horizontal-menu-add">+ Bağlantı ekle</button>
        </div>
        <?php submit_button( 'Menü sırasını kaydet' ); ?>
      </form>
    </div>
    <script>
    (function(){
      var list=document.getElementById('rb33-horizontal-menu-rows');
      var add=document.getElementById('rb33-horizontal-menu-add');
      if(!list||!add)return;
      function renumber(){Array.prototype.forEach.call(list.children,function(row,i){row.querySelectorAll('input').forEach(function(input){input.name=input.name.replace(/rb33_menu\[\d+\]/,'rb33_menu['+i+']');});});}
      function bind(row){
        row.querySelector('.rb33-row-remove').addEventListener('click',function(){row.remove();renumber();});
        row.querySelector('.rb33-row-up').addEventListener('click',function(){if(row.previousElementSibling){list.insertBefore(row,row.previousElementSibling);renumber();}});
        row.querySelector('.rb33-row-down').addEventListener('click',function(){if(row.nextElementSibling){list.insertBefore(row.nextElementSibling,row);renumber();}});
      }
      Array.prototype.forEach.call(list.children,bind);
      add.addEventListener('click',function(){
        var i=list.children.length;
        var row=document.createElement('div');row.className='rb33-horizontal-menu-row';
        row.innerHTML='<label><span>Görünen ad</span><input type="text" name="rb33_menu['+i+'][label]" placeholder="Örn. Tema ayarları"></label><label><span>Sayfa bağlantısı</span><input type="url" name="rb33_menu['+i+'][url]" placeholder="https://..."></label><div class="rb33-horizontal-menu-actions"><button type="button" class="button rb33-row-up" aria-label="Yukarı taşı">↑</button><button type="button" class="button rb33-row-down" aria-label="Aşağı taşı">↓</button><button type="button" class="button rb33-row-remove">Kaldır</button></div>';
        list.appendChild(row);bind(row);row.querySelector('input').focus();
      });
    })();
    </script>
    <?php
}

add_action( 'admin_head', function () {
    echo '<style>
    .rb33-horizontal-menu-wrap .rb33-horizontal-menu-panel{max-width:1050px;margin-top:20px;padding:20px;background:#fffaf0;border:1px solid #d2b48c}
    .rb33-horizontal-menu-wrap .rb33-horizontal-menu-row{display:grid;grid-template-columns:minmax(160px,1fr) minmax(240px,2fr) auto;gap:12px;align-items:end;padding:14px 0;border-bottom:1px solid #e3d5c4}
    .rb33-horizontal-menu-wrap .rb33-horizontal-menu-row label{display:flex;flex-direction:column;gap:6px;font-weight:600}
    .rb33-horizontal-menu-wrap .rb33-horizontal-menu-row input{width:100%;min-height:38px}
    .rb33-horizontal-menu-wrap .rb33-horizontal-menu-actions{display:flex;gap:5px;flex-wrap:wrap}
    .rb33-horizontal-menu-wrap .rb33-horizontal-menu-actions .button{min-height:36px}
    #rb33-horizontal-menu-add{margin-top:15px}
    @media(max-width:782px){.rb33-horizontal-menu-wrap .rb33-horizontal-menu-row{grid-template-columns:1fr}.rb33-horizontal-menu-wrap .rb33-horizontal-menu-actions{justify-content:flex-start}}
    </style>';
}, 100 );

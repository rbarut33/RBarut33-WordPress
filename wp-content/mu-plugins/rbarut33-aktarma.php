<?php
/**
 * RBarut33 Aktarma ve Kullanıcı Kısayolları.
 * WordPress'in yerleşik içe/dışa aktarma ve kişisel veri araçlarını tek ekranda toplar.
 */
if (!defined('ABSPATH')) { exit; }

function rb33_transfer_register_menu() {
    add_submenu_page('tools.php', 'Aktarma', 'Aktarma', 'manage_options', 'rb33-transfer', 'rb33_transfer_page');
    remove_submenu_page('tools.php', 'import.php');
    remove_submenu_page('tools.php', 'export.php');
    remove_submenu_page('tools.php', 'export-personal-data.php');
    remove_submenu_page('tools.php', 'erase-personal-data.php');

    add_users_page('E-posta aboneleri', 'E-posta aboneleri', 'list_users', 'rb33-users-subscribers', function () { rb33_users_role_redirect('subscriber'); });
    add_users_page('Üyeler', 'Üyeler', 'list_users', 'rb33-users-members', function () { rb33_users_role_redirect('rb33_member'); });
    add_users_page('İçerik sağlayıcıları', 'İçerik sağlayıcıları', 'list_users', 'rb33-users-contributors', function () { rb33_users_role_redirect('contributor'); });
    add_users_page('Yazarlar', 'Yazarlar', 'list_users', 'rb33-users-authors', function () { rb33_users_role_redirect('author'); });
    add_users_page('Editörler', 'Editörler', 'list_users', 'rb33-users-editors', function () { rb33_users_role_redirect('editor'); });
}
add_action('admin_menu', 'rb33_transfer_register_menu', 1002);

function rb33_transfer_member_role() {
    if (!get_role('rb33_member')) add_role('rb33_member', 'Üye', array('read' => true));
}
add_action('init', 'rb33_transfer_member_role', 5);

function rb33_users_role_redirect($role) {
    if (!current_user_can('list_users')) wp_die('Bu sayfaya erişim izniniz bulunmuyor.');
    wp_safe_redirect(add_query_arg('role', $role, admin_url('users.php')));
    exit;
}

function rb33_transfer_page() {
    if (!current_user_can('manage_options')) wp_die('Bu sayfaya erişim izniniz bulunmuyor.');
    $views = array(
        'import' => array('İçe aktar', 'import.php'),
        'export' => array('Dışa aktar', 'export.php'),
        'personal-export' => array('Kişisel verileri dışa aktar', 'export-personal-data.php'),
        'personal-erase' => array('Kişisel verileri silme talepleri', 'erase-personal-data.php'),
    );
    $view = isset($_GET['view']) ? sanitize_key(wp_unslash($_GET['view'])) : 'import';
    if (!isset($views[$view])) $view = 'import';
    $frame_url = add_query_arg('rb33_transfer_frame', '1', admin_url($views[$view][1]));
    echo '<div class="wrap rb33-transfer-wrap">';
    echo '<h1>Aktarma</h1><p class="description">İçe aktarma, dışa aktarma ve kişisel veri işlemleri tek ekranda toplanmıştır. İşlemler WordPress’in yerleşik araçlarıyla yürütülür.</p>';
    echo '<nav class="rb33-transfer-tabs" aria-label="Aktarma işlemleri">';
    foreach ($views as $key => $item) {
        $url = add_query_arg(array('page' => 'rb33-transfer', 'view' => $key), admin_url('tools.php'));
        echo '<a class="button ' . ($view === $key ? 'button-primary' : '') . '" href="' . esc_url($url) . '">' . esc_html($item[0]) . '</a>';
    }
    echo '</nav>';
    echo '<iframe class="rb33-transfer-frame" title="' . esc_attr($views[$view][0]) . '" src="' . esc_url($frame_url) . '" loading="eager"></iframe>';
    echo '</div>';
}
add_action('admin_head', function () {
    if (empty($_GET['rb33_transfer_frame'])) return;
    echo '<style>
      #adminmenumain,#wpadminbar,#wpfooter{display:none!important}
      #wpcontent{margin-left:0!important;padding-left:0!important}
      #wpbody{padding-top:0!important}
      #wpbody-content{padding-bottom:0!important}
      #wpbody-content>.wrap{max-width:none!important;margin:0!important;padding:12px!important}
      html.wp-toolbar{padding-top:0!important}
      body.wp-admin{background:#faf3e0!important}
    </style>';
}, 100);

add_action('admin_head-tools.php', function () {
    if (empty($_GET['page']) || sanitize_key(wp_unslash($_GET['page'])) !== 'rb33-transfer') return;
    echo '<style>
      .rb33-transfer-wrap{max-width:1200px}
      .rb33-transfer-tabs{display:flex;flex-wrap:wrap;gap:8px;margin:14px 0 12px}
      .rb33-transfer-tabs .button{min-height:38px}
      .rb33-transfer-frame{display:block;width:100%;height:calc(100vh - 245px);min-height:620px;border:1px solid #d2b48c;background:#faf3e0}
      @media(max-width:782px){
        .rb33-transfer-wrap{margin:3px auto 8px!important;padding:8px 10px!important}
        .rb33-transfer-tabs{gap:6px}
        .rb33-transfer-tabs .button{width:100%;justify-content:center}
        .rb33-transfer-frame{height:calc(100vh - 300px);min-height:520px}
      }
    </style>';
}, 100);

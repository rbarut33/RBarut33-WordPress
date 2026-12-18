<?php
/**
 * Plugin Name: RBarut33 Yönetim Menüsü
 * Description: Alt menüler aşağı açılmaz, yanda ayrı pencerede açılır; mobil menü boşluğu giderilir.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

add_action( 'admin_head', function () { ?>
<style>
@media screen and (max-width:782px){
  .auto-fold #adminmenuback,.auto-fold #adminmenuwrap,.auto-fold #adminmenu{width:190px}
  .wp-responsive-open #wpcontent,.wp-responsive-open #wpfooter{right:-190px!important}
}
#adminmenu li.menu-top > .wp-submenu{display:none!important}
#adminmenu li.menu-top.rb-acik > .wp-submenu{display:block!important;position:fixed!important;left:var(--rb-sol)!important;top:var(--rb-ust)!important;right:auto!important;width:170px!important;max-height:var(--rb-boy);overflow-y:auto;margin:0!important;z-index:100000;box-shadow:0 6px 18px rgba(0,0,0,.35)!important}
</style>
<?php }, 99 );

add_action( 'admin_print_footer_scripts', function () { ?>
<script>
(function(){
  var menu = document.getElementById('adminmenu');
  if (!menu) return;
  function kapat(){ menu.querySelectorAll('li.rb-acik').forEach(function(li){ li.classList.remove('rb-acik'); }); }
  menu.addEventListener('click', function(e){
    var a = e.target.closest('a.menu-top');
    if (!a) return;
    var li = a.parentNode, sub = li.querySelector(':scope > .wp-submenu');
    if (!sub || sub.querySelectorAll('li').length <= 1) return;
    e.preventDefault(); e.stopPropagation();
    var acik = li.classList.contains('rb-acik');
    kapat();
    if (acik) return;
    var r = li.getBoundingClientRect();
    li.classList.add('rb-acik');
    var yukseklik = Math.min(sub.scrollHeight, window.innerHeight - 56);
    var ust = Math.max(50, Math.min(r.top, window.innerHeight - yukseklik - 6));
    sub.style.setProperty('--rb-sol', r.right + 'px');
    sub.style.setProperty('--rb-ust', ust + 'px');
    sub.style.setProperty('--rb-boy', (window.innerHeight - ust - 6) + 'px');
  }, true);
  document.addEventListener('click', function(e){ if (!menu.contains(e.target)) kapat(); });
  window.addEventListener('scroll', kapat);
  window.addEventListener('resize', kapat);
})();
</script>
<?php }, 99 );

/* Sol menüde "Siteyi Göster" bağlantısı */
add_action( 'admin_menu', function () {
    add_menu_page( 'Siteyi Göster', 'Siteyi Göster', 'read', home_url( '/' ), '', 'dashicons-visibility', 1 );
} );

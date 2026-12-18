<?php
/* RBarut33 kurulum ekranı: stil sayfanın içine yazılır, tarayıcı önbelleğinden etkilenmez. */
if ( ! defined( 'ABSPATH' ) ) { exit; }
ob_start( function ( $html ) {
    return preg_replace( '~\bWordPress\b(?!\.(org|com|net))~u', 'RBarut33', $html );
} );
?>
<style>
html{background:#FAF3E0}
body{background:#FAF3E0!important;font-family:"Times New Roman",Times,serif!important;border-color:#800020!important}
#logo{display:block!important;width:100%!important;height:96px!important;margin:-10px 0 0!important;padding:0!important;text-indent:-9999px;overflow:hidden;background-image:url("../wp-content/uploads/rbarut33-logo.png"),url("../wp-content/themes/rbarut33/assets/img/logo.png?v=3")!important;background-position:center!important;background-size:contain!important;background-repeat:no-repeat!important}
.rb-sekmeler{display:grid;grid-template-columns:repeat(5,1fr);gap:5px;align-items:end;border-bottom:2px solid #800020;margin:8px 0 18px;padding:0 4px}
.rb-sekmeler span{height:40px;line-height:40px;text-align:center;border:2px solid #800020;border-bottom:0;border-radius:8px 8px 0 0;color:#800020;font-size:20px}
.rb-sekmeler span:first-child{height:46px;line-height:46px;background:rgba(128,0,32,.1)}
h1,h2,th,label{color:#800020!important;font-family:"Times New Roman",Times,serif!important}
input[type=text],input[type=password],input[type=email],select{background:#fffdf6!important;border:1.5px solid #800020!important;border-radius:8px!important}
.wp-core-ui .button,.wp-core-ui .button-primary{background:#800020!important;border-color:#800020!important;color:#fff!important;border-radius:8px}
a{color:#800020}
</style>
<?php

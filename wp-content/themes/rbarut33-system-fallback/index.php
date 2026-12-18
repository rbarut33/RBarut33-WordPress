<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>RBarut33 - Tema yüklenmedi</title>
<style>
*{box-sizing:border-box}body{margin:0;min-height:100vh;background:#800020;color:#3e2723;font-family:Georgia,"Times New Roman",serif;padding:24px 16px}.rb33-fallback{width:min(760px,100%);margin:3vh auto;background:#faf3e0;border:1px solid #d2b48c;border-top:9px solid #800020;box-shadow:0 15px 40px rgba(0,0,0,.28);padding:34px 28px;text-align:center}.rb33-fallback h1{color:#800020;margin:0 0 14px;font-size:clamp(28px,5vw,42px)}.rb33-fallback p{font-size:18px;line-height:1.65}.rb33-fallback a{display:inline-block;background:#800020;color:#fff;text-decoration:none;padding:12px 18px;margin:8px 4px;font-weight:700}.rb33-fallback a:hover{background:#006400}.rb33-fallback small{display:block;margin-top:24px;color:#6d5b52}
</style>
</head>
<body><main class="rb33-fallback">
<h1>RBarut33 teması yüklenmedi</h1>
<p>WordPress çalışıyor ancak bu kurulumda bir ön yüz teması seçilmedi.</p>
<?php if ( current_user_can( 'install_themes' ) ) : ?>
<p>Yönetim panelinden yeni bir tema ekleyebilir veya tema dosyası yükleyebilirsiniz.</p>
<a href="<?php echo esc_url( admin_url( 'themes.php' ) ); ?>">Tema yönetimine git</a>
<a href="<?php echo esc_url( admin_url( 'theme-install.php?tab=upload' ) ); ?>">Tema yükle</a>
<?php else : ?><p>Site yöneticisinden bir tema yüklemesini isteyin.</p><?php endif; ?>
<small>RBarut33 WordPress sistemi</small>
</main></body></html>

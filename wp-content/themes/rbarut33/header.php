<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo('charset'); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#800020">
<?php /* Yandex/Bing/Google doğrulama etiketleri: Görünüm > Özelleştir > Site etiketleri (inc/head-tags.php, wp_head ile eklenir) */ ?>
<meta name="color-scheme" content="light">
<meta name="application-name" content="RBarut33">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-title" content="RBarut33">
<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
<script><?php readfile(get_template_directory() . '/assets/js/rb-head.js'); ?></script>
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?> data-page-type="<?php echo is_singular('post') ? 'item' : 'index'; ?>">
<?php wp_body_open(); ?>
<script>window._loaderStart=Date.now();</script>
<div id="global-loader" aria-hidden="true" role="presentation"><div class="loader-content"><svg class="loader-ring" id="loader-ring-svg" aria-hidden="true" focusable="false"><path class="ring-left" fill="none" stroke="#0a9a3e" stroke-width="2" stroke-linecap="round"/><path class="ring-right" fill="none" stroke="#0a9a3e" stroke-width="2" stroke-linecap="round"/></svg><div class="wave-bars"><span class="wave-bar"></span><span class="wave-bar"></span><span class="wave-bar"></span><span class="wave-bar"></span><span class="wave-bar"></span></div></div></div>
<a class="rb-skip" href="#rb-icerik">Ana içeriğe geç</a>
<div data-ad="<?php echo esc_attr(get_bloginfo('name')); ?>" data-simge="<?php echo esc_url(rbarut33_icon_url()); ?>" hidden="hidden" id="rb-app-data"></div>
<div class="main-container">
  <div class="book-wrapper" id="bookWrapper">
<header class="header-container" id="header-container">
  <?php if (is_front_page()) : ?><h1 class="rb-home-h1"><?php bloginfo('name'); ?></h1><?php endif; ?>
  <a aria-label="RBarut33 - Ana sayfa" href="<?php echo esc_url(home_url('/')); ?>" id="logo-container" rel="home">
<img alt='RBarut33 logosu: altın RB harfleri, kırmızı tüy kalem ve açık kitap' decoding='async' src='<?php echo esc_url(rbarut33_logo_url()); ?>' fetchpriority='high' height='78' itemprop='logo' loading='eager' width='206'/>
  </a>
  <div aria-label="Ana menü" class="header-buttons" role="navigation">
    <?php if (rbarut33_menu_visible('home')) : ?><a class='bookmark-tab' href='/' id='home-btn' title='İçindekiler'><svg viewBox='3 3 18 14'><path d='M3 13H5V11H3V13ZM3 17H5V15H3V17ZM3 9H5V7H3V9ZM7 13H21V11H7V13ZM7 17H21V15H7V17ZM7 9H21V7H7V9ZM3 5H21V3H3V5Z'></path></svg></a><?php endif; ?>
    <?php if (rbarut33_menu_visible('random')) : ?><a aria-label='Rastgele Yazı' class='bookmark-tab' href='<?php echo esc_url(rbarut33_random_url(is_singular('post') ? get_queried_object_id() : 0)); ?>' rel='nofollow' title='Rastgele Yazı'><i class='fa-solid fa-shuffle'></i></a><?php endif; ?>
    <?php if (rbarut33_menu_visible('kategoriler')) : ?><a aria-label='Kategoriler' class='bookmark-tab' href='<?php echo rbarut33_menu_link("kategoriler"); ?>' title='Kategoriler'><i class='fa-solid fa-table-list'></i></a><?php endif; ?>
    <?php if (rbarut33_menu_visible('kurallar')) : ?><a class='bookmark-tab' href='<?php echo rbarut33_menu_link("kurallar"); ?>' title='Kurallar'><i class='fa-solid fa-scale-balanced'></i></a><?php endif; ?>
    <?php if (rbarut33_menu_visible('hakkimda')) : ?><a class='bookmark-tab' href='<?php echo rbarut33_menu_link("hakkimda"); ?>' title='Hakkımda'><i class='fa-solid fa-address-card'></i></a><?php endif; ?>
    <?php if (rbarut33_menu_visible('iletisim')) : ?><a class='bookmark-tab' href='<?php echo rbarut33_menu_link("iletisim"); ?>' rel='noopener' target='_blank' title='İletişim'><i class='fa-solid fa-envelope'></i></a><?php endif; ?>
    <?php if (rbarut33_menu_visible('destek')) : ?><a class='bookmark-tab' href='<?php echo rbarut33_menu_link("destek"); ?>' title='Destek Ol'><i class='fa-solid fa-circle-dollar-to-slot'></i></a><?php endif; ?>
    <?php if (rbarut33_menu_visible('soru')) : ?><a class='bookmark-tab' href='<?php echo rbarut33_menu_link("soru"); ?>' title='Soru Sor'><i class='fa-solid fa-circle-question'></i></a><?php endif; ?>
    <?php if (rbarut33_menu_visible('search')) : ?><div class='search-container'><div class='bookmark-tab' id='search-toggle-btn' title='Ara'><svg aria-hidden='true' viewBox='3 1 18 18'><path fill-rule='evenodd' d='M12 1a9 9 0 1 0 0 18 9 9 0 1 0 0-18zM12 2.7a7.3 7.3 0 1 1 0 14.6 7.3 7.3 0 0 1 0-14.6z'></path><path class='rb-pin-sp' d='M12.50 10.00 L12.54 10.07 L12.57 10.16 L12.58 10.25 L12.58 10.35 L12.57 10.45 L12.53 10.56 L12.48 10.66 L12.41 10.75 L12.32 10.84 L12.21 10.92 L12.09 10.99 L11.95 11.03 L11.81 11.06 L11.65 11.07 L11.49 11.05 L11.33 11.01 L11.17 10.95 L11.02 10.86 L10.87 10.74 L10.75 10.60 L10.63 10.44 L10.54 10.26 L10.47 10.07 L10.43 9.86 L10.42 9.64 L10.45 9.42 L10.50 9.19 L10.58 8.97 L10.70 8.76 L10.85 8.56 L11.03 8.38 L11.24 8.23 L11.48 8.10 L11.73 8.00 L12.00 7.94 L12.28 7.91 L12.57 7.93 L12.86 7.98 L13.15 8.08 L13.43 8.21 L13.68 8.39 L13.92 8.60 L14.13 8.85 L14.31 9.13 L14.45 9.44 L14.54 9.77 L14.60 10.12 L14.60 10.47 L14.56 10.83 L14.46 11.19 L14.32 11.53 L14.12 11.86 L13.89 12.16 L13.60 12.43 L13.28 12.66 L12.93 12.85 L12.54 13.00 L12.14 13.09 L11.72 13.12 L11.29 13.10 L10.87 13.02 L10.45 12.88 L10.05 12.68 L9.68 12.43 L9.34 12.12 L9.04 11.77 L8.79 11.37 L8.59 10.94 L8.45 10.48 L8.38 10.00 L8.36 9.51 L8.42 9.01 L8.54 8.52 L8.73 8.05 L8.99 7.60 L9.31 7.19 L9.69 6.81 L10.11 6.49 L10.59 6.23 L11.09 6.03 L11.63 5.90 L12.19 5.84 L12.75 5.86 L13.31 5.96 L13.86 6.13 L14.39 6.38 L14.88 6.70 L15.34 7.09 L15.73 7.54 L16.07 8.04 L16.34 8.59 L16.53 9.18 L16.65 9.79 L16.68 10.42 L16.62 11.05 L16.48 11.68 L16.25 12.29 L15.94 12.87 L15.56 13.40 L15.10 13.88 L14.57 14.30 L13.99 14.65 L13.36 14.91 L12.69 15.10 L12.00 15.19 L11.30 15.18 L10.60 15.09 L9.91 14.89 L9.25 14.61 L8.63 14.23 L8.06 13.77 L7.55 13.23 L7.12 12.63 L6.77 11.96 L6.51 11.25 L6.34 10.51 L6.28 9.74 L6.32 8.97 L6.47 8.20 L6.72 7.46 L7.07 6.75 L7.52 6.09 L8.06 5.49 L8.67 4.96 L9.36 4.52 L10.11 4.17 L10.90 3.93 L11.72 3.79 L12.56 3.77 L13.40 3.85 L14.23 4.06 L15.03 4.37 L15.78 4.79 L16.48 5.31 L17.10 5.93 L17.64 6.63 L18.08 7.40 L18.42 8.23 L18.64 9.10 L18.75 10.00 L19.30 10.00 L19.65 10.00'></path></svg></div></div><?php endif; ?>
  <?php if (function_exists('rbarut33_maintenance_active') && rbarut33_maintenance_active()) : ?><a class='bookmark-tab rb-status-maintenance' href='<?php echo esc_url(is_user_logged_in() ? admin_url('customize.php') : home_url('/')); ?>' title='Bakım modu açık' aria-label='Bakım modu açık'><i class='fa-solid fa-screwdriver-wrench'></i></a><?php elseif (get_option('rbmu_yon_acik') && get_option('rbmu_yon_adres')) : ?><a class='bookmark-tab rb-status-redirect' href='<?php echo esc_url(is_user_logged_in() ? admin_url('customize.php') : home_url('/')); ?>' title='Yönlendirme açık' aria-label='Yönlendirme açık'><i class='fa-solid fa-right-left'></i></a><?php endif; ?>
  </div>
</header>
    <div class="rb-page-frame">
<div aria-hidden='true' class='search-box' id='search-box'><button class='search-clear-btn' id='search-clear-btn' title='Temizle' type='button'><i class='fa-solid fa-trash-can'></i></button><form class='search-form' action='/' method='get'><input autocomplete='off' class='search-input' enterkeyhint='search' name='s' placeholder='Başlıkta ve yazı içinde ara...' type='text' value='<?php echo esc_attr(get_search_query()); ?>'/><button class='search-go' type='submit'>Ara</button><span aria-hidden='true' class='rb-spin rb-mini-load'><i></i><i></i><i></i></span></form></div>
      <main class="page-scrollable-content" id="rb-icerik" role="main" tabindex="-1">

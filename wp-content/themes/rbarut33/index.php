<?php get_header(); ?>
<?php
global $wp_query;
$rb_total = max(1, (int) $wp_query->max_num_pages);
$rb_current = max(1, (int) get_query_var('paged'));
if (!$rb_current) { $rb_current = 1; }
?>
<?php if (have_posts()) : ?>
  <div class="post-title-container item-page">
    <?php if ($rb_current > 1) : ?><a class="title-nav-icon prev" href="<?php echo esc_url(get_previous_posts_page_link()); ?>" title="Daha Yeni Konular" aria-label="Daha Yeni Konular"><i class="fa-solid fa-chevron-left"></i></a><?php endif; ?>
    <?php $rb_h = is_front_page() ? 'h2' : 'h1'; ?><<?php echo $rb_h; ?> class="entry-title">
      <?php if (is_search()) : ?>Arama Sonuçları: <?php echo esc_html(get_search_query()); ?>
      <?php elseif (is_archive()) : ?><?php the_archive_title(); ?>
      <?php else : ?>İÇİNDEKİLER<?php endif; ?>
    </<?php echo $rb_h; ?>>
    <?php if ($rb_current < $rb_total) : ?><a class="title-nav-icon next" href="<?php echo esc_url(get_next_posts_page_link()); ?>" title="Daha Eski Konular" aria-label="Daha Eski Konular"><i class="fa-solid fa-chevron-right"></i></a><?php endif; ?>
  </div>
  <?php $rb_terms = is_search() ? rbarut33_search_terms() : array(); ?>
  <?php if (is_search()) : ?><p class="rb-sr-count"><b><?php echo (int) $wp_query->found_posts; ?></b> yazı bulundu. Arama; yazı başlıklarında ve yazıların tüm metninde yapılır.</p><?php endif; ?>
  <div class="blog-posts hfeed">
  <?php while (have_posts()) : the_post(); ?>
    <article class="toc-item hentry" data-post-id="<?php the_ID(); ?>" data-post-title="<?php echo esc_attr(get_the_title()); ?>" data-post-url="<?php echo esc_url(get_permalink()); ?>">
      <div class="toc-title-row">
        <button class="rb-star rb-star-inline" type="button" aria-label="Listeye ekle"><i class="fa-regular fa-bookmark rb-bk-o" aria-hidden="true"></i><i class="fa-solid fa-bookmark rb-bk-f" aria-hidden="true"></i></button>
        <h2 class="toc-item-title entry-title"><a href="<?php the_permalink(); ?>"><?php if (is_search()) { echo rbarut33_mark(html_entity_decode(get_the_title(), ENT_QUOTES, 'UTF-8'), $rb_terms); } else { the_title(); } ?></a></h2>
      </div>
      <?php if (is_search()) : $rb_si = rbarut33_search_info(get_the_ID(), $rb_terms); ?>
      <div class="rb-sr-hits"><?php if ($rb_si['in_title']) : ?><span class="rb-sr-hit t">Başlıkta geçiyor</span><?php endif; ?><?php if ($rb_si['in_content']) : ?><span class="rb-sr-hit">Metinde <?php echo (int) $rb_si['in_content']; ?> yerde geçiyor</span><?php endif; ?></div>
      <p class="rb-sr-desc"><?php echo $rb_si['snippet']; // phpcs:ignore ?></p>
      <?php endif; ?>
      <div class="toc-middle-content">
        <div class="toc-right-wrapper">
          <div class="toc-meta-row">
            <span class="rb-card-progress rb-bdg" aria-label="Okuma durumu"></span>
            <span class="rb-row-br" aria-hidden="true"></span>
            <time class="rb-card-date" datetime="<?php echo esc_attr(get_the_date('c')); ?>"><?php echo esc_html(get_the_date('j F Y')); ?></time>
            <button class="rb-cm" title="Yorumlar" type="button" aria-label="Yorumlar: <?php echo (int) get_comments_number(); ?>" data-id="<?php the_ID(); ?>"><i class="fa-solid fa-comments" aria-hidden="true"></i> <?php echo (int) get_comments_number(); ?></button>
            <?php $rb_cats = get_the_category(); if ($rb_cats) : ?>
            <div class="toc-tags-row">
              <i class="fa-solid fa-tags" aria-hidden="true"></i>
              <div class="rb-tagfade"><div class="toc-meta-labels">
                <?php foreach (array_slice($rb_cats, 0, 5) as $rb_cat) : ?>
                  <a href="<?php echo esc_url(get_category_link($rb_cat->term_id)); ?>" rel="tag"><?php echo esc_html($rb_cat->name); ?></a>
                <?php endforeach; ?>
              </div></div>
            </div>
            <?php endif; ?>
            <div class="share-container">
            <div class="share-trigger" title="Paylaş"><i class="fa-solid fa-share-nodes"></i></div>
            <span class="rb-sh-meta" data-desc="<?php echo esc_attr(wp_strip_all_tags(get_the_excerpt())); ?>" style="display:none"></span>
            <div class="social-buttons">
              <?php echo rbarut33_share_buttons(get_permalink(), get_the_title(), (string) get_the_post_thumbnail_url(null, 'large')); ?>
</div>
          </div>
          </div>
        </div>
      </div>
      <hr style=" border:none; height:2px; background:linear-gradient(to right, rgba(107,16,38,0), #6b1026 20%, #b3264a 50%, #6b1026 80%, rgba(107,16,38,0) ); box-shadow: 0 0 6px rgba(0,90,40,0.45), 0 0 12px rgba(0,120,50,0.35), 0 0 18px rgba(0,150,60,0.25), 0 0 26px rgba(0,180,70,0.15); margin:5px 0; "/>
    </article>
  <?php endwhile; ?>
  </div>

  <?php if ($rb_total > 1) : ?>
  <div class="rb-num-wrap" id="rb-num-wrap">
    <div aria-live="polite" class="rb-num-info" id="rb-num-info">Sayfa <b><?php echo $rb_current; ?></b> / <b><?php echo $rb_total; ?></b></div>
    <nav aria-label="Sayfa numaraları" class="rb-sr-pager" id="rb-num-pager">
      <?php
      $rb_set = array();
      foreach (array(1, 2, $rb_total - 1, $rb_total, $rb_current - 1, $rb_current, $rb_current + 1) as $rb_x) {
          if ($rb_x >= 1 && $rb_x <= $rb_total) { $rb_set[$rb_x] = true; }
      }
      $rb_list = array_keys($rb_set);
      sort($rb_list);
      ?>
      <?php $rb_prev = 0; foreach ($rb_list as $rb_p) : ?>
        <?php if ($rb_prev && $rb_p - $rb_prev > 1) : ?><span class="rb-pg-gap" aria-hidden="true">…</span><?php endif; ?>
        <a class="rb-pg<?php echo $rb_p === $rb_current ? ' on' : ''; ?>" href="<?php echo esc_url(get_pagenum_link($rb_p)); ?>" data-p="<?php echo $rb_p; ?>"<?php echo $rb_p === $rb_current ? ' aria-current="page"' : ''; ?> aria-label="Sayfa <?php echo $rb_p; ?>"><?php echo $rb_p; ?></a>
        <?php $rb_prev = $rb_p; ?>
      <?php endforeach; ?>
    </nav>
  </div>
  <?php endif; ?>

  <div class="blog-pager" id="blog-pager">
    <div class="pager-nav prev">
      <?php if ($rb_current > 1) : ?>
        <div class="nav-wrapper left">
          <a class="pager-btn" href="<?php echo esc_url(get_previous_posts_page_link()); ?>" id="newer-post-link" title="Daha Yeni Konular"><i class="fa-solid fa-chevron-left"></i></a>
          <h3 class="nav-title title-left" id="newer-post-title">Yeniler</h3>
        </div>
      <?php endif; ?>
    </div>
    <div class="pager-home-container">
      <a class="pager-home-link" href="<?php echo esc_url(home_url('/')); ?>" title="İçindekiler"><svg height="24" viewBox="0 0 24 24" width="24"><path d="M3 13H5V11H3V13ZM3 17H5V15H3V17ZM3 9H5V7H3V9ZM7 13H21V11H7V13ZM7 17H21V15H7V17ZM7 9H21V7H7V9ZM3 5H21V3H3V5Z"></path></svg></a>
    </div>
    <div class="pager-nav next">
      <?php if ($rb_current < $rb_total) : ?>
        <div class="nav-wrapper right">
          <a class="pager-btn" href="<?php echo esc_url(get_next_posts_page_link()); ?>" id="older-post-link" title="Daha Eski Konular"><i class="fa-solid fa-chevron-right"></i></a>
          <h3 class="nav-title title-right-special" id="older-post-title">Eskiler</h3>
        </div>
      <?php endif; ?>
    </div>
  </div>
<?php else : ?>
  <div class="post-title-container item-page rb-nr-title">
    <h1 class="entry-title"><?php echo is_search() ? 'Sonuç Yok' : (is_archive() ? 'Yazı Bulunamadı' : 'İÇİNDEKİLER'); ?></h1>
  </div>
  <?php if (is_search()) : ?>
  <div class="rb-sr-empty">
    <p><strong>“<?php echo esc_html(get_search_query()); ?>”</strong> ile ilgili hiçbir yazı bulunamadı.</p>
    <p>Başka bir kelime deneyebilirsin.</p>
    <form role="search" method="get" class="rb-sr-form" action="<?php echo esc_url(home_url('/')); ?>">
      <input type="search" name="s" value="<?php echo esc_attr(get_search_query()); ?>" placeholder="Ara..." aria-label="Ara">
      <button type="submit">Ara</button>
    </form>
  </div>
  <?php else : ?>
  <div class="error-page-container rb-noresult">
    <span class="error-icon"><i class="fa-solid fa-magnifying-glass-minus"></i></span>
    <p class="error-desc"><?php echo is_archive() ? 'Bu kategoride henüz yayınlanmış bir yazı yok.' : 'İçerik yok.'; ?></p>
  </div>
  <?php endif; ?>
<?php endif; ?>
<?php get_footer(); ?>

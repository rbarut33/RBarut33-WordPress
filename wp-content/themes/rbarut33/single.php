<?php get_header(); ?>
<?php while (have_posts()) : the_post(); ?>
  <?php
    $rb_post_id       = get_the_ID();
    $rb_newer         = get_next_post();       // daha yeni konu  (sol ok)
    $rb_older         = get_previous_post();   // daha eski konu  (sağ ok)
    $rb_author_id     = (int) get_the_author_meta('ID');
    $rb_author_name   = rbarut33_clean_name(get_the_author_meta('user_login', $rb_author_id));
    $rb_author_avatar = get_avatar_url($rb_author_id, array('size' => 480, 'default' => 'mystery'));
    $rb_author_bio    = rbarut33_author_bio($rb_author_id);
    $rb_author_owner  = user_can($rb_author_id, 'edit_others_posts') ? '1' : '0';
    $rb_title         = get_the_title();
    $rb_count         = (int) get_comments_number();

    /* En Yeni: yayımlanan en yeni konu (şu anki konu hariç) */
    $rb_newest_q = new WP_Query(array('post_type' => 'post', 'post_status' => 'publish', 'posts_per_page' => 1, 'post__not_in' => array($rb_post_id), 'ignore_sticky_posts' => true, 'no_found_rows' => true));
    $rb_newest_id = $rb_newest_q->have_posts() ? (int) $rb_newest_q->posts[0]->ID : 0;
    /* Popüler Konu: en çok yorum alan konu (şu anki ve "en yeni" hariç) */
    $rb_popular_q = new WP_Query(array('post_type' => 'post', 'post_status' => 'publish', 'posts_per_page' => 1, 'post__not_in' => array_filter(array($rb_post_id, $rb_newest_id)), 'orderby' => array('comment_count' => 'DESC', 'date' => 'DESC'), 'ignore_sticky_posts' => true, 'no_found_rows' => true));
    $rb_related = array(
        array('label' => 'En Yeni',       'icon' => 'fa-bolt', 'id' => 'newest-post-area',  'q' => $rb_newest_q),
        array('label' => 'Popüler Konu',  'icon' => 'fa-fire', 'id' => 'popular-post-area', 'q' => $rb_popular_q),
    );
  ?>
  <article id="post-<?php the_ID(); ?>" <?php post_class('hentry toc-item item-page'); ?> data-post-id="<?php the_ID(); ?>" data-post-title="<?php echo esc_attr($rb_title); ?>" data-post-url="<?php echo esc_url(get_permalink()); ?>">
    <div class="post-title-container item-page<?php echo $rb_newer ? '' : ' no-prev'; echo $rb_older ? '' : ' no-next'; ?>">
      <?php if ($rb_newer) : ?><a class="title-nav-icon prev" href="<?php echo esc_url(get_permalink($rb_newer)); ?>" title="Daha Yeni Konu" aria-label="Daha Yeni Konu"><i class="fa-solid fa-chevron-left"></i></a><?php endif; ?>
      <h1 class="entry-title"><?php the_title(); ?></h1>
      <?php if ($rb_older) : ?><a class="title-nav-icon next" href="<?php echo esc_url(get_permalink($rb_older)); ?>" title="Daha Eski Konu" aria-label="Daha Eski Konu"><i class="fa-solid fa-chevron-right"></i></a><?php endif; ?>
    </div>

    <div class="post-body entry-content"><?php the_content(); ?></div>


    <!-- Yorumlar düğmesi: yorum panelini açar / kapatır -->
    <div class="rb-yr-bar">
    <div class="rb-yr-top">
      <div class="rb-yr-l"><?php /* küçük yorum simgesi en solda, hemen yanında beğeni (tepki) düğmesi */ ?><div class="yorum-ac-hr" id="yorumlar"><a class="hr-link" href="#yorum-drawer-wrap" title="Yorumlar" aria-label="Yorumlar: <?php echo $rb_count; ?>"><i class="fa-solid fa-comments" aria-hidden="true"></i><span class="hr-label">Yorumlar</span><span class="yorum-count-badge"><?php echo $rb_count; ?></span></a></div><?php echo rbarut33_post_react_html($rb_post_id); ?></div>
      <div class="rb-yr-r"><?php /* faydalı / gereksiz oyu: yorum düğmesinin sağ üstünde */ echo rbarut33_fb_html($rb_post_id); ?></div>
    </div>
    </div>
    <!-- Etiketler (solda) + Paylaş (sağda) -->
    <div class="post-footer-meta rb-topic-meta">
      <div class="post-labels-container">
        <i class="fa-solid fa-tags" aria-hidden="true"></i>
        <div class="labels-wrapper">
          <?php
            $rb_tags = get_the_tags();
            if (!$rb_tags) { $rb_tags = get_the_category(); }
            if ($rb_tags) :
              foreach ($rb_tags as $rb_tag) :
                $rb_link = isset($rb_tag->taxonomy) && $rb_tag->taxonomy === 'category' ? get_category_link($rb_tag->term_id) : get_tag_link($rb_tag->term_id);
          ?><a href="<?php echo esc_url($rb_link); ?>" rel="tag"><?php echo esc_html($rb_tag->name); ?></a><?php
              endforeach;
            endif;
          ?>
        </div>
      </div>
      <div class="rb-foot-date"><time class="published rb-meta-date" datetime="<?php echo esc_attr(get_the_date('c')); ?>"><i class="fa-regular fa-calendar" aria-hidden="true"></i> <?php echo esc_html(get_the_date('j F Y')); ?></time></div>
      <div class="share-container">
        <div class="share-trigger" title="Paylaş" role="button" tabindex="0" aria-label="Paylaş"><i class="fa-solid fa-share-nodes" aria-hidden="true"></i></div>
        <span class="rb-sh-meta" data-desc="<?php echo esc_attr(wp_strip_all_tags(get_the_excerpt())); ?>" style="display:none"></span>
        <div class="social-buttons" aria-label="Paylaşım seçenekleri">
          <?php echo rbarut33_share_buttons(get_permalink(), $rb_title, (string) get_the_post_thumbnail_url(null, 'large')); ?>
</div>
      </div>
    </div>
  </article>

  <!-- En Yeni / Popüler Konu -->
  <div class="custom-related-container">
    <?php foreach ($rb_related as $rb_box) : $rb_q = $rb_box['q']; ?>
      <div class="related-box">
        <span class="related-label"><i class="fa-solid <?php echo esc_attr($rb_box['icon']); ?>" aria-hidden="true"></i> <?php echo esc_html($rb_box['label']); ?></span>
        <?php if ($rb_q->have_posts()) : $rb_q->the_post(); $rb_has_thumb = has_post_thumbnail(); ?>
          <div class="related-content<?php echo $rb_has_thumb ? '' : ' rb-textonly'; ?>" id="<?php echo esc_attr($rb_box['id']); ?>">
            <?php if ($rb_has_thumb) { echo get_the_post_thumbnail(get_the_ID(), 'medium', array('class' => 'related-thumb', 'loading' => 'lazy', 'decoding' => 'async', 'alt' => esc_attr(get_the_title()))); } ?>
            <a href="<?php the_permalink(); ?>" class="related-title"><?php the_title(); ?></a>
          </div>
        <?php else : ?>
          <div class="related-content rb-textonly" id="<?php echo esc_attr($rb_box['id']); ?>"><span class="related-title">Henüz başka konu yok</span></div>
        <?php endif; wp_reset_postdata(); ?>
      </div>
    <?php endforeach; ?>
  </div>

  <!-- Yazar -->
  <div id="author-box" data-ad="<?php echo esc_attr($rb_author_name); ?>" data-profil="<?php echo esc_url(get_author_posts_url($rb_author_id)); ?>" data-foto="<?php echo esc_url($rb_author_avatar); ?>" data-hakkinda="<?php echo esc_attr($rb_author_bio); ?>" data-sahip="<?php echo esc_attr($rb_author_owner); ?>" data-bagis="<?php echo rbarut33_menu_link('destek'); ?>">
    <div class="sol">
      <div class="ust left-head"><i class="fa-solid fa-user-pen tl-icon" aria-hidden="true"></i><span class="glowing-text"><?php echo esc_html(rbarut33_role_label($rb_author_id)); ?></span><i class="fa-solid fa-medal manager-icon" aria-hidden="true"></i></div>
      <div class="profil"><div class="image-wrapper"><img src="<?php echo esc_url($rb_author_avatar); ?>" alt="<?php echo esc_attr($rb_author_name); ?>" width="480" height="480" loading="lazy" decoding="async"></div></div>
      <div class="rb-photo-foot" id="rb-photo-foot"></div>
    </div>
    <div class="orta">
      <div class="ust center-head"><span class="verify-badge" title="Doğrulanmış yazar"><i class="fa-solid fa-check" aria-hidden="true"></i></span><h3 id="author-name"><span id="rb-yz-ad"><?php echo esc_html(mb_strtoupper($rb_author_name, 'UTF-8')); ?></span></h3></div>
      <div class="rb-yz-panel rb-yz-kisisel"><div class="badge-row" id="rb-yz-rozet" style="display:none"></div></div>
      <div class="rb-yz-panel rb-yz-hakkinda"><div class="description" id="rb-yz-aciklama"></div></div>
      <div class="alt author-social" id="rb-yz-sosyal" style="display:none"></div>
    </div>
    <div class="sag">
      <div class="ust support-head"><i class="fa-solid fa-turkish-lira-sign tl-icon" aria-hidden="true"></i><span class="gold-text">DESTEK</span><i class="fa-solid fa-hand-holding-heart donate-icon" aria-hidden="true"></i></div>
      <div class="donate-middle"><div>
        <p><i class="fa-solid fa-video" style="color:#ff5252" aria-hidden="true"></i>Yayınlara katkı</p>
        <p><i class="fa-solid fa-pen-nib" style="color:#ff5252" aria-hidden="true"></i>İçerik üretimi</p>
        <p><i class="fa-solid fa-bolt" style="color:#FFD700" aria-hidden="true"></i>Üretim gücü</p>
      </div></div>
      <div class="alt"><a class="donate-btn" href="<?php echo rbarut33_menu_link('destek'); ?>"><i class="fa-solid fa-coins" aria-hidden="true"></i> DESTEK OL</a></div>
    </div>
  </div>

  <!-- Konu gezinmesi: önceki ok · ana sayfa (İçindekiler) · sonraki ok; konu başlıkları tek satırda sola-sağa kayar -->
  <div class="blog-pager" id="blog-pager" aria-label="Konu gezinmesi">
    <div class="pager-nav prev">
      <?php if ($rb_newer) : ?><div class="nav-wrapper left"><a class="pager-btn" href="<?php echo esc_url(get_permalink($rb_newer)); ?>" id="newer-post-link" title="Daha Yeni Konu" aria-label="Daha Yeni Konu"><i class="fa-solid fa-chevron-left"></i></a><h3 class="nav-title title-left" id="newer-post-title"><span><?php echo esc_html(get_the_title($rb_newer)); ?></span></h3></div><?php endif; ?>
    </div>
    <div class="pager-home-container"><a class="pager-home-link" href="<?php echo esc_url(home_url('/')); ?>" title="İçindekiler" aria-label="İçindekiler"><svg height="24" viewBox="0 0 24 24" width="24" aria-hidden="true"><path d="M3 13H5V11H3V13ZM3 17H5V15H3V17ZM3 9H5V7H3V9ZM7 13H21V11H7V13ZM7 17H21V15H7V17ZM7 9H21V7H7V9ZM3 5H21V3H3V5Z"></path></svg></a></div>
    <div class="pager-nav next">
      <?php if ($rb_older) : ?><div class="nav-wrapper right"><a class="pager-btn" href="<?php echo esc_url(get_permalink($rb_older)); ?>" id="older-post-link" title="Daha Eski Konu" aria-label="Daha Eski Konu"><i class="fa-solid fa-chevron-right"></i></a><h3 class="nav-title title-right-special" id="older-post-title"><span><?php echo esc_html(get_the_title($rb_older)); ?></span></h3></div><?php endif; ?>
    </div>
  </div>

  <!-- Yorum bölümü: yorumlar sayfada yerleşiktir; yazma formu "Yorum yap" / "Cevap ver" ile açılır -->
  <div id="yorum-drawer-wrap" class="rb-list">
    <div id="yorum-drawer" role="region" aria-label="Yorumlar">
      <div id="yorum-drawer-handle">
        <div class="dh-title"><i class="fa-solid fa-comments" aria-hidden="true"></i> Yorumlar <span class="dh-count"><?php echo (int) $rb_count; ?></span></div>
        <div class="cmt-topic-chip"><i class="fa-solid fa-book-bookmark" aria-hidden="true"></i><span class="rb-dtw"><span class="rb-dt"><?php echo esc_html($rb_title); ?></span></span></div>
        <button class="dh-close" type="button" aria-label="Kapat">&#10005;</button>
      </div>
      <div id="yorum-drawer-body">
        <div class="yorum-drawer-inner rb-uyari"><div class="comment-prompt"><strong><i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i> Konu: <?php echo esc_html($rb_title); ?></strong><br>Bu yorum bölümü yalnızca yukarıdaki konu ile ilgili yorumlara açıktır. Konu dışı, reklam içerikli veya topluluk kurallarını ihlal eden yorumlar kaldırılacaktır.</div></div>
        <?php comments_template(); ?>
      </div>
    </div>
  </div>
<?php endwhile; ?>
<?php get_footer(); ?>

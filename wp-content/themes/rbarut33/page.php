<?php get_header(); ?>
<?php while (have_posts()) : the_post(); ?>
  <article id="post-<?php the_ID(); ?>" <?php post_class('hentry post-outer' . (is_page('gizlilik-politikasi') ? ' rb-legal' : '')); ?>>
    <div class="post-title-container item-page">
      <h1 class="entry-title"><?php the_title(); ?></h1>
    </div>
    <div class="post-body entry-content"><?php the_content(); ?></div>
  </article>
<?php endwhile; ?>
<?php get_footer(); ?>

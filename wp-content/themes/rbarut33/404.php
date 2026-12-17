<?php get_header(); ?>
<div class="post-title-container item-page rb-nr-title">
  <h1 class="entry-title">Sayfa Bulunamadı</h1>
</div>
<div class="error-page-container rb-noresult">
  <span class="error-code">404</span>
  <p class="error-desc">Aradığınız yayın bulunamadı. Bunun birkaç nedeni olabilir:</p>
  <ul class="error-reasons">
    <li>Böyle bir yayın hiç paylaşılmamış olabilir.</li>
    <li>Paylaşım silinmiş ya da taşınmış olabilir.</li>
    <li>Adresi değiştirilmiş olabilir.</li>
    <li>Bu sayfayı görmeye yetkiniz olmayabilir.</li>
  </ul>
  <p class="error-desc">Bir yanlışlık olduğunu düşünüyorsanız bizimle iletişime geçebilirsiniz.</p>
  <?php $rb_hf = array('tur' => '404 Sayfa Bulunamadı', 'neden' => 'Bu adreste yayın yok, silinmiş ya da adresi değişmiş'); require get_template_directory() . '/inc/hata-formu.php'; ?>
  <div class="sy-btnlar">
    <a class="pager-home-link sy-home" href="<?php echo esc_url(home_url('/')); ?>" title="Ana sayfaya dön"><svg height="24" viewBox="0 0 24 24" width="24" aria-hidden="true"><path d="M3 13H5V11H3V13ZM3 17H5V15H3V17ZM3 9H5V7H3V9ZM7 13H21V11H7V13ZM7 17H21V15H7V17ZM7 9H21V7H7V9ZM3 5H21V3H3V5Z"></path></svg><span>Ana sayfaya dön</span></a>
  </div>
</div>
<?php get_footer(); ?>

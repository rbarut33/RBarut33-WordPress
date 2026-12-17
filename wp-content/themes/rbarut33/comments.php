<?php
/**
 * Yorum paneli içeriği: yorum listesi (Blogger yorum tasarımıyla) + en altta yazma alanı.
 * single.php içinde #yorum-drawer-body'nin içine yerleştirilir.
 */
if (post_password_required()) {
    return;
}
$rb_comments = rbarut33_get_comments(get_the_ID());
?>
<div class="yorum-drawer-inner" id="yorum-liste-container" style="padding-top:6px;padding-bottom:16px;">
  <div id="comment-holder">
    <?php if ($rb_comments) : ?>
      <ol class="comment-thread"><?php echo rbarut33_render_comments($rb_comments); // phpcs:ignore WordPress.Security.EscapeOutput ?></ol>
    <?php else : ?>
      <p class="rb-cm-msg rb-cm-first"><?php echo comments_open() ? 'Henüz yorum yok. İlk yorumu aşağıdaki alandan sen yazabilirsin.' : 'Henüz yorum yok.'; ?></p>
    <?php endif; ?>
  </div>
</div>

<div id="yorum-drawer-yazma" class="loaded rb-locked">
  <div class="yorum-drawer-inner rb-wp-comment-form" id="rb-form-wrap">
    <?php if (comments_open()) : ?>
      <?php
      comment_form(array(
          'title_reply'         => 'Yorum yaz',
          'title_reply_to'      => '%s yorumuna yanıt yaz',
          'cancel_reply_link'   => 'Yanıtı iptal et',
          'label_submit'        => 'Yorumu gönder',
          'comment_notes_before' => '',
          'comment_field'       => '<p class="comment-form-comment"><label for="comment">Yorumunuz <span class="required">*</span></label><textarea id="comment" name="comment" cols="45" rows="5" required="required"></textarea></p>',
          'class_submit'        => 'submit rb-comment-submit',
      ));
      ?>
    <?php else : ?>
      <p class="comments-closed rb-cm-msg">Bu konu için yorumlar kapatılmıştır.</p>
    <?php endif; ?>
  </div>
</div>

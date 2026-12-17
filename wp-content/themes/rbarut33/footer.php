      </main>
    </div><!-- .rb-page-frame -->
  </div><!-- .book-wrapper -->
</div><!-- .main-container -->
<footer class="site-footer-container">
<div class="footer-content">
  <div>
    <a href="/fikir-sanatlari/">Fikir Sanatları</a> ·
    <a href="/telif-haklari-ve-kullanim-kosullari/">Telif Hakları ve Kullanım Koşulları</a> ·
    <a href="/gizlilik-politikasi/">Gizlilik Politikası</a>
  </div>
  <div>
    Tema: <?php echo esc_html(wp_get_theme()->get('Author')); ?><br>
    © <span id="rb-year"><?php echo date('Y'); ?></span> <a href="/telif-haklari-ve-kullanim-kosullari/">RBarut33</a>.
    Tüm Hakları Saklıdır.
  </div>
</div>
</footer>
<?php /* Sağ kenar butonları: çeviri ve bildirim (Takip et ve YouTube/Twitch/Kick butonlarını JS oluşturur) */ ?>
<div id="translateFloatBtn" title="Çevir" aria-label="Çevir"><i class="fa-solid fa-language" aria-hidden="true"></i><span class="float-badge" aria-hidden="true"></span><span class="rb-x" role="button" aria-label="Gizle" title="Gizle"><svg aria-hidden="true" viewBox="0 0 10 16"><path d="M8 2L2 8l6 6" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2.6"></path></svg></span></div>
<div id="translateFloatPanel" role="dialog" aria-label="Sayfayı çevir"><div class="tp-header"><span><i class="fa-solid fa-language" aria-hidden="true"></i> Sayfayı çevir</span><button type="button" id="translatePanelClose" aria-label="Kapat">&times;</button></div><div class="tp-body"><div id="google_translate_element"></div></div></div>
<div id="notifToastBtn" title="Bildirimler" aria-label="Bildirimler"><i class="fa-solid fa-bell" aria-hidden="true"></i><span class="float-badge rb-bell-ok" aria-hidden="true" hidden>&#10003;</span><span class="rb-x" role="button" aria-label="Gizle" title="Gizle"><svg aria-hidden="true" viewBox="0 0 10 16"><path d="M8 2L2 8l6 6" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2.6"></path></svg></span></div>
<div id="notifPanel" role="dialog" aria-label="Bildirimler"><div class="np-header"><span><i class="fa-solid fa-bell" aria-hidden="true"></i> Yeni yazılardan haberdar ol</span><button type="button" id="notifPanelClose" aria-label="Kapat">&times;</button></div><div class="np-body"><p class="np-msg">Yeni konulardan e-postayla, tarayıcı bildirimiyle ya da sosyal medyadan haberdar olabilirsin.</p><div class="np-links">
<?php if (is_user_logged_in()) : ?><a class="np-link micup np-inbox" href="#" id="np-inbox" role="button"><i class="fa-solid fa-inbox" aria-hidden="true"></i> Gelen bildirimler <span class="mp-cnt" aria-hidden="true"></span></a><?php endif; ?>
<div id="np-list" hidden></div>
<a class="np-link micup" href="#" id="np-mail" role="button"><i class="fa-solid fa-envelope" aria-hidden="true"></i> E-posta ile takip et<span class="np-check">&#10003;</span></a>
<a class="np-link telegram" href="#" id="np-push" role="button"><i class="fa-solid fa-bell" aria-hidden="true"></i> <span id="np-push-t">Tarayıcı bildirimini aç</span><span class="np-check">&#10003;</span></a>
<label class="np-link" id="np-ses" style="display:flex;align-items:center;gap:8px;cursor:pointer"><input type="checkbox" id="np-ses-cb" style="margin:0"> <span>Bildirim sesi (site açıkken)</span></label>
<?php
/* Sosyal medyadan takip: paylaşımlar ve duyurular buralara da gider. URL'si boş olan satır gösterilmez; yeni hesap için satır ekleyin. */
$rb_follow = array(
    array('facebook', 'fa-brands fa-facebook-f', 'Facebook\'ta takip et', 'https://www.facebook.com/RBarut33Web'),
    array('bluesky',  'fa-brands fa-bluesky',    'Bluesky\'de takip et',  'https://bsky.app/profile/rbarut33.bsky.social'),
    array('linkedin', 'fa-brands fa-linkedin-in', 'LinkedIn\'de takip et', 'https://www.linkedin.com/in/RBarut33'),
    array('telegram', 'fa-brands fa-telegram',   'Telegram\'da takip et', 'https://t.me/RBarut33Web'),
    array('micup',    'fa-solid fa-comments',    'Micup\'a katıl',        'https://micup.gg/invite/NZVBy1Vz'),
);
foreach ($rb_follow as $f) {
    if ($f[3]) {
        echo '<a class="np-link ' . esc_attr($f[0]) . '" href="' . esc_url($f[3]) . '" target="_blank" rel="noopener"><i class="' . esc_attr($f[1]) . '" aria-hidden="true"></i> ' . esc_html($f[2]) . '</a>' . "\n";
    }
}
?>
</div></div></div>
<?php
/* Üye girişi düğmesi (sağ kenarın en üstü, diğer düğmelerle aynı görünüm) ve konuşma balonu paneli */
$rb_in   = is_user_logged_in();
$rb_cu   = $rb_in ? wp_get_current_user() : null;
$rb_back = is_singular() ? get_permalink() : home_url('/');
$rb_reg  = (bool) get_option('users_can_register');
$rb_can_post = $rb_in && current_user_can('edit_posts');
$rb_can_pub  = $rb_in && current_user_can('publish_posts');
$rb_can_adm  = $rb_in && current_user_can('edit_others_posts');
$rb_lv = $rb_in ? rbarut33_level_state($rb_cu->ID) : null;
$rb_since = '';
if ($rb_in) {
    $rb_ts = strtotime($rb_cu->user_registered . ' UTC');
    $rb_dd = max(0, (int) floor((time() - $rb_ts) / DAY_IN_SECONDS));
    $rb_yy = (int) floor($rb_dd / 365);
    $rb_since = date_i18n('j F Y', $rb_ts) . ' · ' . ($rb_yy ? $rb_yy . ' yıl ' . ($rb_dd - $rb_yy * 365) . ' gündür' : $rb_dd . ' gündür') . ' buradasın';
}
?>
<div id="memberDockBtn" class="<?php echo $rb_in ? 'is-in' : ''; ?>" role="button" tabindex="0" title="<?php echo $rb_in ? 'Hesabım' : 'Üye girişi'; ?>" aria-label="<?php echo $rb_in ? 'Hesabım' : 'Üye girişi'; ?>"><i class="fa-solid fa-user" aria-hidden="true"></i><span class="mp-n" aria-hidden="true"></span><span class="rb-x" role="button" aria-label="Gizle" title="Gizle"><svg aria-hidden="true" viewBox="0 0 10 16"><path d="M8 2L2 8l6 6" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2.6"></path></svg></span></div>
<div id="memberPanel" class="<?php echo $rb_in ? 'is-in' : ''; ?>" role="dialog" aria-label="Üyelik"><div class="mp-header"><span><i class="fa-solid fa-user" aria-hidden="true"></i> <?php echo $rb_in ? 'Hesabım' : 'Üye girişi'; ?></span><button type="button" id="memberPanelClose" aria-label="Kapat">&times;</button></div><div class="mp-body">
<?php if ($rb_in) : ?><a class="mp-link mp-inbox" href="#" id="mp-inbox" role="button"><i class="fa-solid fa-bell" aria-hidden="true"></i> Bildirimler <span class="mp-cnt" aria-hidden="true"></span></a><?php endif; ?>
<?php if ($rb_in) : ?>
  <div class="mp-view" data-v="menu">
    <div class="mp-me"><img src="<?php echo esc_url(get_avatar_url($rb_cu->ID, array('size' => 96, 'default' => 'mystery'))); ?>" alt="" width="48" height="48"><div class="mp-who"><strong><?php echo esc_html(rbarut33_clean_name($rb_cu->display_name)); ?></strong><span class="mp-role"><?php echo esc_html(rbarut33_role_label($rb_cu->ID)); ?> <?php echo rbarut33_stars_html($rb_cu->ID); ?></span></div></div>
    <div class="mp-links">
      <a class="mp-link" href="#" data-go="profile" role="button"><i class="fa-solid fa-id-card" aria-hidden="true"></i> Profilimi düzenle</a>
      <?php if ($rb_lv) : ?><a class="mp-link" href="#" data-go="apply" role="button"><i class="fa-solid fa-user-graduate" aria-hidden="true"></i> Yetki başvurusu<?php echo $rb_lv['pending'] ? ' (inceleniyor)' : ''; ?></a><?php endif; ?>
      <?php if ($rb_can_post) : ?><a class="mp-link" href="<?php echo esc_url(admin_url('post-new.php')); ?>"><i class="fa-solid fa-feather-pointed" aria-hidden="true"></i> Yeni yazı gönder</a><?php endif; ?>
      <?php if ($rb_can_adm && is_singular('post') && (int) get_post_field('post_author', get_the_ID()) !== (int) $rb_cu->ID) : ?><a class="mp-link rb-warn" href="#" role="button" data-kind="post" data-ref="<?php echo (int) get_the_ID(); ?>" data-uid="<?php echo (int) get_post_field('post_author', get_the_ID()); ?>" data-name="<?php echo esc_attr(get_the_author_meta('display_name', get_post_field('post_author', get_the_ID()))); ?>"><i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i> Bu yazının yazarını uyar</a><?php endif; ?>
      <?php if ($rb_can_adm && is_singular() && current_user_can('edit_post', get_the_ID())) : ?><a class="mp-link" href="<?php echo esc_url(get_edit_post_link(get_the_ID())); ?>"><i class="fa-solid fa-pen-to-square" aria-hidden="true"></i> Bu sayfayı düzenle</a><?php endif; ?>
      <?php if ($rb_can_adm) :
        /* Yönetim paneli: WordPress'in sol menüsünün aynısı; simgeler yönetim ekranıyla ortak (temanın kendi simgeleri). Ağ isteği yapılmaz. */
        $rb_adm = array(
          array('index.php', 'Başlangıç', 'fa-gauge-high', 'read', array()),
          array('edit.php', 'Yazılar', 'fa-thumbtack', 'edit_posts', array(array('edit.php', 'Tüm yazılar', '', 'edit_posts'), array('post-new.php', 'Yeni ekle', 'fa-plus', 'edit_posts'), array('edit-tags.php?taxonomy=category', 'Kategoriler', '', 'manage_categories'), array('edit-tags.php?taxonomy=post_tag', 'Etiketler', '', 'manage_categories'))),
          array('upload.php', 'Ortamlar', 'fa-photo-film', 'upload_files', array(array('upload.php', 'Kütüphane', '', 'upload_files'), array('media-new.php', 'Yükle', 'fa-cloud-arrow-up', 'upload_files'))),
          array('edit.php?post_type=page', 'Sayfalar', 'fa-file-lines', 'edit_pages', array(array('edit.php?post_type=page', 'Tüm sayfalar', '', 'edit_pages'), array('post-new.php?post_type=page', 'Yeni ekle', 'fa-plus', 'edit_pages'))),
          array('edit-comments.php', 'Yorumlar', 'fa-comments', 'moderate_comments', array()),
          array('themes.php', 'Görünüm', 'fa-paintbrush', 'switch_themes', array(array('themes.php', 'Temalar', '', 'switch_themes'), array('theme-install.php?tab=upload', 'Yükle', 'fa-cloud-arrow-up', 'install_themes'), array('theme-install.php', 'Ekle', 'fa-magnifying-glass', 'install_themes'), array('customize.php', 'Özelleştir', '', 'customize'))),
          array('plugins.php', 'Eklentiler', 'fa-plug', 'activate_plugins', array(array('plugins.php', 'Kurulu eklentiler', '', 'activate_plugins'), array('plugin-install.php?tab=upload', 'Yükle', 'fa-cloud-arrow-up', 'install_plugins'), array('plugin-install.php', 'Ekle', 'fa-magnifying-glass', 'install_plugins'))),
          array('users.php', 'Kullanıcılar', 'fa-users', 'list_users', array(array('users.php', 'Tüm kullanıcılar', '', 'list_users'), array('user-new.php', 'Yeni ekle', 'fa-plus', 'create_users'), array('profile.php', 'Profilim', '', 'read'))),
          array('tools.php', 'Araçlar', 'fa-wrench', 'edit_posts', array()),
          array('options-general.php', 'Ayarlar', 'fa-sliders', 'manage_options', array(array('options-general.php', 'Genel', '', 'manage_options'), array('options-writing.php', 'Yazma', '', 'manage_options'), array('options-reading.php', 'Okuma', '', 'manage_options'), array('options-discussion.php', 'Tartışma', '', 'manage_options'), array('options-media.php', 'Ortamlar', '', 'manage_options'), array('options-permalink.php', 'Kalıcı bağlantılar', '', 'manage_options'))),
        );
        $rb_ic = function ($c) { return $c !== '' ? '<i class="fa-solid ' . esc_attr($c) . ' mp-ic" aria-hidden="true"></i>' : ''; };
      ?>
      <details class="mp-acc"><summary><i class="fa-solid fa-gear" aria-hidden="true"></i> Yönetim paneli <i class="fa-solid fa-chevron-down mp-chv" aria-hidden="true"></i></summary>
        <div class="mp-acc-l">
          <?php if (current_user_can('manage_options')) : ?><a class="mp-link" href="https://app.tinkerhost.net/account/th5_43701246" target="_blank" rel="noopener noreferrer"><i class="fa-solid fa-cloud mp-ic" aria-hidden="true"></i> Hosting paneli</a><?php endif; ?>
          <div class="mp-acc-l mp-adm-dyn" id="rb-adm-dyn" data-static="1">
          <?php foreach ($rb_adm as $a) { if (!current_user_can($a[3])) { continue; }
            $subs = array(); foreach ($a[4] as $sb) { if (current_user_can($sb[3])) { $subs[] = $sb; } }
            if (count($subs) > 1) : ?>
            <details class="mp-acc mp-sub-acc"><summary><?php echo $rb_ic($a[2]); ?> <?php echo esc_html($a[1]); ?> <i class="fa-solid fa-chevron-down mp-chv" aria-hidden="true"></i></summary>
              <div class="mp-acc-l mp-sub-l"><?php foreach ($subs as $sb) : ?><a class="mp-link mp-sublink" href="<?php echo esc_url(admin_url($sb[0])); ?>" target="_blank" rel="noopener"><?php echo $rb_ic($sb[2]); ?> <?php echo esc_html($sb[1]); ?></a><?php endforeach; ?></div>
            </details>
            <?php else : ?><a class="mp-link" href="<?php echo esc_url(admin_url($a[0])); ?>" target="_blank" rel="noopener"><?php echo $rb_ic($a[2]); ?> <?php echo esc_html($a[1]); ?></a><?php endif;
          } ?>
          </div>
        </div>
      </details>
      <details class="mp-acc"><summary><i class="fa-solid fa-wand-magic-sparkles" aria-hidden="true"></i> Özel gün testi <i class="fa-solid fa-chevron-down mp-chv" aria-hidden="true"></i></summary>
        <div class="mp-acc-l">
          <a class="mp-link" href="<?php echo esc_url(home_url('/?rbtest=yd')); ?>"><i class="fa-solid fa-cake-candles" aria-hidden="true"></i> Yaş günü tasarımı</a>
          <a class="mp-link" href="<?php echo esc_url(home_url('/?rbtest=ny')); ?>"><i class="fa-solid fa-tree" aria-hidden="true"></i> Yeni yıl tasarımı</a>
          <a class="mp-link" href="<?php echo esc_url(home_url('/?rbtest=off')); ?>"><i class="fa-solid fa-xmark" aria-hidden="true"></i> Testi kapat</a>
        </div>
      </details>
      <details class="mp-acc"><summary><i class="fa-solid fa-screwdriver-wrench" aria-hidden="true"></i> Bakım aşaması <i class="fa-solid fa-chevron-down mp-chv" aria-hidden="true"></i></summary>
        <div class="mp-acc-l">
          <label class="mp-link rb-bk"><input type="checkbox" id="rb-bk-tik" data-n="<?php echo esc_attr(wp_create_nonce('rb_bakim')); ?>"<?php echo function_exists('rbarut33_maintenance_active') && rbarut33_maintenance_active() ? ' checked' : ''; ?>> Bakım aşamasını aç</label>
          <a class="mp-link" href="<?php echo esc_url(home_url('/?rbtest=bakim')); ?>" target="_blank" rel="noopener"><i class="fa-solid fa-eye" aria-hidden="true"></i> Bakım sayfasını gör</a>
        </div>
      </details>
      <?php endif; ?>
      <a class="mp-link mp-out" href="<?php echo esc_url(wp_logout_url($rb_back)); ?>" onclick="return confirm('Çıkış yapılsın mı?');"><i class="fa-solid fa-right-from-bracket" aria-hidden="true"></i> Çıkış yap</a>
    </div>
  </div>
  <form class="mp-view mp-form" data-v="profile" id="mp-pf" hidden>
    <p class="mp-note mp-since"><i class="fa-solid fa-calendar-check" aria-hidden="true"></i> Üyelik tarihi: <b><?php echo esc_html($rb_since); ?></b></p>
    <label>Görünen ad<input type="text" name="display_name" maxlength="40" value="<?php echo esc_attr($rb_cu->display_name); ?>" required></label>
    <label>Hakkımda (yazı ve kodlar)<textarea name="description" rows="5" placeholder="Örn: ms#Gamer br#Ikizler hb#Oyun fb#kullanici"><?php echo esc_textarea(get_user_meta($rb_cu->ID, 'description', true)); ?></textarea></label>
    <?php if ($rb_can_post) : ?><p class="mp-note mp-codes-note"><a href="#" data-go="codes" role="button">Hakkımda kodları hakkında daha fazla bilgi ve detay için buraya tıklayın.</a></p><?php endif; ?>
    <label class="mp-chk"><input type="hidden" name="hide_list_f" value="1"><input type="checkbox" name="hide_list" value="1" <?php checked((bool) get_user_meta($rb_cu->ID, 'rb_hide_list', true)); ?>> Üyeler listesinde görünmek istemiyorum</label>
    <label class="mp-chk"><input type="hidden" name="mail_notes_f" value="1"><input type="checkbox" name="mail_notes" value="1" <?php checked((bool) get_user_meta($rb_cu->ID, 'rb_mail_notes', true)); ?>> Yorum yanıtı, tepki ve uyarı bildirimlerini e-postama da gönder (izin veriyorum)</label>
    <?php $rb_ph = get_user_meta($rb_cu->ID, 'rb_photo', true); if ($rb_ph) : ?>
    <p class="mp-note">Şu anki fotoğraf:</p>
    <img src="<?php echo esc_url($rb_ph); ?>" alt="" width="64" height="64" loading="lazy" style="display:block;width:64px;height:64px;border-radius:50%;object-fit:cover;border:2px solid var(--kitap-renk);margin:4px 0 8px;">
    <?php endif; ?>
    <label>Profil fotoğrafı<input type="file" name="photo" accept="image/jpeg,image/png,image/webp,image/gif"></label>
    <label>veya fotoğraf adresi<input type="url" name="photo_url" placeholder="https://…" value="<?php echo esc_attr(get_user_meta($rb_cu->ID, 'rb_photo', true)); ?>"></label>
    <input type="hidden" name="remove_photo" value="0">
    <a class="mp-sub" href="#" id="mp-pf-sil" role="button"><i class="fa-solid fa-trash-can" aria-hidden="true"></i> Profil fotoğrafını sil</a>
    <p class="mp-note">Fotoğraf en fazla 5 MB olabilir. Boş bırakırsan Gravatar kullanılır.</p>
    <div class="mp-msg" role="status"></div>
    <button type="submit" class="mp-btn"><i class="fa-solid fa-floppy-disk" aria-hidden="true"></i> Kaydet</button>
    <a class="mp-sub" href="<?php echo esc_url(wp_lostpassword_url($rb_back)); ?>">Şifremi değiştir (e-posta ile)</a>
    <a class="mp-sub" href="#" data-go="menu" role="button">← Geri</a>
  </form>
  <div class="mp-view mp-codes" data-v="codes" id="mp-codes" hidden><a class="mp-sub" href="#" data-go="profile" role="button">← Geri</a><div id="mp-codes-body"></div><a class="mp-sub" href="#" data-go="profile" role="button">← Geri</a></div>
  <?php if ($rb_lv) : ?>
  <div class="mp-view mp-apply" data-v="apply" id="mp-apply" hidden>
    <a class="mp-sub" href="#" data-go="menu" role="button">← Geri</a>
    <p class="mp-note"><b>Hedef kademe: <?php echo esc_html($rb_lv['label']); ?></b><br>Başvuru için aşağıdaki koşulların hepsi tamamlanmalı.</p>
    <?php foreach ($rb_lv['rows'] as $r) : $pc = $r[2] ? min(100, (int) round($r[1] * 100 / $r[2])) : 100; ?>
      <div class="mp-prog"><span><?php echo esc_html($r[0]); ?></span><b><?php echo (int) $r[1]; ?>/<?php echo (int) $r[2]; ?></b><i style="width:<?php echo $pc; ?>%"></i></div>
    <?php endforeach; ?>
    <?php if ($rb_lv['pending']) : ?>
      <p class="mp-note">Başvurun yönetici onayında. Sonuç bildirim olarak gelecek.</p>
    <?php elseif ($rb_lv['ok']) : ?>
      <label>Kısa not (isteğe bağlı)<textarea id="mp-apply-note" rows="3" maxlength="600" placeholder="Neden başvuruyorsun, hangi konularda yazmak istersin?"></textarea></label>
      <div class="mp-msg" id="mp-apply-msg" role="status"></div>
      <button type="button" class="mp-btn" id="mp-apply-btn"><i class="fa-solid fa-paper-plane" aria-hidden="true"></i> Başvur</button>
    <?php else : ?>
      <p class="mp-note">Koşullar tamamlanınca başvuru butonu burada açılır. Okunan yazı sayısı, bir yazıyı sonuna kadar okuyunca sayılır.</p>
    <?php endif; ?>
  </div>
  <?php endif; ?>
  <?php if ($rb_can_post) : ?>
  <form class="mp-view mp-form" data-v="post" id="mp-sb" hidden>
    <label>Başlık<input type="text" name="title" maxlength="160" required></label>
    <label>Kategori<?php wp_dropdown_categories(array('show_option_none' => 'Seçme', 'option_none_value' => '0', 'hide_empty' => 0, 'name' => 'cat', 'id' => 'mp-cat', 'hierarchical' => 1)); ?></label>
    <label>Yazı<textarea name="content" rows="9" required></textarea></label>
    <p class="mp-note"><?php echo $rb_can_pub ? 'Yazın gönderince doğrudan yayınlanır.' : 'Yazın yönetici onayından sonra yayınlanır.'; ?></p>
    <div class="mp-msg" role="status"></div>
    <button type="submit" class="mp-btn"><i class="fa-solid fa-paper-plane" aria-hidden="true"></i> Gönder</button>
    <a class="mp-sub" href="#" data-go="menu" role="button">← Geri</a>
  </form>
  <?php endif; ?>
<?php else : ?>
  <div class="mp-view" data-v="menu">
  <div class="mp-tabs" role="tablist"><button type="button" class="on" data-mp="in" role="tab">Giriş yap</button><?php if ($rb_reg) : ?><button type="button" data-mp="up" role="tab">Kayıt ol</button><?php endif; ?></div>
  <form class="mp-form" data-mp-f="in" method="post" action="<?php echo esc_url(wp_login_url()); ?>">
    <input type="hidden" name="n" value="<?php echo esc_attr(wp_create_nonce('rb_login')); ?>">
    <label>Kullanıcı adı veya e-posta<input type="text" name="log" autocomplete="username" required></label>
    <label>Şifre<input type="password" name="pwd" autocomplete="current-password" required></label>
    <label class="mp-chk"><input type="checkbox" name="rememberme" value="forever"> Beni hatırla</label>
    <input type="hidden" name="redirect_to" value="<?php echo esc_url($rb_back); ?>">
    <div class="mp-msg" role="status"></div>
    <button type="submit" class="mp-btn"><i class="fa-solid fa-right-to-bracket" aria-hidden="true"></i> Giriş yap</button>
    <a class="mp-sub" href="<?php echo esc_url(wp_lostpassword_url($rb_back)); ?>">Şifremi unuttum</a>
  </form>
  <?php if ($rb_reg) : ?>
  <form class="mp-form" data-mp-f="up" method="post" action="<?php echo esc_url(wp_registration_url()); ?>" hidden>
    <input type="hidden" name="n" value="<?php echo esc_attr(wp_create_nonce('rb_login')); ?>">
    <label>Kullanıcı adı<input type="text" name="user_login" autocomplete="username" required></label>
    <label>E-posta<input type="email" name="user_email" autocomplete="email" required></label>
    <p class="mp-note">Hesap, e-postana gelen doğrulama bağlantısına tıklayınca açılır; şifreni de orada belirlersin.</p>
    <div class="mp-msg" role="status"></div>
    <button type="submit" class="mp-btn"><i class="fa-solid fa-user-plus" aria-hidden="true"></i> Kayıt ol</button>
  </form>
  <?php else : ?><p class="mp-note">Şu an yeni üye kaydı kapalı.</p><?php endif; ?>
  </div>
<?php endif; ?>
</div></div>
<?php if (is_user_logged_in()) : ?><div id="membersDockBtn" role="button" tabindex="0" title="Üyeler" aria-label="Üyeler" aria-expanded="false"><svg class="mb-ico" viewBox="0 0 48 42" aria-hidden="true" fill="currentColor"><circle cx="9.5" cy="13" r="3.6" opacity=".55"/><path d="M2.5 30.5a7 6.6 0 0 1 14 0z" opacity=".55"/><circle cx="38.5" cy="13" r="3.6" opacity=".55"/><path d="M31.5 30.5a7 6.6 0 0 1 14 0z" opacity=".55"/><circle cx="24" cy="15" r="5.6"/><path d="M13 40a11 10.4 0 0 1 22 0z"/></svg><span class="mb-n" aria-hidden="true"><?php $rb_mt = rbarut33_member_total(); echo esc_html($rb_mt >= 1000 ? rtrim(rtrim(number_format($rb_mt / 1000, 1, ',', ''), '0'), ',') . ' B' : $rb_mt); ?></span><span class="rb-x" role="button" aria-label="Gizle" title="Gizle"><svg aria-hidden="true" viewBox="0 0 10 16"><path d="M8 2L2 8l6 6" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2.6"></path></svg></span></div>
<div id="membersPanel" role="dialog" aria-label="Üyeler"><div class="mb-header"><span><i class="fa-solid fa-people-group" aria-hidden="true"></i> Üyeler · <b><?php echo (int) $rb_mt; ?></b></span><button type="button" id="membersPanelClose" aria-label="Kapat">&times;</button></div><div class="mb-body">
<div class="mb-tabs" role="tablist"><button type="button" class="on" data-t="comments" role="tab" title="Son yorumlar"><i class="fa-solid fa-comments" aria-hidden="true"></i><span>Yorumlar</span></button><button type="button" data-t="top" role="tab" title="İlk 10"><i class="fa-solid fa-trophy" aria-hidden="true"></i><span>İlk 10</span></button><button type="button" data-t="new" role="tab" title="Yeni gelenler"><i class="fa-solid fa-seedling" aria-hidden="true"></i><span>Yeni</span></button><button type="button" data-t="chat" role="tab" title="En çok yorum yapanlar"><i class="fa-solid fa-fire" aria-hidden="true"></i><span>Sohbet</span></button><button type="button" data-t="staff" role="tab" title="Yazarlar"><i class="fa-solid fa-feather-pointed" aria-hidden="true"></i><span>Yazar</span></button></div>
<p class="mb-desc" id="mb-desc"></p><div id="mb-list"></div><button type="button" class="mb-more" id="mb-more" hidden>Daha fazla göster</button><div id="mb-card" hidden></div></div></div><?php endif; ?>
<?php /* v1.191: sağ kenar düğmeleri (Çevir, Bildirim, Hesabım, Üyeler) yukarıda HTML olarak hazır. Ağır JS dosyalarının indirilip çalışmasını beklemeden hemen gösterilir.
   Gizli tutulan düğmeler (kullanıcı gizlediyse) ilk karede doğru durumda açılır. */ ?>
<script>(function(){var h=document.documentElement;try{[['rbHideT','rb-hide-t'],['rbHideN','rb-hide-n'],['rbHideM','rb-hide-m'],['rbHideU','rb-hide-u'],['rbHideF','rb-hide-f'],['rbHideB','rb-hide-b']].forEach(function(a){if(localStorage.getItem(a[0])==='1')h.classList.add(a[1]);});}catch(e){}
h.classList.add('rb-dock-ready');})();</script>
<?php $rb_notes = rbarut33_notifications(); ?>
<script>window.rbNotes=<?php echo wp_json_encode($rb_notes); ?>;</script>
<div class="rb-tema-imza"><?php echo esc_html(wp_get_theme()->get('Author') . ': Modern Defter Teması Sürüm: ' . wp_get_theme()->get('Version')); ?></div>
<?php wp_footer(); ?>
</body>
</html>

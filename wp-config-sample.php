<?php
/**
 * WordPress için başlangıç ayar dosyası.
 *
 * Bu dosya kurulum sırasında wp-config.php dosyasının oluşturulabilmesi için
 * kullanılır. İsterseniz bu dosyayı kopyalayıp, ismini "wp-config.php" olarak değiştirip,
 * değerleri girerek de kullanabilirsiniz.
 *
 * Bu dosya şu ayarları içerir:
 * 
 * * Veritabanı ayarları
 * * Gizli anahtarlar
 * * Veritabanı tablo ön eki
 * * ABSPATH
 * 
 * @link https://developer.wordpress.org/advanced-administration/wordpress/wp-config/
 *
 * @package WordPress
 */

// ** Veritabanı ayarları - Bu bilgileri servis sağlayıcınızdan alabilirsiniz ** //
/** WordPress için kullanılacak veritabanının adı */
define( 'DB_NAME', 'veritabaniismi' );

/** Veritabanı kullanıcısı */
define( 'DB_USER', 'kullaniciadi' );

/** Veritabanı parolası */
define( 'DB_PASSWORD', 'parola' );

/** Veritabanı sunucusu */
define( 'DB_HOST', 'localhost' );

/** Yaratılacak tablolar için veritabanı karakter seti. */
define( 'DB_CHARSET', 'utf8mb4' );

/** Veritabanı karşılaştırma tipi. Herhangi bir şüpheniz varsa bu değeri değiştirmeyin. */
define( 'DB_COLLATE', '' );

/**#@+
 * Eşsiz doğrulama anahtarları ve tuzlar.
 *
 * Her anahtar farklı bir karakter kümesi olmalı!
 * {@link http://api.wordpress.org/secret-key/1.1/salt WordPress.org secret-key service} servisini kullanarak yaratabilirsiniz.
 * 
 * Çerezleri geçersiz kılmak için istediğiniz zaman bu değerleri değiştirebilirsiniz.
 * Bu tüm kullanıcıların tekrar giriş yapmasını gerektirecektir.
 *
 * @since 2.6.0
 */
define( 'AUTH_KEY',         'buraya benzersiz bir ifade yazin' );
define( 'SECURE_AUTH_KEY',         'buraya benzersiz bir ifade yazin' );
define( 'LOGGED_IN_KEY',         'buraya benzersiz bir ifade yazin' );
define( 'NONCE_KEY',         'buraya benzersiz bir ifade yazin' );
define( 'AUTH_SALT',         'buraya benzersiz bir ifade yazin' );
define( 'SECURE_AUTH_SALT',         'buraya benzersiz bir ifade yazin' );
define( 'LOGGED_IN_SALT',         'buraya benzersiz bir ifade yazin' );
define( 'NONCE_SALT',         'buraya benzersiz bir ifade yazin' );

/**#@-*/

/**
 * WordPress veritabanı tablo ön eki.
 *
 * Tüm kurulumlara ayrı bir önek vererek bir veritabanına birden fazla kurulum yapabilirsiniz.
 * Sadece rakamlar, harfler ve alt çizgi lütfen.
 *
 * Kurulum sırasında veritabanı tabloları belirtilen önek ile oluşturulur. 
 * WordPress kurulduktan sonra bu değeri değiştirmek, sitenin kurulmamış
 * olduğunu düşünmesine neden olur.
 *
 * @link https://developer.wordpress.org/advanced-administration/wordpress/wp-config/#table-prefix
 */
$table_prefix = 'wp_';

/**
 * Geliştiriciler için: WordPress hata ayıklama modu.
 *
 * Bu değeri true olarak ayarlayıp geliştirme sırasında hataların ekrana
 * basılmasını sağlayabilirsiniz. Tema ve eklenti geliştiricilerinin geliştirme
 * aşamasında WP_DEBUG kullanmalarını önemle tavsiye ederiz.
 * 
 * Hata ayıklama için kullanabilecek diğer sabitler ile ilgili daha fazla bilgiyi
 * belgelerden edinebilirsiniz.
 * 
 * @link https://developer.wordpress.org/advanced-administration/debug/debug-wordpress/
 */
define( 'WP_DEBUG', false );
define( 'DISALLOW_FILE_EDIT', true );        // panelden tema/eklenti dosyası düzenlemeyi kapatır (güvenlik)
define( 'WP_AUTO_UPDATE_CORE', true );        // çekirdek güncellemeleri otomatik
define( 'WP_MEMORY_LIMIT', '256M' );
define( 'WP_POST_REVISIONS', 5 );

/* Her türlü özel değeri bu satı ile "Hepsi bu kadar" yazan satır arasına ekleyebilirsiniz. */



/* Site adresi elle yazılmaz: hangi alan adından girildiyse o kullanılır (veritabanındaki eski adres yok sayılır). */
if ( ! empty( $_SERVER['HTTP_HOST'] ) && preg_match( '/^[A-Za-z0-9.\-]+(:\d+)?$/', $_SERVER['HTTP_HOST'] ) ) {
    if ( isset( $_SERVER['HTTP_X_FORWARDED_PROTO'] ) && 'https' === $_SERVER['HTTP_X_FORWARDED_PROTO'] ) { $_SERVER['HTTPS'] = 'on'; }
    $rb_https = ! empty( $_SERVER['HTTPS'] ) && 'off' !== strtolower( $_SERVER['HTTPS'] );
    $rb_root  = isset( $_SERVER['DOCUMENT_ROOT'] ) ? rtrim( str_replace( '\\', '/', $_SERVER['DOCUMENT_ROOT'] ), '/' ) : '';
    $rb_dir   = str_replace( '\\', '/', __DIR__ );
    $rb_path  = ( '' !== $rb_root && 0 === strpos( $rb_dir, $rb_root . '/' ) ) ? substr( $rb_dir, strlen( $rb_root ) ) : '';
    define( 'WP_HOME', ( $rb_https ? 'https://' : 'http://' ) . $_SERVER['HTTP_HOST'] . $rb_path );
    define( 'WP_SITEURL', WP_HOME );
}

/* Hepsi bu kadar. Mutlu bloglamalar! */

/** WordPress dizini için mutlak yol. */
if ( ! defined( 'ABSPATH' ) ) {
    define( 'ABSPATH', __DIR__ . '/' );
}

/** WordPress değişkenlerini ve yollarını kurar. */
require_once ABSPATH . 'wp-settings.php';
<?php
/*
 * İş bitince bu dosyayı sunucudan sil.
 *
 * Kullanım:
 * 1. Bu dosyayı web root dizinine kurulum.php adıyla yükle.
 * 2. Tarayıcıda doğrudan /kurulum.php adresini aç.
 * 3. Yükleme ekranında temayı yükleme seçimini kontrol edip Yükle butonuna bas.
 * 4. Dosyalar aktarılınca WordPress kurulum sihirbazı açılır.
 * 5. İş bitince bu dosyayı sunucudan sil.
 */

ob_start();
if (session_status() !== PHP_SESSION_ACTIVE) session_start();

$TOKEN = '';
$LOGO_URL = 'https://raw.githubusercontent.com/rbarut33/RBarut33-WordPress/master/wp-content/themes/rbarut33/assets/img/logo.png';
$GITHUB_URL = 'https://api.github.com/repos/rbarut33/RBarut33-WordPress/zipball/master';
$ACCESS_FILE = __DIR__ . '/.rb33-setup-access';
$ACCESS_COOKIE = 'rb33_setup_access';
$SETUP_AUTH_FILE = __DIR__ . '/.rb33-owner-auth';
$INITIAL_PASSWORD_HASH = '$2y$12$4TwcW9xR0jtEPKPXdkFEf.Romd04nab2rbugYM8by6V468VmcSvDK';

// Dosyalar tamamen yeniden yüklendiyse eski tarayıcı oturumunu geçersiz kıl.
// Böylece yeni kurulumda anahtar simgesi ve şifre ekranı tekrar zorunlu olur.
$rb33_fresh_setup = !file_exists($ACCESS_FILE) && !file_exists(__DIR__ . '/wp-config.php');
$rb33_file_version = (string) @filemtime(__FILE__);
$rb33_saved_auth = file_exists($SETUP_AUTH_FILE) ? json_decode((string) @file_get_contents($SETUP_AUTH_FILE), true) : array();
$rb33_login_hash = (is_array($rb33_saved_auth) && !empty($rb33_saved_auth['hash'])) ? (string) $rb33_saved_auth['hash'] : $INITIAL_PASSWORD_HASH;
if ($rb33_fresh_setup || empty($_SESSION['rb33_setup_file_version']) || $_SESSION['rb33_setup_file_version'] !== $rb33_file_version) {
    unset($_SESSION['rb33_setup_owner'], $_SESSION['rb33_owner']);
    $_SESSION['rb33_setup_file_version'] = $rb33_file_version;
}

function rb33_setup_page($title, $message, $error = false)
{
    global $LOGO_URL;
    http_response_code($error ? 500 : 200);
    ?>
    <!doctype html>
    <html lang="tr">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title><?php echo htmlspecialchars($title, ENT_QUOTES, 'UTF-8'); ?></title>
        <style>
            :root{--bordo:#800020;--yesil:#006400;--krem:#faf3e0;--kahve:#3e2723;--cizgi:#d2b48c}
            *{box-sizing:border-box}
            body{margin:0;min-height:100vh;display:block;overflow-x:hidden;background:linear-gradient(135deg,var(--krem),#e8c98a);color:var(--kahve);font-family:Georgia,'Times New Roman',serif;padding:20px 16px}
            .panel{width:min(94%,680px);background:rgba(250,243,224,.98);border:1px solid var(--cizgi);border-top:9px solid var(--bordo);padding:38px 32px;border-radius:0;box-shadow:0 15px 40px rgba(62,39,35,.22);text-align:center}
            .logo{display:block;max-width:270px;max-height:130px;margin:0 auto 20px;object-fit:contain}
            .line{height:2px;background:linear-gradient(90deg,transparent,var(--bordo),transparent);margin:18px 0 25px}
            h1{color:var(--bordo);font-size:clamp(25px,5vw,40px);margin:0 0 12px}
            p{font-size:17px;line-height:1.65;margin:10px 0}
            .error{color:#8b0000;background:#fff0f0;border:1px solid #b66;padding:14px;margin:18px 0;text-align:left}
            .success{color:var(--yesil);font-weight:700}
            .button{display:inline-block;background:var(--bordo);color:#fff;border:0;border-radius:0;padding:14px 32px;font:700 17px Georgia,serif;cursor:pointer;margin-top:18px}
            .button:hover{background:var(--yesil)}
            small{display:block;margin-top:22px;color:#6d5b52}
        </style>
    </head>
    <body><main class="panel">
        <img class="logo" src="<?php echo htmlspecialchars($LOGO_URL, ENT_QUOTES, 'UTF-8'); ?>" alt="RBarut33 logosu">
        <div class="line"></div>
        <h1><?php echo htmlspecialchars($title, ENT_QUOTES, 'UTF-8'); ?></h1>
        <?php if ($error): ?><div class="error"><?php echo nl2br(htmlspecialchars($message, ENT_QUOTES, 'UTF-8')); ?></div><?php else: ?><p><?php echo nl2br(htmlspecialchars($message, ENT_QUOTES, 'UTF-8')); ?></p><?php endif; ?>
        <small>RBarut33 WordPress kurulum sistemi</small>
    </main></body></html>
    <?php
    exit;
}

if (file_exists(__DIR__ . '/wp-config.php')) {
    rb33_setup_page('WordPress zaten kurulu', 'Bu web sitesinde wp-config.php bulunduğu için yeniden kurulum yapılmadı. Mevcut WordPress kurulumu korunuyor.', false);
}

// Kurulum başlamadan önce yalnızca şifreyi bilen kişi yükleme ekranını açabilir.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['rb33_setup_login'])) {
    if (password_verify((string) ($_POST['setup_password'] ?? ''), $rb33_login_hash)) {
        $_SESSION['rb33_setup_owner'] = true;
    } else {
        $_SESSION['rb33_setup_error'] = 'Şifre hatalı. Başlangıç şifresini kontrol edin.';
    }
}
if (empty($_SESSION['rb33_setup_owner'])) {
    $loginError = $_SESSION['rb33_setup_error'] ?? '';
    unset($_SESSION['rb33_setup_error']);
    ?>
<!doctype html><html lang="tr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>RBarut33 bakımda</title>
    <style>:root{--bordo:#800020;--krem:#faf3e0;--kahve:#3e2723}*{box-sizing:border-box}body{margin:0;min-height:100vh;background:linear-gradient(135deg,var(--krem),#e8c98a);font-family:Georgia,serif;color:var(--kahve);padding:20px 16px}.box{position:relative;width:min(92%,700px);margin:20px auto 0;padding:42px 30px;text-align:center;background:#faf3e0;border:1px solid #d2b48c;border-top:9px solid var(--bordo);box-shadow:0 15px 40px #3e272344}.logo{display:block;max-width:270px;max-height:130px;margin:0 auto 20px}.line{height:2px;background:linear-gradient(90deg,transparent,var(--bordo),transparent);margin:22px 0}.tag{display:inline-block;padding:9px 17px;background:var(--bordo);color:#fff;font-weight:bold}h1{color:var(--bordo);margin:18px 0 10px}p{font-size:17px;line-height:1.7}.login{position:absolute;z-index:50;top:14px;right:14px}.key{font-size:21px;line-height:1;padding:0;background:transparent;color:#800020;border:0;box-shadow:none;cursor:pointer}.login form[hidden]{display:none}.login form:not([hidden]){position:fixed;inset:0;z-index:30;display:flex;align-items:center;justify-content:center;background:rgba(62,39,35,.28)}.login form:not([hidden]) .login-frame{display:flex;align-items:center;gap:6px;padding:8px;background:#faf3e0;border:2px solid #800020}.login form input{width:min(58vw,300px);padding:13px;border:1px solid #800020;border-radius:0;background:#fff;font-size:18px}.login form .clear,.login form .close{padding:10px 12px;background:#800020;color:#fff;border:0;border-radius:0;font-size:16px;line-height:1;cursor:pointer}.error{color:#8b0000;background:#fff0f0;border:1px solid #b66;padding:10px;margin:15px auto;max-width:500px}</style></head>
    <body><main class="box"><div class="login"><button type="button" class="key" onclick="var f=this.nextElementSibling;f.hidden=!f.hidden;if(!f.hidden)f.querySelector('input').focus()" aria-label="Kurulum girişini aç">🔑</button><form method="post" hidden><div class="login-frame"><input type="hidden" name="rb33_setup_login" value="1"><input type="text" name="setup_password" placeholder="Şifrenizi girin" aria-label="Şifrenizi girin" autocomplete="off" autocapitalize="off" spellcheck="false" required><button type="button" class="clear" onclick="this.previousElementSibling.value='';this.previousElementSibling.focus()" aria-label="Sil">Sil</button><button type="button" class="close" onclick="this.closest('form').hidden=true" aria-label="Kapat">×</button></div></form></div><img class="logo" src="<?php echo htmlspecialchars($LOGO_URL, ENT_QUOTES, 'UTF-8'); ?>" alt="RBarut33 logosu"><div class="line"></div><span class="tag">Bakım ve kurulum aşamasında</span><h1>RBarut33 hazırlanıyor</h1><p>Site şu anda bakım ve kurulum aşamasındadır.</p><?php if ($loginError): ?><div class="error"><?php echo htmlspecialchars($loginError, ENT_QUOTES, 'UTF-8'); ?></div><?php endif; ?></main></body></html><?php
    exit;
}

// İlk girişten sonra kurulum başlamadan önce güvenlik tercihi zorunlu olarak sorulur.
if (!empty($_SESSION['rb33_setup_owner']) && empty($_SESSION['rb33_security_ack'])) {
    $securityError = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['rb33_security_continue'])) {
        $choice = (string) ($_POST['security_choice'] ?? '');
        $authFile = $SETUP_AUTH_FILE;
        $auth = file_exists($authFile) ? json_decode((string) @file_get_contents($authFile), true) : array();
        if (!is_array($auth) || empty($auth['hash'])) $auth = array('hash' => $INITIAL_PASSWORD_HASH, 'changed' => false, 'auto_remove' => false);
        if ($choice === 'change') {
            $newPassword = trim((string) ($_POST['security_password'] ?? ''));
            if (strlen($newPassword) < 8) $securityError = 'Yeni şifre en az 8 karakter olmalıdır.';
            else { $auth['hash'] = password_hash($newPassword, PASSWORD_DEFAULT); $auth['changed'] = true; $auth['auto_remove'] = false; }
        } elseif ($choice === 'remove') {
            // Kurulum dosyası kaldırılacak; mevcut ilk kurulum şifresi korunacak.
            $auth['hash'] = $INITIAL_PASSWORD_HASH;
            $auth['changed'] = false;
            $auth['auto_remove'] = true;
        } else $securityError = 'Devam etmek için iki işlemden birini seçin.';
        if ($securityError === '') {
            @file_put_contents($authFile, json_encode($auth), LOCK_EX); @chmod($authFile, 0600);
            $_SESSION['rb33_security_ack'] = true;
        }
    }
    if (empty($_SESSION['rb33_security_ack'])) {
        ?>
        <!doctype html><html lang="tr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>RBarut33 ilk giriş ayarı</title><style>:root{--b:#800020;--k:#faf3e0;--m:#3e2723}*{box-sizing:border-box}body{margin:0;min-height:100vh;background:linear-gradient(135deg,var(--k),#e8c98a);font-family:Georgia,serif;color:var(--m);padding:20px 16px}.alert{width:min(92%,680px);margin:20px auto;background:var(--k);border:1px solid #d2b48c;border-top:9px solid var(--b);padding:30px;box-shadow:0 15px 40px #3e272344}.alert h1,.alert h2{color:var(--b);margin-top:0}.alert p{line-height:1.65}.choice{display:block;border:1px solid #d2b48c;padding:16px;margin:14px 0;cursor:pointer}.choice input{margin-right:10px}.choice strong{color:var(--b)}.newpass{display:none;margin:10px 0 0 25px}.choice.change:has(input:checked) .newpass{display:block}.newpass input{width:100%;padding:12px;border:1px solid var(--b);border-radius:0;font-size:16px}.continue{padding:13px 24px;background:var(--b);color:#fff;border:0;border-radius:0;font:700 16px Georgia,serif;cursor:pointer}.error{color:#8b0000;background:#fff0f0;border:1px solid #b66;padding:10px;margin:12px 0}</style></head><body><main class="alert"><h1>İlk giriş uyarısı</h1><p>Kurulum başlamadan önce aşağıdaki iki işlemden birini seçmek zorundasınız.</p><?php if ($securityError): ?><div class="error"><?php echo htmlspecialchars($securityError, ENT_QUOTES, 'UTF-8'); ?></div><?php endif; ?><form method="post"><label class="choice change"><input type="radio" name="security_choice" value="change" required> <strong>Şifreyi yenile ve kuruluma devam et</strong><div class="newpass"><input type="text" name="security_password" placeholder="Yeni şifrenizi yazın" autocomplete="off" autocapitalize="off" spellcheck="false"></div></label><label class="choice"><input type="radio" name="security_choice" value="remove"> <strong>Kurulum bitince kurulum.php dosyasını kaldır</strong></label><button class="continue" name="rb33_security_continue" value="1">Seçimi kaydet ve kuruluma devam et</button></form></main></body></html><?php
        exit;
    }
}

// Veritabanı bilgileri kullanıcı tarafından onaylanmadan kurulum başlamaz.
if (!empty($_SESSION['rb33_setup_owner']) && !empty($_SESSION['rb33_security_ack']) && empty($_SESSION['rb33_db_ack'])) {
    $dbError = '';
    $db = $_SESSION['rb33_db'] ?? array('name'=>'','user'=>'','pass'=>'','host'=>'localhost','prefix'=>'wp_');
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['rb33_db_continue'])) {
        $db = array('name'=>trim((string)($_POST['db_name']??'')), 'user'=>trim((string)($_POST['db_user']??'')), 'pass'=>(string)($_POST['db_pass']??''), 'host'=>trim((string)($_POST['db_host']??'localhost')), 'prefix'=>trim((string)($_POST['db_prefix']??'wp_')));
        if ($db['name']==='' || $db['user']==='' || $db['host']==='' || $db['prefix']==='') $dbError='Veritabanı adı, kullanıcı adı, sunucu ve tablo ön eki zorunludur.';
        elseif (!preg_match('/^[A-Za-z0-9_]+$/', $db['prefix'])) $dbError='Tablo ön eki yalnızca harf, rakam ve alt çizgi içerebilir.';
        else { $_SESSION['rb33_db']=$db; $_SESSION['rb33_db_ack']=true; }
    }
    if (empty($_SESSION['rb33_db_ack'])) { $e=htmlspecialchars($dbError,ENT_QUOTES,'UTF-8'); $v=function($k)use($db){return htmlspecialchars((string)($db[$k]??''),ENT_QUOTES,'UTF-8');}; ?>
    <!doctype html><html lang="tr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Veritabanı kurulumu</title><style>:root{--b:#800020;--k:#faf3e0;--m:#3e2723}*{box-sizing:border-box}body{margin:0;background:linear-gradient(135deg,var(--k),#e8c98a);font-family:Georgia,serif;color:var(--m);padding:20px 16px}.panel{width:min(94%,680px);margin:20px auto;background:var(--k);border:1px solid #d2b48c;border-top:9px solid var(--b);padding:30px}.panel h1{color:var(--b)}.panel p{line-height:1.6}.error{color:#8b0000;background:#fff0f0;border:1px solid #b66;padding:10px}.field{display:block;margin:14px 0}.field span{display:block;margin-bottom:5px;font-weight:bold}.field input{width:100%;padding:12px;border:1px solid var(--b);border-radius:0;font-size:16px}.go{padding:13px 22px;background:var(--b);color:#fff;border:0;border-radius:0;font-weight:bold;cursor:pointer}</style></head><body><main class="panel"><h1>Veritabanı kurulumu</h1><p>WordPress kurulmadan önce kullanılacak veritabanını siz seçmelisiniz. Bilgiler girilmeden kuruluma devam edilmez.</p><?php if($e): ?><div class="error"><?php echo $e; ?></div><?php endif; ?><form method="post"><label class="field"><span>Veritabanı adı</span><input name="db_name" value="<?php echo $v('name'); ?>" required></label><label class="field"><span>Veritabanı kullanıcı adı</span><input name="db_user" value="<?php echo $v('user'); ?>" required></label><label class="field"><span>Veritabanı şifresi</span><input type="text" name="db_pass" value="<?php echo $v('pass'); ?>" autocomplete="off"></label><label class="field"><span>Veritabanı sunucusu</span><input name="db_host" value="<?php echo $v('host'); ?>" required></label><label class="field"><span>Tablo ön eki</span><input name="db_prefix" value="<?php echo $v('prefix'); ?>" required></label><button class="go" name="rb33_db_continue" value="1">Veritabanını onayla ve devam et</button></form></main></body></html><?php exit; }
}

// Kurulum dosyasını açan tarayıcıya özel erişim bileti verilir; IP kontrolü kullanılmaz.
if (!file_exists($ACCESS_FILE)) {
    try { $accessToken = bin2hex(random_bytes(32)); } catch (Exception $e) { $accessToken = hash('sha256', uniqid('', true) . mt_rand()); }
    @file_put_contents($ACCESS_FILE, hash('sha256', $accessToken), LOCK_EX);
    @chmod($ACCESS_FILE, 0600);
} else {
    $accessToken = isset($_COOKIE[$ACCESS_COOKIE]) ? (string) $_COOKIE[$ACCESS_COOKIE] : '';
}
if ($accessToken !== '') {
    setcookie($ACCESS_COOKIE, $accessToken, array('expires' => time() + 7200, 'path' => '/', 'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off', 'httponly' => true, 'samesite' => 'Lax'));
}

// Paket henüz yüklenmemiş boş web kökünde ana adres de bakım ekranı göstersin.
// Mevcut bir index.php dosyasının üzerine yazılmaz.
$preinstallIndex = __DIR__ . '/index.php';
if (!file_exists(__DIR__ . '/wp-config.php') && !file_exists($preinstallIndex)) {
    $preinstallCode = <<<'RB33_PREINSTALL'
<?php
$accessFile = __DIR__ . '/.rb33-setup-access';
$cookie = 'rb33_setup_access';
$ownerBrowser = file_exists($accessFile) && !empty($_COOKIE[$cookie]) && hash_equals(trim((string) @file_get_contents($accessFile)), hash('sha256', (string) $_COOKIE[$cookie]));
?><!doctype html><html lang="tr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>RBarut33 bakımda</title><style>:root{--b:#800020;--k:#faf3e0;--m:#3e2723}*{box-sizing:border-box}body{margin:0;min-height:100vh;background:linear-gradient(135deg,var(--k),#e8c98a);font-family:Georgia,serif;color:var(--m);padding:20px 16px}.box{width:min(92%,700px);margin:95px auto 0;padding:42px 30px;text-align:center;background:var(--k);border:1px solid #d2b48c;border-top:9px solid var(--b);box-shadow:0 15px 40px #3e272344}.logo{max-width:270px;max-height:130px}.line{height:2px;background:linear-gradient(90deg,transparent,var(--b),transparent);margin:22px 0}.tag{display:inline-block;padding:9px 17px;background:var(--b);color:#fff;font-weight:bold}h1{color:var(--b)}p{font-size:17px;line-height:1.7}.login{position:fixed;z-index:50;top:12px;right:12px}.login{display:block}.login .key{font-size:21px;line-height:1;padding:0;background:transparent;color:var(--b);border:0;box-shadow:none;cursor:pointer}.login form:not([hidden]){position:fixed;inset:0;z-index:30;display:flex;align-items:center;justify-content:center;background:rgba(62,39,35,.28)}.login form:not([hidden]) .close{position:absolute;top:calc(50% - 30px);left:calc(50% + min(40vw, 180px) - 12px);background:transparent;border:0;color:#800020;font-size:30px;line-height:1;cursor:pointer}.login form:not([hidden]) input{width:min(80vw,360px);padding:16px;border:2px solid var(--b);border-radius:0;background:var(--k);font-size:18px;text-align:center}</style></head><body><main class="box"><img class="logo" src="https://raw.githubusercontent.com/rbarut33/RBarut33-WordPress/master/wp-content/themes/rbarut33/assets/img/logo.png" alt="RBarut33 logosu"><div class="line"></div><span class="tag">Bakım ve kurulum aşamasında</span><h1>RBarut33 hazırlanıyor</h1><p>Site şu anda bakım ve kurulum aşamasındadır.</p></main></body></html>
RB33_PREINSTALL;
    @file_put_contents($preinstallIndex, $preinstallCode, LOCK_EX);
    @chmod($preinstallIndex, 0644);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_POST['rb33_install'])) {
    ?>
    <!doctype html>
    <html lang="tr">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>RBarut33 WordPress kurulumu</title>
        <style>
            :root{--bordo:#800020;--yesil:#006400;--krem:#faf3e0;--kahve:#3e2723;--cizgi:#d2b48c}
            *{box-sizing:border-box}
            body{margin:0;min-height:100vh;display:block;overflow-x:hidden;background:linear-gradient(135deg,var(--krem),#e8c98a);color:var(--kahve);font-family:Georgia,'Times New Roman',serif;padding:20px 16px}
            .panel{width:min(94%,700px);margin:0 auto;background:rgba(250,243,224,.98);border:1px solid var(--cizgi);border-top:9px solid var(--bordo);padding:38px 32px;border-radius:0;box-shadow:0 15px 40px rgba(62,39,35,.22)}
            .logo{display:block;max-width:270px;max-height:130px;margin:0 auto 20px;object-fit:contain}
            .line{height:2px;background:linear-gradient(90deg,transparent,var(--bordo),transparent);margin:18px 0 25px}
            h1{color:var(--bordo);text-align:center;font-size:clamp(25px,5vw,40px);margin:0 0 12px}
            .intro{text-align:center;font-size:17px;line-height:1.65;margin:10px auto 25px;max-width:570px}
            .option{border:1px solid var(--cizgi);background:rgba(255,255,255,.4);padding:18px;text-align:left;margin:18px 0}
            .option label{display:flex;gap:12px;align-items:flex-start;font-size:17px;line-height:1.5;cursor:pointer}
            .option input{width:20px;height:20px;accent-color:var(--bordo);flex:none;margin-top:2px}
            .option small{display:block;margin:8px 0 0 32px;line-height:1.5;color:#6d5b52}.option input[type=password]{padding:11px;border:1px solid var(--bordo);border-radius:0;margin:10px 0;max-width:100%}
            .button-wrap{text-align:center}.button{background:var(--bordo);color:#fff;border:0;border-radius:0;padding:14px 34px;font:700 17px Georgia,serif;cursor:pointer}.button:hover{background:var(--yesil)}
            .note{text-align:center;color:#6d5b52;font-size:13px;line-height:1.5;margin-top:22px}
        </style>
    </head>
    <body><main class="panel">
        <img class="logo" src="<?php echo htmlspecialchars($LOGO_URL, ENT_QUOTES, 'UTF-8'); ?>" alt="RBarut33 logosu">
        <div class="line"></div>
        <h1>WordPress kurulumu</h1>
        <p class="intro">RBarut33 WordPress dosyalarını bu web sitesine yüklemek üzeresiniz. Seçiminizi yaptıktan sonra yükleme başlayacak ve WordPress kurulum ekranına aktarılacaksınız.</p>
        <form method="post">
            <div class="option"><label><input type="checkbox" name="rb33_core" value="1" checked disabled><span><strong>WordPress çekirdek paketini yükle</strong><br>WordPress kurulum dosyaları zorunlu olarak aktarılır.</span></label><small>Bu seçenek zorunludur ve kaldırılamaz.</small></div><div class="option"><label><input type="checkbox" name="rb33_theme" value="1" checked><span><strong>Güncel RBarut33 temasını yükle</strong><br>Güncel tema, logo ve tasarım dosyaları WordPress paketine aktarılsın.</span></label><small>İsterseniz bu seçimi kaldırabilirsiniz. Tema zorunlu olarak etkinleştirilmez; bakım modu açık kalır.</small></div><div class="button-wrap"><button class="button" type="submit" name="rb33_install" value="1">WordPress dosyalarını yükle</button></div>
        </form>
        <p class="note">Mevcut wp-config.php dosyası korunur; kurulum tamamlandıktan sonra bu kurulum dosyasını silin.</p>
    </main></body></html>
    <?php
    exit;
}

$installTheme = !empty($_POST['rb33_theme']);
$authFile = __DIR__ . '/.rb33-owner-auth';
$auth = file_exists($authFile) ? json_decode((string) @file_get_contents($authFile), true) : array();
if (!is_array($auth) || empty($auth['hash'])) $auth = array('hash' => $INITIAL_PASSWORD_HASH, 'changed' => false, 'auto_remove' => false);
// Şifre ve otomatik kaldırma tercihi ilk giriş uyarısında kaydedilir.
@file_put_contents($authFile, json_encode($auth), LOCK_EX);
@chmod($authFile, 0600);
$headers = array('User-Agent: WP-Setup', 'Accept: application/vnd.github+json');
if ($TOKEN !== '') $headers[] = 'Authorization: Bearer ' . $TOKEN;
$context = stream_context_create(array('http' => array('method' => 'GET', 'header' => implode("\r\n", $headers), 'timeout' => 120, 'follow_location' => 1, 'ignore_errors' => false)));
$zipFile = tempnam(sys_get_temp_dir(), 'wp') . '.zip';
$zipData = @file_get_contents($GITHUB_URL, false, $context);
if ($zipData === false || $zipData === '' || @file_put_contents($zipFile, $zipData) === false) {
    @unlink($zipFile);
    rb33_setup_page('İndirme başarısız', 'WordPress GitHub paketinden indirilemedi. Hosting bağlantınızı, DNS ayarlarınızı ve allow_url_fopen ayarını kontrol edin.', true);
}
$tmpDir = sys_get_temp_dir() . '/wp-' . uniqid('', true);
if (!@mkdir($tmpDir, 0755, true) && !is_dir($tmpDir)) { @unlink($zipFile); rb33_setup_page('Zip açılamadı', 'Geçici kurulum klasörü oluşturulamadı.', true); }
$zip = new ZipArchive();
if ($zip->open($zipFile) !== true || !$zip->extractTo($tmpDir)) { @unlink($zipFile); exec('rm -rf ' . escapeshellarg($tmpDir)); rb33_setup_page('Zip açılamadı', 'GitHub paketi açılamadı veya ZipArchive sunucuda etkin değil.', true); }
$zip->close();
$folders = glob($tmpDir . '/*');
if (!$folders || !is_dir($folders[0])) { @unlink($zipFile); exec('rm -rf ' . escapeshellarg($tmpDir)); rb33_setup_page('Arşiv içeriği beklenmedik', 'GitHub arşivinde beklenen üst klasör bulunamadı.', true); }
$sourceDir = $folders[0];
function rb33_skip_path($path) {
    global $installTheme;
    $path = str_replace('\\', '/', ltrim($path, '/'));
    if ($path === 'wp-config.php' || $path === '.gitignore' || $path === '.git' || strpos($path, '.git/') === 0 || $path === '.github' || strpos($path, '.github/') === 0 || $path === 'wp-content/uploads' || strpos($path, 'wp-content/uploads/') === 0) return true;
    if (!$installTheme && ($path === 'wp-content/themes/rbarut33' || strpos($path, 'wp-content/themes/rbarut33/') === 0)) return true;
    return false;
}
function rb33_copy_tree($source, $destination, $relative = '') {
    if (!is_dir($destination) && !@mkdir($destination, 0755, true) && !is_dir($destination)) return false;
    @chmod($destination, 0755);
    $items = @scandir($source);
    if ($items === false) return false;
    foreach ($items as $item) {
        if ($item === '.' || $item === '..') continue;
        $src = $source . DIRECTORY_SEPARATOR . $item;
        $dst = $destination . DIRECTORY_SEPARATOR . $item;
        $rel = $relative === '' ? $item : $relative . '/' . $item;
        if (rb33_skip_path($rel)) continue;
        if (is_dir($src)) { if (!rb33_copy_tree($src, $dst, $rel)) return false; } else { if (!is_dir(dirname($dst)) && !@mkdir(dirname($dst), 0755, true)) return false; if (!@copy($src, $dst)) return false; @chmod($dst, 0644); }
    }
    return true;
}
if (!rb33_copy_tree($sourceDir, __DIR__)) { @unlink($zipFile); exec('rm -rf ' . escapeshellarg($tmpDir)); rb33_setup_page('Dosyalar kopyalanamadı', 'Hosting dosya yazma izinlerini kontrol edin.', true); }
$db = $_SESSION['rb33_db'];
$config = "<?php\n";
$config .= "define('DB_NAME', " . var_export($db['name'], true) . ");\n";
$config .= "define('DB_USER', " . var_export($db['user'], true) . ");\n";
$config .= "define('DB_PASSWORD', " . var_export($db['pass'], true) . ");\n";
$config .= "define('DB_HOST', " . var_export($db['host'], true) . ");\n";
$config .= "define('DB_CHARSET', 'utf8mb4');\ndefine('DB_COLLATE', '');\n";
$config .= "\$table_prefix = " . var_export($db['prefix'], true) . ";\n";
$config .= "define('WP_DEBUG', false);\nif (!defined('ABSPATH')) define('ABSPATH', __DIR__ . '/');\nrequire_once ABSPATH . 'wp-settings.php';\n";
if (@file_put_contents(__DIR__ . '/wp-config.php', $config, LOCK_EX) === false) rb33_setup_page('wp-config.php oluşturulamadı', 'Veritabanı bilgileri alındı fakat wp-config.php yazılamadı. Dosya izinlerini kontrol edin.', true);
// Kurulum başlangıcında seçilen şifre ve otomatik kaldırma tercihi korunur.
if ($installTheme) {
    $logoSource = __DIR__ . '/wp-content/themes/rbarut33/assets/img/logo.png';
    $logoDir = __DIR__ . '/wp-content/uploads';
    if (is_file($logoSource)) { if (!is_dir($logoDir)) @mkdir($logoDir, 0755, true); @copy($logoSource, $logoDir . '/rbarut33-logo.png'); @chmod($logoDir . '/rbarut33-logo.png', 0644); }
}
// WordPress kurulumu tamamlanana kadar ana sayfayı bakım ekranında tut.
$bootstrapIndex = <<<'RB33_INDEX'
<?php
session_start();
$authFile = __DIR__ . '/.rb33-owner-auth';
$accessFile = __DIR__ . '/.rb33-setup-access';
$accessCookie = 'rb33_setup_access';
$accessOk = file_exists($accessFile) && !empty($_COOKIE[$accessCookie]) && hash_equals(trim((string) @file_get_contents($accessFile)), hash('sha256', (string) $_COOKIE[$accessCookie]));
$auth = file_exists($authFile) ? json_decode((string) @file_get_contents($authFile), true) : array();
if (!is_array($auth) || empty($auth['hash'])) { $auth = array('hash' => '$2y$12$4TwcW9xR0jtEPKPXdkFEf.Romd04nab2rbugYM8by6V468VmcSvDK', 'changed' => false, 'auto_remove' => false); @file_put_contents($authFile, json_encode($auth), LOCK_EX); @chmod($authFile, 0600); }
if (file_exists(__DIR__ . '/wp-config.php')) {
    if (!empty($auth['auto_remove'])) { @unlink(__DIR__ . '/kurulum.php'); @unlink(__DIR__ . '/.rb33-setup-access'); }
    define('WP_USE_THEMES', true);
    require __DIR__ . '/wp-blog-header.php';
    exit;
}
$notice = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['rb33_login'])) {
        if (password_verify((string) ($_POST['password'] ?? ''), $auth['hash'])) { $_SESSION['rb33_owner'] = true; $notice = 'Giriş yapıldı.'; } else { $notice = 'Şifre hatalı.'; }
    } elseif (isset($_POST['rb33_change']) && !empty($_SESSION['rb33_owner'])) {
        $new = (string) ($_POST['new_password'] ?? '');
        if (strlen($new) < 8) { $notice = 'Yeni şifre en az 8 karakter olmalı.'; } else { $auth['hash'] = password_hash($new, PASSWORD_DEFAULT); $auth['changed'] = true; @file_put_contents($authFile, json_encode($auth), LOCK_EX); $notice = 'Şifre değiştirildi.'; }
    } elseif (isset($_POST['rb33_auto_remove']) && !empty($_SESSION['rb33_owner'])) {
        $auth['auto_remove'] = !empty($_POST['auto_remove']);
        @file_put_contents($authFile, json_encode($auth), LOCK_EX);
        $notice = $auth['auto_remove'] ? 'Kurulum tamamlandığında kurulum dosyası otomatik kaldırılacak.' : 'Otomatik kaldırma kapatıldı.';
    }
}
$owner = !empty($_SESSION['rb33_owner']) && $accessOk;
$mustChange = false;
if (!$owner) {
    ?><!doctype html><html lang="tr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>RBarut33 bakımda</title><style>:root{--bordo:#800020;--krem:#faf3e0;--yesil:#006400}*{box-sizing:border-box}body{margin:0;min-height:100vh;display:grid;place-items:center;padding:20px;background:linear-gradient(135deg,var(--krem),#e8c98a);font-family:Georgia,serif;color:#3e2723}.box{width:min(92%,650px);padding:42px 30px;text-align:center;background:#faf3e0;border:1px solid #d2b48c;border-top:9px solid var(--bordo);border-radius:0;box-shadow:0 15px 40px #3e272344}.logo{max-width:270px;max-height:130px}.line{height:2px;background:linear-gradient(90deg,transparent,var(--bordo),transparent);margin:22px 0}h1{color:var(--bordo)}p{font-size:17px;line-height:1.7}.tag{display:inline-block;padding:9px 17px;background:var(--bordo);color:#fff;font-weight:bold}.login{position:fixed;top:14px;right:14px;background:#faf3e0;border:1px solid #800020;padding:10px;box-shadow:0 4px 14px #3e272344}.login{display:flex;gap:6px;align-items:center}.login .key{font-size:20px;padding:7px 9px;background:#faf3e0;color:#800020;border:1px solid #800020;cursor:pointer}.login form:not([hidden]){position:fixed;inset:0;z-index:30;display:flex;align-items:center;justify-content:center;background:rgba(62,39,35,.28)}.login form:not([hidden]) input{width:min(80vw,360px);padding:16px;border:2px solid #800020;border-radius:0;background:#faf3e0;font-size:18px;text-align:center}</style></head><body><main class="box"><img class="logo" src="/wp-content/uploads/rbarut33-logo.png" alt="RBarut33 logosu"><div class="line"></div><span class="tag">Bakım ve kurulum aşamasında</span><h1>RBarut33 hazırlanıyor</h1><p>Site şu anda bakım ve kurulum aşamasındadır.</p><?php if ($notice): ?><p><?php echo htmlspecialchars($notice, ENT_QUOTES, 'UTF-8'); ?></p><?php endif; ?></main></body></html><?php
    exit;
}
?><!doctype html><html lang="tr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>RBarut33 kurulum yönetimi</title><style>body{margin:0;min-height:100vh;display:grid;place-items:center;background:#faf3e0;color:#3e2723;font-family:Georgia,serif}.box{width:min(94%,700px);padding:35px;background:#fff;border:2px solid #800020;border-radius:0;text-align:center}.logo{max-width:240px;max-height:110px}.button,input{padding:10px;border:1px solid #800020;border-radius:0}.button{background:#800020;color:#fff;cursor:pointer;margin:5px}.notice{padding:12px;background:#f5e3bd;margin:15px 0}</style></head><body><main class="box"><img class="logo" src="/wp-content/uploads/rbarut33-logo.png" alt="RBarut33 logosu"><h1>Kurulum yönetimi</h1><?php if ($notice): ?><p class="notice"><?php echo htmlspecialchars($notice, ENT_QUOTES, 'UTF-8'); ?></p><?php endif; ?><p>Kurulum dosyasına erişim açıldı. WordPress kurulumu tamamlanana kadar ana sayfa bakımda kalır.</p><?php if (!file_exists(__DIR__ . '/wp-config.php')): ?><p><a class="button" href="/wp-admin/install.php">WordPress kurulumuna geç</a></p><?php endif; ?><div class="notice"><strong>İlk giriş uyarısı:</strong> Bu, geçici kurulum şifresidir. İsterseniz aşağıdan yeni şifre belirleyin. Kurulum dosyasını hemen silmek yerine, WordPress kurulumu tamamlandıktan sonra otomatik kaldırılmasını seçebilirsiniz.</div><form method="post"><h2>Şifreyi değiştir (isteğe bağlı)</h2><input type="password" name="new_password" placeholder="Yeni kalıcı şifre" minlength="8" required><button class="button" name="rb33_change" value="1">Yeni şifreyi kaydet</button></form><form method="post"><label><input type="checkbox" name="auto_remove" value="1" <?php echo !empty($auth['auto_remove']) ? 'checked' : ''; ?>> WordPress kurulumu tamamlanınca kurulum.php dosyasını otomatik kaldır</label><br><button class="button" name="rb33_auto_remove" value="1">Bu tercihi kaydet</button></form><p>Kurulum dosyası WordPress kurulumu tamamlanmadan silinmez.</p></main></body></html><?php
RB33_INDEX;
@file_put_contents(__DIR__ . '/index.php', $bootstrapIndex);

@unlink($zipFile);
exec('rm -rf ' . escapeshellarg($tmpDir));
header('Location: /wp-admin/install.php');
echo 'WordPress kurulum sihirbazına yönlendiriliyorsunuz...';
exit;

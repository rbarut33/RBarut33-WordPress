<?php
/*
 * İş bitince bu dosyayı sunucudan sil.
 *
 * Kullanım:
 * 1. Bu dosyayı hosting'in web root dizinine kurulum.php adıyla yükle.
 * 2. https://siten.com/kurulum.php adresini çağır.
 * 3. WordPress kurulum sihirbazı açılır; veritabanı bilgilerini gir.
 * 4. İş bitince bu dosyayı sunucudan sil.
 */

ob_start();

$TOKEN = '';
$LOGO_URL = '/wp-content/uploads/rbarut33-logo.png';

if (file_exists(__DIR__ . '/wp-config.php')) {
    http_response_code(403);
    exit('Kurulum daha önce başlatılmış veya tamamlanmış.');
}

$githubUrl = 'https://api.github.com/repos/rbarut33/RBarut33-WordPress/zipball/master';

$headers = array(
    'User-Agent: WP-Setup',
    'Accept: application/vnd.github+json',
);

if ($TOKEN !== '') {
    $headers[] = 'Authorization: Bearer ' . $TOKEN;
}

$context = stream_context_create(array(
    'http' => array(
        'method' => 'GET',
        'header' => implode("\r\n", $headers),
        'timeout' => 120,
        'follow_location' => 1,
        'ignore_errors' => false,
    ),
));

$zipFile = tempnam(sys_get_temp_dir(), 'wp') . '.zip';
$zipData = @file_get_contents($githubUrl, false, $context);

if ($zipData === false || $zipData === '') {
    if (file_exists($zipFile)) {
        @unlink($zipFile);
    }

    http_response_code(500);
    exit('İndirme başarısız');
}

if (@file_put_contents($zipFile, $zipData) === false) {
    @unlink($zipFile);

    http_response_code(500);
    exit('İndirme başarısız');
}

$tmpDir = sys_get_temp_dir() . '/wp-' . uniqid('', true);

if (!@mkdir($tmpDir, 0755, true) && !is_dir($tmpDir)) {
    @unlink($zipFile);

    http_response_code(500);
    exit('Zip açılamadı');
}

$zip = new ZipArchive();

if ($zip->open($zipFile) !== true || !$zip->extractTo($tmpDir)) {
    @unlink($zipFile);
    exec('rm -rf ' . escapeshellarg($tmpDir));

    http_response_code(500);
    exit('Zip açılamadı');
}

$zip->close();

$archiveFolders = glob($tmpDir . '/*');

if (!$archiveFolders || !isset($archiveFolders[0]) || !is_dir($archiveFolders[0])) {
    @unlink($zipFile);
    exec('rm -rf ' . escapeshellarg($tmpDir));

    http_response_code(500);
    exit('Arşiv içeriği beklenmedik');
}

$sourceDir = $archiveFolders[0];

function wp_setup_is_excluded($relativePath)
{
    $relativePath = str_replace('\\', '/', ltrim($relativePath, '/'));

    if ($relativePath === 'wp-config.php') {
        return true;
    }

    if ($relativePath === '.git' || strpos($relativePath, '.git/') === 0) {
        return true;
    }

    if ($relativePath === '.github' || strpos($relativePath, '.github/') === 0) {
        return true;
    }

    if ($relativePath === '.gitignore') {
        return true;
    }

    if ($relativePath === 'wp-content/uploads' || strpos($relativePath, 'wp-content/uploads/') === 0) {
        return true;
    }

    return false;
}

function wp_setup_copy_recursive($source, $destination, $relative = '')
{
    if (!is_dir($source)) {
        return false;
    }

    if (!is_dir($destination)) {
        if (!@mkdir($destination, 0755, true) && !is_dir($destination)) {
            return false;
        }

        @chmod($destination, 0755);
    }

    $items = @scandir($source);

    if ($items === false) {
        return false;
    }

    foreach ($items as $item) {
        if ($item === '.' || $item === '..') {
            continue;
        }

        $sourcePath = $source . DIRECTORY_SEPARATOR . $item;
        $destinationPath = $destination . DIRECTORY_SEPARATOR . $item;
        $relativePath = $relative === '' ? $item : $relative . '/' . $item;

        if (wp_setup_is_excluded($relativePath)) {
            continue;
        }

        if (is_dir($sourcePath)) {
            if (!wp_setup_copy_recursive($sourcePath, $destinationPath, $relativePath)) {
                return false;
            }

            @chmod($destinationPath, 0755);
        } else {
            $parentDirectory = dirname($destinationPath);

            if (!is_dir($parentDirectory)) {
                if (!@mkdir($parentDirectory, 0755, true) && !is_dir($parentDirectory)) {
                    return false;
                }
            }

            if (!@copy($sourcePath, $destinationPath)) {
                return false;
            }

            @chmod($destinationPath, 0644);
        }
    }

    return true;
}

if (!wp_setup_copy_recursive($sourceDir, __DIR__)) {
    @unlink($zipFile);
    exec('rm -rf ' . escapeshellarg($tmpDir));

    http_response_code(500);
    exit('Dosyalar kopyalanamadı');
}

// Logo, temaya bağlı kalmadan WordPress medya/uploads alanında tutulur.
$logoSource = __DIR__ . '/wp-content/themes/rbarut33/assets/img/logo.png';
$logoDirectory = __DIR__ . '/wp-content/uploads';
$logoTarget = $logoDirectory . '/rbarut33-logo.png';
if (is_file($logoSource)) {
    if (!is_dir($logoDirectory)) {
        @mkdir($logoDirectory, 0755, true);
    }
    @copy($logoSource, $logoTarget);
    @chmod($logoTarget, 0644);
}

@unlink($zipFile);
exec('rm -rf ' . escapeshellarg($tmpDir));

http_response_code(200);
header('Refresh: 5; url=/');
?>
<!doctype html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <meta http-equiv="refresh" content="5;url=/">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>RBarut33 kurulumu tamamlandı</title>
    <style>
        :root{--bordo:#800020;--yesil:#006400;--krem:#faf3e0;--kahve:#3e2723;--cizgi:#d2b48c}
        *{box-sizing:border-box}
        body{margin:0;min-height:100vh;display:grid;place-items:center;background:linear-gradient(135deg,var(--krem),#e8c98a);color:var(--kahve);font-family:Georgia,'Times New Roman',serif}
        body:before{content:"";position:fixed;inset:0;pointer-events:none;background:radial-gradient(circle at 15% 15%,rgba(128,0,32,.11),transparent 34%),radial-gradient(circle at 85% 85%,rgba(0,100,0,.10),transparent 36%)}
        .box{position:relative;width:min(92%,650px);text-align:center;background:rgba(250,243,224,.96);padding:46px 34px 38px;border:1px solid var(--cizgi);border-top:8px solid var(--bordo);border-radius:8px;box-shadow:0 15px 40px rgba(62,39,35,.22)}
        .logo{max-width:260px;max-height:140px;object-fit:contain;margin:0 auto 22px;display:block}
        .rule{height:2px;background:linear-gradient(90deg,transparent,var(--bordo),transparent);margin:18px auto 24px;max-width:420px}
        h1{margin:0 0 10px;color:var(--bordo);font-size:clamp(26px,5vw,40px);font-weight:700}
        p{line-height:1.7;margin:9px 0;font-size:17px}
        .status{display:inline-block;margin:12px 0;padding:9px 18px;border-radius:999px;background:rgba(0,100,0,.10);color:var(--yesil);font-weight:700}
        a{display:inline-block;margin-top:17px;padding:12px 24px;border-radius:5px;background:var(--bordo);color:#fff;text-decoration:none;font-weight:700;box-shadow:0 4px 10px rgba(128,0,32,.25)}
        a:hover{background:var(--yesil)}
        small{display:block;margin-top:22px;color:#6d5b52}
    </style>
</head>
<body>
    <main class="box">
        <img class="logo" src="<?php echo htmlspecialchars($LOGO_URL, ENT_QUOTES, 'UTF-8'); ?>" alt="RBarut33 logosu">
        <div class="rule"></div>
        <h1>Kurulum tamamlandı</h1>
        <div class="status">WordPress dosyaları başarıyla yerleştirildi</div>
        <p>RBarut33 tasarımınız ve görselleriniz hazır.</p>
        <p>5 saniye içinde ana sayfaya yönlendirileceksiniz.</p>
        <a href="/">Hemen devam et</a>
        <small>Kurulum tamamlandıktan sonra bu dosyayı sunucudan silin.</small>
    </main>
</body>
</html>
<?php
ob_end_flush();
exit;

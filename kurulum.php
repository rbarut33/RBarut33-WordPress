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
$LOGO_URL = 'https://raw.githubusercontent.com/rbarut33/RBarut33-WordPress/master/wp-content/themes/rbarut33/assets/img/logo.png';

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

@unlink($zipFile);
exec('rm -rf ' . escapeshellarg($tmpDir));

http_response_code(200);
header('Refresh: 3; url=/');
?>
<!doctype html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <meta http-equiv="refresh" content="3;url=/">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kurulum tamamlandı</title>
    <style>
        body{margin:0;min-height:100vh;display:grid;place-items:center;background:#f5f3ed;color:#24211e;font-family:Arial,sans-serif}
        .box{width:min(92%,520px);box-sizing:border-box;text-align:center;background:#fff;padding:38px 28px;border-radius:18px;box-shadow:0 12px 35px rgba(0,0,0,.12)}
        .logo{max-width:220px;max-height:120px;object-fit:contain;margin:0 auto 20px;display:block}
        h1{margin:0 0 12px;color:#800020;font-size:28px}
        p{line-height:1.6;margin:8px 0}
        a{color:#800020;font-weight:700}
    </style>
</head>
<body>
    <main class="box">
        <img class="logo" src="<?php echo htmlspecialchars($LOGO_URL, ENT_QUOTES, 'UTF-8'); ?>" alt="RBarut33 logosu">
        <h1>Kurulum tamamlandı</h1>
        <p>WordPress dosyaları başarıyla yerleştirildi.</p>
        <p>3 saniye içinde ana sayfaya yönlendirileceksiniz.</p>
        <p><a href="/">Hemen devam et</a></p>
    </main>
</body>
</html>
<?php
ob_end_flush();
exit;

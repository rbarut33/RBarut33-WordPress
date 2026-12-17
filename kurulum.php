<?php
/*
 * İş bitince bu dosyayı sunucudan sil.
 *
 * Kullanım:
 * 1. Bu dosyayı hosting'in web root dizinine kurulum.php adıyla yükle.
 * 2. https://siten.com/kurulum.php?k=SIFRE adresini çağır.
 * 3. WordPress kurulum sihirbazı açılır; veritabanı bilgilerini gir.
 * 4. İş bitince bu dosyayı sunucudan sil.
 */

ob_start();

$TOKEN = '';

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

header('Location: /');
echo 'Kurulum tamam, yönlendiriliyor...';

ob_end_flush();
exit;

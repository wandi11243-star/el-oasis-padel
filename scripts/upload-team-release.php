<?php

declare(strict_types=1);
use App\Services\Deployment\FtpsReleaseUploader;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require dirname(__DIR__).'/vendor/autoload.php';
try {
    (new FtpsReleaseUploader)->upload(dirname(__DIR__).'/dist/team-release', (string) getenv('FTP_HOST'), (string) getenv('FTP_USERNAME'), (string) getenv('FTP_PASSWORD'));
    echo 'Upload selesai. Jalankan langkah migrasi/cache melalui cPanel sebelum membuka aplikasi.'.PHP_EOL;
} catch (Throwable) {
    fwrite(STDERR, 'Upload gagal; file persisten tidak dihapus. Periksa konfigurasi FTPS dan kesiapan hosting.'.PHP_EOL);
    exit(1);
}

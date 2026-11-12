<?php

declare(strict_types=1);
use App\Services\Deployment\FtpsReleaseUploader;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require dirname(__DIR__).'/vendor/autoload.php';
try {
    $uploader = new FtpsReleaseUploader;
    $root = dirname(__DIR__).'/dist/team-release';
    if (getenv('FTP_UPLOAD_MODE') === 'files') {
        $uploader->upload($root, (string) getenv('FTP_HOST'), (string) getenv('FTP_USERNAME'), (string) getenv('FTP_PASSWORD'));
        echo 'Upload file selesai. Jalankan langkah migrasi/cache melalui cPanel sebelum membuka aplikasi.'.PHP_EOL;
    } else {
        $metadata = $uploader->uploadArchive($root, (string) getenv('FTP_HOST'), (string) getenv('FTP_USERNAME'), (string) getenv('FTP_PASSWORD'));
        echo 'ZIP privat diunggah: '.$metadata['path'].PHP_EOL;
        echo 'SHA-256 ZIP: '.$metadata['sha256'].PHP_EOL;
        echo 'Belum mengekstrak atau mengaktifkan aplikasi; lanjutkan melalui Terminal cPanel.'.PHP_EOL;
    }
} catch (Throwable) {
    fwrite(STDERR, 'Upload gagal; file persisten tidak dihapus. Periksa konfigurasi FTPS dan kesiapan hosting.'.PHP_EOL);
    exit(1);
}

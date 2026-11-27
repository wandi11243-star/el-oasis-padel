<?php

declare(strict_types=1);

namespace App\Services\Deployment;

use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use ZipArchive;

final class ReleaseBuilder
{
    public function build(string $project, string $output, bool $archive = true): void
    {
        $project = realpath($project) ?: throw new RuntimeException('Root proyek tidak ditemukan.');
        $output = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $output);
        if (! str_starts_with($output, $project.DIRECTORY_SEPARATOR.'dist'.DIRECTORY_SEPARATOR) || str_contains($output, DIRECTORY_SEPARATOR.'..'.DIRECTORY_SEPARATOR)) {
            throw new RuntimeException('Output harus berada di dist proyek.');
        }
        if (is_dir($output) && iterator_count(new FilesystemIterator($output)) > 0) {
            throw new RuntimeException('Output sudah berisi file; gunakan direktori build baru.');
        }
        if (! is_file($project.'/public/build/manifest.json') || ! is_file($project.'/vendor/autoload.php')) {
            throw new RuntimeException('Build frontend dan vendor production harus tersedia.');
        }
        $installed = json_decode((string) file_get_contents($project.'/vendor/composer/installed.json'), true, 512, JSON_THROW_ON_ERROR);
        if (! is_array($installed) || ($installed['dev'] ?? true) !== false) {
            throw new RuntimeException('Vendor masih memuat dependensi development; jalankan composer install --no-dev pada workspace build.');
        }
        foreach (['app', 'bootstrap', 'config', 'database', 'lang', 'resources/views', 'routes', 'vendor'] as $directory) {
            if (is_dir($project.'/'.$directory)) {
                $this->copy($project.'/'.$directory, $output.'/private/'.$directory, $directory);
            }
        }
        foreach (['artisan', 'composer.json', 'composer.lock'] as $file) {
            $this->file($project.'/'.$file, $output.'/private/'.$file);
        }
        $this->copy($project.'/public', $output.'/public', 'public');
        $index = <<<'PHP'
<?php
use Illuminate\Foundation\Application;
use Illuminate\Http\Request;
define('LARAVEL_START', microtime(true));
$root = dirname(__DIR__, 2).'/eloasis-team';
if (file_exists($maintenance = $root.'/storage/framework/maintenance.php')) { require $maintenance; }
require $root.'/vendor/autoload.php';
/** @var Application $app */
$app = require_once $root.'/bootstrap/app.php';
$app->handleRequest(Request::capture());
PHP;
        file_put_contents($output.'/public/index.php', $index.PHP_EOL);
        foreach (['bootstrap/cache', 'storage/app/private', 'storage/framework/cache/data', 'storage/framework/sessions', 'storage/framework/views', 'storage/logs'] as $directory) {
            $this->directory($output.'/private/'.$directory);
        }
        $files = [];
        foreach ($this->files($output) as $file) {
            $relative = str_replace('\\', '/', substr($file, strlen($output) + 1));
            $files[$relative] = hash_file('sha256', $file);
        }
        ksort($files);
        file_put_contents($output.'/release.json', json_encode(['format' => 1, 'target' => 'team.eloasispadel.com', 'files' => $files], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
        if (! $archive) {
            return;
        }
        $zip = new ZipArchive;
        if ($zip->open($output.'.zip', ZipArchive::CREATE | ZipArchive::EXCL) !== true) {
            throw new RuntimeException('ZIP output sudah ada atau tidak dapat dibuat.');
        }
        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($output, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::SELF_FIRST);
        foreach ($iterator as $entry) {
            $name = str_replace('\\', '/', substr($entry->getPathname(), strlen($output) + 1));
            if ($entry->isDir()) {
                $zip->addEmptyDir($name);
            } else {
                $zip->addFile($entry->getPathname(), $name);
            }
        }
        $zip->close();
    }

    private function copy(string $source, string $destination, string $relative): void
    {
        $this->directory($destination);
        foreach (new FilesystemIterator($source, FilesystemIterator::SKIP_DOTS | FilesystemIterator::CURRENT_AS_FILEINFO) as $entry) {
            if (! $entry instanceof \SplFileInfo) {
                throw new RuntimeException('Entri direktori release tidak valid.');
            }
            $name = $entry->getFilename();
            $path = $relative.'/'.$name;
            if (str_starts_with($name, '.env') || in_array($name, ['.git', 'node_modules'], true) || str_starts_with($path, 'bootstrap/cache/') || in_array($path, ['public/uploads', 'public/storage', 'public/hot', 'public/hris-assets', 'vendor/bin'], true)) {
                continue;
            }
            if ($entry->isLink()) {
                throw new RuntimeException('Symlink tidak diizinkan dalam release: '.$path);
            }
            if ($entry->isDir()) {
                $this->copy($entry->getPathname(), $destination.'/'.$name, $path);
            } elseif (! str_starts_with($path, 'database/') || str_ends_with($name, '.php') || $path === 'database/data/academy-defaults.json') {
                $this->file($entry->getPathname(), $destination.'/'.$name);
            }
        }
    }

    private function file(string $source, string $destination): void
    {
        $this->directory(dirname($destination));
        if (! copy($source, $destination)) {
            throw new RuntimeException('Gagal menyalin file release.');
        }
    }

    private function directory(string $path): void
    {
        if (! is_dir($path) && ! mkdir($path, 0755, true) && ! is_dir($path)) {
            throw new RuntimeException('Gagal membuat direktori release.');
        }
    }

    /** @return list<string> */
    private function files(string $root): array
    {
        $files = [];
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS)) as $entry) {
            if ($entry->isFile()) {
                $files[] = $entry->getPathname();
            }
        }

        return $files;
    }
}

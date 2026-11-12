<?php

declare(strict_types=1);

namespace App\Services\Deployment;

use CurlHandle;
use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use ZipArchive;

final class FtpsReleaseUploader
{
    /** @return array{path: string, sha256: string} */
    public function archiveMetadata(string $root): array
    {
        $allowed = array_fill_keys($this->validate($root), true);
        $archive = $root.'.zip';
        if (! is_file($archive) || is_link($archive)) {
            throw new RuntimeException('ZIP release tidak tersedia.');
        }
        $zip = new ZipArchive;
        if ($zip->open($archive, ZipArchive::RDONLY) !== true) {
            throw new RuntimeException('ZIP release tidak dapat dibaca.');
        }
        try {
            $manifest = json_decode((string) file_get_contents($root.'/release.json'), true, flags: JSON_THROW_ON_ERROR);
            $seen = [];
            for ($index = 0; $index < $zip->numFiles; $index++) {
                $name = $zip->getNameIndex($index);
                if (! is_string($name) || str_contains($name, '..') || str_contains($name, '\\') || str_starts_with($name, '/')) {
                    throw new RuntimeException('Path ZIP tidak diizinkan.');
                }
                $system = 0;
                $attributes = 0;
                if (! $zip->getExternalAttributesIndex($index, $system, $attributes) || ($system === ZipArchive::OPSYS_UNIX && (($attributes >> 16) & 0170000) === 0120000)) {
                    throw new RuntimeException('Symlink atau atribut ZIP tidak diizinkan.');
                }
                if (str_ends_with($name, '/')) {
                    if ((! str_starts_with($name, 'private/') && ! str_starts_with($name, 'public/')) || ! is_dir($root.'/'.$name)) {
                        throw new RuntimeException('Direktori ZIP tidak diizinkan.');
                    }

                    continue;
                }
                $contents = $zip->getFromIndex($index);
                if (! is_string($contents) || isset($seen[$name])) {
                    throw new RuntimeException('Entri ZIP tidak valid.');
                }
                $seen[$name] = true;
                if ($name === 'release.json') {
                    if ($contents !== file_get_contents($root.'/release.json')) {
                        throw new RuntimeException('Manifest ZIP tidak sesuai.');
                    }
                } elseif (! isset($allowed[$name]) || hash('sha256', $contents) !== $manifest['files'][$name]) {
                    throw new RuntimeException('Isi ZIP tidak sesuai manifest.');
                }
            }
            if (! isset($seen['release.json'])) {
                throw new RuntimeException('Manifest ZIP tidak ditemukan.');
            }
            unset($seen['release.json']);
            if (array_diff_key($allowed, $seen) !== []) {
                throw new RuntimeException('ZIP release tidak lengkap.');
            }
        } finally {
            $zip->close();
        }
        $checksum = hash_file('sha256', $archive);
        if (! is_string($checksum)) {
            throw new RuntimeException('Checksum ZIP gagal dihitung.');
        }

        return ['path' => 'eloasis-team/releases/'.substr($checksum, 0, 12).'/team-release.zip', 'sha256' => $checksum];
    }

    /** @return array{path: string, sha256: string} */
    public function uploadArchive(string $root, string $host, string $username, string $password): array
    {
        $metadata = $this->archiveMetadata($root);
        if (! preg_match('/^[a-zA-Z0-9.-]+$/D', $host) || $username === '' || $password === '') {
            throw new RuntimeException('Secret FTPS belum valid.');
        }
        $curl = curl_init();
        if ($curl === false) {
            throw new RuntimeException('cURL tidak tersedia.');
        }
        try {
            $this->transfer($curl, $host, $username, $password, '/'.$metadata['path'], $root.'.zip');
        } finally {
            curl_close($curl);
        }

        return $metadata;
    }

    /** @return list<string> */
    public function validate(string $root): array
    {
        $manifest = json_decode((string) file_get_contents($root.'/release.json'), true, 512, JSON_THROW_ON_ERROR);
        if (! is_array($manifest) || ($manifest['format'] ?? null) !== 1 || ($manifest['target'] ?? null) !== 'team.eloasispadel.com' || ! is_array($manifest['files'] ?? null)) {
            throw new RuntimeException('Manifest release tidak valid.');
        }
        $files = [];
        foreach ($manifest['files'] as $path => $hash) {
            if (! is_string($path) || ! is_string($hash) || ! preg_match('~^(private|public)/[a-zA-Z0-9_./@+ -]+$~D', $path) || str_contains($path, '..') || str_contains($path, '//') || str_starts_with(basename($path), '.env') || str_starts_with($path, 'private/storage/') || str_starts_with($path, 'private/bootstrap/cache/') || str_starts_with($path, 'public/uploads/') || str_starts_with($path, 'public/storage/') || $path === 'public/hot') {
                throw new RuntimeException('Path release tidak diizinkan.');
            }
            $file = $root.'/'.$path;
            if (! is_file($file) || is_link($file) || hash_file('sha256', $file) !== $hash) {
                throw new RuntimeException('Isi release tidak cocok dengan manifest.');
            }
            $files[] = $path;
        }
        $actual = [];
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS)) as $entry) {
            if ($entry->isLink()) {
                throw new RuntimeException('Symlink tidak diizinkan.');
            }
            if ($entry->isFile()) {
                $path = str_replace('\\', '/', substr($entry->getPathname(), strlen($root) + 1));
                if ($path !== 'release.json') {
                    $actual[] = $path;
                }
            }
        }
        sort($actual);
        $expected = $files;
        sort($expected);
        if ($actual !== $expected || ! in_array('public/index.php', $files, true) || ! in_array('public/build/manifest.json', $files, true) || ! in_array('private/vendor/autoload.php', $files, true)) {
            throw new RuntimeException('Isi release tidak lengkap atau ada file tambahan.');
        }

        return $files;
    }

    public function upload(string $root, string $host, string $username, string $password): void
    {
        $files = $this->validate($root);
        if (! preg_match('/^[a-zA-Z0-9.-]+$/D', $host) || $username === '' || $password === '') {
            throw new RuntimeException('Secret FTPS belum valid.');
        }
        // Fixed layout: private source outside public_html, public files only inside team root.
        $curl = curl_init();
        if ($curl === false) {
            throw new RuntimeException('cURL tidak tersedia.');
        }
        try {
            foreach (['private', 'public'] as $section) {
                $remote = $section === 'private' ? 'eloasis-team' : 'public_html/team.eloasispadel.com';
                $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root.'/'.$section, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::SELF_FIRST);
                $directories = [$remote];
                foreach ($iterator as $entry) {
                    if ($entry->isDir()) {
                        $relative = str_replace('\\', '/', substr($entry->getPathname(), strlen($root.'/'.$section) + 1));
                        $directories[] = $remote.'/'.$relative;
                    }
                }
                foreach ($directories as $directory) {
                    $this->transfer($curl, $host, $username, $password, '/', null, ['*MKD /'.$directory]);
                }
                foreach ($files as $path) {
                    if (! str_starts_with($path, $section.'/')) {
                        continue;
                    }
                    $target = '/'.$remote.'/'.substr($path, strlen($section) + 1);
                    $this->transfer($curl, $host, $username, $password, $target, $root.'/'.$path);
                }
            }
        } finally {
            curl_close($curl);
        }
    }

    /** @param list<string> $commands */
    private function transfer(CurlHandle $curl, string $host, string $user, string $password, string $path, ?string $file, array $commands = []): void
    {
        curl_reset($curl);
        curl_setopt($curl, CURLOPT_URL, 'ftp://'.$host.':21//'.implode('/', array_map('rawurlencode', explode('/', ltrim($path, '/')))));
        $stream = $file !== null ? fopen($file, 'rb') : null;
        if ($file !== null && $stream === false) {
            throw new RuntimeException('File release tidak bisa dibaca.');
        }
        $options = [CURLOPT_USERPWD => $user.':'.$password, CURLOPT_USE_SSL => CURLUSESSL_ALL, CURLOPT_SSL_VERIFYPEER => true, CURLOPT_SSL_VERIFYHOST => 2, CURLOPT_FTPSSLAUTH => CURLFTPAUTH_TLS, CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 30, CURLOPT_TIMEOUT => 180, CURLOPT_FTP_CREATE_MISSING_DIRS => CURLFTP_CREATE_DIR_RETRY];
        if ($file !== null) {
            $options[CURLOPT_UPLOAD] = true;
            $options[CURLOPT_INFILE] = $stream;
            $options[CURLOPT_INFILESIZE] = filesize($file);
        } else {
            $options[CURLOPT_NOBODY] = true;
            $options[CURLOPT_QUOTE] = $commands;
        }
        curl_setopt_array($curl, $options);
        $ok = curl_exec($curl);
        if (is_resource($stream)) {
            fclose($stream);
        }
        if ($ok === false) {
            throw new RuntimeException('Transfer FTPS gagal. Periksa hostname, sertifikat, akses dan direktori akun FTP.');
        }
    }
}

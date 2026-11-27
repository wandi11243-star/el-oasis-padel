<?php

declare(strict_types=1);

use App\Services\Deployment\FtpsReleaseUploader;
use App\Services\Deployment\ReleaseBuilder;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Process\Process;

function deploymentFixture(): string
{
    Storage::fake('deployment');
    $disk = Storage::disk('deployment');
    foreach ([
        'vendor/autoload.php' => '<?php',
        'vendor/composer/installed.json' => '{"dev":false,"packages":[]}',
        'public/build/manifest.json' => '{}',
        'public/index.php' => '<?php',
        'public/.htaccess' => 'RewriteEngine On',
        'public/uploads/photo.jpg' => 'persistent upload',
        'public/hot' => 'http://localhost:5173',
        'public/hris-assets/models/face.onnx' => 'model',
        'bootstrap/cache/config.php' => 'secret cache',
        'storage/logs/laravel.log' => 'private log',
        '.env' => 'APP_KEY=secret',
        '.env.demo' => 'DB_PASSWORD=secret',
        'database/migrations/example.php' => '<?php',
        'database/backup.sql' => 'private database',
        'database/data/academy-defaults.json' => '{"programs":[]}',
        'database/data/customer-backup.json' => 'private backup',
        'artisan' => '<?php',
        'composer.json' => '{}',
        'composer.lock' => '{}',
    ] as $path => $contents) {
        $disk->put('project/'.$path, $contents);
    }

    return $disk->path('project');
}

it('packages only production files and preserves the source data', function (): void {
    $project = deploymentFixture();
    $output = $project.'/dist/release';
    (new ReleaseBuilder)->build($project, $output);

    $files = (new FtpsReleaseUploader)->validate($output);
    expect($files)->toContain('public/.htaccess', 'private/database/migrations/example.php', 'private/database/data/academy-defaults.json')
        ->not->toContain('public/hot', 'public/hris-assets/models/face.onnx', 'public/uploads/photo.jpg', 'private/database/backup.sql', 'private/database/data/customer-backup.json', 'private/.env', 'private/bootstrap/cache/config.php');
    expect(file_get_contents($output.'/public/index.php'))->toContain("dirname(__DIR__, 2).'/eloasis-team'");
    expect(is_dir($output.'/private/storage/framework/views'))->toBeTrue();
    expect(file_get_contents($project.'/.env'))->toBe('APP_KEY=secret');
    expect(file_get_contents($project.'/public/uploads/photo.jpg'))->toBe('persistent upload');
    $zip = new ZipArchive;
    expect($zip->open($output.'.zip'))->toBeTrue();
    expect($zip->locateName('public/.htaccess'))->not->toBeFalse();
    expect($zip->locateName('private/.env'))->toBeFalse();
    $zip->close();
    expect(fn () => (new ReleaseBuilder)->build($project, $output))->toThrow(RuntimeException::class);
});

it('prepares a verified file release without creating an archive', function (): void {
    $project = deploymentFixture();
    $output = $project.'/dist/files';
    (new ReleaseBuilder)->build($project, $output, archive: false);

    expect((new FtpsReleaseUploader)->validate($output))->toContain('public/.htaccess', 'private/artisan');
    expect(file_exists($output.'.zip'))->toBeFalse();
    expect(file_exists($output.'/private/.env'))->toBeFalse();
    expect(file_get_contents($project.'/.env'))->toBe('APP_KEY=secret');
});

it('rejects development dependencies and output outside the build directory', function (): void {
    $project = deploymentFixture();
    expect(fn () => (new ReleaseBuilder)->build($project, $project.'/public/release'))->toThrow(RuntimeException::class);
    file_put_contents($project.'/vendor/composer/installed.json', '{"dev":true}');
    expect(fn () => (new ReleaseBuilder)->build($project, $project.'/dist/release'))->toThrow(RuntimeException::class);
});

it('checks ZIP contents before allowing archive upload', function (): void {
    $project = deploymentFixture();
    $output = $project.'/dist/release';
    (new ReleaseBuilder)->build($project, $output);
    $uploader = new FtpsReleaseUploader;
    $metadata = $uploader->archiveMetadata($output);
    expect($metadata['sha256'])->toBe(hash_file('sha256', $output.'.zip'));
    $zip = new ZipArchive;
    $zip->open($output.'.zip');
    $zip->addFromString('private/.env', 'secret');
    $zip->close();
    expect(fn () => $uploader->archiveMetadata($output))->toThrow(RuntimeException::class);
});

it('rejects corrupted or incomplete archive snapshots', function (string $kind): void {
    $project = deploymentFixture();
    $output = $project.'/dist/release';
    (new ReleaseBuilder)->build($project, $output);
    $zip = new ZipArchive;
    $zip->open($output.'.zip');
    match ($kind) {
        'missing file' => $zip->deleteName('private/vendor/autoload.php'),
        'missing manifest' => $zip->deleteName('release.json'),
        'changed file' => $zip->addFromString('private/vendor/autoload.php', 'tampered'),
        'symlink' => $zip->setExternalAttributesName('private/vendor/autoload.php', ZipArchive::OPSYS_UNIX, (0120000 | 0777) << 16),
    };
    $zip->close();
    expect(fn () => (new FtpsReleaseUploader)->archiveMetadata($output))->toThrow(RuntimeException::class);
})->with(['missing file', 'missing manifest', 'changed file', 'symlink']);

it('rejects changed files extra secrets and unsafe manifest paths before connecting', function (): void {
    $project = deploymentFixture();
    $output = $project.'/dist/release';
    (new ReleaseBuilder)->build($project, $output);
    file_put_contents($output.'/public/index.php', 'tampered');
    expect(fn () => (new FtpsReleaseUploader)->validate($output))->toThrow(RuntimeException::class);
    $manifest = json_decode(file_get_contents($output.'/release.json'), true, flags: JSON_THROW_ON_ERROR);
    $manifest['files']['public/index.php'] = hash_file('sha256', $output.'/public/index.php');
    file_put_contents($output.'/release.json', json_encode($manifest, JSON_THROW_ON_ERROR));
    file_put_contents($output.'/.env', 'secret');
    expect(fn () => (new FtpsReleaseUploader)->validate($output))->toThrow(RuntimeException::class);
    $manifest['files']['public/../../.env'] = 'invalid';
    file_put_contents($output.'/release.json', json_encode($manifest, JSON_THROW_ON_ERROR));
    expect(fn () => (new FtpsReleaseUploader)->upload($output, '', '', ''))->toThrow(RuntimeException::class);
});

it('uses the separate public root with fresh and cached configuration', function (): void {
    Storage::fake('deployment-bootstrap');
    $root = Storage::disk('deployment-bootstrap')->path('').DIRECTORY_SEPARATOR;
    $public = $root.'web';
    mkdir($public);
    $environment = [
        'APP_ENV' => 'testing', 'APP_PUBLIC_PATH' => $public,
        'APP_CONFIG_CACHE' => str_replace(base_path().DIRECTORY_SEPARATOR, '', $root.'config.php'),
    ];
    $probe = <<<'PHP'
    require 'vendor/autoload.php';
    $app = require 'bootstrap/app.php';
    $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
    echo json_encode([public_path(), config('filesystems.disks.public_uploads.root'), config('backup.backup.source.files.include'), config('backup.backup.source.files.relative_path')]);
    PHP;
    $fresh = new Process([PHP_BINARY, '-r', $probe], base_path(), $environment);
    $fresh->mustRun();
    $expected = [$public, $public.DIRECTORY_SEPARATOR.'uploads', [$public.DIRECTORY_SEPARATOR.'uploads'], dirname($public)];
    expect(json_decode($fresh->getOutput(), true))->toBe($expected);
    $cache = new Process([PHP_BINARY, 'artisan', 'config:cache'], base_path(), $environment);
    $cache->mustRun();
    $environment['APP_PUBLIC_PATH'] = false;
    $cached = new Process([PHP_BINARY, '-r', $probe], base_path(), $environment);
    $cached->mustRun();
    expect(json_decode($cached->getOutput(), true))->toBe($expected);
});

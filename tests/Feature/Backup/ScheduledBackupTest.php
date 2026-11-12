<?php

declare(strict_types=1);

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Spatie\Backup\Config\Config as BackupConfig;
use Spatie\Backup\Events\BackupHasFailed;
use Spatie\Backup\Events\BackupWasSuccessful;
use Spatie\Backup\Tasks\Backup\DbDumperFactory;
use Spatie\Backup\Tasks\Backup\FileSelection;
use Symfony\Component\Process\ExecutableFinder;

it('backup harian memakai waktu WIB dan lock tanpa menjadwalkan penghapusan arsip', function () {
    $events = collect(app(Schedule::class)->events());
    $event = $events->first(fn ($event) => str_contains($event->command ?? '', 'backup:run'));
    expect($event)->not->toBeNull()->and($event->expression)->toBe('0 2 * * *')
        ->and($event->timezone)->toBe('Asia/Jakarta')->and($event->withoutOverlapping)->toBeTrue()
        ->and($event->output)->toBe(storage_path('logs/backup.log'));
    expect($events->contains(fn ($event) => str_contains($event->command ?? '', 'backup:clean')))->toBeFalse();
});

it('konfigurasi membatasi sumber ke uploads dan database serta disk privat', function () {
    expect(config('backup.backup.source.files.include'))->toBe([public_path('uploads')])
        ->and(config('backup.backup.source.files.follow_links'))->toBeFalse()
        ->and(config('backup.backup.source.databases'))->toBe(['mysql'])
        ->and(config('backup.backup.destination.disks'))->toBe(['backups'])
        ->and(config('backup.backup.verify_backup'))->toBeTrue()
        ->and(config('filesystems.disks.backups.root'))->toBe(storage_path('app/private/backups'))
        ->and(config('filesystems.disks.backups.serve'))->toBeFalse()
        ->and(config('backup.notifications.notifications'))->toBe([]);
});

function prepareBackupFixture(): string
{
    Storage::fake('backups');
    Storage::fake('backup-fixture');
    $fixture = Storage::disk('backup-fixture');
    $fixture->put('public/uploads/coaches/avatar.txt', 'foto fixture backup');
    $fixture->put('.env', 'secret-not-for-file-backup');
    $fixture->put('public/build/excluded.js', 'build excluded');
    $fixture->put('vendor/excluded.txt', 'vendor excluded');
    $root = $fixture->path('');
    config([
        'backup.backup.source.files.include' => [$root.'public/uploads'],
        'backup.backup.source.files.relative_path' => $root,
        'backup.backup.temporary_directory' => $root.'temp',
        'backup.backup.password' => null,
        'backup.backup.source.databases' => ['mysql'],
    ]);
    BackupConfig::rebind();

    return $root;
}

it('arsip nyata berisi dump MySQL dan uploads tanpa env vendor atau aset build', function () {
    Notification::fake();
    Event::fake([BackupWasSuccessful::class, BackupHasFailed::class]);
    prepareBackupFixture();
    $binary = config('database.connections.mysql.dump.dump_binary_path');
    if (! $binary) {
        $executable = (new ExecutableFinder)->find('mysqldump');
        expect($executable)->not->toBeNull('mysqldump harus tersedia di PATH atau MYSQL_DUMP_PATH.');
        config(['database.connections.mysql.dump.dump_binary_path' => dirname($executable)]);
    }
    $this->artisan('backup:run', ['--disable-notifications' => true, '--filename' => 'verified.zip'])->assertSuccessful();
    $zip = new ZipArchive;
    expect($zip->open(Storage::disk('backups')->path('el-oasis/verified.zip')))->toBeTrue();
    $names = [];
    $sql = '';
    $photo = '';
    for ($i = 0; $i < $zip->numFiles; $i++) {
        // ZIP package memakai separator Windows pada Windows dan dapat memuat entri direktori.
        $name = str_replace('\\', '/', $zip->getNameIndex($i));
        if (str_ends_with($name, '/')) {
            continue;
        }
        $names[] = $name;
        if ($name === 'public/uploads/coaches/avatar.txt') {
            $photo = $zip->getFromIndex($i);
        }
        if (str_ends_with($name, '.sql')) {
            $sql = $zip->getFromIndex($i);
        }
    }
    $this->assertContains('public/uploads/coaches/avatar.txt', $names, implode(', ', $names));
    expect($names)->toHaveCount(2)
        ->and($photo)->toBe('foto fixture backup')
        ->and($sql)->toContain('CREATE TABLE `reservations`', 'CREATE TABLE `transactions`', 'CREATE TABLE `settings`');
    $zip->close();
    Event::assertDispatched(BackupWasSuccessful::class);
    Event::assertNotDispatched(BackupHasFailed::class);
    Notification::assertNothingSent();
});

it('kegagalan dump menghasilkan exit gagal tanpa arsip sukses atau notifikasi keluar', function () {
    Notification::fake();
    Event::fake([BackupHasFailed::class, BackupWasSuccessful::class]);
    $root = prepareBackupFixture();
    config(['database.connections.mysql.dump.dump_binary_path' => $root.'missing-binary']);
    $this->artisan('backup:run', ['--disable-notifications' => true])->assertFailed();
    expect(Storage::disk('backups')->allFiles())->toBe([]);
    Event::assertDispatched(BackupHasFailed::class);
    Event::assertNotDispatched(BackupWasSuccessful::class);
    Notification::assertNothingSent();
});

it('uploads yang belum ada tidak membuat konfigurasi kehilangan path untuk backup berikutnya', function () {
    $root = prepareBackupFixture();
    $path = $root.'public/not-yet-uploaded';
    expect(iterator_to_array(FileSelection::create([$path])->selectedFiles()))->toBe([]);
    Storage::disk('backup-fixture')->put('public/not-yet-uploaded/new.txt', 'baru');
    expect(iterator_to_array(FileSelection::create([$path])->selectedFiles()))->toHaveCount(1);
});

it('dump memakai snapshot tanpa lock tabel dan tanpa kebutuhan privilege tablespaces', function () {
    $dumper = DbDumperFactory::createFromConnection('mysql');
    $command = $dumper->getDumpCommand('backup.sql', 'credentials.txt');
    expect($command)->toContain('--single-transaction', '--skip-lock-tables', '--quick', '--no-tablespaces', '--set-gtid-purged=OFF');
});

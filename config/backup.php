<?php

declare(strict_types=1);

use Spatie\Backup\Tasks\Monitor\HealthChecks\MaximumAgeInDays;

// Pertahankan struktur package yang terpasang; ubah hanya cakupan/destinasi klub.
$backup = require base_path('vendor/spatie/laravel-backup/config/backup.php');
$backup['backup']['name'] = 'el-oasis';
$backup['backup']['source']['files'] = [
    'include' => [public_path('uploads')],
    'exclude' => [],
    'follow_links' => false,
    'ignore_unreadable_directories' => false,
    'relative_path' => dirname(public_path()),
];
$backup['backup']['source']['databases'] = [env('DB_CONNECTION', 'mysql')];
$backup['backup']['destination']['disks'] = ['backups'];
$backup['backup']['destination']['compression_level'] = 6;
$backup['backup']['temporary_directory'] = storage_path('app/private/backup-temp');
$backup['backup']['verify_backup'] = true;

// Tidak ada penerima email/webhook yang dikonfigurasi. Hasil tetap masuk log.
$backup['notifications']['notifications'] = [];
$backup['notifications']['mail']['to'] = [];
$backup['monitor_backups'][0]['name'] = 'el-oasis';
$backup['monitor_backups'][0]['disks'] = ['backups'];
$backup['monitor_backups'][0]['health_checks'][MaximumAgeInDays::class] = 2;

// Tidak menjadwalkan backup:clean sebelum kebijakan retensi ditetapkan.
return $backup;

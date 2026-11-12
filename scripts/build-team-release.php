<?php

declare(strict_types=1);
use App\Services\Deployment\ReleaseBuilder;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require dirname(__DIR__).'/vendor/autoload.php';
$root = dirname(__DIR__);
$archive = ! in_array('--no-archive', $argv, true);
(new ReleaseBuilder)->build($root, $root.'/dist/team-release', archive: $archive);
echo 'Release team siap di dist/team-release'.($archive ? '.zip' : '').PHP_EOL;

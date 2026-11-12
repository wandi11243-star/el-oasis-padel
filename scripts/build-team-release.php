<?php

declare(strict_types=1);
use App\Services\Deployment\ReleaseBuilder;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require dirname(__DIR__).'/vendor/autoload.php';
$root = dirname(__DIR__);
(new ReleaseBuilder)->build($root, $root.'/dist/team-release');
echo 'Release team siap di dist/team-release.zip'.PHP_EOL;

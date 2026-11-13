<?php

declare(strict_types=1);

return [
    // Both subdomains serve the same Laravel installation, APP_KEY and database.
    'host' => env('ACADEMY_HOST', 'academy.eloasispadel.com'),
    'url' => env('ACADEMY_URL'),
    'team_url' => env('TEAM_URL'),
];

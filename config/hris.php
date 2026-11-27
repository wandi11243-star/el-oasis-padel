<?php

declare(strict_types=1);

return [
    // Subdomain absensi; satu instalasi Laravel, APP_KEY, database, dan sesi dengan Team (docs/25 §4).
    'host' => env('HRIS_HOST', 'hris.eloasispadel.com'),
    'url' => env('HRIS_URL'),
    // Percobaan pencocokan wajah per akun (docs/25 §8).
    'face_attempts' => 10,
    'face_decay_seconds' => 300,
];

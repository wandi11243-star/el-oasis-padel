<?php

declare(strict_types=1);

return [
    'enabled' => (bool) env('PUBLIC_WEBSITE_ENABLED', false),
    'hosts' => ['eloasispadel.com', 'www.eloasispadel.com'],
    'url' => env('PUBLIC_WEBSITE_URL', 'https://eloasispadel.com'),
    'booking_url' => env('PUBLIC_BOOKING_URL'),
];

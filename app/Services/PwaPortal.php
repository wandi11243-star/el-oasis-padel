<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Http\Request;

enum PwaPortal: string
{
    case Team = 'team';
    case Academy = 'academy';
    case Hris = 'hris';

    public static function forRequest(Request $request): ?self
    {
        $host = $request->getHost();
        if ($host === config('hris.host')) {
            return self::Hris;
        }
        if ($host === config('academy.host')) {
            return self::Academy;
        }
        if (in_array($host, config('website.hosts'), true)) {
            return null;
        }
        $teamHost = parse_url(config('academy.team_url') ?: config('app.url'), PHP_URL_HOST);

        return $host === $teamHost || $host === 'team.eloasispadel.com'
            || (app()->environment(['local', 'testing', 'demo']) && in_array($host, ['localhost', '127.0.0.1', '::1'], true))
            ? self::Team
            : null;
    }

    public function label(): string
    {
        return match ($this) {
            self::Team => 'El Oasis Team',
            self::Academy => 'El Oasis Academy',
            self::Hris => 'El Oasis Absensi',
        };
    }
}

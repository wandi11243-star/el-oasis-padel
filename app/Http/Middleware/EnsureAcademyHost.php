<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Services\Academy\AcademyPortal;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class EnsureAcademyHost
{
    public function handle(Request $request, Closure $next, ?string $public = null): Response
    {
        $publicWebsite = $public === 'public' && config('website.enabled')
            && in_array($request->getHost(), config('website.hosts'), true);
        abort_unless(app(AcademyPortal::class)->accepts($request) || $publicWebsite, 404);

        return $next($request);
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Services\Hris\HrisPortal;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Route HRIS hanya di host HRIS (atau loopback di lokal/testing/demo). */
final class EnsureHrisHost
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(app(HrisPortal::class)->accepts($request), 404);

        return $next($request);
    }
}

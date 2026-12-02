<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * BR-131: akun yang dibuat atau direset admin wajib mengganti password
 * sebelum membuka halaman lain (Team, HRIS, Academy).
 */
class EnsurePasswordChanged
{
    private const array ALLOWED = ['password.force', 'password.force.update', 'logout'];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user instanceof User && $user->must_change_password && ! $request->routeIs(...self::ALLOWED)) {
            return redirect()->route('password.force');
        }

        return $next($request);
    }
}

<?php

use App\Http\Middleware\EnsureAcademyHost;
use App\Http\Middleware\EnsureHrisHost;
use App\Http\Middleware\EnsurePasswordChanged;
use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\HandleAppearance;
use App\Http\Middleware\HandleInertiaRequests;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Bootstrap\LoadConfiguration;
use Illuminate\Foundation\Bootstrap\LoadEnvironmentVariables;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Illuminate\Support\Env;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

$app = Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->prependToPriorityList(AuthenticatesRequests::class, EnsureAcademyHost::class);
        $middleware->prependToPriorityList(AuthenticatesRequests::class, EnsureHrisHost::class);
        // Pengguna login yang membuka halaman tamu (mis. /login) diarahkan sesuai izinnya, bukan ke /dashboard.
        $middleware->redirectUsersTo('/');
        $middleware->encryptCookies(except: ['appearance', 'sidebar_state']);

        $middleware->web(append: [
            EnsureUserIsActive::class,
            EnsurePasswordChanged::class,
            HandleAppearance::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Halaman error berbahasa Indonesia. 403/404 selalu; 500/503 hanya
        // bila debug mati (saat development tetap tampil detail error Laravel).
        $exceptions->respond(function (Response $response, Throwable $e, Request $request) {
            $status = $response->getStatusCode();

            if ($request->expectsJson()) {
                return $response;
            }

            if ($status === 419) {
                return back()->withErrors(['email' => __('Sesi kedaluwarsa, silakan coba lagi.')]);
            }

            $show = in_array($status, [403, 404], true)
                || (in_array($status, [500, 503], true) && ! app()->hasDebugModeEnabled());

            return $show
                ? Inertia::render('ErrorPage', ['status' => $status])->toResponse($request)->setStatusCode($status)
                : $response;
        });
    })->create();

// Public web root may be separate from the private application on cPanel.
$app->afterBootstrapping(LoadEnvironmentVariables::class, static function (Application $app): void {
    $path = Env::get('APP_PUBLIC_PATH');
    if (is_string($path) && $path !== '') {
        $app->usePublicPath($path);
    }
});
$app->afterBootstrapping(LoadConfiguration::class, static function (Application $app): void {
    $path = $app->make('config')->get('app.public_path');
    if (is_string($path) && $path !== '') {
        $app->usePublicPath($path);
    }
});

return $app;

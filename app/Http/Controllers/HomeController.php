<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\Academy\AcademyPortal;
use App\Services\Academy\PublicAcademyCatalogue;
use App\Services\Hris\HrisPortal;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Halaman awal setelah login: halaman pertama yang boleh diakses user.
 * Urutan berbasis permission (bukan nama peran) agar peran custom ikut bekerja.
 */
class HomeController extends Controller
{
    /**
     * permission => nama route. Tambahkan modul baru di sini saat route-nya dibuat.
     *
     * @var array<string, string>
     */
    private const array LANDING = [
        'dashboard.view' => 'dashboard',
        'reservation.view' => 'reservations.schedule',
        'investment.view' => 'investment.index',
        'settings.operational' => 'club-settings.show',
        'coach-session.view-own' => 'coach-sessions.index',
        'inventory.view' => 'inventory.index',
        'academy.access' => 'academy.index',
        'activity-log.view' => 'activity-log.index',
        // BR-130: modul yang bisa dicentang per akun; akun dengan salah satunya membuka Team.
        'customer.view' => 'customers.index',
        'member.view' => 'members.index',
        'community.view' => 'communities.index',
        'event.view' => 'events.index',
        'partnership.view' => 'partnerships.index',
        'competitor.view' => 'competitors.index',
        'coach.view' => 'coaches.index',
        'employee.view' => 'employees.index',
        'attendance.view' => 'attendance.index',
        'attendance.manage' => 'attendance.index',
        'report.view' => 'reports.index',
        'user.manage' => 'users.index',
        'role.manage' => 'roles.index',
        'attendance.self' => 'hris.home',
    ];

    public function __invoke(Request $request): RedirectResponse|Response
    {
        if (config('website.enabled') && in_array($request->getHost(), config('website.hosts'), true)) {
            return app(PublicWebsiteController::class)(app(PublicAcademyCatalogue::class));
        }

        $user = $request->user();
        $hris = app(HrisPortal::class);
        if ($hris->isHrisHost($request)) {
            return $user ? ($user->can('attendance.self') ? redirect()->route('hris.home') : redirect()->route('profile.edit'))
                : redirect()->route('login', ['portal' => 'hris']);
        }
        if (! $user) {
            if (config('website.enabled') && $request->getHost() === config('academy.host')) {
                return redirect()->route('login', ['portal' => 'academy']);
            }

            return redirect()->route($request->getHost() === config('academy.host') ? 'academy.start' : 'login');
        }
        if ($request->getHost() === config('academy.host') && $user->can('academy.access')) {
            return redirect()->route('academy.index');
        }

        foreach (self::LANDING as $permission => $route) {
            if ($user->can($permission) && Route::has($route)) {
                if ($route === 'hris.home') {
                    // BR-126: login di Team tetap di Team. Akun yang hanya boleh absen
                    // diberi halaman penjelasan dengan tombol ke HRIS, bukan dipindah host.
                    $url = $hris->url($request);
                    if (parse_url($url, PHP_URL_HOST) === $request->getHost()) {
                        return redirect()->away($url);
                    }

                    return Inertia::render('auth/HrisOnly', ['hrisUrl' => $url]);
                }
                if ($route === 'academy.index') {
                    return redirect()->away(app(AcademyPortal::class)->url($request));
                }

                return redirect()->route($route);
            }
        }

        return redirect()->route('profile.edit');
    }
}

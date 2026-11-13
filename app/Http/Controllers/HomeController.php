<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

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
        'settings.operational' => 'club-settings.show',
        'coach-session.view-own' => 'coach-sessions.index',
        'inventory.view' => 'inventory.index',
        'academy.access' => 'academy.index',
        'activity-log.view' => 'activity-log.index',
    ];

    public function __invoke(Request $request): RedirectResponse
    {
        $user = $request->user();
        if (! $user) {
            return redirect()->route($request->getHost() === config('academy.host') ? 'academy.start' : 'login');
        }
        if ($request->getHost() === config('academy.host') && $user->can('academy.access')) {
            return redirect()->route('academy.index');
        }

        foreach (self::LANDING as $permission => $route) {
            if ($user->can($permission) && Route::has($route)) {
                return redirect()->route($route);
            }
        }

        return redirect()->route('profile.edit');
    }
}

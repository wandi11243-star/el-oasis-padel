<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Enums\EnumRegistry;
use App\Models\User;
use App\Services\Academy\AcademyPortal;
use App\Services\PwaPortal;
use App\Settings\ClubSettings;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default (docs/06 §Pola data).
     *
     * `auth.permissions` hanya untuk menyembunyikan elemen UI; otorisasi
     * tetap di server (Policy / middleware `can:`).
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        /** @var User|null $user */
        $user = $request->user();
        $user?->loadMissing('roles');
        $role = $user?->primaryRole();
        $pwa = PwaPortal::forRequest($request);

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'pwa' => $pwa ? ['id' => $pwa->value, 'label' => $pwa->label()] : null,
            'portals' => [
                'academy' => app(AcademyPortal::class)->url($request),
                'team' => config('academy.team_url') ?: url('/'),
                'isAcademy' => $request->is('academy', 'academy/*') || $request->getHost() === config('academy.host'),
            ],
            'auth' => [
                'user' => $user?->only([
                    'id', 'name', 'username', 'email', 'phone', 'email_verified_at',
                    'two_factor_confirmed_at', 'created_at', 'updated_at',
                ]),
                'role' => $role ? ['name' => $role->name, 'label' => $role->displayName()] : null,
                'permissions' => fn (): array => $user ? $user->permissionNames() : [],
            ],
            'enums' => Inertia::once(fn (): array => EnumRegistry::all()),
            'club' => fn (): array => $user ? [
                'name' => app(ClubSettings::class)->club_name,
                'open_hour' => app(ClubSettings::class)->open_hour,
                'close_hour' => app(ClubSettings::class)->close_hour,
            ] : [],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }
}

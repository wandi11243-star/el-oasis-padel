<?php

declare(strict_types=1);

use App\Authorization\Permissions;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

// docs/06 §Pola data — shared props auth.permissions, auth.role, enums

it('mengirim permission, peran, dan enum ke frontend', function () {
    $user = User::factory()->withRole('cashier')->create();

    $this->actingAs($user)->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard')
            ->where('auth.role.name', 'cashier')
            ->where('auth.role.label', 'Kasir')
            ->where('auth.permissions', fn ($permissions) => collect($permissions)->sort()->values()->all() === collect(Permissions::defaultsFor('cashier'))->sort()->values()->all())
            ->has('enums.reservationStatus', 3)
            ->where('enums.reservationStatus.0.label', 'DP')
            ->missing('auth.user.password')
            ->missing('auth.user.roles')
        );
});

it('owner menerima seluruh permission', function () {
    $user = User::factory()->withRole('owner')->create();

    $this->actingAs($user)->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('auth.permissions', count(Permissions::CATALOG))
        );
});

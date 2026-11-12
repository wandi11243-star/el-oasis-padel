<?php

declare(strict_types=1);

use App\Models\User;
use Inertia\Testing\AssertableInertia;

// Halaman awal setelah login berbasis permission (HomeController)

it('mengarahkan tamu ke halaman login', function () {
    $this->get(route('home'))->assertRedirect(route('login'));
    $this->get(route('dashboard'))->assertRedirect(route('login'));
});

it('mengarahkan ke halaman pertama yang boleh diakses', function (string $role, string $expectedRoute) {
    $user = User::factory()->withRole($role)->create();

    $this->actingAs($user)->get(route('home'))->assertRedirect(route($expectedRoute));
})->with([
    'investor → dashboard' => ['investor', 'dashboard'],
    'kasir → dashboard' => ['cashier', 'dashboard'],
    'coach → sesi coach miliknya' => ['coach', 'coach-sessions.index'],
]);

it('user tanpa peran diarahkan ke profil, bukan error', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('home'))->assertRedirect(route('profile.edit'));
    $this->actingAs($user)->get(route('dashboard'))->assertForbidden();
});

it('menampilkan halaman 403 berbahasa Indonesia', function () {
    $this->actingAs(User::factory()->withRole('cashier')->create())
        ->get(route('activity-log.index'))
        ->assertForbidden()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('ErrorPage')
            ->where('status', 403)
        );
});

it('menampilkan halaman 404 berbahasa Indonesia', function () {
    $this->actingAs(User::factory()->withRole('owner')->create())
        ->get('/halaman-yang-tidak-ada')
        ->assertNotFound()
        ->assertInertia(fn (AssertableInertia $page) => $page->component('ErrorPage')->where('status', 404));
});

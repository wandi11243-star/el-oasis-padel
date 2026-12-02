<?php

declare(strict_types=1);

use App\Authorization\Permissions;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

// BR-126: sesi dipakai bersama subdomain; sesudah login tetap di host tempat login.

it('login di Team tidak terbawa ke HRIS walau halaman login HRIS pernah dibuka', function (): void {
    $user = User::factory()->create()->assignRole('cashier');

    $this->get('https://hris.eloasispadel.com/login?portal=hris')->assertOk();

    $this->post('https://team.eloasispadel.com/login', ['login' => $user->username, 'password' => 'password'])
        ->assertRedirect('https://team.eloasispadel.com');

    $this->get('https://team.eloasispadel.com/')->assertRedirect(route('dashboard'));
});

it('login dari portal HRIS tetap masuk ke HRIS', function (): void {
    $user = User::factory()->create()->assignRole('cashier');

    $this->get('https://hris.eloasispadel.com/login?portal=hris')->assertOk();

    $this->post('https://hris.eloasispadel.com/login', ['login' => $user->username, 'password' => 'password'])
        ->assertRedirect('https://hris.eloasispadel.com/hris');
});

it('halaman Team yang dituju sebelum login tetap dibuka sesudah login', function (): void {
    $user = User::factory()->create()->assignRole('cashier');

    $this->get('https://team.eloasispadel.com/reservations')->assertRedirect();

    $this->post('https://team.eloasispadel.com/login', ['login' => $user->username, 'password' => 'password'])
        ->assertRedirect('https://team.eloasispadel.com/reservations');
});

it('akun yang hanya boleh absen tetap di Team sesudah login di Team', function (): void {
    $user = User::factory()->create()->assignRole(Permissions::STAFF_ROLE);

    $this->get('https://hris.eloasispadel.com/login?portal=hris')->assertOk();
    $this->post('https://team.eloasispadel.com/login', ['login' => $user->username, 'password' => 'password'])
        ->assertRedirect('https://team.eloasispadel.com');

    $this->get('https://team.eloasispadel.com/')->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('auth/HrisOnly'));
});

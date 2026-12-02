<?php

declare(strict_types=1);

use App\Models\User;
use Spatie\Activitylog\Models\Activity;

// docs/02 — user nonaktif tidak bisa login (F0-05)

it('menolak login user nonaktif dengan pesan jelas', function () {
    $user = User::factory()->inactive()->create();

    $this->post(route('login.store'), [
        'login' => $user->username,
        'password' => 'password',
    ])->assertSessionHasErrors(['login' => 'Akun Anda dinonaktifkan. Hubungi Owner.']);

    $this->assertGuest();
});

it('mengeluarkan user yang dinonaktifkan saat sesi masih aktif', function () {
    $user = User::factory()->withRole('manager')->create();

    $this->actingAs($user)->get(route('dashboard'))->assertOk();

    $user->update(['is_active' => false]);

    $this->actingAs($user)->get(route('dashboard'))->assertRedirect(route('login'));
    $this->assertGuest();
});

it('mencatat waktu login terakhir & activity log saat login', function () {
    $user = User::factory()->withRole('cashier')->create();

    $this->post(route('login.store'), [
        'login' => $user->username,
        'password' => 'password',
    ])->assertRedirect(route('home', absolute: false));

    expect($user->fresh()?->last_login_at)->not->toBeNull();

    $log = Activity::query()->where('log_name', 'auth')->latest('id')->first();
    expect($log?->event)->toBe('login')
        ->and($log?->causer_id)->toBe($user->id);
});

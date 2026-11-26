<?php

declare(strict_types=1);

use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

// M13 — Log Aktivitas (F0-10)

it('bisa dibuka owner & manager', function (string $role) {
    $user = User::factory()->withRole($role)->create();
    activity('auth')->causedBy($user)->event('login')->log('Masuk ke sistem');

    // Filter log `auth` — seeder & pembuatan user juga tercatat (log role/user).
    $this->actingAs($user)->get(route('activity-log.index', ['log' => 'auth']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('activity-log/Index')
            ->has('activities.data', 1)
            ->where('activities.data.0.description', 'Masuk ke sistem')
            ->where('activities.data.0.causer.name', $user->name)
        );
})->with(['owner', 'manager']);

it('ditolak untuk kasir, investor, coach', function (string $role) {
    $user = User::factory()->withRole($role)->create();

    $this->actingAs($user)->get(route('activity-log.index'))->assertForbidden();
})->with(['cashier', 'investor', 'coach']);

it('bisa difilter per user', function () {
    $owner = User::factory()->withRole('owner')->create();
    $other = User::factory()->create();
    activity('auth')->causedBy($owner)->log('A');
    activity('auth')->causedBy($other)->log('B');

    $this->actingAs($owner)->get(route('activity-log.index', ['user' => $other->id]))
        ->assertInertia(fn (Assert $page) => $page
            ->has('activities.data', 1)
            ->where('activities.data.0.description', 'B')
        );
});

it('mencatat perubahan data user', function () {
    $owner = User::factory()->withRole('owner')->create();
    $this->actingAs($owner);

    $owner->update(['phone' => '081234567890']);

    $this->get(route('activity-log.index', ['log' => 'user']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('activities.data.0.event', 'updated')
            ->where('activities.data.0.event_display.label', 'Diubah')
            ->where('activities.data.0.subject_label', 'User · '.$owner->name)
            ->where('activities.data.0.changes.attributes.phone', '081234567890')
        );
});

<?php

declare(strict_types=1);

use App\Models\Community;
use App\Models\Customer;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

it('lists and filters personal and community profiles in one directory', function (): void {
    Customer::factory()->create(['name' => 'Alfa Padel']);
    Community::query()->create(['name' => 'Beta Padel', 'city' => 'Jakarta', 'status' => 'aktif']);
    Community::query()->create(['name' => 'Arsip Padel', 'status' => 'nonaktif'])->delete();
    $this->actingAs(User::factory()->create()->assignRole('cashier'));

    $this->get(route('customer-directory.index'))->assertOk()->assertInertia(
        fn (Assert $page) => $page->component('customers/Directory')->has('entries.data', 2)
            ->where('entries.data.0.kind', 'personal')->where('entries.data.1.kind', 'community'),
    );
    $this->get(route('customer-directory.index', ['kind' => 'community', 'q' => 'Jakarta']))->assertOk()->assertInertia(
        fn (Assert $page) => $page->has('entries.data', 1)->where('entries.data.0.name', 'Beta Padel'),
    );
});

it('keeps the combined directory restricted to profile types the user can view', function (): void {
    Customer::factory()->create();
    Community::query()->create(['name' => 'Beta Padel', 'status' => 'aktif']);

    $this->actingAs(User::factory()->create()->givePermissionTo('community.view'));
    $this->get(route('customer-directory.index'))->assertOk()->assertInertia(
        fn (Assert $page) => $page->where('available', ['community'])->has('entries.data', 1)
            ->where('entries.data.0.kind', 'community'),
    );
    $this->actingAs(User::factory()->create()->assignRole('investor'))->get(route('customer-directory.index'))->assertForbidden();
});

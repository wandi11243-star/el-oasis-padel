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

it('adds either category from the same list and returns to the matching filter', function (): void {
    $this->actingAs(User::factory()->create()->assignRole('cashier'));

    $this->post(route('members.store'), ['customer_name' => 'Alfa Personal', 'package_hours' => 10, 'return_to_list' => true])
        ->assertRedirect(route('customer-directory.index', ['kind' => 'personal']));
    $customer = Customer::query()->where('name', 'Alfa Personal')->firstOrFail();
    $this->assertDatabaseHas('members', ['customer_id' => $customer->id]);
    $this->get(route('customer-directory.index', ['kind' => 'personal']))->assertOk()->assertInertia(
        fn (Assert $page) => $page->where('entries.data.0.status', 'Member aktif'),
    );

    $this->post(route('communities.store'), ['name' => 'Beta Komunitas', 'city' => 'Pekanbaru', 'status' => 'prospek', 'return_to_list' => true])
        ->assertRedirect(route('customer-directory.index', ['kind' => 'community']));
    $this->assertDatabaseHas('communities', ['name' => 'Beta Komunitas', 'status' => 'prospek']);
    $this->assertDatabaseCount('members', 1);
});

it('keeps detail links within their origin and restores list state', function (): void {
    $customer = Customer::factory()->create();
    $community = Community::query()->create(['name' => 'Beta Padel', 'status' => 'aktif']);
    $this->actingAs(User::factory()->create()->assignRole('cashier'));

    $this->get(route('customers.show', $customer))->assertOk()->assertInertia(
        fn (Assert $page) => $page->where('backUrl', null),
    );
    $this->get(route('customer-directory.personal', [
        'customer' => $customer, 'kind' => 'personal', 'q' => 'Padel pagi', 'list_page' => 2,
    ]))->assertOk()->assertInertia(
        fn (Assert $page) => $page->where('backUrl', route('customer-directory.index', [
            'kind' => 'personal', 'q' => 'Padel pagi', 'page' => 2,
        ], absolute: false)),
    );
    $this->get(route('customer-directory.community', [
        'community' => $community, 'kind' => 'community',
    ]))->assertOk()->assertInertia(
        fn (Assert $page) => $page->where('backUrl', '/customer-directory?kind=community'),
    );
    $this->put(route('customer-directory.update-community', [
        'community' => $community, 'kind' => 'community', 'list_page' => 2,
    ]), ['name' => 'Beta Baru', 'city' => 'Pekanbaru', 'status' => 'aktif'])->assertRedirect(route('customer-directory.community', [
        'community' => $community, 'kind' => 'community', 'list_page' => 2,
    ]));
    $this->actingAs(User::factory()->create()->givePermissionTo('community.view'));
    $this->get(route('customer-directory.personal', $customer))->assertForbidden();
});

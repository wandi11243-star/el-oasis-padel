<?php

declare(strict_types=1);

use App\Actions\Reservations\CreateReservation;
use App\Authorization\Permissions;
use App\Models\Court;
use App\Models\Customer;
use App\Models\Role;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

// F1-05 Pelanggan, F1-11 Kelola User, F1-11b Peran & Izin (ADR-014)

describe('pelanggan (M3)', function () {
    it('daftar pelanggan dengan jumlah booking & total belanja', function () {
        $cashier = User::factory()->withRole('cashier')->create();
        app(CreateReservation::class)->handle([
            'date' => '2026-11-11', 'court_id' => Court::query()->firstOrFail()->id, 'start_hour' => 18, 'duration_hours' => 2,
            'customer_name' => 'Rina', 'customer_phone' => '0811 2222 3333', 'source' => 'whatsapp', 'payment_mode' => 'full',
        ], $cashier);

        $this->actingAs($cashier)->get(route('customers.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('customers/Index')
                ->where('customers.data.0.name', 'Rina')
                ->where('customers.data.0.reservations_count', 1)
                ->where('customers.data.0.total_spent', 500000)
                ->where('canManage', true)
            );
    });

    it('menormalisasi no. HP & menolak duplikat', function () {
        $cashier = User::factory()->withRole('cashier')->create();

        $this->actingAs($cashier)->post(route('customers.store'), ['name' => 'Dewi', 'phone' => '+62 813-1111-2222'])
            ->assertSessionHasNoErrors();
        expect(Customer::query()->sole()->phone)->toBe('081311112222');

        $this->actingAs($cashier)->post(route('customers.store'), ['name' => 'Dewi 2', 'phone' => '081311112222'])
            ->assertSessionHasErrors('phone');
    });

    it('pelanggan dengan riwayat booking tidak bisa dihapus; investor tidak bisa akses', function () {
        $manager = User::factory()->withRole('manager')->create();
        $c = Customer::factory()->create();
        app(CreateReservation::class)->handle([
            'date' => '2026-11-11', 'court_id' => Court::query()->firstOrFail()->id, 'start_hour' => 8, 'duration_hours' => 1,
            'customer_id' => $c->id, 'source' => 'walk_in', 'payment_mode' => 'full',
        ], $manager);

        $this->actingAs($manager)->delete(route('customers.destroy', $c))->assertSessionHasErrors('customer');
        $this->actingAs(User::factory()->withRole('investor')->create())->get(route('customers.index'))->assertForbidden();
    });
});

describe('kelola user (M12)', function () {
    it('owner membuat user baru dengan peran & user itu bisa login', function () {
        $owner = User::factory()->withRole('owner')->create();

        $this->actingAs($owner)->post(route('users.store'), [
            'name' => 'Adit', 'username' => 'adit', 'email' => 'ADIT@eloasis.test', 'phone' => '0812', 'role' => 'cashier', 'password' => 'rahasia123',
        ])->assertSessionHasNoErrors();

        $adit = User::query()->where('email', 'adit@eloasis.test')->sole();
        expect($adit->primaryRole()?->name)->toBe('cashier')->and($adit->is_active)->toBeTrue();

        auth()->logout();
        $this->post(route('login.store'), ['login' => 'adit', 'password' => 'rahasia123'])
            ->assertRedirect(route('home', absolute: false));
    });

    it('manager tidak bisa kelola user', function () {
        $this->actingAs(User::factory()->withRole('manager')->create())
            ->get(route('users.index'))->assertForbidden();
    });

    it('tidak bisa menonaktifkan diri sendiri atau Owner aktif terakhir', function () {
        $owner = User::factory()->withRole('owner')->create();

        $this->actingAs($owner)->post(route('users.toggle-active', $owner))->assertSessionHasErrors('user');

        $this->actingAs($owner)->put(route('users.update', $owner), [
            'name' => $owner->name, 'username' => $owner->username, 'email' => $owner->email, 'role' => 'manager',
        ])->assertSessionHasErrors('role');

        $second = User::factory()->withRole('owner')->create();
        $this->actingAs($second)->post(route('users.toggle-active', $owner))->assertSessionHasNoErrors();
        expect($owner->fresh()?->is_active)->toBeFalse();

        // Mengubah peran user non-owner tetap boleh.
        $third = User::factory()->withRole('manager')->create();
        $this->actingAs($second)->put(route('users.update', $third), [
            'name' => $third->name, 'username' => $third->username, 'email' => $third->email, 'role' => 'investor',
        ])->assertSessionHasNoErrors();
        expect($third->fresh()?->primaryRole()?->name)->toBe('investor');
    });
});

describe('peran & izin (M12b, ADR-014)', function () {
    it('owner membuat peran custom yang langsung berlaku', function () {
        $owner = User::factory()->withRole('owner')->create();

        $this->actingAs($owner)->post(route('roles.store'), [
            'label' => 'Akuntan', 'description' => 'Laporan keuangan',
            'permissions' => ['income.view', 'expense.view', 'activity-log.view'],
        ])->assertSessionHasNoErrors();

        $role = Role::query()->where('label', 'Akuntan')->sole();
        expect($role->name)->toBe('akuntan')->and($role->is_system)->toBeFalse();

        $acc = User::factory()->withRole('akuntan')->create();
        $this->actingAs($acc)->get(route('finance.index', 'expenses'))->assertOk();
        $this->actingAs($acc)->get(route('reservations.schedule'))->assertForbidden();
    });

    it('owner tidak bisa diedit; peran sistem tidak bisa dihapus; peran terpakai tidak bisa dihapus', function () {
        $owner = User::factory()->withRole('owner')->create();
        $ownerRole = Role::findByName('owner');
        $cashier = Role::findByName('cashier');

        $this->actingAs($owner)->put(route('roles.update', $ownerRole), ['label' => 'Bos', 'permissions' => []])
            ->assertSessionHasErrors('role');
        $this->actingAs($owner)->delete(route('roles.destroy', $cashier))->assertSessionHasErrors('role');

        $custom = Role::create(['name' => 'tamu', 'label' => 'Tamu', 'guard_name' => 'web']);
        User::factory()->withRole('tamu')->create();
        $this->actingAs($owner)->delete(route('roles.destroy', $custom))->assertSessionHasErrors('role');
    });

    it('izin peran sistem bisa diubah lalu dikembalikan ke default', function () {
        $owner = User::factory()->withRole('owner')->create();
        $cashier = Role::findByName('cashier');

        $this->actingAs($owner)->put(route('roles.update', $cashier), ['label' => 'Kasir', 'permissions' => ['dashboard.view']])
            ->assertSessionHasNoErrors();
        expect($cashier->fresh()?->permissions()->count())->toBe(1);

        $this->actingAs($owner)->post(route('roles.reset', $cashier))->assertSessionHasNoErrors();
        expect($cashier->fresh()?->permissions()->pluck('name')->sort()->values()->all())
            ->toEqual(collect(Permissions::defaultsFor('cashier'))->sort()->values()->all());
    });

    it('menolak permission yang tidak ada di katalog', function () {
        $this->actingAs(User::factory()->withRole('owner')->create())
            ->post(route('roles.store'), ['label' => 'X', 'permissions' => ['hack.everything']])
            ->assertSessionHasErrors('permissions.0');
    });
});

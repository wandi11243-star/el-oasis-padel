<?php

declare(strict_types=1);

use App\Authorization\Permissions;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Spatie\Permission\PermissionRegistrar;

// docs/02-roles-permissions.md · ADR-014

it('membuat semua permission dari katalog lengkap dengan grup & label', function () {
    expect(Permission::query()->count())->toBe(count(Permissions::CATALOG));

    $p = Permission::query()->where('name', 'reservation.create')->firstOrFail();
    expect($p->group)->toBe('reservation')
        ->and($p->label)->toBe('Buat reservasi');
});

it('membuat 6 peran sistem dengan label Indonesia', function () {
    $roles = Role::query()->where('is_system', true)->pluck('label', 'name')->all();

    expect($roles)->toEqual([
        'owner' => 'Owner',
        'manager' => 'Manager',
        'cashier' => 'Kasir',
        'investor' => 'Investor',
        'coach' => 'Coach',
        'student' => 'Murid Academy',
        'staff' => 'Karyawan',
    ]);
});

it('memberi permission default sesuai matriks', function (string $role, string $permission, bool $expected) {
    $user = User::factory()->withRole($role)->create();

    expect($user->can($permission))->toBe($expected);
})->with([
    'kasir boleh buat reservasi' => ['cashier', 'reservation.create', true],
    'kasir tidak boleh hapus reservasi' => ['cashier', 'reservation.delete', false],
    'kasir tidak lihat keuangan dashboard' => ['cashier', 'dashboard.view-financials', false],
    'kasir tidak boleh pengaturan' => ['cashier', 'settings.operational', false],
    'manager boleh pengaturan operasional' => ['manager', 'settings.operational', true],
    'manager tidak boleh investasi' => ['manager', 'settings.investment', false],
    'manager tidak boleh kelola user' => ['manager', 'user.manage', false],
    'investor lihat keuangan' => ['investor', 'dashboard.view-financials', true],
    'investor tidak boleh buat reservasi' => ['investor', 'reservation.create', false],
    'coach lihat sesi sendiri' => ['coach', 'coach-session.view-own', true],
    'coach tidak lihat dashboard' => ['coach', 'dashboard.view', false],
]);

it('owner boleh semua ability lewat Gate::before', function () {
    $owner = User::factory()->withRole('owner')->create();

    expect($owner->can('role.manage'))->toBeTrue()
        ->and($owner->can('ability-yang-belum-ada'))->toBeTrue();
});

it('seeder idempoten dan tidak menimpa kustomisasi Owner', function () {
    $cashier = Role::findByName('cashier');
    $cashier->revokePermissionTo('member.renew');

    $this->seed(RolesAndPermissionsSeeder::class);
    app(PermissionRegistrar::class)->forgetCachedPermissions();

    expect(Permission::query()->count())->toBe(count(Permissions::CATALOG))
        ->and(Role::query()->where('is_system', true)->count())->toBe(7)
        ->and($cashier->fresh()?->hasPermissionTo('member.renew'))->toBeFalse();
});

it('peran custom langsung berfungsi tanpa ubah kode', function () {
    $role = Role::create(['name' => 'accountant', 'label' => 'Akuntan', 'guard_name' => 'web']);
    $role->givePermissionTo(['activity-log.view']);

    $user = User::factory()->withRole('accountant')->create();

    $this->actingAs($user)->get(route('activity-log.index'))->assertOk();
    $this->actingAs($user)->get(route('dashboard'))->assertForbidden();
});

<?php

declare(strict_types=1);

use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Activitylog\Models\Activity;

// BR-130: modul yang bisa dibuka diatur per akun di Kelola User.

function accessPayload(User $user, array $permissions, ?string $role = null): array
{
    return ['name' => $user->name, 'username' => $user->username, 'email' => $user->email, 'phone' => null, 'role' => $role ?? $user->primaryRole()?->name, 'permissions' => $permissions];
}

it('akun Karyawan bisa diberi modul Team tanpa kehilangan absen HRIS', function (): void {
    $owner = User::factory()->withRole('owner')->create();
    $staff = User::factory()->withRole('staff')->create();

    $this->actingAs($owner)->put(route('users.update', $staff), accessPayload($staff, ['attendance.self', 'employee.view', 'attendance.manage']))
        ->assertSessionHasNoErrors();

    $staff = $staff->fresh();
    expect($staff->can('employee.view'))->toBeTrue()
        ->and($staff->can('attendance.manage'))->toBeTrue()
        ->and($staff->can('attendance.self'))->toBeTrue()
        ->and($staff->can('reservation.view'))->toBeFalse()
        ->and($staff->primaryRole()?->name)->toBe('staff')
        ->and(Activity::query()->where('event', 'access')->value('properties')->get('added'))->toEqualCanonicalizing(['employee.view', 'attendance.manage']);

    $this->actingAs($staff)->get(route('employees.index'))->assertOk();
});

it('izin dari peran bisa dicabut khusus untuk satu akun', function (): void {
    $owner = User::factory()->withRole('owner')->create();
    $cashier = User::factory()->withRole('cashier')->create();
    $wanted = array_values(array_diff($cashier->permissionNames(), ['reservation.cancel', 'member.renew']));

    $this->actingAs($owner)->put(route('users.update', $cashier), accessPayload($cashier, $wanted))->assertSessionHasNoErrors();

    $cashier = $cashier->fresh();
    expect($cashier->can('reservation.cancel'))->toBeFalse()
        ->and($cashier->can('member.renew'))->toBeFalse()
        ->and($cashier->can('reservation.view'))->toBeTrue()
        ->and($cashier->permissionNames())->not->toContain('reservation.cancel')
        ->and($cashier->denied_permissions)->toBe(['member.renew', 'reservation.cancel']);

    // Ganti peran dari halaman lain (tanpa daftar modul): mulai lagi dari bawaan peran baru.
    $this->actingAs($owner)->put(route('users.update', $cashier), ['name' => $cashier->name, 'username' => $cashier->username, 'email' => $cashier->email, 'role' => 'manager'])->assertSessionHasNoErrors();
    $cashier = $cashier->fresh();
    expect($cashier->denied_permissions)->toBeNull()->and($cashier->can('reservation.cancel'))->toBeTrue();
});

it('tidak bisa mengubah modul akun sendiri dan Owner selalu punya semua', function (): void {
    $owner = User::factory()->withRole('owner')->create();
    $this->actingAs($owner)->put(route('users.update', $owner), accessPayload($owner, ['dashboard.view']))->assertSessionHasErrors('permissions');

    $other = User::factory()->withRole('cashier')->create();
    $this->actingAs($owner)->put(route('users.update', $other), accessPayload($other, ['dashboard.view'], 'owner'))->assertSessionHasNoErrors();
    expect($other->fresh()->denied_permissions)->toBeNull()->and($other->fresh()->can('role.manage'))->toBeTrue();
});

it('menyimpan profil sendiri dengan modul terkunci pada payload JSON', function (): void {
    $owner = User::factory()->withRole('owner')->create();
    $payload = array_replace(accessPayload($owner, []), ['name' => 'Owner Baru', 'permissions' => null, 'academy_student_id' => null]);

    $this->actingAs($owner)->putJson(route('users.update', $owner), $payload)->assertRedirect()->assertSessionHasNoErrors();

    expect($owner->fresh()->name)->toBe('Owner Baru')
        ->and($owner->fresh()->can('user.manage'))->toBeTrue();

    $this->actingAs($owner)->putJson(route('users.update', $owner), array_replace($payload, ['permissions' => []]))
        ->assertUnprocessable()->assertJsonValidationErrors('permissions');
});

it('menolak izin yang tidak ada di katalog', function (): void {
    $owner = User::factory()->withRole('owner')->create();
    $staff = User::factory()->withRole('staff')->create();

    $this->actingAs($owner)->put(route('users.update', $staff), accessPayload($staff, ['attendance.self', 'super.power']))
        ->assertSessionHasErrors('permissions.1');
});

it('Kelola User menampilkan semua akun beserta modulnya dan filter status', function (): void {
    $owner = User::factory()->withRole('owner')->create(['name' => 'A Owner']);
    User::factory()->withRole('staff')->create(['name' => 'B Karyawan']);
    User::factory()->withRole('cashier')->create(['name' => 'C Nonaktif', 'is_active' => false]);

    $this->actingAs($owner)->get(route('users.index'))->assertInertia(fn (Assert $page) => $page
        ->component('users/Index')
        ->has('users.data', 2)
        ->where('users.data.1.permissions', ['attendance.self'])
        ->where('counts', ['active' => 2, 'inactive' => 1, 'all' => 3])
        ->has('groups')
        ->has('roles'));

    $this->actingAs($owner)->get(route('users.index', ['status' => 'inactive']))
        ->assertInertia(fn (Assert $page) => $page->has('users.data', 1)->where('users.data.0.name', 'C Nonaktif'));
});

it('akun Karyawan yang diberi modul Karyawan mendarat di Team, bukan HRIS', function (): void {
    $staff = User::factory()->withRole('staff')->create();
    $staff->givePermissionTo(['employee.view', 'attendance.manage']);

    $this->actingAs($staff)->get('https://team.eloasispadel.com/')->assertRedirect(route('employees.index'));
});

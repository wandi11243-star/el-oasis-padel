<?php

declare(strict_types=1);

use App\Authorization\Permissions;
use App\Models\Employee;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

// BR-128: halaman Karyawan menjadi pusat data karyawan dan akun loginnya.

it('Owner bisa membuat akun berperan Kasir langsung dari karyawan', function (): void {
    $employee = Employee::factory()->create(['name' => 'Regga']);
    $owner = User::factory()->withRole('owner')->create();

    $this->actingAs($owner)->post(route('employees.account.create', $employee), [
        'username' => 'regga', 'email' => 'regga@eloasis.test', 'password' => 'rahasia123', 'role' => 'cashier',
    ])->assertSessionHasNoErrors();

    $user = User::query()->where('email', 'regga@eloasis.test')->sole();
    expect($employee->fresh()->user_id)->toBe($user->id)
        ->and($user->primaryRole()?->name)->toBe('cashier')
        ->and($user->can('reservation.view'))->toBeTrue()
        ->and($user->can('attendance.self'))->toBeTrue();
});

it('tanpa izin Kelola User, akun baru selalu berperan Karyawan', function (): void {
    $employee = Employee::factory()->create();
    $attendanceAdmin = User::factory()->create();
    $attendanceAdmin->givePermissionTo(['attendance.manage', 'employee.view']);

    $this->actingAs($attendanceAdmin)->post(route('employees.account.create', $employee), [
        'username' => 'staf', 'email' => 'staf@eloasis.test', 'password' => 'rahasia123', 'role' => 'manager',
    ])->assertSessionHasErrors('role');
    expect($employee->fresh()->user_id)->toBeNull();

    $this->actingAs($attendanceAdmin)->post(route('employees.account.create', $employee), [
        'username' => 'staf', 'email' => 'staf@eloasis.test', 'password' => 'rahasia123',
    ])->assertSessionHasNoErrors();
    expect(User::query()->where('email', 'staf@eloasis.test')->sole()->primaryRole()?->name)->toBe(Permissions::STAFF_ROLE);

    $this->actingAs($attendanceAdmin)->get(route('employees.index'))
        ->assertInertia(fn (Assert $page) => $page->where('can.manageUsers', false)->where('roles', []));
});

it('menambah karyawan sekaligus akun loginnya dalam satu simpan', function (): void {
    $owner = User::factory()->withRole('owner')->create();
    $payload = ['name' => 'Sinta', 'position' => 'Kasir', 'monthly_salary' => 4000000, 'start_date' => '2026-12-01', 'is_active' => true];

    // Akun tidak valid: karyawan juga tidak tersimpan.
    $this->actingAs($owner)->post(route('employees.store'), $payload + [
        'create_account' => true, 'account' => ['email' => 'bukan-email', 'password' => 'rahasia123', 'role' => 'cashier'],
    ])->assertSessionHasErrors('account.email');
    expect(Employee::query()->where('name', 'Sinta')->exists())->toBeFalse();

    $this->actingAs($owner)->post(route('employees.store'), $payload + [
        'create_account' => true, 'account' => ['username' => 'sinta', 'email' => 'sinta@eloasis.test', 'password' => 'rahasia123', 'role' => 'cashier'],
    ])->assertSessionHasNoErrors();

    $employee = Employee::query()->where('name', 'Sinta')->sole();
    expect($employee->user?->email)->toBe('sinta@eloasis.test')
        ->and($employee->user?->primaryRole()?->name)->toBe('cashier');

    $this->actingAs($owner)->get(route('employees.index'))
        ->assertInertia(fn (Assert $page) => $page->where('employees.0.account.email', 'sinta@eloasis.test')
            ->where('employees.0.account.role', 'cashier')->where('employees.0.account.can_team', true)
            ->where('employees.0.account.can_attend', true));

    // Tanpa centang akun, hanya data karyawan.
    $this->actingAs($owner)->post(route('employees.store'), ['name' => 'Tono'] + $payload)->assertSessionHasNoErrors();
    expect(Employee::query()->where('name', 'Tono')->sole()->user_id)->toBeNull();
});

it('pengelola karyawan tanpa izin akun tidak menerima data akun', function (): void {
    $employee = Employee::factory()->create();
    $employee->forceFill(['user_id' => User::factory()->withRole('cashier')->create()->id])->save();
    $hr = User::factory()->create();
    $hr->givePermissionTo(['employee.view', 'employee.manage']);

    $this->actingAs($hr)->get(route('employees.index'))
        ->assertInertia(fn (Assert $page) => $page->missing('employees.0.account')->missing('employees.0.face')
            ->where('can.seeAccounts', false)->where('accountOptions', []));
    $this->actingAs($hr)->delete(route('employees.account.unlink', $employee))->assertForbidden();
    $this->actingAs($hr)->post(route('employees.store'), [
        'name' => 'X', 'position' => 'Y', 'monthly_salary' => 1, 'start_date' => '2026-12-01', 'is_active' => true,
        'create_account' => true, 'account' => ['username' => 'x', 'email' => 'x@eloasis.test', 'password' => 'rahasia123'],
    ])->assertForbidden();
    expect($employee->fresh()->user_id)->not->toBeNull();
});

it('Kelola User menampilkan semua akun dan bisa disaring karyawan atau bukan', function (): void {
    $owner = User::factory()->withRole('owner')->create(['name' => 'Pemilik']);
    $linked = User::factory()->withRole('cashier')->create(['name' => 'Kasir Tertaut']);
    Employee::factory()->create(['name' => 'Kasir Tertaut'])->forceFill(['user_id' => $linked->id])->save();
    User::factory()->withRole('investor')->create(['name' => 'Investor Satu']);

    $names = fn (string $show) => fn (Assert $page) => $page->where('filters.type', $show)
        ->where('users.data', fn ($rows) => collect($rows)->pluck('name')->sort()->values()->all() === match ($show) {
            'others' => ['Investor Satu', 'Pemilik'],
            'employees' => ['Kasir Tertaut'],
            default => ['Investor Satu', 'Kasir Tertaut', 'Pemilik'],
        });

    $this->actingAs($owner)->get(route('users.index'))->assertInertia($names('all'));
    $this->actingAs($owner)->get(route('users.index', ['type' => 'others']))->assertInertia($names('others'));
    $this->actingAs($owner)->get(route('users.index', ['type' => 'employees']))->assertInertia($names('employees'));
    $this->actingAs($owner)->get(route('users.index', ['type' => 'all']))
        ->assertInertia(fn (Assert $page) => $page->where('users.data', fn ($rows) => collect($rows)->firstWhere('name', 'Kasir Tertaut')['employee'] === 'Kasir Tertaut'));
});

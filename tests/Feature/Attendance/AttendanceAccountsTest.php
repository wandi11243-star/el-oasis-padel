<?php

declare(strict_types=1);

use App\Authorization\Permissions;
use App\Models\Employee;
use App\Models\Role;
use App\Models\User;
use App\Settings\AttendanceSettings;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Activitylog\Models\Activity;

// HRIS H1 — akun karyawan, izin, dan pengaturan absensi (docs/25, BR-112).

it('membuat peran sistem Karyawan yang hanya punya izin absen sendiri', function () {
    $role = Role::findByName(Permissions::STAFF_ROLE);
    expect($role->is_system)->toBeTrue()->and($role->label)->toBe('Karyawan')
        ->and($role->permissions->pluck('name')->all())->toBe(['attendance.self']);

    $staff = User::factory()->withRole(Permissions::STAFF_ROLE)->create();
    $this->actingAs($staff)->get(route('dashboard'))->assertForbidden();
    $this->actingAs($staff)->get(route('attendance.index'))->assertForbidden();
    $this->actingAs($staff)->get(route('reservations.schedule'))->assertForbidden();
});

it('izin absensi bawaan per peran', function (string $role, array $expected) {
    $user = User::factory()->withRole($role)->create();
    foreach (['attendance.self', 'attendance.view', 'attendance.manage'] as $permission) {
        expect($user->can($permission))->toBe(in_array($permission, $expected, true), "{$role} {$permission}");
    }
})->with([
    ['manager', ['attendance.self', 'attendance.view', 'attendance.manage']],
    ['cashier', ['attendance.self']],
    ['investor', []],
    ['coach', []],
    ['student', []],
]);

it('akun karyawan dikelola di halaman Karyawan; view-only tanpa pilihan akun', function () {
    $employee = Employee::factory()->create(['name' => 'Rani']);
    User::factory()->create(['email' => 'lepas@eloasis.test']);

    $this->actingAs(User::factory()->withRole('manager')->create())->get(route('attendance.index'))
        ->assertInertia(fn (Assert $page) => $page->component('attendance/Index')->where('canManage', true)
            ->where('settings.radius_m', 30)->where('settings.venue_lat', null)->missing('accounts'));
    $this->actingAs(User::factory()->withRole('manager')->create())->get(route('attendance.index', ['tab' => 'accounts']))
        ->assertRedirect(route('employees.index'));

    $this->actingAs(User::factory()->withRole('manager')->create())->get(route('employees.index'))
        ->assertInertia(fn (Assert $page) => $page->where('employees.0.name', 'Rani')->where('employees.0.account', null)
            ->where('can.manageAccounts', true)
            ->where('accountOptions', fn ($a) => collect($a)->contains(fn ($row) => str_contains($row['label'], 'lepas@eloasis.test'))));

    $viewer = User::factory()->create();
    $viewer->givePermissionTo(['attendance.view', 'employee.view']);
    $this->actingAs($viewer)->get(route('employees.index'))
        ->assertInertia(fn (Assert $page) => $page->where('can.manageAccounts', false)->where('accountOptions', [])
            ->where('employees.0.account', null)->where('employees.0.face', null));
    $this->actingAs($viewer)->put(route('attendance.settings.update'), ['radius_m' => 50])->assertForbidden();
    $this->actingAs($viewer)->post(route('employees.account.create', $employee), [])->assertForbidden();
    expect($employee->fresh()->user_id)->toBeNull();
});

it('membuat akun Karyawan baru dan menautkannya', function () {
    $employee = Employee::factory()->create(['name' => 'Budi Santoso']);
    $manager = User::factory()->withRole('manager')->create();

    $this->actingAs($manager)->post(route('employees.account.create', $employee), [
        'username' => 'budi', 'email' => 'BUDI@eloasis.test', 'phone' => '0812', 'password' => 'rahasia123',
    ])->assertSessionHasNoErrors();

    $user = User::query()->where('email', 'budi@eloasis.test')->sole();
    expect($employee->fresh()->user_id)->toBe($user->id)->and($user->name)->toBe('Budi Santoso')
        ->and($user->primaryRole()?->name)->toBe(Permissions::STAFF_ROLE)->and($user->is_active)->toBeTrue()
        ->and($user->can('attendance.self'))->toBeTrue();
    expect(Activity::query()->where('log_name', 'employee')->where('event', 'account')->count())->toBe(1);

    // Karyawan yang sudah punya akun tidak bisa dibuatkan lagi.
    $this->actingAs($manager)->post(route('employees.account.create', $employee), [
        'username' => 'budi2', 'email' => 'budi2@eloasis.test', 'password' => 'rahasia123',
    ])->assertSessionHasErrors('username');
    expect(User::query()->where('email', 'budi2@eloasis.test')->exists())->toBeFalse();
});

it('menolak email yang sudah dipakai dan password lemah', function () {
    $employee = Employee::factory()->create();
    User::factory()->create(['email' => 'ada@eloasis.test']);
    $manager = User::factory()->withRole('manager')->create();

    $this->actingAs($manager)->post(route('employees.account.create', $employee), ['username' => 'ada', 'email' => 'ada@eloasis.test', 'password' => 'rahasia123'])
        ->assertSessionHasErrors('email');
    $this->actingAs($manager)->post(route('employees.account.create', $employee), ['username' => 'baru', 'email' => 'baru@eloasis.test', 'password' => '1'])
        ->assertSessionHasErrors('password');
    expect($employee->fresh()->user_id)->toBeNull();
});

it('menautkan akun yang ada tanpa mengubah perannya; satu akun hanya untuk satu karyawan', function () {
    [$a, $b] = Employee::factory()->count(2)->create();
    $cashier = User::factory()->withRole('cashier')->create();
    $manager = User::factory()->withRole('manager')->create();

    $this->actingAs($manager)->put(route('employees.account.link', $a), ['user_id' => $cashier->id])->assertSessionHasNoErrors();
    expect($a->fresh()->user_id)->toBe($cashier->id)->and($cashier->fresh()->primaryRole()?->name)->toBe('cashier');

    $this->actingAs($manager)->put(route('employees.account.link', $b), ['user_id' => $cashier->id])->assertSessionHasErrors('user_id');
    expect($b->fresh()->user_id)->toBeNull();

    $this->actingAs($manager)->delete(route('employees.account.unlink', $a))->assertSessionHasNoErrors();
    expect($a->fresh()->user_id)->toBeNull()->and(User::query()->whereKey($cashier->id)->exists())->toBeTrue();

    $this->actingAs($manager)->put(route('employees.account.link', $b), ['user_id' => $cashier->id])->assertSessionHasNoErrors();
    expect($b->fresh()->user_id)->toBe($cashier->id);
});

it('menghapus user melepas tautan tanpa menghapus karyawan', function () {
    $user = User::factory()->withRole(Permissions::STAFF_ROLE)->create();
    $employee = Employee::factory()->create();
    $employee->forceFill(['user_id' => $user->id])->save();
    $user->delete();
    expect($employee->fresh())->not->toBeNull()->and($employee->fresh()->user_id)->toBeNull();
});

it('menyimpan pengaturan absensi dengan validasi dan jejak aktivitas', function () {
    $manager = User::factory()->withRole('manager')->create();
    $this->actingAs($manager)->put(route('attendance.settings.update'), [
        'venue_lat' => 0.50706771234, 'venue_lng' => 101.4477793, 'radius_m' => 45, 'max_accuracy_m' => 80,
        'early_window_minutes' => 120, 'late_tolerance_minutes' => 10, 'late_clock_out_minutes' => 240, 'face_threshold' => 0.5,
    ])->assertSessionHasNoErrors();

    $settings = app(AttendanceSettings::class);
    expect($settings->venue_lat)->toBe(0.5070677)->and($settings->venue_lng)->toBe(101.4477793)
        ->and($settings->radius_m)->toBe(45)->and($settings->face_threshold)->toBe(0.5)->and($settings->hasVenue())->toBeTrue();
    expect(Activity::query()->where('log_name', 'settings')->where('event', 'attendance')->count())->toBe(1);
});

it('menolak pengaturan di luar batas', function (array $patch, string $field) {
    $valid = ['venue_lat' => null, 'venue_lng' => null, 'radius_m' => 30, 'max_accuracy_m' => 100,
        'early_window_minutes' => 180, 'late_tolerance_minutes' => 5, 'late_clock_out_minutes' => 180, 'face_threshold' => 0.637];
    $this->actingAs(User::factory()->withRole('manager')->create())
        ->put(route('attendance.settings.update'), array_merge($valid, $patch))->assertSessionHasErrors($field);
    expect(app(AttendanceSettings::class)->radius_m)->toBe(30);
})->with([
    [['radius_m' => 29], 'radius_m'], [['radius_m' => 2001], 'radius_m'],
    [['venue_lat' => 91, 'venue_lng' => 100], 'venue_lat'], [['venue_lat' => 1], 'venue_lng'],
    [['face_threshold' => 0.95], 'face_threshold'], [['max_accuracy_m' => 5], 'max_accuracy_m'],
]);

it('bawaan pengaturan mengikuti plan', function () {
    $s = app(AttendanceSettings::class);
    expect([$s->venue_lat, $s->venue_lng, $s->radius_m, $s->max_accuracy_m, $s->early_window_minutes,
        $s->late_tolerance_minutes, $s->late_clock_out_minutes, $s->face_threshold])
        ->toBe([null, null, 30, 100, 180, 5, 180, 0.637])->and($s->hasVenue())->toBeFalse();
});

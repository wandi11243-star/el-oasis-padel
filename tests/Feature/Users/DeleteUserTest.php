<?php

declare(strict_types=1);

use App\Models\AcademyProgram;
use App\Models\Competitor;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Spatie\Activitylog\Models\Activity;

// BR-129: hapus akun dari Kelola User.

it('Owner bisa menghapus akun; data buatannya tetap ada dan tautan karyawan dilepas', function (): void {
    $owner = User::factory()->withRole('owner')->create();
    $cashier = User::factory()->withRole('cashier')->create(['username' => 'hapus', 'email' => 'hapus@eloasis.test']);
    $employee = Employee::factory()->create();
    $employee->forceFill(['user_id' => $cashier->id])->save();
    $record = Competitor::query()->create(['name' => 'Data lama', 'status' => 'operating', 'created_by' => $cashier->id]);

    $this->actingAs($owner)->delete(route('users.destroy', $cashier))->assertSessionHasNoErrors()->assertRedirect();

    expect(User::query()->whereKey($cashier->id)->exists())->toBeFalse()
        ->and($employee->fresh()->user_id)->toBeNull()
        ->and($record->fresh()?->created_by)->toBeNull()
        ->and(DB::table('model_has_roles')->where('model_id', $cashier->id)->exists())->toBeFalse()
        ->and(Activity::query()->where('log_name', 'user')->where('event', 'deleted')->value('description'))->toBe('Menghapus akun @hapus');
});

it('tidak bisa menghapus akun sendiri atau Owner aktif terakhir', function (): void {
    $owner = User::factory()->withRole('owner')->create();
    $this->actingAs($owner)->delete(route('users.destroy', $owner))->assertSessionHasErrors('user');

    $manager = User::factory()->withRole('manager')->create();
    $manager->givePermissionTo('user.manage');
    $this->actingAs($manager)->delete(route('users.destroy', $owner))->assertSessionHasErrors('role');

    expect(User::query()->whereKey($owner->id)->exists())->toBeTrue();
});

it('akun yang masih dipakai Academy tidak bisa dihapus', function (): void {
    $owner = User::factory()->withRole('owner')->create();
    $student = User::factory()->withRole('student')->create();
    DB::table('academy_students')->insert(['user_id' => $student->id, 'program_id' => AcademyProgram::query()->value('id'), 'name' => 'Murid', 'phone' => '0812', 'starting_level' => 'beginner', 'joined_on' => '2026-12-01', 'created_at' => now(), 'updated_at' => now()]);

    $this->actingAs($owner)->delete(route('users.destroy', $student))->assertSessionHasErrors('user');
    expect(User::query()->whereKey($student->id)->exists())->toBeTrue();
});

it('tanpa izin Kelola User tidak bisa menghapus akun', function (): void {
    $target = User::factory()->withRole('investor')->create();
    $this->actingAs(User::factory()->withRole('cashier')->create())->delete(route('users.destroy', $target))->assertForbidden();
    expect(User::query()->whereKey($target->id)->exists())->toBeTrue();
});

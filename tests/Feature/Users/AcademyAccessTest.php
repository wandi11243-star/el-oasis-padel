<?php

declare(strict_types=1);

use App\Actions\Academy\SaveAcademyCatalog;
use App\Authorization\Permissions;
use App\Models\AcademyProgram;
use App\Models\AcademyStudent;
use App\Models\User;
use App\Settings\AccountSettings;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Activitylog\Models\Activity;

// BR-132: akses Academy diatur dari Kelola User (Team).

function academyStudentFor(User $by, string $name = 'Murid Uji'): AcademyStudent
{
    /** @var AcademyStudent */
    return app(SaveAcademyCatalog::class)->handle('students', [
        'name' => $name, 'phone' => '081234567890', 'user_id' => null,
        'program_id' => AcademyProgram::query()->where('slug', 'start')->firstOrFail()->id, 'side' => 'both',
        'joined_on' => '2026-11-01', 'is_active' => true, 'video_consent' => false, 'partner_opt_in' => false,
        'team_candidate' => false, 'notes' => null,
    ], $by);
}

function academyPayload(User $user, array $permissions, array $extra = []): array
{
    return ['name' => $user->name, 'username' => $user->username, 'email' => $user->email, 'phone' => null,
        'role' => $user->primaryRole()?->name, 'permissions' => $permissions] + $extra;
}

it('menyebut peran Academy dari izin efektif', function (): void {
    expect(Permissions::academyLabel([]))->toBeNull()
        ->and(Permissions::academyLabel(Permissions::ACADEMY_PRESETS['student']['permissions']))->toBe('Murid')
        ->and(Permissions::academyLabel(Permissions::ACADEMY_PRESETS['coach']['permissions']))->toBe('Coach')
        ->and(Permissions::academyLabel(Permissions::ACADEMY_PRESETS['admin']['permissions']))->toBe('Admin Academy')
        ->and(Permissions::academyLabel(['academy.access', 'academy.finance']))->toBe('Keuangan Academy')
        ->and(Permissions::academyLabel(['academy.access']))->toBe('Akses Academy');

    foreach (Permissions::ACADEMY_PRESETS as $preset) {
        expect(array_diff($preset['permissions'], array_keys(Permissions::CATALOG)))->toBe([]);
    }
});

it('Kelola User menampilkan label Academy, murid tertaut, filter akun Academy, dan pilihan murid', function (): void {
    $owner = User::factory()->withRole('owner')->create(['name' => 'A Owner']);
    $account = User::factory()->withRole('student')->create(['name' => 'B Murid']);
    $student = academyStudentFor($owner);
    $student->forceFill(['user_id' => $account->id])->save();
    User::factory()->withRole('staff')->create(['name' => 'C Staf']);

    $this->actingAs($owner)->get(route('users.index', ['type' => 'academy']))->assertInertia(fn (Assert $page) => $page
        ->has('users.data', 2)
        ->where('users.data.1.academy_label', 'Murid')
        ->where('users.data.1.academy_student.name', 'Murid Uji')
        ->has('academyPresets', 3)
        ->where('academyStudents.0.user_id', $account->id)
        ->where('filters.type', 'academy'));
});

it('preset Murid dan tautan ke data murid disimpan dan dicatat', function (): void {
    $owner = User::factory()->withRole('owner')->create();
    $staff = User::factory()->withRole('staff')->create();
    $student = academyStudentFor($owner);

    // Tanpa izin portal murid, tautan ditolak dan tidak ada yang tersimpan.
    $this->actingAs($owner)->put(route('users.update', $staff), academyPayload($staff, ['attendance.self'], ['academy_student_id' => $student->id]))
        ->assertSessionHasErrors('academy_student_id');
    expect($student->fresh()->user_id)->toBeNull();

    $this->actingAs($owner)->put(route('users.update', $staff), academyPayload($staff, [...Permissions::ACADEMY_PRESETS['student']['permissions'], 'attendance.self'], ['academy_student_id' => $student->id]))
        ->assertSessionHasNoErrors();

    $staff = $staff->fresh();
    expect($student->fresh()->user_id)->toBe($staff->id)
        ->and($staff->can('academy.portal'))->toBeTrue()
        ->and(Activity::query()->where('event', 'academy-link')->value('description'))->toBe("Menautkan akun @{$staff->username} ke murid Murid Uji");

    // Melepas tautan.
    $this->actingAs($owner)->put(route('users.update', $staff), academyPayload($staff, $staff->permissionNames(), ['academy_student_id' => null]))
        ->assertSessionHasNoErrors();
    expect($student->fresh()->user_id)->toBeNull();
});

it('satu murid hanya satu akun dan akun pindah tautan melepas murid lama', function (): void {
    $owner = User::factory()->withRole('owner')->create();
    $a = User::factory()->withRole('student')->create();
    $b = User::factory()->withRole('student')->create();
    $first = academyStudentFor($owner, 'Murid Satu');
    $second = academyStudentFor($owner, 'Murid Dua');
    $perms = Permissions::ACADEMY_PRESETS['student']['permissions'];

    $this->actingAs($owner)->put(route('users.update', $a), academyPayload($a, $perms, ['academy_student_id' => $first->id]))->assertSessionHasNoErrors();
    $this->actingAs($owner)->put(route('users.update', $b), academyPayload($b, $perms, ['academy_student_id' => $first->id]))->assertSessionHasErrors('academy_student_id');
    expect($first->fresh()->user_id)->toBe($a->id);

    $this->actingAs($owner)->put(route('users.update', $a), academyPayload($a, $perms, ['academy_student_id' => $second->id]))->assertSessionHasNoErrors();
    expect($first->fresh()->user_id)->toBeNull()->and($second->fresh()->user_id)->toBe($a->id);
});

it('akun baru murid dibuat dengan tautan dalam satu simpan; gagal menaut membatalkan akun', function (): void {
    $owner = User::factory()->withRole('owner')->create();
    $student = academyStudentFor($owner);
    $settings = app(AccountSettings::class);
    $settings->default_password = 'ElOasis2026!';
    $settings->save();

    $base = ['name' => 'Murid Uji', 'username' => 'muridkita', 'role' => 'student', 'permissions' => Permissions::ACADEMY_PRESETS['student']['permissions']];
    $this->actingAs($owner)->post(route('users.store'), $base + ['academy_student_id' => 99999])->assertSessionHasErrors('academy_student_id');
    expect(User::query()->where('username', 'muridkita')->exists())->toBeFalse();

    $this->actingAs($owner)->post(route('users.store'), $base + ['academy_student_id' => $student->id])->assertSessionHasNoErrors();
    expect($student->fresh()->user_id)->toBe(User::query()->where('username', 'muridkita')->value('id'));
});

it('portal Academy tidak lagi mengirim daftar akun', function (): void {
    $owner = User::factory()->withRole('owner')->create();

    $this->actingAs($owner)->get('https://academy.eloasispadel.com/academy')->assertInertia(fn (Assert $page) => $page
        ->missing('accounts')->where('can.linkAccounts', true));
});

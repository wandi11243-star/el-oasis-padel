<?php

declare(strict_types=1);

use App\Actions\Academy\AcademyOperations;
use App\Models\AcademyClass;
use App\Models\AcademyEnrollment;
use App\Models\AcademyPackage;
use App\Models\AcademyProgram;
use App\Models\AcademyRequest;
use App\Models\AcademyStudent;
use App\Models\Court;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    URL::forceRootUrl('https://'.config('academy.host'));
    $this->owner = User::factory()->withRole('owner')->create();
    $this->program = AcademyProgram::query()->where('slug', 'start')->firstOrFail();
    $this->package = AcademyPackage::query()->where('program_id', $this->program->id)->where('is_active', true)->firstOrFail();
    $this->prospect = AcademyRequest::query()->create(['type' => 'prospect', 'status' => 'pending', 'name' => 'Calon Otomatis', 'phone' => '+62 812-3456-7890', 'experience' => 'Pemula', 'package_id' => $this->package->id]);
    $this->decision = ['id' => $this->prospect->id, 'status' => 'approved', 'response' => 'Sepakat bergabung', 'name' => $this->prospect->name,
        'phone' => $this->prospect->phone, 'package_id' => $this->package->id, 'program_id' => $this->program->id,
        'student_id' => null, 'class_id' => null, 'start_date' => '2026-11-13'];
});

function prospectClass(int $program, User $coach): AcademyClass
{
    return AcademyClass::query()->create(['name' => 'Kelas Calon', 'cycle' => 'Satu', 'program_id' => $program,
        'coach_user_id' => $coach->id, 'court_id' => Court::query()->firstOrFail()->id, 'start_date' => '2026-11-16',
        'days' => [1], 'start_time' => '08:00', 'duration_minutes' => 90, 'weeks' => 4, 'capacity' => 1, 'status' => 'active']);
}

it('persetujuan langsung membuat profil dan paket menunggu tanpa akun pembayaran atau consent otomatis', function () {
    $users = User::query()->count();
    app(AcademyOperations::class)->handle('resolve-request', $this->decision, $this->owner);
    $student = AcademyStudent::query()->sole();
    $enrollment = AcademyEnrollment::query()->sole();
    expect($student->name)->toBe('Calon Otomatis')->and($student->phone)->toBe('081234567890')->and($student->is_active)->toBeTrue()
        ->and($student->user_id)->toBeNull()->and($student->video_consent)->toBeFalse()->and($student->partner_opt_in)->toBeFalse()
        ->and($enrollment->status)->toBe('waiting')->and($enrollment->price_snapshot)->toBe($this->package->price)
        ->and($enrollment->paid_amount)->toBe(0)->and($enrollment->paid_on)->toBeNull()->and($enrollment->student_id)->toBe($student->id)
        ->and($this->prospect->fresh()->status)->toBe('approved')->and($this->prospect->fresh()->student_id)->toBe($student->id)
        ->and(User::query()->count())->toBe($users)->and(Transaction::query()->count())->toBe(0);
});

it('kelas terpilih mengaktifkan paket dan replay tidak menggandakan murid atau enrollment', function () {
    $class = prospectClass($this->program->id, $this->owner);
    $decision = $this->decision;
    $decision['class_id'] = $class->id;
    app(AcademyOperations::class)->handle('resolve-request', $decision, $this->owner);
    expect(AcademyEnrollment::query()->sole()->status)->toBe('active')->and(AcademyEnrollment::query()->sole()->class_id)->toBe($class->id);
    expect(fn () => app(AcademyOperations::class)->handle('resolve-request', $decision, $this->owner))->toThrow(ValidationException::class);
    expect(AcademyStudent::query()->count())->toBe(1)->and(AcademyEnrollment::query()->count())->toBe(1);
});

it('kelas penuh menggagalkan seluruh pembuatan profil paket dan status pengajuan', function () {
    $class = prospectClass($this->program->id, $this->owner);
    $class->update(['capacity' => 0]);
    expect(fn () => app(AcademyOperations::class)->handle('resolve-request', array_replace($this->decision, ['class_id' => $class->id]), $this->owner))->toThrow(ValidationException::class);
    expect(AcademyStudent::query()->count())->toBe(0)->and(AcademyEnrollment::query()->count())->toBe(0)->and($this->prospect->fresh()->status)->toBe('pending');
});

it('profil lama harus dipilih eksplisit dan tidak ditimpa atau diduplikasi', function () {
    $student = AcademyStudent::query()->create(['name' => 'Profil Lama', 'phone' => '081234567890', 'program_id' => $this->program->id, 'starting_level' => 'start', 'joined_on' => '2026-01-01', 'side' => 'both', 'is_active' => true]);
    expect(fn () => app(AcademyOperations::class)->handle('resolve-request', $this->decision, $this->owner))->toThrow(ValidationException::class);
    app(AcademyOperations::class)->handle('resolve-request', array_replace($this->decision, ['student_id' => $student->id]), $this->owner);
    expect(AcademyStudent::query()->count())->toBe(1)->and($student->fresh()->name)->toBe('Profil Lama')->and($this->prospect->fresh()->student_id)->toBe($student->id);
});

it('paket atau program tidak aktif ditolak dan penolakan tidak membuat murid', function () {
    $this->program->update(['is_active' => false]);
    expect(fn () => app(AcademyOperations::class)->handle('resolve-request', $this->decision, $this->owner))->toThrow(ValidationException::class);
    app(AcademyOperations::class)->handle('resolve-request', ['id' => $this->prospect->id, 'status' => 'rejected', 'response' => 'Belum sesuai'], $this->owner);
    expect($this->prospect->fresh()->status)->toBe('rejected')->and(AcademyStudent::query()->count())->toBe(0)->and(AcademyEnrollment::query()->count())->toBe(0);
});

it('HTTP tetap memerlukan izin pengelola untuk memproses calon menjadi murid', function () {
    $cashier = User::factory()->withRole('cashier')->create();
    $this->actingAs($cashier)->post('/academy/actions/resolve-request', $this->decision)->assertForbidden();
    expect($this->prospect->fresh()->status)->toBe('pending')->and(AcademyStudent::query()->count())->toBe(0);
});

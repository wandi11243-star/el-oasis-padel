<?php

declare(strict_types=1);

namespace App\Actions\Academy;

use App\Models\AcademyClass;
use App\Models\AcademyEnrollment;
use App\Models\AcademyPackage;
use App\Models\AcademyStudent;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

final class EnrollAcademyStudent
{
    /** @param array<string, mixed> $data */
    public function handle(array $data, User $by): AcademyEnrollment
    {
        abort_unless($by->can('academy.manage'), 403);
        $d = Validator::make($data, ['student_id' => ['required', 'integer', 'exists:academy_students,id'], 'package_id' => ['required', 'integer', 'exists:academy_packages,id'], 'class_id' => ['nullable', 'integer', 'exists:academy_classes,id'], 'start_date' => ['required', 'date_format:Y-m-d'], 'targets' => ['present', 'array', 'max:10'], 'targets.*' => ['required', 'string', 'max:500']])->validate();

        return DB::transaction(function () use ($d): AcademyEnrollment {
            $student = AcademyStudent::query()->lockForUpdate()->findOrFail((int) $d['student_id']);
            $package = AcademyPackage::query()->findOrFail((int) $d['package_id']);
            if (! $student->is_active || ! $package->is_active) {
                throw ValidationException::withMessages(['student_id' => 'Murid dan paket harus aktif.']);
            }
            if (AcademyEnrollment::query()->where('student_id', $student->id)->whereIn('status', ['active', 'waiting'])->exists()) {
                throw ValidationException::withMessages(['student_id' => 'Selesaikan paket aktif sebelumnya sebelum mendaftar lagi.']);
            }
            if ($package->program_id !== null && $package->program_id !== $student->program_id) {
                throw ValidationException::withMessages(['package_id' => 'Program paket tidak sesuai dengan level murid.']);
            }
            $class = isset($d['class_id']) ? AcademyClass::query()->lockForUpdate()->findOrFail((int) $d['class_id']) : null;
            if ($class) {
                $this->assertCapacity($class, $package, $student);
            }

            return AcademyEnrollment::query()->create([
                'student_id' => $student->id, 'package_id' => $package->id, 'class_id' => $class?->id,
                'status' => $class ? 'active' : 'waiting', 'start_date' => $d['start_date'],
                'session_quota' => $package->sessions, 'makeup_quota' => $package->makeup_quota, 'price_snapshot' => $package->price,
                'targets' => $d['targets'],
            ]);
        });
    }

    public function assertCapacity(AcademyClass $class, AcademyPackage $package, AcademyStudent $student): void
    {
        if ($class->status !== 'active' || ($package->program_id !== null && $package->program_id !== $class->program_id) || $student->program_id !== $class->program_id) {
            throw ValidationException::withMessages(['class_id' => 'Pilih kelas aktif dengan program yang sesuai murid dan paket.']);
        }
        if (AcademyEnrollment::query()->where('class_id', $class->id)->where('status', 'active')->count() >= $class->capacity) {
            throw ValidationException::withMessages(['class_id' => 'Kelas sudah penuh.']);
        }
    }
}

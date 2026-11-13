<?php

declare(strict_types=1);

namespace App\Actions\Academy;

use App\Models\AcademyPackage;
use App\Models\AcademyProgram;
use App\Models\AcademyRequest;
use App\Models\AcademySetting;
use App\Models\AcademyStudent;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class ProcessAcademyProspect
{
    /** Called inside the request resolution transaction, after locking the request.
     * @param  array<string, mixed>  $data
     */
    public function handle(AcademyRequest $request, array $data, User $by): AcademyStudent
    {
        abort_unless($by->can('academy.manage'), 403);
        $d = Validator::make($data, [
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'string', 'max:40', 'regex:/^(?:\+?62[\s-]*|0)8[0-9\s-]{7,18}$/'],
            'student_id' => ['nullable', 'integer', 'exists:academy_students,id'],
            'allow_shared_phone' => ['sometimes', 'boolean'],
            'package_id' => ['required', 'integer', Rule::exists('academy_packages', 'id')->where('is_active', true)],
            'program_id' => ['required', 'integer', Rule::exists('academy_programs', 'id')->where('is_active', true)],
            'class_id' => ['nullable', 'integer', 'exists:academy_classes,id'],
            'start_date' => ['required', 'date_format:Y-m-d'],
        ])->validate();
        // Serialize conversions, including two different requests for the same phone.
        AcademySetting::query()->whereKey(1)->lockForUpdate()->firstOrFail();
        $package = AcademyPackage::query()->findOrFail((int) $d['package_id']);
        $program = AcademyProgram::query()->findOrFail((int) $d['program_id']);
        if ($package->program_id !== null && $package->program_id !== $program->id) {
            throw ValidationException::withMessages(['program_id' => 'Program harus sesuai dengan paket yang dipilih.']);
        }
        $phone = Customer::normalizePhone($d['phone']);
        if ($phone === null || ! preg_match('/^08[0-9]{8,11}$/D', $phone)) {
            throw ValidationException::withMessages(['phone' => 'Isi nomor WhatsApp Indonesia yang valid.']);
        }
        if (isset($d['student_id'])) {
            $student = AcademyStudent::query()->lockForUpdate()->findOrFail((int) $d['student_id']);
            if (Customer::normalizePhone($student->phone) !== $phone) {
                throw ValidationException::withMessages(['student_id' => 'Nomor WhatsApp profil murid harus sama dengan calon yang diproses.']);
            }
            if (! $student->is_active || $student->program_id !== $program->id) {
                throw ValidationException::withMessages(['student_id' => 'Pilih profil aktif dengan program yang sesuai. Perbarui profil murid terlebih dahulu bila diperlukan.']);
            }
        } else {
            if (! ($d['allow_shared_phone'] ?? false) && AcademyStudent::query()->get(['id', 'phone'])->contains(fn (AcademyStudent $student): bool => Customer::normalizePhone($student->phone) === $phone)) {
                throw ValidationException::withMessages(['allow_shared_phone' => 'Nomor sudah dipakai. Pilih profil yang sama, atau konfirmasi kontak wali bersama untuk murid yang berbeda.']);
            }
            $record = app(SaveAcademyCatalog::class)->handle('students', [
                'name' => $d['name'], 'phone' => $phone, 'user_id' => null,
                'program_id' => $program->id, 'side' => 'both', 'joined_on' => $d['start_date'],
                'is_active' => true, 'video_consent' => false, 'partner_opt_in' => false,
                'team_candidate' => false, 'notes' => 'Dari pengajuan calon #'.$request->id.'. '.$request->experience,
            ], $by);
            $student = AcademyStudent::query()->whereKey($record->getKey())->firstOrFail();
            if ($d['allow_shared_phone'] ?? false) {
                activity('academy')->performedOn($student)->causedBy($by)->event('shared_contact_confirmed')->log('Admin mengonfirmasi kontak WhatsApp bersama untuk profil murid berbeda.');
            }
        }
        app(EnrollAcademyStudent::class)->handle([
            'student_id' => $student->id, 'package_id' => $package->id,
            'class_id' => $d['class_id'] ?? null, 'start_date' => $d['start_date'], 'targets' => [],
        ], $by);
        $request->update(['student_id' => $student->id]);

        return $student;
    }
}

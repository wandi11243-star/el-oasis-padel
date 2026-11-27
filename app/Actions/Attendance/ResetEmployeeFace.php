<?php

declare(strict_types=1);

namespace App\Actions\Attendance;

use App\Models\Employee;
use App\Models\EmployeeFace;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * HRIS H3: reset wajah agar karyawan bisa mendaftar ulang (BR-122).
 * Sidik dan foto pendaftaran dihapus; baris disimpan sebagai jejak.
 */
final class ResetEmployeeFace
{
    public function handle(Employee $employee, User $by): void
    {
        $path = DB::transaction(function () use ($employee, $by): ?string {
            $face = EmployeeFace::query()->where('employee_id', $employee->id)->where('status', EmployeeFace::ACTIVE)->lockForUpdate()->first();
            if ($face === null) {
                throw ValidationException::withMessages(['face' => __('Karyawan ini belum mendaftarkan wajah.')]);
            }
            $path = $face->photo_path;
            $face->forceFill(['status' => EmployeeFace::RESET, 'descriptors' => [], 'photo_path' => null, 'reset_at' => now(), 'reset_by' => $by->id])->save();
            activity('attendance')->performedOn($employee)->causedBy($by)->event('face_reset')
                ->log("Mereset wajah {$employee->name}");

            return $path;
        });

        if ($path !== null) {
            Storage::disk('local')->delete($path);
        }
    }
}

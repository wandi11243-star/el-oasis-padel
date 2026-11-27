<?php

declare(strict_types=1);

namespace App\Http\Controllers\Hris;

use App\Actions\Attendance\EnrolFace;
use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\EmployeeFace;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * HRIS di hris.eloasispadel.com (docs/25 §4–5). Karyawan ditentukan dari
 * akun sesi (employees.user_id), tidak pernah dari id kiriman HP.
 */
class HrisController extends Controller
{
    public function home(Request $request): Response
    {
        $employee = $this->employee($request);
        $face = $employee ? $this->activeFace($employee) : null;

        return Inertia::render('hris/Home', [
            'employee' => $employee ? ['name' => $employee->name, 'position' => $employee->position, 'is_active' => $employee->is_active] : null,
            'face' => $face ? ['enrolled_at' => $face->created_at?->toIso8601String()] : null,
        ]);
    }

    public function showEnrol(Request $request): Response|RedirectResponse
    {
        $employee = $this->employee($request);
        if (! $employee || ! $employee->is_active || $this->activeFace($employee)) {
            return to_route('hris.home');
        }

        return Inertia::render('hris/FaceEnrol', ['employeeName' => $employee->name]);
    }

    public function enrol(Request $request, EnrolFace $action): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $employee = $this->employee($request);
        if (! $employee || ! $employee->is_active) {
            throw ValidationException::withMessages(['descriptors' => __('Akun Anda belum tertaut ke karyawan aktif. Hubungi admin.')]);
        }

        $key = 'hris-face:'.$user->id;
        if (RateLimiter::tooManyAttempts($key, (int) config('hris.face_attempts'))) {
            throw ValidationException::withMessages(['descriptors' => __('Terlalu banyak percobaan. Coba lagi dalam :minutes menit.', ['minutes' => (int) ceil(RateLimiter::availableIn($key) / 60)])]);
        }
        RateLimiter::hit($key, (int) config('hris.face_decay_seconds'));

        $data = $request->validate([
            'consent' => ['accepted'],
            'descriptors' => ['required', 'string', 'max:20000', 'json'],
            'poses' => ['required', 'array', 'size:3'],
            'poses.*' => ['string'],
            'photo' => ['required', 'file', 'image', 'mimes:jpeg,jpg,png', 'max:2048'],
        ], ['consent.accepted' => __('Centang persetujuan penyimpanan data wajah.')], ['photo' => 'foto']);

        /** @var list<mixed> $descriptors */
        $descriptors = array_values((array) json_decode((string) $data['descriptors'], true));
        /** @var list<mixed> $poses */
        $poses = array_values((array) $data['poses']);
        $action->handle($employee, $user, $descriptors, $poses, $request->file('photo'));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Wajah terdaftar. Anda siap absen.')]);

        return to_route('hris.home');
    }

    private function employee(Request $request): ?Employee
    {
        return Employee::query()->where('user_id', $request->user()?->id)->first();
    }

    private function activeFace(Employee $employee): ?EmployeeFace
    {
        return EmployeeFace::query()->where('employee_id', $employee->id)->where('status', EmployeeFace::ACTIVE)->latest('id')->first();
    }
}

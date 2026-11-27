<?php

declare(strict_types=1);

namespace App\Http\Controllers\Hris;

use App\Actions\Attendance\EnrolFace;
use App\Actions\Attendance\RecordPunch;
use App\Http\Controllers\Controller;
use App\Models\AttendancePunch;
use App\Models\Employee;
use App\Models\EmployeeFace;
use App\Models\ShiftAssignment;
use App\Models\User;
use App\Services\Hris\PunchRules;
use App\Settings\AttendanceSettings;
use Carbon\CarbonImmutable;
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

        $now = CarbonImmutable::now();

        return Inertia::render('hris/Home', [
            'employee' => $employee ? ['name' => $employee->name, 'position' => $employee->position, 'is_active' => $employee->is_active] : null,
            'face' => $face ? ['enrolled_at' => $face->created_at?->toIso8601String()] : null,
            'now' => $now->toIso8601String(),
            'today' => $employee ? $this->today($employee, $now) : null,
            'history' => $employee ? $this->history($employee, $now) : [],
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

    public function showPunch(Request $request, string $direction, AttendanceSettings $settings): Response|RedirectResponse
    {
        $employee = $this->employee($request);
        if (! $employee || ! $employee->is_active || ! $this->activeFace($employee)) {
            return to_route('hris.home');
        }

        return Inertia::render('hris/Punch', [
            'direction' => $direction,
            'now' => CarbonImmutable::now()->toIso8601String(),
            'venueSet' => $settings->hasVenue(),
            'radius' => $settings->radius_m,
        ]);
    }

    public function punch(Request $request, string $direction, RecordPunch $action): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $employee = $this->employee($request);
        if (! $employee) {
            throw ValidationException::withMessages(['punch' => __('Akun Anda belum tertaut ke karyawan. Hubungi admin.')]);
        }

        $key = 'hris-punch:'.$user->id;
        if (RateLimiter::tooManyAttempts($key, (int) config('hris.face_attempts'))) {
            throw ValidationException::withMessages(['punch' => __('Terlalu banyak percobaan. Coba lagi dalam :minutes menit.', ['minutes' => (int) ceil(RateLimiter::availableIn($key) / 60)])]);
        }
        RateLimiter::hit($key, (int) config('hris.face_decay_seconds'));

        $data = $request->validate([
            'lat' => ['nullable', 'required_with:lng', 'numeric', 'between:-90,90'],
            'lng' => ['nullable', 'required_with:lat', 'numeric', 'between:-180,180'],
            'accuracy' => ['nullable', 'numeric', 'min:0', 'max:100000'],
            'descriptor' => ['required', 'string', 'max:8000', 'json'],
            'note' => ['nullable', 'string', 'max:500'],
            'photo' => ['required', 'file', 'image', 'mimes:jpeg,jpg,png', 'max:2048'],
        ], [], ['note' => 'alasan', 'photo' => 'foto']);

        $punch = $action->handle($employee, $user, [
            'direction' => $direction,
            'lat' => isset($data['lat']) ? (float) $data['lat'] : null,
            'lng' => isset($data['lng']) ? (float) $data['lng'] : null,
            'accuracy' => isset($data['accuracy']) ? (float) $data['accuracy'] : null,
            'descriptor' => json_decode((string) $data['descriptor'], true),
            'note' => $data['note'] ?? null,
        ], $request->file('photo'));
        RateLimiter::clear($key);

        $label = $direction === AttendancePunch::IN ? __('Absen masuk') : __('Absen pulang');
        Inertia::flash('toast', $punch->status === AttendancePunch::VALID
            ? ['type' => 'success', 'message' => __(':label tercatat pukul :time.', ['label' => $label, 'time' => $punch->punched_at->format('H:i')])]
            : ['type' => 'info', 'message' => __(':label tercatat, menunggu persetujuan admin.', ['label' => $label])]);

        return to_route('hris.home');
    }

    /**
     * @return array{shift: array{name: string, start: string, end: string}|null, day_off: bool, in: array<string, mixed>|null, out: array<string, mixed>|null, next: string}
     */
    private function today(Employee $employee, CarbonImmutable $now): array
    {
        $assignment = ShiftAssignment::query()->with('shift')->where('employee_id', $employee->id)->whereDate('date', $now->toDateString())->first();
        $shift = $assignment?->shift;
        $window = $shift ? PunchRules::window($shift, $now->startOfDay()) : null;
        // Hari kerja yang sedang berjalan: absen masuk terakhir ≤ 18 jam yang belum pulang, atau hari ini.
        $open = AttendancePunch::query()->where('employee_id', $employee->id)->where('direction', AttendancePunch::IN)
            ->where('status', '!=', AttendancePunch::REJECTED)->where('punched_at', '>=', $now->subHours(PunchRules::PAIR_HOURS))
            ->latest('punched_at')->first();
        $workDate = $open !== null ? $open->work_date : $now->startOfDay();
        $punches = AttendancePunch::query()->where('employee_id', $employee->id)->whereDate('work_date', $workDate->toDateString())->get()->keyBy('direction');
        $in = $punches->get(AttendancePunch::IN);
        $out = $punches->get(AttendancePunch::OUT);

        return [
            'shift' => $shift && $window ? ['name' => $shift->name, 'start' => $window['start']->format('H:i'), 'end' => $window['end']->format('H:i')] : null,
            'day_off' => (bool) $assignment?->is_day_off,
            'in' => $in ? $this->punchRow($in) : null,
            'out' => $out ? $this->punchRow($out) : null,
            'next' => $in === null ? AttendancePunch::IN : ($out === null ? AttendancePunch::OUT : 'done'),
        ];
    }

    /** @return list<array<string, mixed>> */
    private function history(Employee $employee, CarbonImmutable $now): array
    {
        return array_values(AttendancePunch::query()->where('employee_id', $employee->id)
            ->whereBetween('work_date', [$now->startOfMonth()->toDateString(), $now->endOfMonth()->toDateString()])
            ->orderByDesc('punched_at')->get()->map(fn (AttendancePunch $p): array => $this->punchRow($p))->all());
    }

    /** @return array<string, mixed> */
    private function punchRow(AttendancePunch $p): array
    {
        return [
            'id' => $p->id, 'direction' => $p->direction, 'work_date' => $p->work_date->toDateString(),
            'time' => $p->punched_at->format('H:i'), 'status' => $p->status, 'reason' => AttendancePunch::reasonLabel($p->reason_code),
            'late_minutes' => $p->late_minutes, 'early_leave_minutes' => $p->early_leave_minutes, 'shift_name' => $p->shift_name,
        ];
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

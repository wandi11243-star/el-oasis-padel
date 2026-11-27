<?php

declare(strict_types=1);

namespace App\Http\Controllers\Attendance;

use App\Actions\Attendance\CreateEmployeeAccount;
use App\Actions\Attendance\LinkEmployeeAccount;
use App\Actions\Attendance\PurgePunchPhotos;
use App\Actions\Attendance\ResetEmployeeFace;
use App\Http\Controllers\Controller;
use App\Models\AttendancePunch;
use App\Models\Employee;
use App\Models\EmployeeFace;
use App\Models\Shift;
use App\Models\ShiftAssignment;
use App\Models\User;
use App\Services\Hris\AttendanceReport;
use App\Settings\AttendanceSettings;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * HRIS H1 — halaman Absensi di Team (docs/25 §9). Lihat: attendance.view
 * atau attendance.manage. Mengubah: attendance.manage.
 */
class AttendanceAdminController extends Controller
{
    public function index(Request $request, AttendanceSettings $settings, AttendanceReport $report, PurgePunchPhotos $purge): Response
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($user->canAny(['attendance.view', 'attendance.manage']), 403);
        $canManage = $user->can('attendance.manage');
        $linked = Employee::query()->whereNotNull('user_id')->pluck('user_id')->all();
        $filters = $request->validate([
            'tab' => ['nullable', 'in:today,approvals,recap,accounts,schedule,shifts,settings'],
            'date' => ['nullable', 'date_format:Y-m-d'],
            'month' => ['nullable', 'date_format:Y-m'],
            'week' => ['nullable', 'date_format:Y-m-d'],
        ]);
        $tab = $filters['tab'] ?? 'today';
        $date = CarbonImmutable::parse($filters['date'] ?? today()->toDateString())->startOfDay();
        $month = CarbonImmutable::parse(($filters['month'] ?? today()->format('Y-m')).'-01')->startOfMonth();
        $week = CarbonImmutable::parse($filters['week'] ?? today()->toDateString())->startOfWeek(CarbonImmutable::MONDAY)->startOfDay();

        return Inertia::render('attendance/Index', [
            'employees' => Employee::query()->with(['user.roles', 'activeFace'])->orderByDesc('is_active')->orderBy('name')->get()
                ->map(fn (Employee $e): array => [
                    'id' => $e->id, 'name' => $e->name, 'position' => $e->position, 'is_active' => $e->is_active,
                    'account' => $e->user ? [
                        'id' => $e->user->id, 'name' => $e->user->name, 'email' => $e->user->email,
                        'is_active' => $e->user->is_active, 'role' => $e->user->primaryRole()?->displayName(),
                        'can_attend' => $e->user->can('attendance.self'),
                    ] : null,
                    'face' => $e->activeFace ? ['enrolled_at' => $e->activeFace->created_at?->toIso8601String(), 'has_photo' => $e->activeFace->photo_path !== null] : null,
                ]),
            // Pilihan akun: hanya untuk pengelola, tanpa akun yang sudah tertaut.
            'accounts' => $canManage ? User::query()->with('roles')->whereNotIn('id', $linked)->orderBy('name')->get()
                ->map(fn (User $u): array => ['id' => $u->id, 'label' => "{$u->name} · {$u->email}".($u->is_active ? '' : ' (nonaktif)')]) : [],
            'settings' => [
                'venue_lat' => $settings->venue_lat, 'venue_lng' => $settings->venue_lng,
                'radius_m' => $settings->radius_m, 'max_accuracy_m' => $settings->max_accuracy_m,
                'early_window_minutes' => $settings->early_window_minutes,
                'late_tolerance_minutes' => $settings->late_tolerance_minutes,
                'late_clock_out_minutes' => $settings->late_clock_out_minutes,
                'face_threshold' => $settings->face_threshold,
            ],
            'canManage' => $canManage,
            'tab' => $tab,
            'pendingCount' => AttendancePunch::query()->where('status', AttendancePunch::PENDING)->count(),
            // Data tab dimuat hanya bila tab dibuka (langsung, atau lewat partial reload).
            'today' => $this->lazy($tab === 'today', fn () => $report->today($date, CarbonImmutable::now())),
            'approvals' => $this->lazy($tab === 'approvals', fn () => $report->approvals()),
            'recap' => $this->lazy($tab === 'recap', fn () => ['month' => $month->format('Y-m'), 'rows' => $report->recap($month, CarbonImmutable::now())]),
            'photoRetention' => $this->lazy($tab === 'settings' && $canManage, fn () => $purge->preview()),
            'shifts' => Shift::query()->withCount('assignments')->orderByDesc('is_active')->orderBy('start_time')->get()
                ->map(fn (Shift $s): array => [
                    'id' => $s->id, 'name' => $s->name, 'start_time' => substr($s->start_time, 0, 5), 'end_time' => substr($s->end_time, 0, 5),
                    'color' => $s->color, 'is_active' => $s->is_active, 'overnight' => $s->crossesMidnight(),
                    'duration_minutes' => $s->durationMinutes(), 'in_use' => $s->assignments_count > 0,
                ]),
            'schedule' => $this->schedule($week),
        ]);
    }

    /**
     * Grid jadwal Senin–Minggu: karyawan aktif + karyawan nonaktif yang masih punya jadwal minggu ini.
     *
     * @return array{week: string, prev: string, next: string, days: list<string>, employees: list<array{id: int, name: string, position: string, is_active: bool}>, cells: array<string, string>}
     */
    private function schedule(CarbonImmutable $week): array
    {
        $end = $week->addDays(6);
        $rows = ShiftAssignment::query()->whereBetween('date', [$week->toDateString(), $end->toDateString()])->get();
        $ids = $rows->pluck('employee_id')->unique()->all();
        $employees = Employee::query()->where(fn ($q) => $q->where('is_active', true)->orWhereIn('id', $ids))
            ->orderByDesc('is_active')->orderBy('name')->get();
        $cells = [];
        foreach ($rows as $row) {
            $cells[$row->employee_id.'|'.$row->date->toDateString()] = $row->is_day_off ? 'off' : (string) $row->shift_id;
        }

        return [
            'week' => $week->toDateString(), 'prev' => $week->subWeek()->toDateString(), 'next' => $week->addWeek()->toDateString(),
            'days' => array_map(fn (int $i): string => $week->addDays($i)->toDateString(), range(0, 6)),
            'employees' => array_values($employees->map(fn (Employee $e): array => ['id' => $e->id, 'name' => $e->name, 'position' => $e->position, 'is_active' => $e->is_active])->all()),
            'cells' => $cells,
        ];
    }

    /**
     * @param  callable(): mixed  $callback
     */
    private function lazy(bool $now, callable $callback): mixed
    {
        return $now ? $callback() : Inertia::optional($callback);
    }

    public function link(Request $request, Employee $employee, LinkEmployeeAccount $action): RedirectResponse
    {
        $data = $request->validate(['user_id' => ['required', 'integer', Rule::exists('users', 'id')]], [], ['user_id' => 'akun']);
        /** @var User $by */
        $by = $request->user();
        $action->handle($employee, User::query()->findOrFail((int) $data['user_id']), $by);

        return $this->toast(__('Akun ditautkan ke :name.', ['name' => $employee->name]));
    }

    public function resetFace(Request $request, Employee $employee, ResetEmployeeFace $action): RedirectResponse
    {
        /** @var User $by */
        $by = $request->user();
        $action->handle($employee, $by);

        return $this->toast(__('Wajah :name direset. Ia bisa mendaftar ulang di HRIS.', ['name' => $employee->name]), 'info');
    }

    /** Foto pendaftaran wajah: hanya pemilik attendance.view / attendance.manage, tanpa cache. */
    public function facePhoto(Request $request, Employee $employee): StreamedResponse
    {
        abort_unless($request->user()?->canAny(['attendance.view', 'attendance.manage']), 403);
        $face = EmployeeFace::query()->where('employee_id', $employee->id)->where('status', EmployeeFace::ACTIVE)->latest('id')->first();
        abort_unless($face?->photo_path && Storage::disk('local')->exists($face->photo_path), 404);

        return Storage::disk('local')->response($face->photo_path, null, ['Cache-Control' => 'private, no-store']);
    }

    public function unlink(Request $request, Employee $employee, LinkEmployeeAccount $action): RedirectResponse
    {
        /** @var User $by */
        $by = $request->user();
        $action->handle($employee, null, $by);

        return $this->toast(__('Akun dilepas dari :name. Akunnya tetap ada di Kelola User.', ['name' => $employee->name]), 'info');
    }

    public function createAccount(Request $request, Employee $employee, CreateEmployeeAccount $action): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'phone' => ['nullable', 'string', 'max:20'],
            'password' => ['required', 'string', Password::defaults()],
        ], [], ['phone' => 'no. HP']);
        /** @var User $by */
        $by = $request->user();
        $action->handle($employee, [
            'email' => mb_strtolower((string) $data['email']),
            'phone' => $data['phone'] ?? null,
            'password' => (string) $data['password'],
        ], $by);

        return $this->toast(__('Akun absen untuk :name dibuat.', ['name' => $employee->name]));
    }

    public function updateSettings(Request $request, AttendanceSettings $settings): RedirectResponse
    {
        $data = $request->validate([
            'venue_lat' => ['nullable', 'required_with:venue_lng', 'numeric', 'between:-90,90'],
            'venue_lng' => ['nullable', 'required_with:venue_lat', 'numeric', 'between:-180,180'],
            'radius_m' => ['required', 'integer', 'between:30,2000'],
            'max_accuracy_m' => ['required', 'integer', 'between:10,500'],
            'early_window_minutes' => ['required', 'integer', 'between:0,720'],
            'late_tolerance_minutes' => ['required', 'integer', 'between:0,120'],
            'late_clock_out_minutes' => ['required', 'integer', 'between:0,720'],
            'face_threshold' => ['required', 'numeric', 'between:0.3,0.9'],
        ], [], [
            'venue_lat' => 'garis lintang', 'venue_lng' => 'garis bujur', 'radius_m' => 'radius',
            'max_accuracy_m' => 'batas akurasi', 'early_window_minutes' => 'batas absen awal',
            'late_tolerance_minutes' => 'toleransi terlambat', 'late_clock_out_minutes' => 'batas pulang terlambat',
            'face_threshold' => 'ambang wajah',
        ]);

        $before = $settings->toArray();
        $settings->venue_lat = isset($data['venue_lat']) ? round((float) $data['venue_lat'], 7) : null;
        $settings->venue_lng = isset($data['venue_lng']) ? round((float) $data['venue_lng'], 7) : null;
        $settings->radius_m = (int) $data['radius_m'];
        $settings->max_accuracy_m = (int) $data['max_accuracy_m'];
        $settings->early_window_minutes = (int) $data['early_window_minutes'];
        $settings->late_tolerance_minutes = (int) $data['late_tolerance_minutes'];
        $settings->late_clock_out_minutes = (int) $data['late_clock_out_minutes'];
        $settings->face_threshold = round((float) $data['face_threshold'], 3);
        $settings->save();

        activity('settings')->causedBy($request->user())->event('attendance')
            ->withProperties(['old' => $before, 'attributes' => $settings->toArray()])
            ->log('Mengubah pengaturan absensi');

        return $this->toast(__('Pengaturan absensi tersimpan.'));
    }

    private function toast(string $message, string $type = 'success'): RedirectResponse
    {
        Inertia::flash('toast', ['type' => $type, 'message' => $message]);

        return back();
    }
}

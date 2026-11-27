<?php

declare(strict_types=1);

namespace App\Http\Controllers\Attendance;

use App\Actions\Attendance\SaveShift;
use App\Actions\Attendance\SaveWeekSchedule;
use App\Http\Controllers\Controller;
use App\Models\Shift;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

/** HRIS H2 — master shift dan jadwal mingguan (attendance.manage). */
class AttendanceShiftController extends Controller
{
    public function store(Request $request, SaveShift $action): RedirectResponse
    {
        $action->handle(null, $request->only(['name', 'start_time', 'end_time', 'color', 'is_active']), $this->user($request));

        return $this->toast(__('Shift ditambahkan.'));
    }

    public function update(Request $request, Shift $shift, SaveShift $action): RedirectResponse
    {
        $action->handle($shift, $request->only(['name', 'start_time', 'end_time', 'color', 'is_active']), $this->user($request));

        return $this->toast(__('Shift diperbarui. Jadwal yang sudah dipakai absen tidak berubah.'));
    }

    public function destroy(Request $request, Shift $shift): RedirectResponse
    {
        if ($shift->assignments()->exists()) {
            throw ValidationException::withMessages(['shift' => __('Shift :name sudah dipakai di jadwal. Nonaktifkan saja.', ['name' => $shift->name])]);
        }
        $name = $shift->name;
        $shift->delete();
        activity('shift')->causedBy($request->user())->event('deleted')->log("Menghapus shift {$name}");

        return $this->toast(__('Shift dihapus.'), 'info');
    }

    public function saveWeek(Request $request, SaveWeekSchedule $action): RedirectResponse
    {
        $week = $this->week($request);
        /** @var array<int|string, mixed> $cells */
        $cells = (array) $request->input('cells', []);
        $result = $action->handle($week, $cells, $this->user($request));

        return $this->toast(__('Jadwal tersimpan: :saved diisi, :cleared dikosongkan.', $result));
    }

    public function copyWeek(Request $request, SaveWeekSchedule $action): RedirectResponse
    {
        $copied = $action->copyPreviousWeek($this->week($request), $this->user($request));

        return $this->toast($copied > 0
            ? __(':count jadwal disalin dari minggu sebelumnya.', ['count' => $copied])
            : __('Tidak ada jadwal yang disalin. Sel yang sudah terisi tidak ditimpa.'), $copied > 0 ? 'success' : 'info');
    }

    private function week(Request $request): CarbonImmutable
    {
        $data = $request->validate(['week' => ['required', 'date_format:Y-m-d']], [], ['week' => 'minggu']);
        $week = CarbonImmutable::parse($data['week'])->startOfDay();
        if (! $week->isMonday()) {
            throw ValidationException::withMessages(['week' => __('Minggu harus dimulai hari Senin.')]);
        }

        return $week;
    }

    private function user(Request $request): User
    {
        /** @var User $user */
        $user = $request->user();

        return $user;
    }

    private function toast(string $message, string $type = 'success'): RedirectResponse
    {
        Inertia::flash('toast', ['type' => $type, 'message' => $message]);

        return back();
    }
}

<?php

declare(strict_types=1);

namespace App\Actions\Attendance;

use App\Models\AttendancePunch;
use App\Models\Employee;
use App\Models\ShiftAssignment;
use App\Models\User;
use App\Services\Hris\PunchRules;
use App\Settings\AttendanceSettings;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * HRIS H5: catat manual atau koreksi jam absen oleh admin (BR-124).
 * Wajib alasan. Koreksi menyimpan nilai lama di activity log. Hasilnya
 * sah (valid) dengan sumber "manual"; foto dan lokasi asli dipertahankan.
 */
final readonly class RecordManualPunch
{
    public function __construct(private AttendanceSettings $settings) {}

    public function handle(Employee $employee, CarbonImmutable $workDate, string $direction, CarbonImmutable $at, string $reason, User $by): AttendancePunch
    {
        $reason = trim($reason);
        if ($reason === '') {
            throw ValidationException::withMessages(['reason' => __('Tulis alasan pencatatan manual.')]);
        }
        if ($at->greaterThan(now()->addMinutes(5))) {
            throw ValidationException::withMessages(['time' => __('Jam absen tidak boleh di masa depan.')]);
        }
        if ($at->lessThan($workDate->startOfDay()) || $at->greaterThan($workDate->addDay()->endOfDay())) {
            throw ValidationException::withMessages(['time' => __('Jam harus pada tanggal kerja atau keesokan harinya (shift malam).')]);
        }

        return DB::transaction(function () use ($employee, $workDate, $direction, $at, $reason, $by): AttendancePunch {
            Employee::query()->lockForUpdate()->findOrFail($employee->id);
            $existing = AttendancePunch::query()->where('employee_id', $employee->id)->whereDate('work_date', $workDate->toDateString())
                ->where('direction', $direction)->lockForUpdate()->first();
            $in = $direction === AttendancePunch::OUT
                ? AttendancePunch::query()->where('employee_id', $employee->id)->whereDate('work_date', $workDate->toDateString())->where('direction', AttendancePunch::IN)->first()
                : null;

            $snapshot = $this->snapshot($employee, $workDate, $existing, $in);
            $values = $snapshot + [
                'punched_at' => $at, 'status' => AttendancePunch::VALID, 'source' => 'manual',
                'decided_by' => $by->id, 'decided_at' => now(), 'decision_note' => mb_substr($reason, 0, 500),
                'late_minutes' => $direction === AttendancePunch::IN ? $this->late($snapshot, $at) : 0,
                'early_leave_minutes' => $direction === AttendancePunch::OUT && $snapshot['shift_end'] && $at->lessThan($snapshot['shift_end'])
                    ? (int) $at->diffInMinutes($snapshot['shift_end'], true) : 0,
            ];

            $old = $existing?->only(['punched_at', 'status', 'reason_code', 'late_minutes', 'early_leave_minutes', 'source']);
            if ($existing) {
                $existing->forceFill($values)->save();
                $punch = $existing;
            } else {
                $punch = AttendancePunch::query()->create($values + [
                    'employee_id' => $employee->id, 'work_date' => $workDate, 'direction' => $direction, 'created_by' => $by->id,
                ]);
            }

            activity('attendance')->performedOn($employee)->causedBy($by)->event($existing ? 'punch_corrected' : 'punch_manual')
                ->withProperties(['punch_id' => $punch->id, 'old' => $old, 'attributes' => ['punched_at' => $at->toDateTimeString(), 'status' => 'valid'], 'reason' => $reason])
                ->log(sprintf('%s absen %s %s %s', $existing ? 'Mengoreksi' : 'Mencatat manual', $direction === 'in' ? 'masuk' : 'pulang',
                    $employee->name, $at->format('d/m H:i')));

            return $punch;
        });
    }

    /**
     * Snapshot shift: dari catatan yang ada, dari absen masuk, atau dari jadwal.
     *
     * @return array{shift_id: int|null, shift_name: string|null, shift_start: CarbonImmutable|null, shift_end: CarbonImmutable|null}
     */
    private function snapshot(Employee $employee, CarbonImmutable $workDate, ?AttendancePunch $existing, ?AttendancePunch $in): array
    {
        $source = $existing?->shift_start ? $existing : ($in?->shift_start ? $in : null);
        if ($source) {
            return ['shift_id' => $source->shift_id, 'shift_name' => $source->shift_name, 'shift_start' => $source->shift_start, 'shift_end' => $source->shift_end];
        }
        $a = ShiftAssignment::query()->with('shift')->where('employee_id', $employee->id)->whereDate('date', $workDate->toDateString())->first();
        if ($a?->shift) {
            $w = PunchRules::window($a->shift, $workDate->startOfDay());

            return ['shift_id' => $a->shift->id, 'shift_name' => $a->shift->name, 'shift_start' => $w['start'], 'shift_end' => $w['end']];
        }

        return ['shift_id' => null, 'shift_name' => null, 'shift_start' => null, 'shift_end' => null];
    }

    /** @param array{shift_start: CarbonImmutable|null} $snapshot */
    private function late(array $snapshot, CarbonImmutable $at): int
    {
        if ($snapshot['shift_start'] === null) {
            return 0;
        }
        $from = $snapshot['shift_start']->addMinutes($this->settings->late_tolerance_minutes);

        return $at->greaterThan($from) ? (int) $from->diffInMinutes($at, true) : 0;
    }
}

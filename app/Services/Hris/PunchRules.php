<?php

declare(strict_types=1);

namespace App\Services\Hris;

use App\Models\AttendancePunch;
use App\Models\Shift;
use App\Models\ShiftAssignment;
use App\Settings\AttendanceSettings;
use Carbon\CarbonImmutable;

/**
 * Aturan shift absen (docs/25 §6–7, BR-123). Tanpa efek samping: hanya
 * membaca jadwal dan menghitung tanggal kerja, telat, pulang awal, dan
 * alasan menunggu persetujuan dari sisi jadwal.
 */
final readonly class PunchRules
{
    /** Absen pulang dipasangkan dengan absen masuk paling lama 18 jam sebelumnya. */
    public const int PAIR_HOURS = 18;

    public function __construct(private AttendanceSettings $settings) {}

    /**
     * @return array{start: CarbonImmutable, end: CarbonImmutable}
     */
    public static function window(Shift $shift, CarbonImmutable $date): array
    {
        $start = $date->setTimeFromTimeString($shift->start_time);
        $end = $date->setTimeFromTimeString($shift->end_time);

        return ['start' => $start, 'end' => $shift->crossesMidnight() ? $end->addDay() : $end];
    }

    /**
     * Absen masuk: pilih jadwal kemarin (shift lewat tengah malam yang masih
     * berjalan) atau hari ini.
     *
     * @return array{work_date: CarbonImmutable, shift: Shift|null, start: CarbonImmutable|null, end: CarbonImmutable|null, late_minutes: int, reason: string|null}
     */
    public function clockIn(int $employeeId, CarbonImmutable $now): array
    {
        $today = $now->startOfDay();
        $assignments = ShiftAssignment::query()->with('shift')->where('employee_id', $employeeId)
            ->whereBetween('date', [$today->subDay()->toDateString(), $today->toDateString()])->get()
            ->keyBy(fn (ShiftAssignment $a): string => $a->date->toDateString());

        $yesterday = $assignments->get($today->subDay()->toDateString());
        if ($yesterday?->shift && $yesterday->shift->crossesMidnight()) {
            $w = self::window($yesterday->shift, $today->subDay());
            if ($now->lessThanOrEqualTo($w['end'])) {
                return $this->inResult($today->subDay(), $yesterday->shift, $w, $now);
            }
        }

        $todayRow = $assignments->get($today->toDateString());
        if ($todayRow === null) {
            return $this->noShift($today, 'no_shift');
        }
        if ($todayRow->is_day_off || $todayRow->shift === null) {
            return $this->noShift($today, 'day_off');
        }

        return $this->inResult($today, $todayRow->shift, self::window($todayRow->shift, $today), $now);
    }

    /**
     * Absen pulang: pasangan absen masuk ≤ 18 jam sebelumnya yang belum pulang.
     *
     * @return array{work_date: CarbonImmutable, clock_in: AttendancePunch|null, early_leave_minutes: int, reason: string|null}
     */
    public function clockOut(int $employeeId, CarbonImmutable $now): array
    {
        $in = AttendancePunch::query()->where('employee_id', $employeeId)->where('direction', AttendancePunch::IN)
            ->where('status', '!=', AttendancePunch::REJECTED)
            ->whereBetween('punched_at', [$now->subHours(self::PAIR_HOURS), $now])
            ->whereNotExists(fn ($q) => $q->selectRaw('1')->from('attendance_punches as o')
                ->whereColumn('o.employee_id', 'attendance_punches.employee_id')
                ->whereColumn('o.work_date', 'attendance_punches.work_date')->where('o.direction', AttendancePunch::OUT))
            ->latest('punched_at')->first();

        if ($in === null) {
            return ['work_date' => $now->startOfDay(), 'clock_in' => null, 'early_leave_minutes' => 0, 'reason' => 'no_clock_in'];
        }

        $early = 0;
        $reason = null;
        if ($in->shift_end !== null) {
            $early = $now->lessThan($in->shift_end) ? (int) $now->diffInMinutes($in->shift_end, true) : 0;
            if ($now->greaterThan($in->shift_end->addMinutes($this->settings->late_clock_out_minutes))) {
                $reason = 'outside_shift';
            }
        }

        return ['work_date' => $in->work_date, 'clock_in' => $in, 'early_leave_minutes' => $early, 'reason' => $reason];
    }

    /**
     * @param  array{start: CarbonImmutable, end: CarbonImmutable}  $w
     * @return array{work_date: CarbonImmutable, shift: Shift, start: CarbonImmutable, end: CarbonImmutable, late_minutes: int, reason: string|null}
     */
    private function inResult(CarbonImmutable $date, Shift $shift, array $w, CarbonImmutable $now): array
    {
        $opens = $w['start']->subMinutes($this->settings->early_window_minutes);
        $reason = $now->lessThan($opens) || $now->greaterThan($w['end']) ? 'outside_shift' : null;
        $lateFrom = $w['start']->addMinutes($this->settings->late_tolerance_minutes);
        $late = $reason === null && $now->greaterThan($lateFrom) ? (int) $lateFrom->diffInMinutes($now, true) : 0;

        return ['work_date' => $date, 'shift' => $shift, 'start' => $w['start'], 'end' => $w['end'], 'late_minutes' => $late, 'reason' => $reason];
    }

    /**
     * @return array{work_date: CarbonImmutable, shift: null, start: null, end: null, late_minutes: int, reason: string}
     */
    private function noShift(CarbonImmutable $date, string $reason): array
    {
        return ['work_date' => $date, 'shift' => null, 'start' => null, 'end' => null, 'late_minutes' => 0, 'reason' => $reason];
    }

    /** Jarak dua titik dalam meter (haversine). */
    public static function distanceMeters(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $r = 6371000.0;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return 2 * $r * asin(min(1.0, sqrt($a)));
    }

    /** Alasan dengan prioritas tertinggi (docs/25 §7). */
    public static function firstReason(string ...$reasons): ?string
    {
        foreach (array_keys(AttendancePunch::REASONS) as $code) {
            if (in_array($code, $reasons, true)) {
                return $code;
            }
        }

        return null;
    }
}

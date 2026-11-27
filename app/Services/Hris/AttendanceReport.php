<?php

declare(strict_types=1);

namespace App\Services\Hris;

use App\Models\AttendancePunch;
use App\Models\Employee;
use App\Models\ShiftAssignment;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Data admin absensi (docs/25 §9, BR-124): hari ini, antrean persetujuan,
 * rekap bulanan. Tidak pernah memuat sidik wajah.
 */
final class AttendanceReport
{
    public const array FLAGS = [
        'same_as_previous' => 'Koordinat sama persis dengan absen sebelumnya',
        'exact_venue' => 'Tepat di titik pusat klub',
        'odd_accuracy' => 'Akurasi GPS janggal',
        'twin_coordinates' => 'Koordinat sama dengan karyawan lain (±5 menit)',
    ];

    /**
     * Satu baris per karyawan aktif (plus yang absen hari itu) untuk tanggal kerja.
     *
     * @return array{date: string, counts: array<string, int>, rows: list<array<string, mixed>>}
     */
    public function today(CarbonImmutable $date, CarbonImmutable $now): array
    {
        $punches = AttendancePunch::query()->whereDate('work_date', $date->toDateString())->get()->groupBy('employee_id');
        $assignments = ShiftAssignment::query()->with('shift')->whereDate('date', $date->toDateString())->get()->keyBy('employee_id');
        $employees = Employee::query()->where(fn ($q) => $q->where('is_active', true)->orWhereIn('id', $punches->keys()))->orderBy('name')->get();

        $rows = [];
        $counts = ['present' => 0, 'late' => 0, 'missing' => 0, 'done' => 0, 'off' => 0, 'pending' => 0];
        foreach ($employees as $e) {
            /** @var Collection<int, AttendancePunch> $own */
            $own = $punches->get($e->id, collect());
            $in = $own->firstWhere('direction', AttendancePunch::IN);
            $out = $own->firstWhere('direction', AttendancePunch::OUT);
            $a = $assignments->get($e->id);
            $window = $a?->shift ? PunchRules::window($a->shift, $date) : null;

            $state = match (true) {
                $in !== null && $out !== null => 'done',
                $in !== null => $in->late_minutes > 0 ? 'late' : 'present',
                $a?->is_day_off === true => 'off',
                $a === null => 'unscheduled',
                $window !== null && $now->greaterThan($window['start']) => 'missing',
                default => 'upcoming',
            };
            if (isset($counts[$state])) {
                $counts[$state]++;
            }
            if ($in?->late_minutes > 0 && $state === 'done') {
                $counts['late']++;
            }
            $counts['pending'] += $own->where('status', AttendancePunch::PENDING)->count();

            $rows[] = [
                'employee_id' => $e->id, 'name' => $e->name, 'position' => $e->position, 'state' => $state,
                'shift' => $a?->shift && $window ? $a->shift->name.' '.$window['start']->format('H:i').'–'.$window['end']->format('H:i') : ($a?->is_day_off ? 'Libur' : null),
                'in' => $in ? $this->brief($in) : null,
                'out' => $out ? $this->brief($out) : null,
            ];
        }

        return ['date' => $date->toDateString(), 'counts' => $counts, 'rows' => $rows];
    }

    /**
     * Antrean menunggu persetujuan, paling lama di atas.
     *
     * @return list<array<string, mixed>>
     */
    public function approvals(): array
    {
        return array_values(AttendancePunch::query()->with(['employee.activeFace'])->where('status', AttendancePunch::PENDING)
            ->orderBy('punched_at')->limit(100)->get()->map(fn (AttendancePunch $p): array => $this->brief($p) + [
                'employee_id' => $p->employee_id, 'name' => $p->employee->name, 'work_date' => $p->work_date->toDateString(),
                'punched_at' => $p->punched_at->toIso8601String(), 'note' => $p->employee_note,
                'shift' => $p->shift_name ? $p->shift_name.' '.$p->shift_start?->format('H:i').'–'.$p->shift_end?->format('H:i') : null,
                'distance_m' => $p->distance_m, 'accuracy_m' => $p->accuracy_m,
                'face_distance' => $p->face_distance === null ? null : (float) $p->face_distance, 'face_matched' => $p->face_matched,
                'flags' => array_map(fn (string $f): string => self::FLAGS[$f] ?? $f, $p->flags ?? []),
                'has_photo' => $p->photo_path !== null, 'has_face_photo' => $p->employee->activeFace?->photo_path !== null,
                'map' => $p->lat !== null ? "https://www.google.com/maps?q={$p->lat},{$p->lng}" : null,
            ])->all());
    }

    /**
     * Rekap satu bulan per karyawan. Absen yang ditolak tidak dihitung.
     *
     * @return list<array<string, mixed>>
     */
    public function recap(CarbonImmutable $month, CarbonImmutable $now): array
    {
        $punches = AttendancePunch::query()->where('status', '!=', AttendancePunch::REJECTED)
            ->whereBetween('work_date', [$month->startOfMonth()->toDateString(), $month->endOfMonth()->toDateString()])
            ->get()->groupBy('employee_id');
        $pending = AttendancePunch::query()->where('status', AttendancePunch::PENDING)
            ->whereBetween('work_date', [$month->startOfMonth()->toDateString(), $month->endOfMonth()->toDateString()])
            ->selectRaw('employee_id, COUNT(*) as total')->groupBy('employee_id')->pluck('total', 'employee_id');
        $employees = Employee::query()->where(fn ($q) => $q->where('is_active', true)->orWhereIn('id', $punches->keys()))->orderBy('name')->get();

        return array_values($employees->map(function (Employee $e) use ($punches, $pending, $now): array {
            /** @var Collection<int, AttendancePunch> $own */
            $own = $punches->get($e->id, collect());
            $ins = $own->where('direction', AttendancePunch::IN);
            $outs = $own->where('direction', AttendancePunch::OUT)->keyBy(fn (AttendancePunch $p): string => $p->work_date->toDateString());
            $late = $ins->filter(fn (AttendancePunch $p): bool => $p->late_minutes > 0);
            $early = $outs->filter(fn (AttendancePunch $p): bool => $p->early_leave_minutes > 0);
            $forgot = $ins->filter(fn (AttendancePunch $p): bool => ! $outs->has($p->work_date->toDateString())
                && $p->punched_at->lessThan($now->subHours(PunchRules::PAIR_HOURS)));

            return [
                'employee_id' => $e->id, 'name' => $e->name, 'position' => $e->position, 'is_active' => $e->is_active,
                'days' => $ins->count(),
                'late_count' => $late->count(), 'late_minutes' => (int) $late->sum('late_minutes'),
                'early_count' => $early->count(), 'early_minutes' => (int) $early->sum('early_leave_minutes'),
                'forgot_out' => $forgot->count(), 'pending' => (int) ($pending[$e->id] ?? 0),
            ];
        })->all());
    }

    /** @return array<string, mixed> */
    private function brief(AttendancePunch $p): array
    {
        return [
            'id' => $p->id, 'direction' => $p->direction, 'time' => $p->punched_at->format('H:i'), 'status' => $p->status,
            'reason' => AttendancePunch::reasonLabel($p->reason_code), 'late_minutes' => $p->late_minutes,
            'early_leave_minutes' => $p->early_leave_minutes, 'source' => $p->source,
        ];
    }
}

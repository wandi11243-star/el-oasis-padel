<?php

declare(strict_types=1);

namespace App\Actions\Attendance;

use App\Models\Employee;
use App\Models\Shift;
use App\Models\ShiftAssignment;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * HRIS H2: simpan jadwal satu minggu (Senin–Minggu) sekaligus (BR-121).
 * Nilai sel: id shift, "off" (libur), atau "" (kosong = hapus jadwal).
 * Hanya sel yang dikirim yang berubah.
 */
final class SaveWeekSchedule
{
    /**
     * @param  array<int|string, mixed>  $cells  [{employee_id, date, value}]
     * @return array{saved: int, cleared: int}
     */
    public function handle(CarbonImmutable $weekStart, array $cells, User $by): array
    {
        $weekEnd = $weekStart->addDays(6);
        $rows = Validator::make(['cells' => $cells], [
            'cells' => ['required', 'array', 'max:700'],
            'cells.*.employee_id' => ['required', 'integer', 'exists:employees,id'],
            'cells.*.date' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.$weekStart->toDateString(), 'before_or_equal:'.$weekEnd->toDateString()],
            'cells.*.value' => ['present', 'nullable', 'string', 'max:20'],
        ], [], ['cells.*.date' => 'tanggal', 'cells.*.employee_id' => 'karyawan'])->validate()['cells'];

        $shiftIds = Shift::query()->pluck('is_active', 'id');

        return DB::transaction(function () use ($rows, $shiftIds, $by): array {
            $saved = 0;
            $cleared = 0;
            foreach ($rows as $i => $cell) {
                $value = (string) ($cell['value'] ?? '');
                $employeeId = (int) $cell['employee_id'];
                $date = (string) $cell['date'];
                $existing = ShiftAssignment::query()->where('employee_id', $employeeId)->whereDate('date', $date)->lockForUpdate()->first();

                if ($value === '') {
                    if ($existing) {
                        $existing->delete();
                        $cleared++;
                    }

                    continue;
                }

                $dayOff = $value === 'off';
                $shiftId = $dayOff ? null : (ctype_digit($value) ? (int) $value : 0);
                if (! $dayOff) {
                    // Shift nonaktif hanya boleh tetap dipakai di sel yang sudah memakainya.
                    $known = $shiftIds->has($shiftId);
                    $allowed = $known && ($shiftIds[$shiftId] || $existing?->shift_id === $shiftId);
                    if (! $allowed) {
                        throw ValidationException::withMessages(["cells.{$i}.value" => __('Shift tidak tersedia.')]);
                    }
                }

                $record = $existing ?? new ShiftAssignment(['employee_id' => $employeeId, 'date' => $date]);
                if ($existing && $existing->is_day_off === $dayOff && $existing->shift_id === $shiftId) {
                    continue;
                }
                $record->fill(['shift_id' => $shiftId, 'is_day_off' => $dayOff, 'created_by' => $by->id])->save();
                $saved++;
            }

            if ($saved + $cleared > 0) {
                activity('shift')->causedBy($by)->event('schedule')
                    ->withProperties(['saved' => $saved, 'cleared' => $cleared])
                    ->log("Mengubah jadwal shift ({$saved} diisi, {$cleared} dikosongkan)");
            }

            return ['saved' => $saved, 'cleared' => $cleared];
        });
    }

    /**
     * Salin jadwal minggu sebelumnya ke sel yang masih kosong (karyawan aktif).
     */
    public function copyPreviousWeek(CarbonImmutable $weekStart, User $by): int
    {
        return DB::transaction(function () use ($weekStart, $by): int {
            $activeIds = Employee::query()->active()->pluck('id');
            $source = ShiftAssignment::query()->with('shift')
                ->whereIn('employee_id', $activeIds)
                ->whereBetween('date', [$weekStart->subDays(7)->toDateString(), $weekStart->subDay()->toDateString()])
                ->get();
            $taken = ShiftAssignment::query()->whereIn('employee_id', $activeIds)
                ->whereBetween('date', [$weekStart->toDateString(), $weekStart->addDays(6)->toDateString()])
                ->lockForUpdate()->get()
                ->map(fn (ShiftAssignment $a): string => $a->employee_id.'|'.$a->date->toDateString())->flip();

            $copied = 0;
            foreach ($source as $row) {
                if ($row->shift && ! $row->shift->is_active) {
                    continue;
                }
                $date = $row->date->addDays(7)->toDateString();
                if ($taken->has($row->employee_id.'|'.$date)) {
                    continue;
                }
                ShiftAssignment::query()->create([
                    'employee_id' => $row->employee_id, 'date' => $date, 'shift_id' => $row->shift_id,
                    'is_day_off' => $row->is_day_off, 'created_by' => $by->id,
                ]);
                $copied++;
            }

            if ($copied > 0) {
                activity('shift')->causedBy($by)->event('schedule')
                    ->withProperties(['copied' => $copied, 'week' => $weekStart->toDateString()])
                    ->log("Menyalin {$copied} jadwal dari minggu sebelumnya");
            }

            return $copied;
        });
    }
}

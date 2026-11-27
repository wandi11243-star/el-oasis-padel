<?php

declare(strict_types=1);

namespace App\Actions\Attendance;

use App\Models\Shift;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/** HRIS H2: tambah/ubah master shift (BR-121). */
final class SaveShift
{
    /** @param array<string, mixed> $data */
    public function handle(?Shift $shift, array $data, User $by): Shift
    {
        $v = Validator::make($data, [
            'name' => ['required', 'string', 'max:50', Rule::unique('shifts', 'name')->ignore($shift?->id)],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'different:start_time'],
            'color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'is_active' => ['required', 'boolean'],
        ], ['end_time.different' => __('Jam selesai tidak boleh sama dengan jam mulai.')],
            ['name' => 'nama shift', 'start_time' => 'jam mulai', 'end_time' => 'jam selesai', 'color' => 'warna'])->validate();

        return DB::transaction(function () use ($shift, $v, $by): Shift {
            $record = $shift ?? new Shift;
            $record->fill([
                'name' => trim((string) $v['name']),
                'start_time' => $v['start_time'].':00',
                'end_time' => $v['end_time'].':00',
                'color' => mb_strtolower((string) $v['color']),
                'is_active' => (bool) $v['is_active'],
            ]);
            $record->save();
            activity('shift')->performedOn($record)->causedBy($by)->event($shift ? 'updated' : 'created')
                ->log(($shift ? 'Mengubah' : 'Menambah')." shift {$record->name}");

            return $record;
        });
    }
}

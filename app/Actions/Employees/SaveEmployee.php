<?php

declare(strict_types=1);

namespace App\Actions\Employees;

use App\Models\Employee;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

final class SaveEmployee
{
    /** @param array<string, mixed> $data */
    public function handle(?Employee $employee, array $data, User $by): Employee
    {
        $validated = Validator::make($data, [
            'name' => ['required', 'string', 'max:150'],
            'position' => ['required', 'string', 'max:150'],
            'monthly_salary' => ['required', 'integer', 'min:0'],
            'start_date' => ['required', 'date_format:Y-m-d'],
            'is_active' => ['required', 'boolean'],
        ], [], ['name' => 'nama karyawan', 'position' => 'posisi', 'monthly_salary' => 'gaji bulanan', 'start_date' => 'tanggal mulai', 'is_active' => 'status aktif'])->validate();

        return DB::transaction(function () use ($employee, $validated, $by): Employee {
            $record = $employee === null ? new Employee : Employee::query()->lockForUpdate()->findOrFail($employee->id);
            $record->fill([
                'name' => $validated['name'], 'position' => $validated['position'],
                'monthly_salary' => (int) $validated['monthly_salary'],
                'start_date' => $validated['start_date'], 'is_active' => (bool) $validated['is_active'],
            ])->save();
            activity('employee')->performedOn($record)->causedBy($by)
                ->event($employee === null ? 'created' : 'updated')
                ->log(($employee === null ? 'Menambah' : 'Mengubah')." karyawan {$record->name}");

            return $record;
        });
    }
}

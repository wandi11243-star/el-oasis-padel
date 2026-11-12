<?php

declare(strict_types=1);

namespace App\Actions\Employees;

use App\Models\Employee;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class DeleteEmployee
{
    public function handle(Employee $employee, User $by): void
    {
        DB::transaction(function () use ($employee, $by): void {
            $locked = Employee::query()->lockForUpdate()->findOrFail($employee->id);
            activity('employee')->performedOn($locked)->causedBy($by)->event('deleted')
                ->log("Menghapus karyawan {$locked->name}");
            $locked->delete();
        });
    }
}

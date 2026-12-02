<?php

declare(strict_types=1);

namespace App\Actions\Attendance;

use App\Models\Employee;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * HRIS H1: tautkan / lepas akun login karyawan (BR-112). Satu akun hanya
 * untuk satu karyawan. Peran akun yang sudah ada tidak diubah.
 */
final class LinkEmployeeAccount
{
    public function handle(Employee $employee, ?User $account, User $by): Employee
    {
        return DB::transaction(function () use ($employee, $account, $by): Employee {
            $record = Employee::query()->lockForUpdate()->findOrFail($employee->id);
            $before = $record->user_id;

            if ($account !== null) {
                $taken = Employee::query()->where('user_id', $account->id)->whereKeyNot($record->id)->lockForUpdate()->first();
                if ($taken !== null) {
                    throw ValidationException::withMessages([
                        'user_id' => __('Akun ini sudah tertaut ke karyawan :name.', ['name' => $taken->name]),
                    ]);
                }
            }

            $record->user_id = $account?->id;
            $record->save();

            if ($before !== $record->user_id) {
                activity('employee')->performedOn($record)->causedBy($by)->event('account')
                    ->withProperties(['old' => ['user_id' => $before], 'attributes' => ['user_id' => $record->user_id]])
                    ->log($account
                        ? "Menautkan akun @{$account->username} ke karyawan {$record->name}"
                        : "Melepas akun dari karyawan {$record->name}");
            }

            return $record;
        });
    }
}

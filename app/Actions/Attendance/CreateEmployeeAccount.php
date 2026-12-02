<?php

declare(strict_types=1);

namespace App\Actions\Attendance;

use App\Actions\Users\SaveUser;
use App\Authorization\Permissions;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * HRIS H1 / BR-128: buat akun login email lalu tautkan ke karyawan. Peran
 * bawaan Karyawan (`staff`); peran lain hanya dikirim pemanggil yang sudah
 * memastikan izin `user.manage` (EmployeeAccountController).
 */
final class CreateEmployeeAccount
{
    public function __construct(private readonly SaveUser $users, private readonly LinkEmployeeAccount $link) {}

    /**
     * @param  array{email: string, phone: string|null, password: string, role?: string}  $data
     */
    public function handle(Employee $employee, array $data, User $by): User
    {
        return DB::transaction(function () use ($employee, $data, $by): User {
            if (Employee::query()->lockForUpdate()->findOrFail($employee->id)->user_id !== null) {
                throw ValidationException::withMessages(['email' => __('Karyawan ini sudah punya akun. Lepas dulu bila ingin mengganti.')]);
            }

            $user = $this->users->handle(null, [
                'name' => $employee->name,
                'email' => $data['email'],
                'phone' => $data['phone'],
                'role' => $data['role'] ?? Permissions::STAFF_ROLE,
                'password' => $data['password'],
            ], $by);
            $this->link->handle($employee, $user, $by);

            return $user;
        });
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Controllers\Employees;

use App\Actions\Attendance\CreateEmployeeAccount;
use App\Actions\Attendance\LinkEmployeeAccount;
use App\Authorization\Permissions;
use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;

/**
 * Akun login karyawan dari halaman Karyawan (BR-128). Menautkan, melepas, dan
 * membuat akun boleh untuk `attendance.manage` atau `user.manage`. Memilih peran
 * selain Karyawan hanya untuk `user.manage`.
 */
class EmployeeAccountController extends Controller
{
    public function link(Request $request, Employee $employee, LinkEmployeeAccount $action): RedirectResponse
    {
        $by = $this->authorizeAccounts($request);
        $data = $request->validate(['user_id' => ['required', 'integer', Rule::exists('users', 'id')]], [], ['user_id' => 'akun']);
        $action->handle($employee, User::query()->findOrFail((int) $data['user_id']), $by);

        return $this->toast(__('Akun ditautkan ke :name.', ['name' => $employee->name]));
    }

    public function unlink(Request $request, Employee $employee, LinkEmployeeAccount $action): RedirectResponse
    {
        $by = $this->authorizeAccounts($request);
        $action->handle($employee, null, $by);

        return $this->toast(__('Akun dilepas dari :name. Akunnya tetap ada di Kelola User.', ['name' => $employee->name]), 'info');
    }

    public function create(Request $request, Employee $employee, CreateEmployeeAccount $action): RedirectResponse
    {
        $by = $this->authorizeAccounts($request);
        $action->handle($employee, self::validatedAccount($request, $by), $by);

        return $this->toast(__('Akun login untuk :name dibuat.', ['name' => $employee->name]));
    }

    /**
     * Isian akun baru. Tanpa `user.manage`, peran selalu Karyawan.
     *
     * @return array{username: string, email: string|null, phone: string|null, password: string|null, role: string}
     */
    public static function validatedAccount(Request $request, User $by, string $prefix = ''): array
    {
        $canPickRole = $by->can('user.manage');
        $key = $prefix === '' ? 'username' : rtrim($prefix, '.').'.username';
        $input = $request->all();
        data_set($input, $key, mb_strtolower(trim((string) data_get($input, $key))));
        $request->merge($input);
        $data = $request->validate([
            $prefix.'username' => ['required', 'string', 'regex:'.User::USERNAME_PATTERN, Rule::unique('users', 'username')],
            $prefix.'email' => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')],
            $prefix.'phone' => ['nullable', 'string', 'max:20'],
            $prefix.'password' => ['nullable', 'string', Password::defaults()],
            $prefix.'role' => $canPickRole
                ? ['nullable', Rule::exists('roles', 'name')]
                : ['nullable', Rule::in([Permissions::STAFF_ROLE])],
        ], [], [$prefix.'phone' => 'no. HP', $prefix.'role' => 'peran', $prefix.'username' => 'username', $prefix.'email' => 'email', $prefix.'password' => 'password']);

        $get = fn (string $key): mixed => data_get($data, $prefix === '' ? $key : rtrim($prefix, '.').'.'.$key);

        return [
            'username' => mb_strtolower((string) $get('username')),
            'email' => $get('email') ? mb_strtolower((string) $get('email')) : null,
            'phone' => $get('phone') ?: null,
            'password' => $get('password') ? (string) $get('password') : null,
            'role' => (string) ($get('role') ?: Permissions::STAFF_ROLE),
        ];
    }

    private function authorizeAccounts(Request $request): User
    {
        /** @var User $by */
        $by = $request->user();
        abort_unless($by->canAny(['attendance.manage', 'user.manage']), 403);

        return $by;
    }

    private function toast(string $message, string $type = 'success'): RedirectResponse
    {
        Inertia::flash('toast', ['type' => $type, 'message' => $message]);

        return back();
    }
}

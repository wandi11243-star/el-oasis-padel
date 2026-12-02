<?php

declare(strict_types=1);

namespace App\Http\Controllers\Employees;

use App\Actions\Attendance\CreateEmployeeAccount;
use App\Actions\Employees\DeleteEmployee;
use App\Actions\Employees\SaveEmployee;
use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\PayrollRun;
use App\Models\Role;
use App\Models\User;
use App\Services\Payroll\PayrollMetricsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class EmployeeController extends Controller
{
    public function index(Request $request, PayrollMetricsService $metrics): Response
    {
        /** @var User $user */
        $user = $request->user();
        // BR-128: data akun dan wajah hanya dikirim untuk izin yang boleh melihatnya.
        $seeAccounts = $user->canAny(['attendance.view', 'attendance.manage', 'user.manage']);
        $seeFaces = $user->canAny(['attendance.view', 'attendance.manage']);
        $manageAccounts = $user->canAny(['attendance.manage', 'user.manage']);
        $manageUsers = $user->can('user.manage');

        $employees = Employee::query()
            ->when($seeAccounts, fn ($q) => $q->with(['user.roles', 'activeFace']))
            ->orderByDesc('is_active')->orderBy('name')->get();
        $linked = Employee::query()->whereNotNull('user_id')->pluck('user_id')->all();

        return Inertia::render('employees/Index', [
            'employees' => $employees->map(fn (Employee $employee): array => [
                'id' => $employee->id, 'name' => $employee->name, 'position' => $employee->position,
                'monthly_salary' => $employee->monthly_salary, 'start_date' => $employee->start_date->toDateString(),
                'is_active' => $employee->is_active,
            ] + ($seeAccounts ? ['account' => $employee->user ? [
                'id' => $employee->user->id, 'name' => $employee->user->name, 'email' => $employee->user->email, 'username' => $employee->user->username,
                'phone' => $employee->user->phone, 'is_active' => $employee->user->is_active,
                'role' => $employee->user->primaryRole()?->name, 'role_label' => $employee->user->primaryRole()?->displayName(),
                'can_attend' => $employee->user->can('attendance.self'), 'can_team' => collect($employee->user->permissionNames())->diff(['attendance.self'])->isNotEmpty(),
                'is_self' => $employee->user->id === $user->id,
            ] : null] : []) + ($seeFaces ? ['face' => $employee->activeFace ? [
                'enrolled_at' => $employee->activeFace->created_at?->toIso8601String(), 'has_photo' => $employee->activeFace->photo_path !== null,
            ] : null] : [])),
            // Pilihan akun untuk ditautkan: akun yang belum tertaut ke karyawan lain.
            'accountOptions' => $manageAccounts ? User::query()->whereNotIn('id', $linked)->orderBy('name')->get()
                ->map(fn (User $u): array => ['id' => $u->id, 'label' => "{$u->name} · {$u->accountLabel()}".($u->is_active ? '' : ' (nonaktif)')]) : [],
            'roles' => $manageUsers ? Role::query()->orderByDesc('is_system')->orderBy('id')->get()
                ->map(fn (Role $r): array => ['value' => $r->name, 'label' => $r->displayName()]) : [],
            'summary' => $metrics->summary(),
            'payrollRuns' => PayrollRun::query()->with('postedBy')->orderByDesc('period')->get()->map(fn (PayrollRun $run): array => [
                'id' => $run->id, 'period' => $run->period, 'total_amount' => $run->total_amount,
                'employee_count' => $run->employee_count, 'details' => $run->details,
                'posted_by' => $run->postedBy?->name,
            ]),
            'defaults' => ['period' => today()->format('Y-m'), 'start_date' => today()->toDateString()],
            'can' => [
                'manage' => $user->can('employee.manage'),
                'runPayroll' => $user->can('payroll.run'),
                'seeAccounts' => $seeAccounts,
                'manageAccounts' => $manageAccounts,
                'manageUsers' => $manageUsers,
                'manageFaces' => $user->can('attendance.manage'),
            ],
        ]);
    }

    public function store(Request $request, SaveEmployee $action, CreateEmployeeAccount $accounts): RedirectResponse
    {
        /** @var User $by */
        $by = $request->user();

        // BR-128: tambah karyawan sekaligus akun login (opsional).
        $account = null;
        if ($request->boolean('create_account')) {
            abort_unless($by->canAny(['attendance.manage', 'user.manage']), 403);
            $account = EmployeeAccountController::validatedAccount($request, $by, 'account.');
        }

        DB::transaction(function () use ($request, $action, $accounts, $account, $by): void {
            $employee = $action->handle(null, $request->only(['name', 'position', 'monthly_salary', 'start_date', 'is_active']), $by);
            if ($account !== null) {
                $accounts->handle($employee, $account, $by);
            }
        });

        return $this->toast($account ? 'Karyawan dan akun loginnya ditambahkan.' : 'Karyawan ditambahkan.');
    }

    public function update(Request $request, Employee $employee, SaveEmployee $action): RedirectResponse
    {
        /** @var User $by */
        $by = $request->user();
        $action->handle($employee, $request->only(['name', 'position', 'monthly_salary', 'start_date', 'is_active']), $by);

        return $this->toast('Karyawan diperbarui.');
    }

    public function destroy(Request $request, Employee $employee, DeleteEmployee $action): RedirectResponse
    {
        /** @var User $by */
        $by = $request->user();
        $action->handle($employee, $by);

        return $this->toast('Karyawan dihapus. Riwayat gaji tetap tersimpan.');
    }

    private function toast(string $message): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return back();
    }
}

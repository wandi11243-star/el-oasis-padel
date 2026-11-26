<?php

declare(strict_types=1);

namespace App\Http\Controllers\Employees;

use App\Actions\Employees\DeleteEmployee;
use App\Actions\Employees\SaveEmployee;
use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\PayrollRun;
use App\Models\User;
use App\Services\Payroll\PayrollMetricsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class EmployeeController extends Controller
{
    public function index(Request $request, PayrollMetricsService $metrics): Response
    {
        return Inertia::render('employees/Index', [
            'employees' => Employee::query()->orderBy('name')->get()->map(fn (Employee $employee): array => [
                'id' => $employee->id, 'name' => $employee->name, 'position' => $employee->position,
                'monthly_salary' => $employee->monthly_salary, 'start_date' => $employee->start_date->toDateString(),
                'is_active' => $employee->is_active,
            ]),
            'summary' => $metrics->summary(),
            'payrollRuns' => PayrollRun::query()->with('postedBy')->latest()->orderByDesc('id')->get()->map(fn (PayrollRun $run): array => [
                'id' => $run->id, 'period' => $run->period, 'total_amount' => $run->total_amount,
                'employee_count' => $run->employee_count, 'details' => $run->details,
                'posted_by' => $run->postedBy?->name,
                'posted_on' => $run->created_at?->toDateString(),
            ]),
            'defaults' => ['period' => today()->format('Y-m'), 'start_date' => today()->toDateString()],
            'can' => ['manage' => (bool) $request->user()?->can('employee.manage'),
                'runPayroll' => (bool) $request->user()?->can('payroll.run')],
        ]);
    }

    public function store(Request $request, SaveEmployee $action): RedirectResponse
    {
        /** @var User $by */
        $by = $request->user();
        $action->handle(null, $request->only(['name', 'position', 'monthly_salary', 'start_date', 'is_active']), $by);

        return $this->toast('Karyawan ditambahkan.');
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

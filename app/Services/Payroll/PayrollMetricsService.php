<?php

declare(strict_types=1);

namespace App\Services\Payroll;

use App\Models\Employee;

final class PayrollMetricsService
{
    /** @return array{active_count: int, total_salary: int} */
    public function summary(): array
    {
        return ['active_count' => Employee::query()->active()->count(),
            'total_salary' => (int) Employee::query()->active()->sum('monthly_salary')];
    }
}

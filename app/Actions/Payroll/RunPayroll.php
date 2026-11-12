<?php

declare(strict_types=1);

namespace App\Actions\Payroll;

use App\Models\Employee;
use App\Models\PayrollRun;
use App\Models\TransactionCategory;
use App\Models\User;
use App\Services\Dashboard\PeriodResolver;
use App\Services\Finance\FinancePostingService;
use App\Services\Finance\PostingEntry;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

final class RunPayroll
{
    public function __construct(private readonly FinancePostingService $poster) {}

    public function handle(string $period, User $by): PayrollRun
    {
        Validator::make(['period' => $period], ['period' => ['required', 'date_format:Y-m']], [], ['period' => 'periode gaji'])->validate();

        try {
            return DB::transaction(function () use ($period, $by): PayrollRun {
                if (PayrollRun::query()->where('period', $period)->exists()) {
                    throw $this->alreadyPosted();
                }

                $employees = Employee::query()->active()->orderBy('id')->get();
                $total = (int) $employees->sum('monthly_salary');
                if ($total === 0) {
                    throw ValidationException::withMessages(['period' => __('Total gaji karyawan aktif masih nol. Tidak ada gaji yang dapat dicatat.')]);
                }

                $run = PayrollRun::query()->create([
                    'period' => $period, 'total_amount' => $total, 'employee_count' => $employees->count(),
                    'details' => $employees->map(fn (Employee $employee): array => [
                        'employee_id' => $employee->id, 'name' => $employee->name, 'salary' => $employee->monthly_salary,
                    ])->all(),
                    'posted_by' => $by->id,
                ]);
                $month = CarbonImmutable::parse($period.'-01');
                $description = sprintf('Gaji bulan %s %d (%d karyawan)', PeriodResolver::shortMonth($month->month), $month->year, $run->employee_count);
                $this->poster->sync($run, [PostingEntry::expense(TransactionCategory::SALARY, today(), $description, $total)]);
                activity('payroll')->performedOn($run)->causedBy($by)->event('posted')
                    ->withProperties(['period' => $period, 'total_amount' => $total, 'employee_count' => $run->employee_count])
                    ->log($description);

                return $run;
            });
        } catch (UniqueConstraintViolationException) {
            // Dua request bisa lolos exists(); indeks unik menjadi penjaga terakhir.
            throw $this->alreadyPosted();
        }
    }

    private function alreadyPosted(): ValidationException
    {
        return ValidationException::withMessages(['period' => __('Gaji periode ini sudah dicatat. Posting ganda tidak diperbolehkan.')]);
    }
}

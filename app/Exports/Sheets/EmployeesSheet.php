<?php

declare(strict_types=1);

namespace App\Exports\Sheets;

use App\Models\Employee;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithMapping;

/** @implements WithMapping<Employee> */
final class EmployeesSheet extends ReportSheet implements FromQuery, WithMapping
{
    public function title(): string
    {
        return 'Karyawan';
    }

    /** @return list<string> */
    public function headings(): array
    {
        return ['Nama', 'Posisi', 'Gaji Bulanan (Rp)', 'Mulai', 'Status Saat Ini'];
    }

    /** @return Builder<Employee> */
    public function query(): Builder
    {
        return Employee::query()->where('start_date', '<=', $this->to)->orderBy('id');
    }

    /** @param Employee $row
     * @return list<int|string|null>
     */
    public function map(mixed $row): array
    {
        return [$row->name, $row->position, $row->monthly_salary, $row->start_date->toDateString(), $row->is_active ? 'Aktif' : 'Nonaktif'];
    }
}

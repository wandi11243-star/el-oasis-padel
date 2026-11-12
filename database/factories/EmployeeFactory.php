<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Employee;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Employee> */
class EmployeeFactory extends Factory
{
    public function definition(): array
    {
        return ['name' => fake()->name(), 'position' => 'Staf Operasional',
            'monthly_salary' => 3500000, 'start_date' => '2026-06-01', 'is_active' => true];
    }
}

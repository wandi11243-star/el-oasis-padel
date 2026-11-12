<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\PayrollRun;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<PayrollRun> */
class PayrollRunFactory extends Factory
{
    public function definition(): array
    {
        return ['period' => '2026-11', 'total_amount' => 3500000, 'employee_count' => 1,
            'details' => [['employee_id' => 1, 'name' => 'Staf Contoh', 'salary' => 3500000]],
            'posted_by' => User::factory()];
    }
}

<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Shift;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Shift> */
class ShiftFactory extends Factory
{
    public function definition(): array
    {
        return ['name' => 'Pagi', 'start_time' => '07:00:00', 'end_time' => '15:00:00', 'color' => '#17a2b8', 'is_active' => true];
    }
}

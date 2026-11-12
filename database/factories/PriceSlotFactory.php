<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\PriceSlot;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PriceSlot>
 */
class PriceSlotFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => 'Slot',
            'start_hour' => 6,
            'end_hour' => 23,
            'weekday_price' => 150000,
            'weekend_price' => 200000,
        ];
    }
}

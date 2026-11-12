<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\EventStatus;
use App\Enums\EventType;
use App\Models\ClubEvent;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ClubEvent>
 */
class ClubEventFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => 'El Oasis Open '.fake()->numberBetween(1, 9),
            'type' => EventType::Tournament,
            'start_date' => '2026-12-05',
            'end_date' => '2026-12-06',
            'target_participants' => 24,
            'registration_fee' => 1500000,
            'registered_count' => 10,
            'budget' => 12000000,
            'actual_cost' => 0,
            'status' => EventStatus::RegistrationOpen,
        ];
    }
}

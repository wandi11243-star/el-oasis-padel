<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\CoachLevel;
use App\Models\Coach;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Coach>
 */
class CoachFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => 'Coach '.fake()->firstName(),
            'specialization' => 'Teknik dasar',
            'level' => CoachLevel::Beginner,
            'rate_per_hour' => 300000,
            'rate_per_participant_session' => null,
            'fee_per_hour' => 200000,
            'is_active' => true,
        ];
    }
}

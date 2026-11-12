<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\CoachSessionStatus;
use App\Models\Coach;
use App\Models\CoachSession;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * HANYA untuk data tampilan. Test aturan bisnis pakai App\Actions\Coaching\SaveCoachSession.
 *
 * @extends Factory<CoachSession>
 */
class CoachSessionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'date' => now()->toDateString(),
            'start_hour' => 16,
            'duration_minutes' => 60,
            'coach_id' => Coach::factory(),
            'customer_name' => fake()->firstName(),
            'status' => CoachSessionStatus::Scheduled,
            'rate_snapshot' => 300000,
            'fee_snapshot' => 200000,
            'booking_managed' => false,
            'participant_count' => 1,
            'participant_rate_snapshot' => null,
        ];
    }
}

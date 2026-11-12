<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Court;
use App\Models\CourtBlock;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<CourtBlock> */
class CourtBlockFactory extends Factory
{
    public function definition(): array
    {
        return ['court_id' => Court::factory(), 'date' => '2026-11-11',
            'start_hour' => 10, 'end_hour' => 12, 'reason' => 'Perawatan lapangan'];
    }
}

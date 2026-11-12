<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\PartnershipStatus;
use App\Enums\PartnershipType;
use App\Models\Partnership;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Partnership>
 */
class PartnershipFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => 'Court Branding '.fake()->company(),
            'type' => PartnershipType::BrandCollab,
            'partner_name' => fake()->company(),
            'start_date' => '2026-11-01',
            'end_date' => '2027-04-30',
            'contract_value' => 60000000,
            'cost' => 5000000,
            'status' => PartnershipStatus::Active,
        ];
    }
}

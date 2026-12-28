<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Member;
use App\Models\MembershipPeriod;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<MembershipPeriod> */
class MembershipPeriodFactory extends Factory
{
    public function definition(): array
    {
        return ['member_id' => Member::factory(), 'period_start' => today(),
            'period_end' => today()->addMonthNoOverflow(), 'amount' => 2275000, 'hours' => 10, 'discount_percent' => 30,
            'kind' => 'registration', 'is_paid' => false];
    }
}

<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Customer;
use App\Models\Member;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Member> */
class MemberFactory extends Factory
{
    public function definition(): array
    {
        return ['customer_id' => Customer::factory(), 'monthly_fee' => 1500000,
            'start_date' => today(), 'end_date' => today()->addMonthNoOverflow()];
    }
}

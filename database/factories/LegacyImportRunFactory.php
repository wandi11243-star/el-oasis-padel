<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\LegacyImportRun;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<LegacyImportRun> */
class LegacyImportRunFactory extends Factory
{
    public function definition(): array
    {
        return ['source' => 'prototype', 'sha256' => hash('sha256', 'fixture'), 'user_id' => User::factory(), 'summary' => []];
    }
}

<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\TransactionType;
use App\Models\TransactionCategory;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<TransactionCategory>
 */
class TransactionCategoryFactory extends Factory
{
    public function definition(): array
    {
        $name = 'kategori '.fake()->unique()->lexify('????');

        return [
            'name' => ucfirst($name),
            'slug' => Str::slug($name, '_'),
            'type' => TransactionType::Income,
            'is_system' => false,
            'sort_order' => 99,
        ];
    }
}

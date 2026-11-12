<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\TransactionType;
use App\Models\Transaction;
use App\Models\TransactionCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Transaksi MANUAL (tanpa source). Transaksi otomatis dibuat lewat FinancePostingService.
 *
 * @extends Factory<Transaction>
 */
class TransactionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'type' => TransactionType::Income,
            'date' => now()->toDateString(),
            'category_id' => fn () => TransactionCategory::idFor(TransactionCategory::FNB),
            'description' => 'Penjualan kiosk',
            'amount' => 500000,
        ];
    }

    public function expense(string $slug = 'utilities'): static
    {
        return $this->state(fn () => [
            'type' => TransactionType::Expense,
            'category_id' => TransactionCategory::idFor($slug),
            'description' => 'Biaya operasional',
        ]);
    }
}

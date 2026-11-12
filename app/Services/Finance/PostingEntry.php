<?php

declare(strict_types=1);

namespace App\Services\Finance;

use App\Enums\TransactionType;
use Carbon\CarbonInterface;

/**
 * Satu baris yang akan ditulis ke buku besar oleh FinancePostingService.
 */
final readonly class PostingEntry
{
    public function __construct(
        public TransactionType $type,
        public string $categorySlug,
        public CarbonInterface $date,
        public string $description,
        public int $amount,
    ) {}

    public static function income(string $categorySlug, CarbonInterface $date, string $description, int $amount): self
    {
        return new self(TransactionType::Income, $categorySlug, $date, $description, $amount);
    }

    public static function expense(string $categorySlug, CarbonInterface $date, string $description, int $amount): self
    {
        return new self(TransactionType::Expense, $categorySlug, $date, $description, $amount);
    }
}

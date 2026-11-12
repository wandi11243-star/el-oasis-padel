<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum TransactionType: string
{
    use HasOptions;

    case Income = 'income';
    case Expense = 'expense';

    public function label(): string
    {
        return match ($this) {
            self::Income => 'Pendapatan',
            self::Expense => 'Pengeluaran',
        };
    }

    public function color(): BadgeColor
    {
        return match ($this) {
            self::Income => BadgeColor::Success,
            self::Expense => BadgeColor::Danger,
        };
    }
}

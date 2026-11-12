<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum PaymentMethod: string
{
    use HasOptions;

    case Cash = 'cash';
    case Transfer = 'transfer';
    case Qris = 'qris';
    case Ayo = 'ayo';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Cash => 'Tunai',
            self::Transfer => 'Transfer',
            self::Qris => 'QRIS',
            self::Ayo => 'Ayo',
            self::Other => 'Lainnya',
        };
    }

    public function color(): BadgeColor
    {
        return match ($this) {
            self::Cash => BadgeColor::Muted,
            self::Transfer => BadgeColor::Info,
            self::Qris => BadgeColor::Info,
            self::Ayo => BadgeColor::Info,
            self::Other => BadgeColor::Muted,
        };
    }
}

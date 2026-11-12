<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum PaymentKind: string
{
    use HasOptions;

    case Payment = 'payment';
    case Refund = 'refund';

    public function label(): string
    {
        return match ($this) {
            self::Payment => 'Pembayaran',
            self::Refund => 'Pengembalian',
        };
    }

    public function color(): BadgeColor
    {
        return match ($this) {
            self::Payment => BadgeColor::Success,
            self::Refund => BadgeColor::Danger,
        };
    }
}

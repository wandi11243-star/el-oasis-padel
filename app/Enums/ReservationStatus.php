<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum ReservationStatus: string
{
    use HasOptions;

    case DownPayment = 'down_payment';
    case Paid = 'paid';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::DownPayment => 'DP',
            self::Paid => 'Lunas',
            self::Cancelled => 'Batal',
        };
    }

    public function color(): BadgeColor
    {
        return match ($this) {
            self::DownPayment => BadgeColor::Warning,
            self::Paid => BadgeColor::Success,
            self::Cancelled => BadgeColor::Danger,
        };
    }
}

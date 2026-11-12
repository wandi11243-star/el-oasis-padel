<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum RevenueRecognition: string
{
    use HasOptions;

    case Full = 'full';
    case Paid = 'paid';

    public function label(): string
    {
        return match ($this) {
            self::Full => 'Penuh saat tanggal main',
            self::Paid => 'Sebesar yang dibayar',
        };
    }

    public function color(): BadgeColor
    {
        return match ($this) {
            self::Full => BadgeColor::Info,
            self::Paid => BadgeColor::Info,
        };
    }
}

<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum CoachSessionStatus: string
{
    use HasOptions;

    case Scheduled = 'scheduled';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Scheduled => 'Terjadwal',
            self::Completed => 'Selesai',
            self::Cancelled => 'Batal',
        };
    }

    public function color(): BadgeColor
    {
        return match ($this) {
            self::Scheduled => BadgeColor::Warning,
            self::Completed => BadgeColor::Success,
            self::Cancelled => BadgeColor::Danger,
        };
    }
}

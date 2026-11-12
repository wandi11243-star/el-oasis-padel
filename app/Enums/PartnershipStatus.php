<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum PartnershipStatus: string
{
    use HasOptions;

    case Draft = 'draft';
    case Active = 'active';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Active => 'Aktif',
            self::Completed => 'Selesai',
            self::Cancelled => 'Batal',
        };
    }

    public function color(): BadgeColor
    {
        return match ($this) {
            self::Draft => BadgeColor::Muted,
            self::Active => BadgeColor::Success,
            self::Completed => BadgeColor::Success,
            self::Cancelled => BadgeColor::Danger,
        };
    }
}

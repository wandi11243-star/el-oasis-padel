<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum Attendance: string
{
    use HasOptions;

    case CheckedIn = 'checked_in';
    case NoShow = 'no_show';

    public function label(): string
    {
        return match ($this) {
            self::CheckedIn => 'Hadir',
            self::NoShow => 'Tidak Hadir',
        };
    }

    public function color(): BadgeColor
    {
        return match ($this) {
            self::CheckedIn => BadgeColor::Success,
            self::NoShow => BadgeColor::Danger,
        };
    }
}

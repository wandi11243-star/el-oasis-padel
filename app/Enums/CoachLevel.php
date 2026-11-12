<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum CoachLevel: string
{
    use HasOptions;

    case Beginner = 'beginner';
    case Intermediate = 'intermediate';
    case Advanced = 'advanced';
    case All = 'all';

    public function label(): string
    {
        return match ($this) {
            self::Beginner => 'Beginner',
            self::Intermediate => 'Intermediate',
            self::Advanced => 'Advanced',
            self::All => 'Semua Level',
        };
    }

    public function color(): BadgeColor
    {
        return match ($this) {
            self::Beginner => BadgeColor::Info,
            self::Intermediate => BadgeColor::Info,
            self::Advanced => BadgeColor::Info,
            self::All => BadgeColor::Info,
        };
    }
}

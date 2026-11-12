<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum EventStatus: string
{
    use HasOptions;

    case Planned = 'planned';
    case RegistrationOpen = 'registration_open';
    case Ongoing = 'ongoing';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Planned => 'Direncanakan',
            self::RegistrationOpen => 'Buka Pendaftaran',
            self::Ongoing => 'Berlangsung',
            self::Completed => 'Selesai',
            self::Cancelled => 'Batal',
        };
    }

    public function color(): BadgeColor
    {
        return match ($this) {
            self::Planned => BadgeColor::Muted,
            self::RegistrationOpen => BadgeColor::Warning,
            self::Ongoing => BadgeColor::Info,
            self::Completed => BadgeColor::Success,
            self::Cancelled => BadgeColor::Danger,
        };
    }
}

<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum BookingSource: string
{
    use HasOptions;

    case AyoApp = 'ayo_app';
    case WhatsApp = 'whatsapp';
    case WalkIn = 'walk_in';
    case Instagram = 'instagram';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::AyoApp => 'Ayo App',
            self::WhatsApp => 'WhatsApp',
            self::WalkIn => 'Walk-in',
            self::Instagram => 'Instagram',
            self::Other => 'Lainnya',
        };
    }

    public function color(): BadgeColor
    {
        return match ($this) {
            self::AyoApp => BadgeColor::Info,
            self::WhatsApp => BadgeColor::Success,
            self::WalkIn => BadgeColor::Muted,
            self::Instagram => BadgeColor::Info,
            self::Other => BadgeColor::Muted,
        };
    }
}

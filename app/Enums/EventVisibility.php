<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/** Sifat event (BR-139): hanya Public yang boleh tampil di luar Team. */
enum EventVisibility: string
{
    use HasOptions;

    case Public = 'public';
    case Internal = 'internal';
    case Private = 'private';

    public function label(): string
    {
        return match ($this) {
            self::Public => 'Umum',
            self::Internal => 'Internal tim',
            self::Private => 'Private klien',
        };
    }

    public function color(): BadgeColor
    {
        return match ($this) {
            self::Public => BadgeColor::Muted,
            self::Internal => BadgeColor::Info,
            self::Private => BadgeColor::Warning,
        };
    }
}

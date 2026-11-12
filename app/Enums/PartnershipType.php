<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum PartnershipType: string
{
    use HasOptions;

    case DiscountPromo = 'discount_promo';
    case BrandCollab = 'brand_collab';
    case Sponsorship = 'sponsorship';
    case Endorsement = 'endorsement';
    case MediaPartner = 'media_partner';
    case Community = 'community';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::DiscountPromo => 'Promo Diskon',
            self::BrandCollab => 'Kolaborasi Brand',
            self::Sponsorship => 'Sponsorship',
            self::Endorsement => 'Endorse Pemain/Tim',
            self::MediaPartner => 'Media Partner',
            self::Community => 'Program Komunitas',
            self::Other => 'Lainnya',
        };
    }

    public function color(): BadgeColor
    {
        return match ($this) {
            self::DiscountPromo => BadgeColor::Info,
            self::BrandCollab => BadgeColor::Info,
            self::Sponsorship => BadgeColor::Info,
            self::Endorsement => BadgeColor::Info,
            self::MediaPartner => BadgeColor::Info,
            self::Community => BadgeColor::Info,
            self::Other => BadgeColor::Muted,
        };
    }
}

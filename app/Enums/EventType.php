<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum EventType: string
{
    use HasOptions;

    case Tournament = 'tournament';
    case Competition = 'competition';
    case FunGames = 'fun_games';
    case CoachingClinic = 'coaching_clinic';
    case CommunityDay = 'community_day';
    case Meeting = 'meeting';
    case Training = 'training';
    case Gathering = 'gathering';
    case Maintenance = 'maintenance';
    case Corporate = 'corporate';
    case Birthday = 'birthday';
    case VenueRental = 'venue_rental';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Tournament => 'Turnamen',
            self::Competition => 'Kompetisi',
            self::FunGames => 'Fun Games',
            self::CoachingClinic => 'Coaching Clinic',
            self::CommunityDay => 'Community Day',
            self::Meeting => 'Rapat',
            self::Training => 'Training Tim',
            self::Gathering => 'Gathering',
            self::Maintenance => 'Perawatan Lapangan',
            self::Corporate => 'Acara Perusahaan',
            self::Birthday => 'Ulang Tahun',
            self::VenueRental => 'Sewa Penuh',
            self::Other => 'Lainnya',
        };
    }

    public function color(): BadgeColor
    {
        return match ($this) {
            self::Tournament => BadgeColor::Info,
            self::Competition => BadgeColor::Info,
            self::FunGames => BadgeColor::Info,
            self::CoachingClinic => BadgeColor::Info,
            self::CommunityDay,
            self::Meeting,
            self::Training,
            self::Gathering,
            self::Maintenance,
            self::Corporate,
            self::Birthday,
            self::VenueRental => BadgeColor::Info,
            self::Other => BadgeColor::Muted,
        };
    }
}

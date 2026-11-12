<?php

declare(strict_types=1);

namespace App\Services\Coaching;

use Brick\Math\BigInteger;
use Brick\Math\RoundingMode;

final class CoachPricingService
{
    public static function perParticipantSession(int $rate, int $participants): int
    {
        return BigInteger::of($rate)->multipliedBy($participants)->toInt();
    }

    public static function perHour(int $rate, int $minutes): int
    {
        return BigInteger::of($rate)->multipliedBy($minutes)->dividedBy(60, RoundingMode::HalfUp)->toInt();
    }
}

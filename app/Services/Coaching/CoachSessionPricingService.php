<?php

declare(strict_types=1);

namespace App\Services\Coaching;

use App\Models\Coach;
use App\Models\CoachSession;
use Illuminate\Validation\ValidationException;

final class CoachSessionPricingService
{
    /** @return array{pay: int, fee: int, margin: int} */
    public function quote(int $coachId, int $minutes, ?int $sessionId): array
    {
        $session = $sessionId === null ? null : CoachSession::query()->findOrFail($sessionId);
        if ($session?->booking_managed) {
            return $this->amounts($session);
        }
        $coach = Coach::query()->findOrFail($coachId);
        $sameCoach = $session !== null && $session->coach_id === $coachId;
        if (! $sameCoach && ! $coach->is_active) {
            throw ValidationException::withMessages(['coach_id' => __('Coach tidak aktif.')]);
        }
        $snapshot = new CoachSession([
            'duration_minutes' => $minutes,
            'rate_snapshot' => $sameCoach ? $session->rate_snapshot : $coach->rate_per_hour,
            'fee_snapshot' => $sameCoach ? $session->fee_snapshot : $coach->fee_per_hour,
        ]);

        return $this->amounts($snapshot);
    }

    /** @return array{pay: int, fee: int, margin: int} */
    public function amounts(CoachSession $session): array
    {
        $pay = $session->customerAmount();
        $fee = $session->coachFee();

        return ['pay' => $pay, 'fee' => $fee, 'margin' => $pay - $fee];
    }
}

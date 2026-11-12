<?php

declare(strict_types=1);

namespace App\Services\Coaching;

use App\Enums\CoachSessionStatus;
use App\Models\Coach;
use App\Models\CoachSession;
use Carbon\CarbonImmutable;

final class CoachAvailabilityService
{
    /** @param list<int> $ids */
    public function lock(array $ids): void
    {
        Coach::query()->whereKey(array_unique($ids))->orderBy('id')->lockForUpdate()->get(['id']);
    }

    public function hasConflict(int $coachId, CarbonImmutable $date, int $startHour, int $minutes, ?int $exceptId = null): bool
    {
        return CoachSession::query()->where('coach_id', $coachId)->whereDate('date', $date->toDateString())
            ->where('status', '!=', CoachSessionStatus::Cancelled)
            ->when($exceptId, fn ($query, $id) => $query->whereKeyNot($id))
            ->whereRaw('start_hour * 60 < ?', [$startHour * 60 + $minutes])
            ->whereRaw('start_hour * 60 + duration_minutes > ?', [$startHour * 60])
            ->lockForUpdate()->first(['id']) !== null;
    }
}

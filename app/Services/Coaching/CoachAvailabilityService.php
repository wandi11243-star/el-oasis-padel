<?php

declare(strict_types=1);

namespace App\Services\Coaching;

use App\Enums\CoachSessionStatus;
use App\Models\AcademySession;
use App\Models\Coach;
use App\Models\CoachSession;
use App\Models\User;
use Carbon\CarbonImmutable;

final class CoachAvailabilityService
{
    /** @param list<int> $ids */
    public function lock(array $ids): void
    {
        $userIds = Coach::query()->whereKey(array_unique($ids))->whereNotNull('user_id')->pluck('user_id');
        User::query()->whereIn('id', $userIds)->orderBy('id')->lockForUpdate()->get(['id']);
        Coach::query()->whereKey(array_unique($ids))->orderBy('id')->lockForUpdate()->get(['id']);
    }

    public function hasConflict(int $coachId, CarbonImmutable $date, int $startHour, int $minutes, ?int $exceptId = null): bool
    {
        $teamConflict = CoachSession::query()->where('coach_id', $coachId)->whereDate('date', $date->toDateString())
            ->where('status', '!=', CoachSessionStatus::Cancelled)
            ->when($exceptId, fn ($query, $id) => $query->whereKeyNot($id))
            ->whereRaw('start_hour * 60 < ?', [$startHour * 60 + $minutes])
            ->whereRaw('start_hour * 60 + duration_minutes > ?', [$startHour * 60])
            ->lockForUpdate()->first(['id']) !== null;
        if ($teamConflict) {
            return true;
        }
        $userId = Coach::query()->whereKey($coachId)->value('user_id');
        if (! $userId) {
            return false;
        }
        $academy = AcademySession::query()->join('academy_classes', 'academy_classes.id', '=', 'academy_sessions.class_id')
            ->where('academy_classes.coach_user_id', $userId)->whereDate('academy_sessions.date', $date->toDateString())
            ->where('academy_sessions.status', '!=', 'cancelled')->lockForUpdate()->get(['academy_sessions.start_time', 'academy_classes.duration_minutes']);
        foreach ($academy as $session) {
            [$hour, $minute] = array_map('intval', explode(':', (string) $session->getAttribute('start_time')));
            $start = $hour * 60 + $minute;
            if ($startHour * 60 < $start + (int) $session->getAttribute('duration_minutes') && $start < $startHour * 60 + $minutes) {
                return true;
            }
        }

        return false;
    }
}

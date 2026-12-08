<?php

declare(strict_types=1);

namespace App\Services\Coaching;

use App\Enums\CoachSessionStatus;
use App\Models\Coach;
use App\Models\CoachSession;
use App\Models\Member;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use stdClass;

/**
 * BR-136: analitik coach. Panggilan = sesi tidak batal (terjadwal + selesai).
 * Jam = durasi sesi tidak batal. Customer unik per customer_id; sesi tanpa
 * customer_id dikelompokkan menurut nama murid. Member = member aktif hari ini.
 */
final class CoachAnalyticsService
{
    /**
     * @param  Builder<CoachSession>  $sessions  sudah dibatasi izin, rentang, dan filter coach
     * @param  Collection<int, Coach>  $coaches
     * @return array{
     *     totals: array{calls: int, minutes: int, average_minutes: int, completed: int, scheduled: int, cancelled: int, customers: int, members: int, participants: int},
     *     coaches: list<array{
     *         id: int, name: string, level: string, is_active: bool, calls: int, minutes: int, average_minutes: int,
     *         completed: int, scheduled: int, cancelled: int, participants: int, customers_count: int, members_count: int,
     *         last_session: string|null,
     *         customers: list<array{customer_id: int|null, name: string, is_member: bool, calls: int, minutes: int, last_session: string}>
     *     }>
     * }
     */
    public function build(Builder $sessions, Collection $coaches): array
    {
        $rows = $sessions->toBase()->get(['coach_id', 'customer_id', 'customer_name', 'status', 'duration_minutes', 'date', 'participant_count']);
        $cancelled = CoachSessionStatus::Cancelled->value;
        $memberIds = Member::query()->active()
            ->whereIn('customer_id', $rows->pluck('customer_id')->filter()->unique()->values())
            ->pluck('customer_id')->flip();

        $key = fn (stdClass $row): string => $row->customer_id !== null
            ? 'c'.$row->customer_id
            : 'n'.mb_strtolower(trim((string) $row->customer_name));
        $isMember = fn (stdClass $row): bool => $row->customer_id !== null && $memberIds->has($row->customer_id);

        $perCoach = $rows->groupBy('coach_id');
        $list = [];
        foreach ($coaches as $coach) {
            $all = $perCoach->get($coach->id, collect());
            $live = $all->where('status', '!=', $cancelled);
            if (! $coach->is_active && $all->isEmpty()) {
                continue;
            }

            $customers = $live->groupBy($key)->map(function (Collection $group) use ($isMember): array {
                $first = $group->first();

                return [
                    'customer_id' => $first->customer_id !== null ? (int) $first->customer_id : null,
                    'name' => (string) $first->customer_name,
                    'is_member' => $isMember($first),
                    'calls' => $group->count(),
                    'minutes' => (int) $group->sum('duration_minutes'),
                    'last_session' => substr((string) $group->max('date'), 0, 10),
                ];
            })->sortBy([['calls', 'desc'], ['minutes', 'desc'], ['name', 'asc']])->values();

            $calls = $live->count();
            $minutes = (int) $live->sum('duration_minutes');
            $list[] = [
                'id' => $coach->id,
                'name' => $coach->name,
                'level' => $coach->level->value,
                'is_active' => $coach->is_active,
                'calls' => $calls,
                'minutes' => $minutes,
                'average_minutes' => $calls > 0 ? (int) round($minutes / $calls) : 0,
                'completed' => $live->where('status', CoachSessionStatus::Completed->value)->count(),
                'scheduled' => $live->where('status', CoachSessionStatus::Scheduled->value)->count(),
                'cancelled' => $all->count() - $calls,
                'participants' => (int) $live->sum('participant_count'),
                'customers_count' => $customers->count(),
                'members_count' => $customers->where('is_member', true)->count(),
                'last_session' => $live->isEmpty() ? null : substr((string) $live->max('date'), 0, 10),
                'customers' => array_values($customers->all()),
            ];
        }
        usort($list, fn (array $a, array $b): int => [$b['minutes'], $a['name']] <=> [$a['minutes'], $b['name']]);

        $live = $rows->where('status', '!=', $cancelled);
        $unique = $live->groupBy($key);
        $calls = $live->count();
        $minutes = (int) $live->sum('duration_minutes');

        return [
            'totals' => [
                'calls' => $calls,
                'minutes' => $minutes,
                'average_minutes' => $calls > 0 ? (int) round($minutes / $calls) : 0,
                'completed' => $live->where('status', CoachSessionStatus::Completed->value)->count(),
                'scheduled' => $live->where('status', CoachSessionStatus::Scheduled->value)->count(),
                'cancelled' => $rows->count() - $calls,
                'customers' => $unique->count(),
                'members' => $unique->filter(fn (Collection $group): bool => $isMember($group->first()))->count(),
                'participants' => (int) $live->sum('participant_count'),
            ],
            'coaches' => $list,
        ];
    }
}

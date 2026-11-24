<?php

declare(strict_types=1);

namespace App\Services\Communities;

use App\Models\Community;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use stdClass;

class CommunityAnalyticsService
{
    public const array DAYS = [1 => 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];

    /** @return list<array<string, mixed>> */
    public function report(?int $id = null, ?int $days = 90, ?CarbonImmutable $from = null, ?CarbonImmutable $through = null): array
    {
        $today = CarbonImmutable::today('Asia/Jakarta');
        $communities = Community::query()->when($id !== null, fn ($query) => $query->whereKey($id))->get();
        $plays = DB::table('community_plays')
            ->whereIn('community_id', $communities->modelKeys())
            ->where('played_on', '<=', $today->toDateString())
            ->orderBy('played_on')->get()->groupBy('community_id');

        return array_values($communities->map(
            fn (Community $community) => $this->summarize($community, $plays->get($community->getKey(), collect()), $today, $from ?? ($days === null ? null : $today->subDays($days - 1)), $through ?? $today),
        )->sortBy([
            ['count', 'desc'], ['total', 'desc'], ['name', 'asc'], ['id', 'asc'],
        ])->all());
    }

    /** @param Collection<int, stdClass> $history
     * @return array<string, mixed>
     */
    private function summarize(Community $community, Collection $history, CarbonImmutable $today, ?CarbonImmutable $from, CarbonImmutable $through): array
    {
        $start = $from?->toDateString();
        $end = $through->toDateString();
        $previousStart = $from?->subDays((int) $from->diffInDays($through) + 1)->toDateString();
        $recent = $history->filter(fn (stdClass $play) => ($start === null || $play->played_on >= $start) && $play->played_on <= $end);
        $previous = $start === null ? null : $history->filter(
            fn (stdClass $play) => $play->played_on >= $previousStart && $play->played_on < $start,
        )->count();

        $first = $history->first()->played_on ?? null;
        $last = $history->last()->played_on ?? null;
        $since = $last === null ? null : (int) CarbonImmutable::parse($last, 'Asia/Jakarta')->diffInDays($today);
        $gap = $history->count() < 2 ? null : CarbonImmutable::parse($first, 'Asia/Jakarta')
            ->diffInDays(CarbonImmutable::parse($last, 'Asia/Jakarta')) / ($history->count() - 1);
        $status = match (true) {
            $since === null => 'Belum pernah main',
            $since > config('community.inactive_days') => 'Lama tidak main',
            $gap !== null && $since > max(config('community.late_min_days'), $gap * config('community.late_gap_multiplier')) => 'Telat dari pola',
            $history->count() < config('community.routine_min_plays') => 'Baru',
            default => 'Rutin',
        };

        $weekdays = array_fill_keys(array_values(self::DAYS), 0);
        $slots = array_fill_keys(['Pagi', 'Siang', 'Sore', 'Malam'], 0);
        $matrix = array_fill_keys(array_values(self::DAYS), $slots);
        foreach ($recent as $play) {
            $day = self::DAYS[CarbonImmutable::parse($play->played_on, 'Asia/Jakarta')->dayOfWeekIso];
            $weekdays[$day]++;
            if ($play->start_hour === null) {
                continue;
            }
            $hour = (int) substr($play->start_hour, 0, 2);
            $slot = match (true) {
                $hour < 11 => 'Pagi',
                $hour < 15 => 'Siang',
                $hour < 18 => 'Sore',
                default => 'Malam',
            };
            $slots[$slot]++;
            $matrix[$day][$slot]++;
        }

        $favorite = static function (array $counts): array {
            $highest = $counts === [] ? 0 : max($counts);

            return $highest === 0 ? [] : array_keys(array_filter(
                $counts, static fn (int $total): bool => $total === $highest,
            ));
        };
        $series = [];
        $chartStart = $from ?? $through->startOfMonth()->subMonths(5);
        $format = match (true) {
            $from === null => 'Y-m',
            $chartStart->diffInDays($through) <= 40 => 'Y-m-d',
            $chartStart->diffInMonths($through) >= 24 => 'Y',
            default => 'Y-m',
        };
        $cursor = match ($format) {
            'Y' => $chartStart->startOfYear(),
            'Y-m' => $chartStart->startOfMonth(),
            default => $chartStart,
        };
        while ($cursor <= $through) {
            $series[$cursor->format($format)] = 0;
            $cursor = match ($format) {
                'Y' => $cursor->addYear(),
                'Y-m' => $cursor->addMonth(),
                default => $cursor->addDay(),
            };
        }
        $chartStartDate = $chartStart->toDateString();
        $keyLength = strlen($chartStart->format($format));
        foreach ($recent as $play) {
            if ($play->played_on >= $chartStartDate) {
                $series[substr($play->played_on, 0, $keyLength)]++;
            }
        }

        $bookerGroups = $history->filter(fn (stdClass $play) => trim((string) $play->booker_name) !== '')
            ->groupBy(fn (stdClass $play) => $play->booker_customer_id !== null
                ? 'id:'.$play->booker_customer_id
                : 'name:'.mb_strtolower(trim($play->booker_name)));
        $bookers = $bookerGroups->map(fn (Collection $group) => [
            'name' => trim($group->first()->booker_name),
            'count' => $group->count(),
            'share' => $group->count() / $history->count(),
        ])->sortByDesc('count')->values()->all();
        $promos = $recent->countBy(fn (stdClass $play) => $play->has_promo
            ? ($play->promo_label ?: 'Promo tanpa nama') : 'Tanpa promo')->sortDesc()->all();
        $historicalPromo = $history->where('has_promo', true)->count();
        $monthly = $first === null ? 0 : $history->count() / max(1, ((int) CarbonImmutable::parse($first, 'Asia/Jakarta')->diffInDays($today) + 1) / 30.4);
        $next = $gap === null ? null : CarbonImmutable::parse($last, 'Asia/Jakarta')->addDays((int) round($gap))->toDateString();

        $average = $recent->where('player_count', '>', 0)->avg('player_count');
        $count = $recent->count();

        return [
            'id' => $community->getKey(),
            'name' => $community->getAttribute('name'),
            'city' => $community->getAttribute('city'),
            'status' => $status,
            'count' => $count,
            'total' => $history->count(),
            'previous_count' => $previous,
            'trend' => $previous === null ? null : ($count <=> $previous),
            'first_play' => $first,
            'first_in_period' => $first !== null && ($start === null || $first >= $start) && $first <= $end,
            'last_play' => $last,
            'days_since' => $since,
            'average_gap' => $gap === null ? null : round($gap, 1),
            'favorite_days' => $favorite($weekdays),
            'favorite_slots' => $favorite($slots),
            'favorite_times' => $recent->filter(fn (stdClass $play) => $play->start_hour !== null)
                ->countBy(fn (stdClass $play) => substr($play->start_hour, 0, 5))->pipe(
                    fn (Collection $times) => $times->isEmpty() ? [] : $favorite($times->all()),
                ),
            'relationship_status' => $community->getAttribute('status'),
            'last_30_days' => $history->where('played_on', '>=', $today->subDays(29)->toDateString())->count(),
            'plays_per_month' => round($monthly, 1),
            'next_expected' => $next,
            'bookers' => $bookers,
            'top_booker' => $bookers[0]['name'] ?? null,
            'top_share' => $bookers[0]['share'] ?? 0,
            'promos' => $promos,
            'promo_share' => $count === 0 ? 0 : $recent->where('has_promo', true)->count() / $count,
            'historic_promo_share' => $history->isEmpty() ? 0 : $historicalPromo / $history->count(),
            'play_minutes' => $recent->sum('play_minutes'),
            'player_sum' => $recent->where('player_count', '>', 0)->sum('player_count'),
            'player_samples' => $recent->where('player_count', '>', 0)->count(),
            'average_players' => $average === null ? null : round($average, 1),
            'court_minutes' => $recent->sum('court_minutes'),
            'matrix' => $matrix,
            'weekdays' => $weekdays,
            'series' => $series,
            'routine_days' => array_values(array_intersect_key(self::DAYS, array_flip($community->getAttribute('routine_days') ?? []))),
            'routine_time' => $community->getAttribute('routine_time'),
            'usual_venues' => $community->getAttribute('usual_venues') ?? [],
        ];
    }
}

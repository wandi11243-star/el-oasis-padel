<?php

declare(strict_types=1);

namespace App\Services\Reservations;

use App\Enums\ReservationStatus;
use App\Models\CourtBlock;
use App\Models\Holiday;
use App\Models\Reservation;
use App\Services\Dashboard\MetricsService;
use App\Services\Dashboard\PeriodResolver;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

final class ScheduleService
{
    public function __construct(
        private readonly PeriodResolver $periods,
        private readonly MetricsService $metrics,
        private readonly ScheduleLiveService $live,
    ) {}

    /**
     * @return array{
     *     range: array<string, string>, days: list<array<string, mixed>>,
     *     reservations: Collection<int, Reservation>|LengthAwarePaginator<int, Reservation>,
     *     blocks: Collection<int, CourtBlock>, summary: array<string, int|float>,
     *     isWeekend: bool, today: string, live: array<string, mixed>
     * }
     */
    public function load(CarbonImmutable $date, string $type, string $view, bool $canFollowUp = false): array
    {
        $period = $this->periods->resolve($type, $date->toDateString(), null, null);
        $bounds = [$period->start->toDateString(), $period->end->toDateString()];
        $query = Reservation::query()->whereBetween('date', $bounds)
            ->where('status', '!=', ReservationStatus::Cancelled);
        $counts = (clone $query)->toBase()->selectRaw('date, COUNT(*) as aggregate')
            ->groupBy('date')->pluck('aggregate', 'date');
        $blocks = CourtBlock::query()->whereBetween('date', $bounds)
            ->orderBy('date')->orderBy('start_hour')->orderBy('court_id')->get();
        $blocksByDate = $blocks->groupBy(fn (CourtBlock $block): string => $block->date->toDateString());
        $query->with(['court', 'customer', 'coachSession.coach'])->orderBy('date')->orderBy('start_hour')->orderBy('court_id')->orderBy('reservations.id');

        $calendarStart = $type === 'monthly' ? $period->start->startOfWeek(CarbonImmutable::MONDAY) : $period->start;
        $calendarEnd = $type === 'monthly' ? $period->end->endOfWeek(CarbonImmutable::SUNDAY)->startOfDay() : $period->end;
        $holidays = Holiday::query()->whereBetween('date', [$calendarStart->toDateString(), $calendarEnd->toDateString()])
            ->get(['date'])->mapWithKeys(fn (Holiday $holiday): array => [$holiday->date->toDateString() => true]);
        $today = CarbonImmutable::today()->toDateString();
        $days = [];
        for ($day = $calendarStart; $day->lte($calendarEnd); $day = $day->addDay()) {
            $key = $day->toDateString();
            $days[] = [
                'date' => $key,
                'label' => $day->settings(['locale' => 'id'])->translatedFormat('l, j F Y'),
                'weekday_label' => $day->settings(['locale' => 'id'])->translatedFormat('D'),
                'day_number' => $day->day,
                'in_period' => $day->betweenIncluded($period->start, $period->end),
                'is_today' => $key === $today,
                'is_weekend' => $day->isWeekend() || $holidays->has($key),
                'bookings' => (int) $counts->get($key, 0),
                'blocks' => $blocksByDate->get($key)?->count() ?? 0,
            ];
        }

        $rows = $view === 'table' ? $query->paginate(25)->withQueryString() : $query->get();

        return [
            'live' => $this->live->snapshot($rows instanceof LengthAwarePaginator ? $rows->items() : $rows, $date, $canFollowUp),
            'range' => [
                'type' => $type, 'label' => $period->label,
                'start_date' => $bounds[0], 'end_date' => $bounds[1],
                'previous_date' => match ($type) {
                    'weekly' => $period->start->subWeek()->toDateString(),
                    'monthly' => $period->start->subMonthNoOverflow()->toDateString(),
                    default => $date->subDay()->toDateString(),
                },
                'next_date' => match ($type) {
                    'weekly' => $period->start->addWeek()->toDateString(),
                    'monthly' => $period->start->addMonthNoOverflow()->toDateString(),
                    default => $date->addDay()->toDateString(),
                },
            ],
            'days' => $days,
            'reservations' => $rows,
            'blocks' => $blocks,
            'summary' => $this->metrics->operations($period),
            'isWeekend' => $date->isWeekend() || $holidays->has($date->toDateString()),
            'today' => $today,
        ];
    }
}

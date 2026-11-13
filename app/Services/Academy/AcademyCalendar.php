<?php

declare(strict_types=1);

namespace App\Services\Academy;

use App\Models\AcademyAttendance;
use App\Models\AcademyClass;
use App\Models\AcademyEnrollment;
use App\Models\AcademySession;
use App\Models\AcademyStudent;
use App\Models\Court;
use App\Models\User;
use App\Services\Dashboard\PeriodResolver;
use App\Services\Events\EventCatalogue;
use App\Settings\ClubSettings;
use Carbon\CarbonImmutable;

final class AcademyCalendar
{
    private const array COLORS = ['blue', 'teal', 'purple', 'rose', 'lime', 'cyan'];

    public function __construct(private readonly PeriodResolver $periods, private readonly EventCatalogue $events, private readonly ClubSettings $hours) {}

    /** @return array<string, mixed> */
    public function for(User $by, string $date, string $view): array
    {
        $anchor = CarbonImmutable::parse($date)->startOfDay();
        $period = $this->periods->resolve($view, $date, null, null);
        $start = $view === 'monthly' ? $period->start->startOfWeek(CarbonImmutable::MONDAY) : $period->start;
        $end = $view === 'monthly' ? $period->end->endOfWeek(CarbonImmutable::SUNDAY) : $period->end;
        $viewAll = $by->canAny(['academy.view', 'academy.manage']);
        $teacher = $by->can('academy.teach');
        $student = AcademyStudent::query()->where('user_id', $by->id)->first();
        $enrollments = AcademyEnrollment::query()->where('student_id', $student->id ?? 0)->pluck('id');
        $ownClasses = AcademyEnrollment::query()->whereIn('id', $enrollments)->whereNotNull('class_id')->pluck('class_id');
        $classes = AcademyClass::query()->when(! $viewAll, fn ($q) => $teacher ? $q->where('coach_user_id', $by->id) : $q->whereIn('id', $ownClasses))->get();
        $guests = $teacher || $viewAll ? collect() : AcademyAttendance::query()->whereIn('enrollment_id', $enrollments)->where('is_makeup', true)->pluck('session_id');
        $sessions = AcademySession::query()->whereBetween('date', [$start->toDateString(), $end->toDateString()])
            ->where(fn ($q) => $q->whereIn('class_id', $classes->pluck('id'))->orWhereIn('id', $guests))
            ->orderBy('date')->orderBy('start_time')->orderBy('id')->get();
        $classDetails = AcademyClass::query()->whereIn('id', $classes->pluck('id')->merge($sessions->pluck('class_id'))->unique())->get()->keyBy('id');
        $courtNames = Court::query()->pluck('name', 'id');
        $legend = [];
        $entries = [];
        foreach ($sessions as $session) {
            $class = $classDetails->get($session->class_id);
            if (! $class) {
                continue;
            }
            $color = self::COLORS[($class->id - 1) % count(self::COLORS)];
            $legend['class-'.$class->id] = ['key' => 'class-'.$class->id, 'label' => $class->name, 'color' => $color];
            [$h, $m] = array_map('intval', explode(':', $session->start_time));
            $finish = $h * 60 + $m + $class->duration_minutes;
            $entries[] = [
                'key' => 'lesson-'.$session->id, 'kind' => 'lesson', 'title' => $session->theme,
                'subtitle' => $class->name.' · '.($courtNames->get($class->court_id) ?? 'Lapangan'),
                'start_date' => $session->date->toDateString(), 'end_date' => $session->date->toDateString(),
                'time_label' => $session->start_time.'–'.sprintf('%02d:%02d', intdiv($finish, 60), $finish % 60),
                'start_minute' => $h * 60 + $m, 'end_minute' => $finish, 'all_day' => false,
                'color' => $color, 'cancelled' => $session->status === 'cancelled',
                'status_label' => match ($session->status) {
                    'completed' => 'Selesai', 'cancelled' => 'Dibatalkan', default => 'Terjadwal'
                },
                'session_id' => $session->id, 'event_id' => null, 'tournament_id' => null,
            ];
        }
        $events = $this->events->visible($by)->whereDate('start_date', '<=', $end->toDateString())->whereDate('end_date', '>=', $start->toDateString())->orderBy('start_date')->get();
        foreach ($events as $event) {
            $isTournament = in_array($event->type->value, ['tournament', 'competition'], true);
            $color = $isTournament ? 'amber' : ($event->type->value === 'coaching_clinic' ? 'emerald' : 'pink');
            $legend['event-'.$event->type->value] = ['key' => 'event-'.$event->type->value, 'label' => $event->type->label(), 'color' => $color];
            $entries[] = [
                'key' => 'event-'.$event->id, 'kind' => $isTournament ? 'tournament' : 'event', 'title' => $event->name,
                'subtitle' => $event->type->label(), 'start_date' => $event->start_date->toDateString(), 'end_date' => $event->end_date->toDateString(),
                'time_label' => $event->academyTournament->start_time ?? 'Sepanjang hari', 'all_day' => true,
                'start_minute' => null, 'end_minute' => null, 'color' => $color, 'cancelled' => $event->status->value === 'cancelled', 'status_label' => $event->status->label(),
                'session_id' => null, 'event_id' => $event->id, 'tournament_id' => $event->academyTournament?->id,
            ];
        }
        $today = CarbonImmutable::today()->toDateString();
        $days = [];
        for ($day = $start; $day->lte($end); $day = $day->addDay()) {
            $key = $day->toDateString();
            $items = array_values(array_filter($entries, fn (array $entry): bool => $entry['start_date'] <= $key && $entry['end_date'] >= $key));
            // Assign lanes to overlapping lessons, including transitive overlap groups.
            $timed = array_values(array_filter($items, fn (array $entry): bool => ! $entry['all_day']));
            usort($timed, fn (array $a, array $b): int => $a['start_minute'] <=> $b['start_minute']);
            $group = [];
            $groupEnd = -1;
            $finishGroup = static function (array $group) use (&$items): void {
                if ($group === []) {
                    return;
                }
                $laneEnds = [];
                $placements = [];
                foreach ($group as $entry) {
                    $lane = 0;
                    while (isset($laneEnds[$lane]) && $laneEnds[$lane] > $entry['start_minute']) {
                        $lane++;
                    }
                    $laneEnds[$lane] = $entry['end_minute'];
                    $placements[$entry['key']] = $lane;
                }
                foreach ($items as &$item) {
                    if (isset($placements[$item['key']])) {
                        $item['lane'] = $placements[$item['key']];
                        $item['lanes'] = count($laneEnds);
                    }
                }
            };
            foreach ($timed as $entry) {
                if ($entry['start_minute'] >= $groupEnd && $group !== []) {
                    $finishGroup($group);
                    $group = [];
                    $groupEnd = -1;
                }
                $group[] = $entry;
                $groupEnd = max($groupEnd, $entry['end_minute']);
            }
            $finishGroup($group);
            $days[] = ['date' => $key, 'label' => $day->settings(['locale' => 'id'])->translatedFormat('l, j F Y'), 'weekday' => $day->settings(['locale' => 'id'])->translatedFormat('D'), 'number' => $day->day, 'is_today' => $key === $today, 'in_period' => $day->betweenIncluded($period->start, $period->end), 'entries' => $items];
        }

        return [
            'view' => $view, 'anchor_date' => $date, 'label' => $period->label,
            'previous_date' => match ($view) {
                'monthly' => $anchor->subMonthNoOverflow()->toDateString(), 'weekly' => $anchor->subWeek()->toDateString(), default => $anchor->subDay()->toDateString()
            },
            'next_date' => match ($view) {
                'monthly' => $anchor->addMonthNoOverflow()->toDateString(), 'weekly' => $anchor->addWeek()->toDateString(), default => $anchor->addDay()->toDateString()
            },
            'today' => $today, 'days' => $days, 'legend' => array_values($legend), 'open_hour' => $this->hours->open_hour, 'close_hour' => $this->hours->close_hour,
        ];
    }
}

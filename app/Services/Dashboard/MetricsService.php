<?php

declare(strict_types=1);

namespace App\Services\Dashboard;

use App\Enums\CoachSessionStatus;
use App\Enums\ReservationStatus;
use App\Enums\TransactionType;
use App\Models\ClubEvent;
use App\Models\CoachSession;
use App\Models\CourtBlock;
use App\Models\Member;
use App\Models\Partnership;
use App\Models\Reservation;
use App\Models\Transaction;
use App\Settings\ClubSettings;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Angka dashboard (docs/04 BR-52..BR-58). Semua uang dari buku besar
 * `transactions`; jam terjual dari reservasi non-batal.
 */
final class MetricsService
{
    public function __construct(private readonly ClubSettings $settings, private readonly CourtCapacityService $capacity) {}

    public function hasData(): bool
    {
        return Reservation::query()->exists() || Transaction::query()->exists() || Member::query()->exists()
            || CoachSession::query()->exists() || ClubEvent::query()->exists() || Partnership::query()->exists() || CourtBlock::query()->exists();
    }

    /**
     * @return array{revenue: int, expenses: int, profit: int, margin: float|null, target: int|null, target_pct: float|null}
     */
    public function financials(Period $period): array
    {
        $sums = Transaction::query()
            ->whereBetween('date', [$period->start->toDateString(), $period->end->toDateString()])
            ->groupBy('type')
            ->pluck(DB::raw('SUM(amount)'), 'type');

        $revenue = (int) ($sums[TransactionType::Income->value] ?? 0);
        $expenses = (int) ($sums[TransactionType::Expense->value] ?? 0);
        $profit = $revenue - $expenses;
        $target = $period->type === 'monthly' ? $this->settings->target_monthly_revenue : null; // BR-53

        return [
            'revenue' => $revenue,
            'expenses' => $expenses,
            'profit' => $profit,
            'margin' => $revenue > 0 ? round($profit / $revenue * 100, 1) : null,
            'target' => $target,
            'target_pct' => $target ? round($revenue / $target * 100, 1) : null,
        ];
    }

    /**
     * @return array{bookings: int, hours_sold: int, capacity_hours: int, occupancy: float, active_members: int, coach_sessions: int}
     */
    public function operations(Period $period): array
    {
        $row = Reservation::query()
            ->whereBetween('date', [$period->start->toDateString(), $period->end->toDateString()])
            ->where('status', '!=', ReservationStatus::Cancelled)
            ->toBase()
            ->selectRaw('COUNT(*) as bookings, COALESCE(SUM(duration_hours), 0) as hours')
            ->first();

        $hours = (int) ($row->hours ?? 0);
        $capacity = array_sum($this->capacity->daily($period->start, $period->end)); // BR-55

        return [
            'coach_sessions' => CoachSession::query()->where('status', '!=', CoachSessionStatus::Cancelled)
                ->whereBetween('date', [$period->start->toDateString(), $period->end->toDateString()])->count(),
            'active_members' => Member::query()->active()->count(),
            'bookings' => (int) ($row->bookings ?? 0),
            'hours_sold' => $hours,
            'capacity_hours' => $capacity,
            'occupancy' => $capacity > 0 ? round($hours / $capacity * 100, 1) : 0.0,
        ];
    }

    /**
     * BR-57/58: omset & profit per bucket (hari atau bulan).
     *
     * @return array{labels: list<string>, revenue: list<int>, profit: list<int>}
     */
    public function trend(Period $period): array
    {
        $rows = Transaction::query()
            ->whereBetween('date', [$period->start->toDateString(), $period->end->toDateString()])
            ->toBase()
            ->selectRaw('date, type, SUM(amount) as total')
            ->groupBy('date', 'type')
            ->get();

        $income = [];
        $expense = [];
        foreach ($rows as $r) {
            $key = $this->bucketKey(CarbonImmutable::parse((string) $r->date), $period);
            if ($r->type === TransactionType::Income->value) {
                $income[$key] = ($income[$key] ?? 0) + (int) $r->total;
            } else {
                $expense[$key] = ($expense[$key] ?? 0) + (int) $r->total;
            }
        }

        $labels = [];
        $revenue = [];
        $profit = [];
        foreach ($this->buckets($period) as [$key, $label]) {
            $labels[] = $label;
            $revenue[] = $income[$key] ?? 0;
            $profit[] = ($income[$key] ?? 0) - ($expense[$key] ?? 0);
        }

        return ['labels' => $labels, 'revenue' => $revenue, 'profit' => $profit];
    }

    /**
     * Okupansi % per bucket (BR-58).
     *
     * @return array{labels: list<string>, values: list<float>}
     */
    public function occupancyTrend(Period $period): array
    {
        $rows = Reservation::query()
            ->whereBetween('date', [$period->start->toDateString(), $period->end->toDateString()])
            ->where('status', '!=', ReservationStatus::Cancelled)
            ->toBase()
            ->selectRaw('date, SUM(duration_hours) as hours')
            ->groupBy('date')
            ->get();

        $hours = [];
        foreach ($rows as $r) {
            $key = $this->bucketKey(CarbonImmutable::parse((string) $r->date), $period);
            $hours[$key] = ($hours[$key] ?? 0) + (int) $r->hours;
        }

        $capacities = [];
        foreach ($this->capacity->daily($period->start, $period->end) as $date => $capacity) {
            $key = $this->bucketKey(CarbonImmutable::parse($date), $period);
            $capacities[$key] = ($capacities[$key] ?? 0) + $capacity;
        }
        $labels = [];
        $values = [];
        foreach ($this->buckets($period) as [$key, $label, $days]) {
            $capacity = $capacities[$key] ?? 0;
            $labels[] = $label;
            $values[] = $capacity > 0 ? round(($hours[$key] ?? 0) / $capacity * 100, 1) : 0.0;
        }

        return ['labels' => $labels, 'values' => $values];
    }

    private function bucketKey(CarbonImmutable $date, Period $period): string
    {
        return $period->bucketsByDay() ? $date->toDateString() : $date->format('Y-m');
    }

    /**
     * @return list<array{0: string, 1: string, 2: int}> [key, label, jumlah hari]
     */
    private function buckets(Period $period): array
    {
        $out = [];

        if ($period->bucketsByDay()) {
            for ($d = $period->start; $d->lte($period->end); $d = $d->addDay()) {
                $out[] = [$d->toDateString(), $d->day.'/'.$d->month, 1];
            }

            return $out;
        }

        for ($m = $period->start->startOfMonth(); $m->lte($period->end); $m = $m->addMonth()) {
            $out[] = [$m->format('Y-m'), PeriodResolver::shortMonth($m->month), $m->daysInMonth];
        }

        return $out;
    }
}

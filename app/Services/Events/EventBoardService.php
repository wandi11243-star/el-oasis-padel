<?php

declare(strict_types=1);

namespace App\Services\Events;

use App\Enums\EventStatus;
use App\Enums\EventVisibility;
use App\Models\ClubEvent;
use App\Models\Court;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

/**
 * Data halaman Event & Turnamen di Team (BR-117): baris kartu/tabel/rincian,
 * ringkasan, dan kisi kalender. Hanya membaca.
 */
final class EventBoardService
{
    /** @var array<int, string>|null */
    private ?array $courtNames = null;

    /**
     * Angka keuangan hanya ikut bila `$finance` benar; kuncinya tidak dikirim
     * sama sekali bila tidak. Nama dan nomor klien mengikuti `$contact` (BR-139).
     *
     * @return array<string, mixed>
     */
    public function row(ClubEvent $event, bool $finance, bool $entries, bool $contact = false): array
    {
        $courtIds = array_map('intval', $event->court_ids ?? []);
        $this->courtNames ??= Court::query()->pluck('name', 'id')->all();

        $row = [
            'id' => $event->id,
            'name' => $event->name,
            'type' => $event->type->value,
            'status' => $event->status->value,
            'audience' => $event->audience,
            'visibility' => $event->visibility->value,
            'start_date' => $event->start_date->toDateString(),
            'end_date' => $event->end_date->toDateString(),
            'court_ids' => $courtIds,
            'court_names' => array_values(array_filter(array_map(fn (int $id): ?string => $this->courtNames[$id] ?? null, $courtIds))),
            'start_hour' => $event->start_hour,
            'end_hour' => $event->end_hour,
            'target_participants' => $event->target_participants,
            'registered_count' => $event->registered_count,
            'registration_fee' => $event->registration_fee,
            'description' => $event->description,
            'poster_url' => $event->posterUrl(),
            'academy_tournament_id' => $event->academyTournament?->id,
        ];
        if ($contact) {
            $row += ['client_name' => $event->client_name, 'client_phone' => $event->client_phone];
        }

        if (! $finance) {
            return $row;
        }

        $received = (int) $event->financeEntries->where('type', 'income')->sum('amount');
        $spent = (int) $event->financeEntries->where('type', 'expense')->sum('amount');

        return $row + [
            'budget' => $event->budget,
            'actual_cost' => $event->actual_cost,
            'sponsor' => $event->sponsor,
            'projected_income' => $event->projectedIncome(),
            'received_amount' => $received,
            'spent_amount' => $spent,
            'cost' => $spent,
            'posted' => (bool) $event->getAttribute('posted'),
            'legacy_posted' => (bool) $event->getAttribute('posted'),
            'finance_entries' => $entries
                ? $event->financeEntries->map(fn ($entry) => $entry->only(['id', 'type', 'date', 'amount', 'description', 'method']))->values()->all()
                : [],
        ];
    }

    /**
     * Query dengan relasi yang dibutuhkan `row()`.
     *
     * @return Builder<ClubEvent>
     */
    public function query(string $audience): Builder
    {
        return $this->group(ClubEvent::query(), $audience)
            ->withExists('transactions as posted')
            ->with(['academyTournament:id,club_event_id', 'financeEntries']);
    }

    /**
     * Kelompok di filter: umum dan murid Academy (event terbuka), internal, private.
     *
     * @param  Builder<ClubEvent>  $query
     * @return Builder<ClubEvent>
     */
    private function group(Builder $query, string $audience): Builder
    {
        return match ($audience) {
            'all' => $query,
            'internal', 'private' => $query->where('visibility', $audience),
            default => $query->where('visibility', EventVisibility::Public)->where('audience', $audience),
        };
    }

    /**
     * @return array{upcoming: int, registration_open: int, this_month: int, upcoming_registrants: int}
     */
    public function summary(string $audience): array
    {
        $all = fn () => $this->group(ClubEvent::query(), $audience);
        $today = CarbonImmutable::today();
        $upcoming = fn () => $all()->where('end_date', '>=', $today->toDateString())
            ->whereNotIn('status', [EventStatus::Completed, EventStatus::Cancelled]);

        return [
            'upcoming' => $upcoming()->count(),
            'registration_open' => $all()->where('status', EventStatus::RegistrationOpen)->count(),
            'this_month' => $this->overlapping($all()->where('status', '!=', EventStatus::Cancelled), $today->startOfMonth(), $today->endOfMonth())->count(),
            'upcoming_registrants' => (int) $upcoming()->sum('registered_count'),
        ];
    }

    /**
     * Minggu Senin–Minggu penuh yang memuat bulan itu.
     *
     * @return array{month: string, label: string, previous: string, next: string, current: string, start: string, end: string, days: list<array{date: string, day: int, in_month: bool, is_today: bool, label: string}>}
     */
    public function calendar(CarbonImmutable $month): array
    {
        $month = $month->startOfMonth();
        $start = $month->startOfWeek(CarbonImmutable::MONDAY);
        $end = $month->endOfMonth()->endOfWeek(CarbonImmutable::SUNDAY)->startOfDay();
        $today = CarbonImmutable::today()->toDateString();

        $days = [];
        for ($day = $start; $day->lte($end); $day = $day->addDay()) {
            $date = $day->toDateString();
            $days[] = [
                'date' => $date,
                'day' => $day->day,
                'in_month' => $day->month === $month->month,
                'is_today' => $date === $today,
                'label' => $day->settings(['locale' => 'id'])->translatedFormat('l, j F Y'),
            ];
        }

        return [
            'month' => $month->format('Y-m'),
            'label' => $month->settings(['locale' => 'id'])->translatedFormat('F Y'),
            'previous' => $month->subMonthNoOverflow()->format('Y-m'),
            'next' => $month->addMonthNoOverflow()->format('Y-m'),
            'current' => CarbonImmutable::today()->format('Y-m'),
            'start' => $start->toDateString(),
            'end' => $end->toDateString(),
            'days' => $days,
        ];
    }

    /**
     * Event yang beririsan dengan rentang, termasuk yang melewati kedua ujungnya.
     *
     * @param  Builder<ClubEvent>  $query
     * @return Builder<ClubEvent>
     */
    public function overlapping(Builder $query, CarbonImmutable $from, CarbonImmutable $to): Builder
    {
        return $query->whereDate('start_date', '<=', $to->toDateString())
            ->whereDate('end_date', '>=', $from->toDateString());
    }
}

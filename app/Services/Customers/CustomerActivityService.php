<?php

declare(strict_types=1);

namespace App\Services\Customers;

use App\Enums\Attendance;
use App\Enums\CoachSessionStatus;
use App\Enums\ReservationStatus;
use App\Services\Dashboard\PeriodResolver;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use stdClass;

/**
 * BR-110: kunjungan & lama main pelanggan. Satu kunjungan = satu tanggal main
 * (beberapa booking sehari tetap satu). Sumber: reservasi non-batal yang sudah
 * mulai dan tidak ditandai Tidak Hadir + sesi coach selesai tanpa reservasi.
 */
final class CustomerActivityService
{
    private const array DAYS = [1 => 'Minggu', 2 => 'Senin', 3 => 'Selasa', 4 => 'Rabu', 5 => 'Kamis', 6 => 'Jumat', 7 => 'Sabtu'];

    /** Rentang peringkat → tanggal awal (null = sepanjang waktu). */
    public function since(string $range): ?CarbonImmutable
    {
        return $range === 'all' ? null : CarbonImmutable::today()->subDays((int) $range - 1);
    }

    /** Agregat per pelanggan untuk di-join: visits, play_minutes, first_visit, last_visit. */
    public function aggregate(?CarbonImmutable $since = null): Builder
    {
        return DB::query()->fromSub($this->visits($since), 'visits')
            ->groupBy('customer_id')
            ->selectRaw('customer_id, COUNT(DISTINCT date) as visits, SUM(minutes) as play_minutes, MIN(date) as first_visit, MAX(date) as last_visit');
    }

    /**
     * @param  list<int>  $customerIds
     * @return array<int, array{visits: int, play_minutes: int, average_minutes: int, first_visit: string|null, last_visit: string|null}>
     */
    public function forCustomers(array $customerIds): array
    {
        $out = [];
        foreach ($this->aggregate()->whereIn('customer_id', $customerIds)->get() as $row) {
            $out[(int) $row->customer_id] = $this->summaryRow((array) $row);
        }

        return $out;
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array{visits: int, play_minutes: int, average_minutes: int, first_visit: string|null, last_visit: string|null}
     */
    public function summaryRow(array $row): array
    {
        $visits = (int) ($row['visits'] ?? 0);
        $minutes = (int) ($row['play_minutes'] ?? 0);

        return [
            'visits' => $visits,
            'play_minutes' => $minutes,
            'average_minutes' => $visits > 0 ? (int) round($minutes / $visits) : 0,
            'first_visit' => isset($row['first_visit']) ? substr((string) $row['first_visit'], 0, 10) : null,
            'last_visit' => isset($row['last_visit']) ? substr((string) $row['last_visit'], 0, 10) : null,
        ];
    }

    /**
     * @return list<array{id: int, name: string, is_member: bool, visits: int, play_minutes: int}>
     */
    public function topPlayers(?CarbonImmutable $since, int $limit = 5): array
    {
        return array_values(DB::query()->fromSub($this->aggregate($since), 'activity')
            ->join('customers', 'customers.id', '=', 'activity.customer_id')
            ->select(['customers.id', 'customers.name', 'activity.visits', 'activity.play_minutes'])
            ->selectRaw('EXISTS (SELECT 1 FROM members WHERE members.customer_id = customers.id AND members.end_date >= ?) as is_member', [today()->toDateString()])
            ->orderByDesc('activity.visits')->orderByDesc('activity.play_minutes')->orderBy('customers.name')->orderBy('customers.id')
            ->limit($limit)->get()->map(fn (object $row): array => [
                'id' => (int) $row->id, 'name' => (string) $row->name, 'is_member' => (bool) $row->is_member,
                'visits' => (int) $row->visits, 'play_minutes' => (int) $row->play_minutes,
            ])->all());
    }

    /**
     * Coach yang paling sering dipakai (sesi Selesai), urut terbanyak.
     *
     * @param  list<int>  $customerIds
     * @return array<int, list<array{name: string, count: int, minutes: int}>>
     */
    public function coaches(array $customerIds, ?CarbonImmutable $since = null): array
    {
        $out = [];
        $rows = DB::table('coach_sessions')->join('coaches', 'coaches.id', '=', 'coach_sessions.coach_id')
            ->whereIn('coach_sessions.customer_id', $customerIds)
            ->where('coach_sessions.status', CoachSessionStatus::Completed->value)
            ->where('coach_sessions.date', '<=', today()->toDateString())
            ->when($since, fn (Builder $q, CarbonImmutable $date) => $q->where('coach_sessions.date', '>=', $date->toDateString()))
            ->groupBy('coach_sessions.customer_id', 'coaches.id', 'coaches.name')
            ->select(['coach_sessions.customer_id', 'coaches.name'])
            ->selectRaw('COUNT(*) as total, SUM(coach_sessions.duration_minutes) as minutes')
            ->orderByDesc('total')->orderBy('coaches.name')->orderBy('coaches.id')->get();
        foreach ($rows as $row) {
            $out[(int) $row->customer_id][] = ['name' => (string) $row->name, 'count' => (int) $row->total, 'minutes' => (int) $row->minutes];
        }

        return $out;
    }

    /**
     * @return list<array{month: string, label: string, visits: int, minutes: int}>
     */
    public function monthly(int $customerId, int $months = 12): array
    {
        $start = CarbonImmutable::today()->startOfMonth()->subMonths($months - 1);
        $rows = DB::query()->fromSub($this->visits($start), 'visits')->where('customer_id', $customerId)
            ->groupBy('date')->selectRaw('date, SUM(minutes) as minutes')->get();

        $visits = [];
        $minutes = [];
        foreach ($rows as $row) {
            $key = substr((string) $row->date, 0, 7);
            $visits[$key] = ($visits[$key] ?? 0) + 1;
            $minutes[$key] = ($minutes[$key] ?? 0) + (int) $row->minutes;
        }

        $out = [];
        for ($i = 0; $i < $months; $i++) {
            $month = $start->addMonths($i);
            $key = $month->format('Y-m');
            $out[] = ['month' => $key, 'label' => PeriodResolver::shortMonth($month->month).' '.$month->year,
                'visits' => $visits[$key] ?? 0, 'minutes' => $minutes[$key] ?? 0];
        }

        return $out;
    }

    /**
     * Kebiasaan dari reservasi yang dihitung sebagai kunjungan.
     *
     * @return array{court: array{label: string, count: int}|null, day: array{label: string, count: int}|null, hour: array{label: string, count: int}|null}
     */
    public function habits(int $customerId): array
    {
        $base = fn (): Builder => $this->playedReservations(null)->where('customer_id', $customerId);

        /** @var stdClass|null $court */
        $court = $base()->join('courts', 'courts.id', '=', 'reservations.court_id')
            ->groupBy('courts.id', 'courts.name')->selectRaw('courts.name as label, COUNT(*) as total')
            ->orderByDesc('total')->orderBy('courts.id')->first();
        /** @var stdClass|null $day */
        $day = $base()->groupByRaw('DAYOFWEEK(reservations.date)')->selectRaw('DAYOFWEEK(reservations.date) as label, COUNT(*) as total')
            ->orderByDesc('total')->orderBy('label')->first();
        /** @var stdClass|null $hour */
        $hour = $base()->groupBy('start_hour')->selectRaw('start_hour as label, COUNT(*) as total')
            ->orderByDesc('total')->orderBy('label')->first();

        return [
            'court' => $court ? ['label' => (string) $court->label, 'count' => (int) $court->total] : null,
            'day' => $day ? ['label' => self::DAYS[(int) $day->label], 'count' => (int) $day->total] : null,
            'hour' => $hour ? ['label' => sprintf('%02d:00', (int) $hour->label), 'count' => (int) $hour->total] : null,
        ];
    }

    /** Rata-rata kunjungan per bulan sejak kunjungan pertama (bulan ini ikut dihitung). */
    public function visitsPerMonth(int $visits, ?string $firstVisit): float
    {
        if ($visits === 0 || $firstVisit === null) {
            return 0.0;
        }
        $first = CarbonImmutable::parse($firstVisit);
        $today = CarbonImmutable::today();

        return round($visits / max(1, ($today->year - $first->year) * 12 + $today->month - $first->month + 1), 1);
    }

    private function visits(?CarbonImmutable $since): Builder
    {
        $sessions = DB::table('coach_sessions')->whereNotNull('customer_id')->whereNull('reservation_id')
            ->where('status', CoachSessionStatus::Completed->value)->where('date', '<=', today()->toDateString())
            ->when($since, fn (Builder $q, CarbonImmutable $date) => $q->where('date', '>=', $date->toDateString()))
            ->selectRaw('customer_id, date, duration_minutes as minutes');

        return $this->playedReservations($since)->selectRaw('customer_id, date, duration_hours * 60 as minutes')->unionAll($sessions);
    }

    private function playedReservations(?CarbonImmutable $since): Builder
    {
        $today = today()->toDateString();

        return DB::table('reservations')->whereNull('reservations.deleted_at')->whereNotNull('reservations.customer_id')
            ->where('reservations.status', '!=', ReservationStatus::Cancelled->value)
            ->where(fn (Builder $q) => $q->whereNull('reservations.attendance')->orWhere('reservations.attendance', '!=', Attendance::NoShow->value))
            ->where(fn (Builder $q) => $q->where('reservations.date', '<', $today)
                ->orWhere(fn (Builder $now) => $now->where('reservations.date', $today)
                    ->where(fn (Builder $started) => $started->where('reservations.start_hour', '<=', now()->hour)
                        ->orWhere('reservations.attendance', Attendance::CheckedIn->value))))
            ->when($since, fn (Builder $q, CarbonImmutable $date) => $q->where('reservations.date', '>=', $date->toDateString()));
    }
}

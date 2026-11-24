<?php

declare(strict_types=1);

namespace App\Services\Customers;

use App\Enums\Attendance;
use App\Enums\ReservationStatus;
use App\Models\Customer;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

final class CustomerMetricsService
{
    public function __construct(private readonly CustomerActivityService $activity) {}

    /**
     * Daftar + kunjungan BR-110 (visits, play_minutes, first_visit, last_visit).
     *
     * @return Builder<Customer>
     */
    public function withActivity(?CarbonImmutable $since): Builder
    {
        return $this->query()
            ->leftJoinSub($this->activity->aggregate($since), 'activity', 'activity.customer_id', '=', 'customers.id')
            ->addSelect(['activity.visits', 'activity.play_minutes', 'activity.first_visit', 'activity.last_visit'])
            ->withExists(['members as is_member' => fn ($query) => $query->where('end_date', '>=', today()->toDateString())]);
    }

    /** @return Builder<Customer> */
    public function query(): Builder
    {
        return Customer::query()->withCount([
            'reservations' => fn ($query) => $query->where('status', '!=', ReservationStatus::Cancelled),
            'reservations as no_show_count' => fn ($query) => $query->where('attendance', Attendance::NoShow)
                ->where('status', '!=', ReservationStatus::Cancelled),
        ])->withSum(['reservations as total_spent' => fn ($query) => $query->where('status', '!=', ReservationStatus::Cancelled)], 'total_amount')
            ->withMax('reservations as last_booking', 'date');
    }
}

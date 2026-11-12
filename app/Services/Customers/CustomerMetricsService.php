<?php

declare(strict_types=1);

namespace App\Services\Customers;

use App\Enums\Attendance;
use App\Enums\ReservationStatus;
use App\Models\Customer;
use Illuminate\Database\Eloquent\Builder;

final class CustomerMetricsService
{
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

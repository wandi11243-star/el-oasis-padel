<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\BookingSource;
use App\Enums\ReservationStatus;
use App\Models\Court;
use App\Models\Reservation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * HANYA untuk data tampilan/daftar. Test aturan bisnis wajib memakai
 * App\Actions\Reservations\CreateReservation agar slot & posting terbentuk.
 *
 * @extends Factory<Reservation>
 */
class ReservationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'date' => now()->toDateString(),
            'court_id' => Court::factory(),
            'start_hour' => 18,
            'duration_hours' => 1,
            'customer_name' => fake()->firstName(),
            'source' => BookingSource::WalkIn,
            'racket_qty' => 0,
            'court_amount' => 250000,
            'racket_amount' => 0,
            'discount_amount' => 0,
            'total_amount' => 250000,
            'paid_amount' => 250000,
            'status' => ReservationStatus::Paid,
        ];
    }
}

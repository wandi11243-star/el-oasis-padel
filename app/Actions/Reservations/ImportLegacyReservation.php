<?php

declare(strict_types=1);

namespace App\Actions\Reservations;

use App\Actions\Reservations\Concerns\ManagesReservationState;
use App\Enums\BookingSource;
use App\Enums\PaymentKind;
use App\Enums\PaymentMethod;
use App\Enums\ReservationStatus;
use App\Models\Court;
use App\Models\Customer;
use App\Models\Reservation;
use App\Models\User;
use App\Services\AvailabilityService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class ImportLegacyReservation
{
    use ManagesReservationState;

    /** @param array<string,mixed> $row */
    public function handle(array $row, Court $court, Customer $customer, BookingSource $source, User $by): Reservation
    {
        return DB::transaction(function () use ($row, $court, $customer, $source, $by): Reservation {
            Court::query()->whereKey($court->id)->lockForUpdate()->firstOrFail();
            app(AvailabilityService::class)->assertWithinOperatingHours((int) $row['start'], (int) $row['dur']);
            app(AvailabilityService::class)->assertCourtIsActive($court->id);
            $lap = (int) $row['lap'];
            $racket = (int) $row['rk'];
            $total = (int) $row['total'];
            if ($lap > PHP_INT_MAX - $racket || $lap + $racket !== $total) {
                throw ValidationException::withMessages(['total' => 'Snapshot total harus sama dengan lap + rk dan tidak overflow.']);
            }
            $status = match ($row['status']) {
                'Lunas' => ReservationStatus::Paid,'DP' => ReservationStatus::DownPayment,'Batal' => ReservationStatus::Cancelled,default => throw ValidationException::withMessages(['status' => 'Status reservasi tidak dikenal.'])
            };
            $date = CarbonImmutable::parse((string) $row['date']);
            $reservation = Reservation::query()->create(['date' => $date->toDateString(), 'court_id' => $court->id, 'customer_id' => $customer->id, 'customer_name' => $customer->name, 'start_hour' => (int) $row['start'], 'duration_hours' => (int) $row['dur'], 'source' => $source, 'racket_qty' => (int) $row['racket'], 'court_amount' => $lap, 'racket_amount' => $racket, 'total_amount' => $total, 'discount_amount' => 0, 'status' => $status, 'paid_amount' => $status === ReservationStatus::Paid ? $total : 0, 'forfeited_amount' => 0, 'cancelled_reason' => $status === ReservationStatus::Cancelled ? 'Impor status Batal prototype' : null, 'notes' => 'Impor prototype #'.(string) $row['id'], 'created_by' => $by->id]);
            $reservation->code = sprintf('RSV-%s-%04d', $date->format('Ymd'), $reservation->id);
            $reservation->save();
            $this->writeSlots($reservation);
            if ($status === ReservationStatus::Paid && $total > 0) {
                $reservation->payments()->create(['kind' => PaymentKind::Payment, 'amount' => $total, 'method' => PaymentMethod::Other, 'paid_at' => $date, 'received_by' => $by->id, 'notes' => 'Impor Lunas; metode asli tidak tersedia.']);
            }
            $this->post($reservation);
            $this->logActivity($reservation, $by, 'imported', 'Mengimpor reservasi '.$reservation->code);

            return $reservation;
        });
    }
}

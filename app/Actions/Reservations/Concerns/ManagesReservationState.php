<?php

declare(strict_types=1);

namespace App\Actions\Reservations\Concerns;

use App\Enums\ReservationStatus;
use App\Exceptions\ReservationConflictException;
use App\Models\CourtBlock;
use App\Models\Reservation;
use App\Models\ReservationSlot;
use App\Models\User;
use App\Services\CustomerResolver;
use App\Services\Finance\ReservationPostings;
use Illuminate\Database\UniqueConstraintViolationException;

/**
 * Langkah bersama Action reservasi: slot anti double-booking (BR-12),
 * status pembayaran (BR-20), posting omset (BR-31), activity log.
 */
trait ManagesReservationState
{
    /** Tulis ulang slot per jam. Harus dipanggil di dalam DB::transaction. */
    protected function writeSlots(Reservation $reservation): void
    {
        $reservation->slots()->delete();

        if ($reservation->isCancelled()) {
            return;
        }

        $block = CourtBlock::query()->where('court_id', $reservation->court_id)
            ->whereDate('date', $reservation->date->toDateString())
            ->where('start_hour', '<', $reservation->start_hour + $reservation->duration_hours)
            ->where('end_hour', '>', $reservation->start_hour)->lockForUpdate()->first();
        if ($block !== null) {
            throw ReservationConflictException::withMessages(['start_hour' => __('Lapangan diblokir: :reason', ['reason' => $block->reason])]);
        }

        try {
            foreach ($reservation->hours() as $hour) {
                ReservationSlot::query()->create([
                    'reservation_id' => $reservation->id,
                    'court_id' => $reservation->court_id,
                    'date' => $reservation->date->toDateString(),
                    'hour' => $hour,
                ]);
            }
        } catch (UniqueConstraintViolationException) {
            throw ReservationConflictException::withMessages([
                'start_hour' => __('Jadwal bentrok — pilih jam/lapangan lain.'),
            ]);
        }
    }

    /** BR-20: paid_amount = Σ payments; status Lunas/DP (kecuali Batal). */
    protected function refreshPaymentState(Reservation $reservation): void
    {
        $reservation->paid_amount = (int) $reservation->payments()->sum('amount');

        if (! $reservation->isCancelled()) {
            $reservation->status = $reservation->paid_amount >= $reservation->total_amount
                ? ReservationStatus::Paid
                : ReservationStatus::DownPayment;
        }

        $reservation->save();
    }

    protected function post(Reservation $reservation): void
    {
        $reservation->loadMissing('court');
        app(ReservationPostings::class)->sync($reservation);
    }

    /**
     * @param  array{customer_id?: int|null, customer_name?: string|null, customer_phone?: string|null}  $data
     * @return array{0: int|null, 1: string}
     */
    protected function resolveCustomer(array $data): array
    {
        return app(CustomerResolver::class)->resolve($data);
    }

    /**
     * @param  array<string, mixed>  $properties
     */
    protected function logActivity(Reservation $reservation, User $by, string $event, string $description, array $properties = []): void
    {
        activity('reservation')
            ->performedOn($reservation)
            ->causedBy($by)
            ->event($event)
            ->withProperties($properties)
            ->log($description);
    }

    protected function summary(Reservation $reservation): string
    {
        return sprintf(
            '%s · %s · %s · %d jam · %s · Rp %s',
            $reservation->code,
            $reservation->court->name ?? 'Lap '.$reservation->court_id,
            str_pad((string) $reservation->start_hour, 2, '0', STR_PAD_LEFT).':00',
            $reservation->duration_hours,
            $reservation->customer_name,
            number_format($reservation->total_amount, 0, ',', '.'),
        );
    }
}

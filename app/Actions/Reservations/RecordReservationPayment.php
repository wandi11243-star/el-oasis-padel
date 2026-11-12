<?php

declare(strict_types=1);

namespace App\Actions\Reservations;

use App\Actions\Reservations\Concerns\ManagesReservationState;
use App\Enums\PaymentKind;
use App\Enums\PaymentMethod;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Pembayaran berikutnya — cicilan / pelunasan, berapa kali pun (BR-22).
 */
final class RecordReservationPayment
{
    use ManagesReservationState;

    public function handle(Reservation $reservation, int $amount, PaymentMethod $method, User $by, ?string $notes = null): Reservation
    {
        return DB::transaction(function () use ($reservation, $amount, $method, $by, $notes): Reservation {
            /** @var Reservation $locked */
            $locked = Reservation::query()->lockForUpdate()->findOrFail($reservation->id);

            if ($locked->isCancelled()) {
                throw ValidationException::withMessages(['amount' => __('Reservasi sudah batal.')]);
            }

            if ($amount <= 0 || $amount > $locked->remainingAmount()) {
                throw ValidationException::withMessages([
                    'amount' => __('Nominal harus antara 1 dan sisa tagihan (Rp :remaining).', [
                        'remaining' => number_format($locked->remainingAmount(), 0, ',', '.'),
                    ]),
                ]);
            }

            $locked->payments()->create([
                'kind' => PaymentKind::Payment,
                'amount' => $amount,
                'method' => $method,
                'paid_at' => now(),
                'received_by' => $by->id,
                'notes' => $notes,
            ]);

            $this->refreshPaymentState($locked);
            $this->post($locked);

            $this->logActivity($locked, $by, 'payment', sprintf(
                'Pembayaran %s Rp %s (%s) — %s',
                $locked->code,
                number_format($amount, 0, ',', '.'),
                $method->label(),
                $locked->status->label(),
            ));

            return $locked;
        });
    }
}

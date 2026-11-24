<?php

declare(strict_types=1);

namespace App\Actions\Reservations;

use App\Actions\Coaching\CancelBookingCoaching;
use App\Actions\Communities\SyncCommunityPlay;
use App\Actions\Reservations\Concerns\ManagesReservationState;
use App\Enums\PaymentKind;
use App\Enums\PaymentMethod;
use App\Enums\ReservationStatus;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Batalkan reservasi (BR-13, BR-23). Jadwal dibebaskan. Bila sudah ada
 * pembayaran: sebagian/seluruhnya dikembalikan (refund), sisanya hangus.
 */
final class CancelReservation
{
    use ManagesReservationState;

    public function __construct(private readonly CancelBookingCoaching $coaching) {}

    /**
     * @param  int  $refundAmount  0 = semua hangus; = paid_amount = dikembalikan penuh
     */
    public function handle(
        Reservation $reservation,
        string $reason,
        int $refundAmount,
        User $by,
        PaymentMethod $refundMethod = PaymentMethod::Cash,
    ): Reservation {
        return DB::transaction(function () use ($reservation, $reason, $refundAmount, $by, $refundMethod): Reservation {
            /** @var Reservation $locked */
            $locked = Reservation::query()->lockForUpdate()->findOrFail($reservation->id);

            if ($locked->isCancelled()) {
                throw ValidationException::withMessages(['reason' => __('Reservasi sudah batal.')]);
            }

            if ($refundAmount < 0 || $refundAmount > $locked->paid_amount) {
                throw ValidationException::withMessages([
                    'refund_amount' => __('Pengembalian harus antara 0 dan yang sudah dibayar (Rp :paid).', [
                        'paid' => number_format($locked->paid_amount, 0, ',', '.'),
                    ]),
                ]);
            }

            if ($refundAmount > 0) {
                $locked->payments()->create([
                    'kind' => PaymentKind::Refund,
                    'amount' => -$refundAmount,
                    'method' => $refundMethod,
                    'paid_at' => now(),
                    'received_by' => $by->id,
                    'notes' => __('Pengembalian karena pembatalan'),
                ]);
            }

            $sync = app(SyncCommunityPlay::class);
            $sync->lock($locked->community_id, null);
            $forfeited = $locked->paid_amount - $refundAmount;

            $locked->fill([
                'status' => ReservationStatus::Cancelled,
                'cancelled_reason' => $reason,
                'cancelled_at' => now(),
                'forfeited_amount' => $forfeited,
            ])->save();

            $this->coaching->handle($locked, $by);
            $this->writeSlots($locked); // batal → slot dihapus
            $this->refreshPaymentState($locked);
            $this->post($locked);

            $this->logActivity($locked, $by, 'cancelled', sprintf(
                'Membatalkan reservasi %s — %s%s',
                $this->summary($locked),
                $reason,
                $locked->paid_amount + $refundAmount > 0
                    ? sprintf(' (dikembalikan Rp %s, hangus Rp %s)', number_format($refundAmount, 0, ',', '.'), number_format($forfeited, 0, ',', '.'))
                    : '',
            ));

            $sync->handle($locked->community_id, $locked->date->toDateString());

            return $locked;
        }, attempts: 3);
    }
}

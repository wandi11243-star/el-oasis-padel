<?php

declare(strict_types=1);

namespace App\Actions\Reservations;

use App\Actions\Coaching\CancelBookingCoaching;
use App\Actions\Reservations\Concerns\ManagesReservationState;
use App\Models\Reservation;
use App\Models\User;
use App\Services\Finance\FinancePostingService;
use Illuminate\Support\Facades\DB;

/**
 * Hapus reservasi (soft delete) — hanya owner/manager (reservation.delete).
 * Slot dibebaskan & transaksi keuangannya ikut dihapus (BR-38).
 */
final class DeleteReservation
{
    use ManagesReservationState;

    public function __construct(private readonly FinancePostingService $poster, private readonly CancelBookingCoaching $coaching) {}

    public function handle(Reservation $reservation, User $by): void
    {
        DB::transaction(function () use ($reservation, $by): void {
            $reservation->loadMissing('court');
            $summary = $this->summary($reservation);

            $this->coaching->handle($reservation, $by);
            $reservation->slots()->delete();
            $this->poster->clear($reservation);
            $reservation->delete();

            $this->logActivity($reservation, $by, 'deleted', 'Menghapus reservasi '.$summary);
        });
    }
}

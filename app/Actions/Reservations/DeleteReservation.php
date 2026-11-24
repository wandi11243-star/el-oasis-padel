<?php

declare(strict_types=1);

namespace App\Actions\Reservations;

use App\Actions\Coaching\CancelBookingCoaching;
use App\Actions\Communities\SyncCommunityPlay;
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
            $reservation = Reservation::query()->whereKey($reservation->id)->lockForUpdate()->firstOrFail();
            $sync = app(SyncCommunityPlay::class);
            $sync->lock($reservation->community_id, null);
            $reservation->loadMissing('court');
            $summary = $this->summary($reservation);

            $this->coaching->handle($reservation, $by);
            $reservation->slots()->delete();
            $this->poster->clear($reservation);
            $reservation->delete();
            $sync->handle($reservation->community_id, $reservation->date->toDateString());

            $this->logActivity($reservation, $by, 'deleted', 'Menghapus reservasi '.$summary);
        }, attempts: 3);
    }
}

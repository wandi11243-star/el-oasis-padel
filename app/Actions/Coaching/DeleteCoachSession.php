<?php

declare(strict_types=1);

namespace App\Actions\Coaching;

use App\Actions\Reservations\CancelReservation;
use App\Models\CoachSession;
use App\Models\User;
use App\Services\Finance\FinancePostingService;
use Illuminate\Support\Facades\DB;

/**
 * Hapus sesi coach: transaksi keuangannya dihapus (BR-38) & reservasi
 * lapangan terkait dibatalkan (dana dikembalikan penuh).
 */
final class DeleteCoachSession
{
    public function __construct(
        private readonly FinancePostingService $poster,
        private readonly CancelReservation $cancelReservation,
    ) {}

    public function handle(CoachSession $session, User $by): void
    {
        DB::transaction(function () use ($session, $by): void {
            if ($session->booking_managed) {
                $session = CoachSession::query()->lockForUpdate()->findOrFail($session->id);
            }
            $session->load(['reservation', 'coach']);

            if (! $session->booking_managed && $session->reservation && ! $session->reservation->isCancelled()) {
                $this->cancelReservation->handle(
                    $session->reservation,
                    __('Sesi coach #:id dihapus', ['id' => $session->id]),
                    $session->reservation->paid_amount,
                    $by,
                );
            }

            $this->poster->clear($session);
            $label = "{$session->coach->name} — {$session->customer_name}";
            $session->delete();

            activity('coach')->causedBy($by)->event('deleted')->log("Menghapus sesi coach {$label}");
        });
    }
}

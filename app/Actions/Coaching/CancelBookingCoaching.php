<?php

declare(strict_types=1);

namespace App\Actions\Coaching;

use App\Enums\CoachSessionStatus;
use App\Models\CoachSession;
use App\Models\Reservation;
use App\Models\User;
use App\Services\Finance\FinancePostingService;

final class CancelBookingCoaching
{
    public function __construct(private readonly FinancePostingService $poster) {}

    public function handle(Reservation $reservation, User $by): void
    {
        foreach (CoachSession::query()->where('reservation_id', $reservation->id)->where('booking_managed', true)
            ->where('status', '!=', CoachSessionStatus::Cancelled)->lockForUpdate()->get() as $session) {
            $session->update(['status' => CoachSessionStatus::Cancelled]);
            $this->poster->clear($session);
            activity('coach')->performedOn($session)->causedBy($by)->event('cancelled')
                ->log('Membatalkan coaching pada booking '.$reservation->code);
        }
    }
}

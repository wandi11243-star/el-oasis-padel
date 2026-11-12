<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\Reservation;
use App\Services\Finance\ReservationPostings;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * BR-31a: setelah mode pengakuan omset diganti, posting ulang semua reservasi.
 * Idempoten (FinancePostingService::sync), diproses per 500 baris agar aman
 * untuk batas memori shared hosting.
 */
class ResyncReservationPostings implements ShouldQueue
{
    use Queueable;

    public int $timeout = 600;

    public function handle(ReservationPostings $postings): void
    {
        Reservation::query()
            ->with('court')
            ->chunkById(500, function ($reservations) use ($postings): void {
                foreach ($reservations as $reservation) {
                    $postings->sync($reservation);
                }
            });
    }
}

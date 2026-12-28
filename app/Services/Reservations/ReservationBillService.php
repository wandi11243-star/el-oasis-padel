<?php

declare(strict_types=1);

namespace App\Services\Reservations;

use App\Models\Reservation;
use App\Services\Coaching\BookingCoachingService;

final class ReservationBillService
{
    public function __construct(private readonly BookingCoachingService $pricing) {}

    /** @return array<string, mixed> */
    public function data(Reservation $reservation): array
    {
        $reservation->load(['court', 'coachSession.coach']);
        $session = $reservation->coachSession;
        $courtLines = [
            ['label' => 'Sewa lapangan', 'amount' => $reservation->court_amount],
            ['label' => 'Sewa raket', 'amount' => $reservation->racket_amount],
            ...($reservation->promo_amount > 0 ? [['label' => 'Promo', 'amount' => -$reservation->promo_amount]] : []),
            ['label' => 'Diskon lapangan/raket', 'amount' => -$reservation->discount_amount],
        ];
        if ($reservation->membership_period_id !== null) {
            $courtLines[0]['label'] = 'Sewa lapangan (jam paket member)';
        }
        if ($reservation->is_trial) {
            $courtLines[0]['label'] = 'Sewa lapangan (trial gratis)';
        }
        $coachingLines = $session === null ? [] : [[
            'label' => 'Coaching · '.$session->coach->name.($session->booking_managed ? ' · '.$session->participant_count.' peserta' : ' · tarif per jam'),
            'amount' => $session->customerAmount(),
        ]];
        $courtBill = ['title' => 'Lapangan & raket', 'lines' => $courtLines, 'total' => $reservation->total_amount];
        $coachingBill = $session === null ? [] : [['title' => 'Coaching', 'lines' => $coachingLines, 'total' => $session->customerAmount()]];

        return [
            'code' => $reservation->code,
            'customer_name' => $reservation->customer_name,
            'date' => $reservation->date->toDateString(),
            'court_name' => $reservation->court->name,
            'start_hour' => $reservation->start_hour,
            'end_hour' => $reservation->start_hour + $reservation->duration_hours,
            'cancelled' => $reservation->status->value === 'cancelled',
            'court_paid' => $reservation->paid_amount,
            'court_remaining' => $reservation->remainingAmount(),
            'has_coaching' => $session !== null,
            'combined' => [['title' => 'Lapangan, raket & coaching', 'lines' => [...$courtLines, ...$coachingLines],
                'total' => $this->pricing->combinedAmount($reservation->total_amount, $session?->customerAmount() ?? 0)]],
            'separate' => [$courtBill, ...$coachingBill],
        ];
    }
}

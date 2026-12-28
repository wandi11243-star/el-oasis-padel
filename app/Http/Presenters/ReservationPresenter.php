<?php

declare(strict_types=1);

namespace App\Http\Presenters;

use App\Models\Payment;
use App\Models\Reservation;

/**
 * Bentuk data reservasi yang dikirim ke frontend (jadwal, daftar, detail).
 * Pastikan relasi `court` & `customer` sudah di-eager-load.
 */
final class ReservationPresenter
{
    /**
     * @return array<string, mixed>
     */
    public static function row(Reservation $r): array
    {
        $coaching = $r->coachSession;

        return [
            'coaching' => $coaching === null ? null : [
                'id' => $coaching->id, 'coach_id' => $coaching->coach_id, 'coach_name' => $coaching->coach->name,
                'booking_managed' => $coaching->booking_managed, 'participant_count' => $coaching->participant_count,
                'participant_rate_snapshot' => $coaching->participant_rate_snapshot,
                'amount' => $coaching->customerAmount(), 'status' => $coaching->status->value,
            ],
            'id' => $r->id,
            'code' => $r->code,
            'date' => $r->date->toDateString(),
            'court_id' => $r->court_id,
            'court_name' => $r->court->name,
            'start_hour' => $r->start_hour,
            'duration_hours' => $r->duration_hours,
            'customer_id' => $r->customer_id,
            'customer_name' => $r->customer_name,
            'community_id' => $r->community_id,
            'use_member_package' => $r->membership_period_id !== null,
            'is_trial' => $r->is_trial,
            'trial_followed_up_at' => $r->trial_followed_up_at?->toIso8601String(),
            'customer_phone' => $r->customer?->phone,
            'source' => $r->source->value,
            'racket_qty' => $r->racket_qty,
            'court_amount' => $r->court_amount,
            'racket_amount' => $r->racket_amount,
            'promo_amount' => $r->promo_amount,
            'discount_amount' => $r->discount_amount,
            'total_amount' => $r->total_amount,
            'paid_amount' => $r->paid_amount,
            'remaining_amount' => $r->remainingAmount(),
            'payment_state' => $r->paymentState()->value,
            'forfeited_amount' => $r->forfeited_amount,
            'status' => $r->status->value,
            'attendance' => $r->attendance?->value,
            'cancelled_reason' => $r->cancelled_reason,
            'notes' => $r->notes,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function payment(Payment $p): array
    {
        return [
            'id' => $p->id,
            'kind' => $p->kind->value,
            'amount' => $p->amount,
            'method' => $p->method->value,
            'paid_at' => $p->paid_at->toIso8601String(),
            'received_by' => $p->receiver?->name,
            'notes' => $p->notes,
        ];
    }
}

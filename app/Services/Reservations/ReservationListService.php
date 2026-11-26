<?php

declare(strict_types=1);

namespace App\Services\Reservations;

use App\Enums\ReservationStatus;
use App\Models\Reservation;
use Illuminate\Database\Eloquent\Builder;

/**
 * Filter pembayaran dan ringkasan Daftar Reservasi (BR-118). Aturan keadaan
 * bayar sama dengan `Reservation::paymentState` (BR-114), ditulis sebagai query.
 */
final class ReservationListService
{
    /** `outstanding` = belum bayar dan DP sekaligus. */
    public const array PAYMENT_FILTERS = ['outstanding', 'unpaid', 'partial', 'paid', 'cancelled'];

    /** Tautan lama memakai status tersimpan; artinya persis sama. */
    public function fromStatus(?string $status): ?string
    {
        return match (ReservationStatus::tryFrom((string) $status)) {
            ReservationStatus::DownPayment => 'outstanding',
            ReservationStatus::Paid => 'paid',
            ReservationStatus::Cancelled => 'cancelled',
            null => null,
        };
    }

    /**
     * @param  Builder<Reservation>  $query
     * @return Builder<Reservation>
     */
    public function filterPayment(Builder $query, ?string $payment): Builder
    {
        if ($payment === null) {
            return $query;
        }

        if ($payment === 'cancelled') {
            return $query->where('status', ReservationStatus::Cancelled);
        }

        $query->where('status', '!=', ReservationStatus::Cancelled);

        // Compared, never subtracted: the amount columns are unsigned.
        return match ($payment) {
            'paid' => $query->whereColumn('paid_amount', '>=', 'total_amount'),
            'unpaid' => $query->whereColumn('paid_amount', '<', 'total_amount')->where('paid_amount', '<=', 0),
            'partial' => $query->whereColumn('paid_amount', '<', 'total_amount')->where('paid_amount', '>', 0),
            default => $query->whereColumn('paid_amount', '<', 'total_amount'),
        };
    }

    /**
     * Ringkasan periode dan pencarian, sebelum filter pembayaran, sehingga
     * angkanya tetap saat pengguna berpindah filter.
     *
     * @param  Builder<Reservation>  $query
     * @return array{bookings: int, revenue: int, outstanding: int, outstanding_amount: int, unpaid: int, partial: int, paid: int, cancelled: int}
     */
    public function overview(Builder $query): array
    {
        $cancelled = ReservationStatus::Cancelled->value;
        $row = (clone $query)->toBase()
            ->selectRaw('COALESCE(SUM(CASE WHEN status != ? THEN 1 ELSE 0 END), 0) as bookings', [$cancelled])
            ->selectRaw('COALESCE(SUM(CASE WHEN status != ? THEN total_amount ELSE 0 END), 0) as revenue', [$cancelled])
            ->selectRaw('COALESCE(SUM(CASE WHEN status != ? AND paid_amount < total_amount THEN total_amount - paid_amount ELSE 0 END), 0) as outstanding_amount', [$cancelled])
            ->selectRaw('COALESCE(SUM(CASE WHEN status != ? AND paid_amount < total_amount AND paid_amount <= 0 THEN 1 ELSE 0 END), 0) as unpaid', [$cancelled])
            ->selectRaw('COALESCE(SUM(CASE WHEN status != ? AND paid_amount < total_amount AND paid_amount > 0 THEN 1 ELSE 0 END), 0) as part', [$cancelled])
            ->selectRaw('COALESCE(SUM(CASE WHEN status != ? AND paid_amount >= total_amount THEN 1 ELSE 0 END), 0) as paid', [$cancelled])
            ->selectRaw('COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) as cancelled', [$cancelled])
            ->first();

        $unpaid = (int) ($row->unpaid ?? 0);
        $partial = (int) ($row->part ?? 0);

        return [
            'bookings' => (int) ($row->bookings ?? 0),
            'revenue' => (int) ($row->revenue ?? 0),
            'outstanding' => $unpaid + $partial,
            'outstanding_amount' => (int) ($row->outstanding_amount ?? 0),
            'unpaid' => $unpaid,
            'partial' => $partial,
            'paid' => (int) ($row->paid ?? 0),
            'cancelled' => (int) ($row->cancelled ?? 0),
        ];
    }
}

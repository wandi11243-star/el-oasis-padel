<?php

declare(strict_types=1);

namespace App\Services\Members;

use App\Data\PriceQuote;
use App\Enums\ReservationStatus;
use App\Models\Customer;
use App\Models\Member;
use App\Models\MembershipPeriod;
use App\Models\Reservation;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * Paket member jam dibayar di muka (BR-141). Setiap periode membership berisi
 * sejumlah jam yang berlaku dari `period_start` sampai `period_end`. Booking
 * yang memakai paket memotong jam sebanyak durasinya dan sewa lapangannya
 * Rp 0 (sudah dibayar saat membeli paket); raket tetap dibayar. Sisa jam
 * hangus setelah periode berakhir; booking batal atau dihapus mengembalikan jam.
 */
final class MemberPackageService
{
    /** Jam paket yang sudah dipakai booking aktif. */
    public function used(MembershipPeriod $period, ?int $exceptId = null): int
    {
        return (int) Reservation::query()->where('membership_period_id', $period->id)
            ->where('status', '!=', ReservationStatus::Cancelled)
            ->when($exceptId, fn ($q, $id) => $q->whereKeyNot($id))
            ->sum('duration_hours');
    }

    /**
     * @param  Collection<int, int>  $periodIds
     * @return array<int, int> jam terpakai per periode
     */
    public function usedFor(Collection $periodIds): array
    {
        if ($periodIds->isEmpty()) {
            return [];
        }

        return Reservation::query()->whereIn('membership_period_id', $periodIds->all())
            ->where('status', '!=', ReservationStatus::Cancelled)
            ->groupBy('membership_period_id')
            ->selectRaw('membership_period_id, SUM(duration_hours) as used')
            ->pluck('used', 'membership_period_id')->map(fn ($used): int => (int) $used)->all();
    }

    /**
     * Keadaan paket untuk form booking: periode yang dipakai (berakhir paling
     * awal dan sisa jamnya cukup) atau alasan tidak bisa.
     *
     * @return array{member_id: int|null, period_id: int|null, hours: int, used: int, remaining: int, period_start: string|null, period_end: string|null, reason: string|null}
     */
    public function status(?int $customerId, CarbonInterface $date, int $duration, ?int $exceptId = null): array
    {
        $empty = ['member_id' => null, 'period_id' => null, 'hours' => 0, 'used' => 0, 'remaining' => 0, 'period_start' => null, 'period_end' => null];
        if ($customerId === null) {
            return $empty + ['reason' => 'Pilih pelanggan member dari daftar pelanggan.'];
        }

        $periods = MembershipPeriod::query()
            ->whereIn('member_id', Member::query()->where('customer_id', $customerId)->select('id'))
            ->where('hours', '>', 0)
            ->whereDate('period_start', '<=', $date->toDateString())
            ->whereDate('period_end', '>=', $date->toDateString())
            ->orderBy('period_end')->orderBy('id')->get();

        if ($periods->isEmpty()) {
            $name = Customer::query()->whereKey($customerId)->value('name') ?? 'Pelanggan ini';

            return $empty + ['reason' => "{$name} tidak punya paket member yang aktif pada tanggal main."];
        }

        /** @var array{member_id: int, period_id: int, hours: int, used: int, remaining: int, period_start: string, period_end: string}|null $best */
        $best = null;
        foreach ($periods as $period) {
            $used = $this->used($period, $exceptId);
            $row = ['member_id' => $period->member_id, 'period_id' => $period->id, 'hours' => $period->hours, 'used' => $used,
                'remaining' => max(0, $period->hours - $used), 'period_start' => $period->period_start->toDateString(),
                'period_end' => $period->period_end->toDateString()];
            if ($row['remaining'] >= $duration) {
                return $row + ['reason' => null];
            }
            if ($best === null || $row['remaining'] > $best['remaining']) {
                $best = $row;
            }
        }

        assert($best !== null);

        return $best + ['reason' => $best['remaining'] === 0
            ? 'Jam paket member sudah habis. Beli paket baru atau bayar harga normal.'
            : sprintf('Sisa jam paket %d jam, booking ini %d jam. Perpendek booking atau bayar harga normal.', $best['remaining'], $duration)];
    }

    /**
     * Kunci member, periksa ulang sisa jam, dan kembalikan [member_id, period_id].
     * Harus dipanggil di dalam DB::transaction.
     *
     * @return array{0: int, 1: int}
     */
    public function claim(?int $customerId, CarbonInterface $date, int $duration, ?int $exceptId = null): array
    {
        if ($customerId !== null) {
            Member::query()->where('customer_id', $customerId)->lockForUpdate()->get();
        }
        $status = $this->status($customerId, $date, $duration, $exceptId);
        if ($status['period_id'] === null || $status['member_id'] === null || $status['reason'] !== null) {
            throw ValidationException::withMessages(['use_member_package' => $status['reason']]);
        }

        return [$status['member_id'], $status['period_id']];
    }

    /** Sewa lapangan sudah dibayar lewat paket: lapangan dan promo Rp 0, raket tetap dibayar. */
    public function prepaid(PriceQuote $quote): PriceQuote
    {
        if ($quote->discount_amount > $quote->racket_amount) {
            throw ValidationException::withMessages([
                'discount_amount' => __('Diskon tidak boleh melebihi subtotal (:amount).', [
                    'amount' => 'Rp '.number_format($quote->racket_amount, 0, ',', '.'),
                ]),
            ]);
        }

        return new PriceQuote(
            court_amount: 0,
            racket_amount: $quote->racket_amount,
            promo_amount: 0,
            discount_amount: $quote->discount_amount,
            total_amount: $quote->racket_amount - $quote->discount_amount,
            is_weekend: $quote->is_weekend,
            slot_name: $quote->slot_name,
            hours: $quote->hours,
            member_package: true,
        );
    }
}

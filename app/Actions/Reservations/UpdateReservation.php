<?php

declare(strict_types=1);

namespace App\Actions\Reservations;

use App\Actions\Communities\SyncCommunityPlay;
use App\Actions\Reservations\Concerns\ManagesReservationState;
use App\Enums\BookingSource;
use App\Models\Court;
use App\Models\Reservation;
use App\Models\User;
use App\Services\AvailabilityService;
use App\Services\Members\MemberFreePlayService;
use App\Services\PricingService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Ubah reservasi: harga dihitung ulang & slot dipindah (BR-06, BR-12).
 * Pembayaran tidak diubah di sini (pakai RecordReservationPayment).
 */
final class UpdateReservation
{
    use ManagesReservationState;

    public function __construct(
        private readonly PricingService $pricing,
        private readonly AvailabilityService $availability,
        private readonly MemberFreePlayService $freePlay,
    ) {}

    /**
     * @param  array{
     *     date: string, court_id: int, start_hour: int, duration_hours: int,
     *     community_id?: int|null, is_trial?: bool, customer_id?: int|null, customer_name?: string|null, customer_phone?: string|null,
     *     source: string, racket_qty?: int, discount_amount?: int, notes?: string|null, member_free_play?: bool,
     * }  $data
     */
    public function handle(Reservation $reservation, array $data, User $by): Reservation
    {
        if ($reservation->isCancelled()) {
            throw ValidationException::withMessages([
                'status' => __('Reservasi yang sudah batal tidak bisa diubah.'),
            ]);
        }

        $date = CarbonImmutable::parse($data['date'])->startOfDay();
        $start = (int) $data['start_hour'];
        $duration = (int) $data['duration_hours'];

        $this->availability->assertWithinOperatingHours($start, $duration);
        if ((int) $data['court_id'] !== $reservation->court_id) {
            $this->availability->assertCourtIsActive((int) $data['court_id']);
        }

        $quote = $this->pricing->quote($date, $start, $duration, (int) ($data['racket_qty'] ?? 0), (int) ($data['discount_amount'] ?? 0));

        // BR-125: jatah main gratis membership membuat sewa lapangan Rp 0.
        $freePlay = (bool) ($data['member_free_play'] ?? false);
        if ($freePlay) {
            $status = $this->freePlay->status($data['customer_id'] ?? null, $date, $reservation->id);
            if ($status['reason'] !== null) {
                throw ValidationException::withMessages(['member_free_play' => $status['reason']]);
            }
            $quote = $this->freePlay->free($quote);
        }

        return DB::transaction(function () use ($reservation, $data, $by, $date, $start, $duration, $quote, $freePlay): Reservation {
            Court::query()->whereKey((int) $data['court_id'])->lockForUpdate()->firstOrFail();
            $memberId = $freePlay ? $this->freePlay->claim($data['customer_id'] ?? null, $date, $reservation->id) : null;
            /** @var Reservation $locked */
            $locked = Reservation::query()->lockForUpdate()->findOrFail($reservation->id);

            if ($locked->isCancelled()) {
                throw ValidationException::withMessages(['status' => __('Reservasi yang sudah batal tidak bisa diubah.')]);
            }

            if ($quote->total_amount < $locked->paid_amount) {
                throw ValidationException::withMessages([
                    'discount_amount' => __('Total baru (Rp :total) lebih kecil dari yang sudah dibayar (Rp :paid).', [
                        'total' => number_format($quote->total_amount, 0, ',', '.'),
                        'paid' => number_format($locked->paid_amount, 0, ',', '.'),
                    ]),
                ]);
            }

            $before = $locked->only(['date', 'court_id', 'start_hour', 'duration_hours', 'customer_name', 'total_amount', 'is_trial']);
            $before['date'] = $locked->date->toDateString();

            $oldCommunity = $locked->community_id;
            $oldDate = $locked->date->toDateString();
            $community = array_key_exists('community_id', $data) ? $data['community_id'] : $oldCommunity;
            $sync = app(SyncCommunityPlay::class);
            $sync->lock($oldCommunity, $community);
            [$customerId, $customerName] = $this->resolveCustomer($data);

            $locked->fill([
                'date' => $date->toDateString(),
                'court_id' => (int) $data['court_id'],
                'start_hour' => $start,
                'duration_hours' => $duration,
                'community_id' => $community,
                'member_id' => $memberId,
                'customer_id' => $customerId,
                'customer_name' => $customerName,
                'source' => BookingSource::from($data['source']),
                'racket_qty' => (int) ($data['racket_qty'] ?? 0),
                'court_amount' => $quote->court_amount,
                'racket_amount' => $quote->racket_amount,
                'discount_amount' => $quote->discount_amount,
                'total_amount' => $quote->total_amount,
                'notes' => $data['notes'] ?? null,
            ]);
            // BR-140: tanpa `is_trial` tanda lama dipertahankan; bukan trial lagi = catatan follow-up dihapus.
            if (array_key_exists('is_trial', $data)) {
                $locked->is_trial = (bool) $data['is_trial'];
            }
            if (! $locked->is_trial) {
                $locked->trial_followed_up_at = null;
                $locked->trial_followed_up_by = null;
            }
            $locked->save();

            $this->writeSlots($locked);
            $this->refreshPaymentState($locked);
            $locked->unsetRelation('court');
            $this->post($locked);

            $after = $locked->only(['court_id', 'start_hour', 'duration_hours', 'customer_name', 'total_amount', 'is_trial']);
            $after['date'] = $locked->date->toDateString();

            $this->logActivity($locked, $by, 'updated', 'Mengubah reservasi '.$this->summary($locked), [
                'old' => array_diff_assoc($before, $after),
                'attributes' => array_diff_assoc($after, $before),
            ]);

            $sync->handle($community, $date->toDateString());
            if ($oldCommunity !== $community || $oldDate !== $date->toDateString()) {
                $sync->handle($oldCommunity, $oldDate);
            }

            return $locked;
        }, attempts: 3);
    }
}

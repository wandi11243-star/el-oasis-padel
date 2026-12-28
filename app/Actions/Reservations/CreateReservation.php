<?php

declare(strict_types=1);

namespace App\Actions\Reservations;

use App\Actions\Communities\SyncCommunityPlay;
use App\Actions\Reservations\Concerns\ManagesReservationState;
use App\Enums\BookingSource;
use App\Enums\PaymentKind;
use App\Enums\PaymentMethod;
use App\Enums\ReservationStatus;
use App\Models\Court;
use App\Models\Reservation;
use App\Models\User;
use App\Services\AvailabilityService;
use App\Services\Members\MemberPackageService;
use App\Services\PricingService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Buat reservasi (docs/04 BR-01..06, BR-10..12, BR-20..22, BR-31).
 */
final class CreateReservation
{
    use ManagesReservationState;

    public function __construct(
        private readonly PricingService $pricing,
        private readonly AvailabilityService $availability,
        private readonly MemberPackageService $packages,
    ) {}

    /**
     * @param  array{
     *     date: string, court_id: int, start_hour: int, duration_hours: int,
     *     community_id?: int|null, is_trial?: bool, customer_id?: int|null, customer_name?: string|null, customer_phone?: string|null,
     *     source: string, racket_qty?: int, discount_amount?: int, notes?: string|null, use_member_package?: bool,
     *     payment_mode: 'full'|'dp', payment_amount?: int|null, payment_method?: string|null,
     *     recurring_group?: string|null,
     * }  $data
     */
    public function handle(array $data, User $by): Reservation
    {
        $date = CarbonImmutable::parse($data['date'])->startOfDay();
        $start = (int) $data['start_hour'];
        $duration = (int) $data['duration_hours'];

        $this->availability->assertWithinOperatingHours($start, $duration);
        $this->availability->assertCourtIsActive((int) $data['court_id']);

        $quote = $this->pricing->quote($date, $start, $duration, (int) ($data['racket_qty'] ?? 0), (int) ($data['discount_amount'] ?? 0));

        // BR-141: jam paket member sudah dibayar di muka, sewa lapangan Rp 0.
        $usePackage = (bool) ($data['use_member_package'] ?? false);
        $trial = (bool) ($data['is_trial'] ?? false);
        if ($trial && $usePackage) {
            throw ValidationException::withMessages(['use_member_package' => __('Booking trial sudah gratis, tidak memakai jam paket member.')]);
        }
        if ($usePackage) {
            $status = $this->packages->status($data['customer_id'] ?? null, $date, $duration);
            if ($status['reason'] !== null) {
                throw ValidationException::withMessages(['use_member_package' => $status['reason']]);
            }
            $quote = $this->packages->prepaid($quote);
        }
        // BR-140: booking trial gratis dan tidak masuk keuangan.
        if ($trial) {
            $quote = $this->pricing->trial($quote);
        }

        $initialPayment = $data['payment_mode'] === 'full'
            ? $quote->total_amount
            : (int) ($data['payment_amount'] ?? 0);

        if ($initialPayment < 0 || $initialPayment > $quote->total_amount) {
            throw ValidationException::withMessages([
                'payment_amount' => __('Nominal DP harus antara 0 dan total tagihan.'),
            ]);
        }

        return DB::transaction(function () use ($data, $by, $date, $start, $duration, $quote, $initialPayment, $usePackage, $trial): Reservation {
            Court::query()->whereKey((int) $data['court_id'])->lockForUpdate()->firstOrFail();
            [$memberId, $periodId] = $usePackage ? $this->packages->claim($data['customer_id'] ?? null, $date, $duration) : [null, null];
            $community = $data['community_id'] ?? null;
            $sync = app(SyncCommunityPlay::class);
            $sync->lock(null, $community);
            [$customerId, $customerName] = $this->resolveCustomer($data);

            $reservation = Reservation::query()->create([
                'date' => $date->toDateString(),
                'court_id' => (int) $data['court_id'],
                'start_hour' => $start,
                'duration_hours' => $duration,
                'community_id' => $community,
                'member_id' => $memberId,
                'membership_period_id' => $periodId,
                'is_trial' => $trial,
                'customer_id' => $customerId,
                'customer_name' => $customerName,
                'source' => BookingSource::from($data['source']),
                'racket_qty' => (int) ($data['racket_qty'] ?? 0),
                'court_amount' => $quote->court_amount,
                'racket_amount' => $quote->racket_amount,
                'promo_amount' => $quote->promo_amount,
                'discount_amount' => $quote->discount_amount,
                'total_amount' => $quote->total_amount,
                'status' => ReservationStatus::DownPayment,
                'recurring_group' => $data['recurring_group'] ?? null,
                'notes' => $data['notes'] ?? null,
                'created_by' => $by->id,
            ]);

            $reservation->code = sprintf('RSV-%s-%04d', $date->format('Ymd'), $reservation->id);
            $reservation->save();

            $this->writeSlots($reservation);

            if ($initialPayment > 0) {
                $reservation->payments()->create([
                    'kind' => PaymentKind::Payment,
                    'amount' => $initialPayment,
                    'method' => PaymentMethod::from($data['payment_method'] ?? PaymentMethod::Cash->value),
                    'paid_at' => now(),
                    'received_by' => $by->id,
                ]);
            }

            $this->refreshPaymentState($reservation);
            $this->post($reservation);

            $this->logActivity($reservation, $by, 'created', 'Membuat reservasi '.$this->summary($reservation), [
                'attributes' => [
                    'status' => $reservation->status->label(),
                    'paid_amount' => $reservation->paid_amount,
                    ...($reservation->is_trial ? ['is_trial' => true] : []),
                ],
            ]);

            $sync->handle($community, $date->toDateString());

            return $reservation;
        }, attempts: 3);
    }
}

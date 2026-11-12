<?php

declare(strict_types=1);

namespace App\Actions\Coaching;

use App\Actions\Reservations\CancelReservation;
use App\Actions\Reservations\CreateReservation;
use App\Actions\Reservations\UpdateReservation;
use App\Enums\CoachSessionStatus;
use App\Models\Coach;
use App\Models\CoachSession;
use App\Models\Reservation;
use App\Models\TransactionCategory;
use App\Models\User;
use App\Services\AvailabilityService;
use App\Services\Coaching\CoachAvailabilityService;
use App\Services\CustomerResolver;
use App\Services\Finance\FinancePostingService;
use App\Services\Finance\PostingEntry;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Buat/ubah sesi coach (M4).
 * - BR-14: tolak bila coach sudah ada sesi di jam yang overlap.
 * - BR-15/ADR-008: sesi dengan lapangan → reservasi lapangan terkait, ditagih
 *   terpisah harga normal (DP 0 sampai dibayar). Ubah jadwal → reservasi ikut
 *   berubah; tanpa lapangan / batal → reservasi dibatalkan.
 * - BR-32: status Selesai → income Coach Booking + expense Fee Coach.
 */
final class SaveCoachSession
{
    public function __construct(
        private readonly AvailabilityService $availability,
        private readonly CustomerResolver $customers,
        private readonly FinancePostingService $poster,
        private readonly CreateReservation $createReservation,
        private readonly UpdateReservation $updateReservation,
        private readonly CancelReservation $cancelReservation,
        private readonly CoachAvailabilityService $coachAvailability,
    ) {}

    /**
     * @param  array{
     *     date: string, start_hour: int, duration_minutes: int, coach_id: int,
     *     customer_id?: int|null, customer_name?: string|null, customer_phone?: string|null,
     *     court_id?: int|null, status: string, notes?: string|null,
     * }  $data
     */
    public function handle(?CoachSession $session, array $data, User $by): CoachSession
    {
        return DB::transaction(function () use ($session, $data, $by): CoachSession {
            $this->coachAvailability->lock(array_values(array_filter([$session?->coach_id, $data['coach_id']])));
            if ($session?->booking_managed) {
                $session = CoachSession::query()->lockForUpdate()->findOrFail($session->id);
            }

            return $this->saveLocked($session, $data, $by);
        });
    }

    /** @param array{date: string, start_hour: int, duration_minutes: int, coach_id: int, customer_id?: int|null, customer_name?: string|null, customer_phone?: string|null, court_id?: int|null, status: string, notes?: string|null} $data */
    private function saveLocked(?CoachSession $session, array $data, User $by): CoachSession
    {
        if ($session?->booking_managed) {
            $session->refresh();
            if ($session->status === CoachSessionStatus::Cancelled && $data['status'] !== CoachSessionStatus::Cancelled->value) {
                throw ValidationException::withMessages(['status' => __('Aktifkan coaching kembali melalui Reservasi agar tidak membuat sesi aktif ganda.')]);
            }
            $reservation = $session->reservation;
            if (! $reservation || $reservation->isCancelled() || $data['coach_id'] !== $session->coach_id
                || $data['date'] !== $reservation->date->toDateString() || $data['start_hour'] !== $reservation->start_hour
                || $data['duration_minutes'] !== $reservation->duration_hours * 60 || ($data['court_id'] ?? null) !== $reservation->court_id
                || ($data['customer_id'] ?? null) !== $reservation->customer_id) {
                throw ValidationException::withMessages(['coach_id' => __('Ubah coach, peserta, pelanggan dan jadwal sesi ini melalui booking Reservasi.')]);
            }
        }
        $date = CarbonImmutable::parse($data['date'])->startOfDay();
        $start = (int) $data['start_hour'];
        $minutes = (int) $data['duration_minutes'];
        $status = CoachSessionStatus::from($data['status']);
        $courtId = ! empty($data['court_id']) ? (int) $data['court_id'] : null;

        $this->availability->assertWithinOperatingHours($start, (int) ceil($minutes / 60));

        $coach = Coach::query()->findOrFail($data['coach_id']);
        $coachChanged = $session === null || $session->coach_id !== $coach->id;

        if ($coachChanged && ! $coach->is_active) {
            throw ValidationException::withMessages(['coach_id' => __('Coach tidak aktif.')]);
        }

        if ($status !== CoachSessionStatus::Cancelled && $this->coachClash($coach->id, $date, $start, $minutes, $session?->id)) {
            throw ValidationException::withMessages([
                'start_hour' => __('Coach sudah ada sesi di jam tersebut.'),
            ]);
        }

        return DB::transaction(function () use ($session, $data, $by, $date, $start, $minutes, $status, $courtId, $coach, $coachChanged): CoachSession {
            if ($session?->booking_managed) {
                $linkedBooking = $session->reservation()->firstOrFail();
                $customerId = $linkedBooking->customer_id;
                $customerName = $linkedBooking->customer_name;
            } else {
                [$customerId, $customerName] = $this->customers->resolve($data);
            }
            $isNew = $session === null;
            $session ??= new CoachSession(['created_by' => $by->id]);

            $session->fill([
                'date' => $date->toDateString(),
                'start_hour' => $start,
                'duration_minutes' => $minutes,
                'coach_id' => $coach->id,
                'customer_id' => $customerId,
                'customer_name' => $customerName,
                'court_id' => $courtId,
                'status' => $status,
                'notes' => $data['notes'] ?? null,
            ]);

            if ($coachChanged) {
                $session->rate_snapshot = $coach->rate_per_hour;
                $session->fee_snapshot = $coach->fee_per_hour;
            }

            $session->save();
            $session->setRelation('coach', $coach);

            $this->syncReservation($session, $by);
            $this->post($session);

            activity('coach')->performedOn($session)->causedBy($by)
                ->event($isNew ? 'created' : 'updated')
                ->log(sprintf(
                    '%s sesi coach %s — %s, %s %s (%d menit) [%s]',
                    $isNew ? 'Membuat' : 'Mengubah',
                    $coach->name,
                    $customerName,
                    $date->format('d/m/Y'),
                    AvailabilityService::hour($start),
                    $minutes,
                    $status->label(),
                ));

            return $session;
        });
    }

    /** BR-32 */
    public function post(CoachSession $session): void
    {
        $session->loadMissing('coach');

        $entries = $session->status === CoachSessionStatus::Completed ? [
            PostingEntry::income(
                TransactionCategory::COACH_BOOKING,
                $session->date,
                sprintf('Sesi coach %s — %s (%d menit)', $session->coach->name, $session->customer_name, $session->duration_minutes),
                $session->customerAmount(),
            ),
            PostingEntry::expense(
                TransactionCategory::COACH_FEE,
                $session->date,
                sprintf('Fee coach %s — sesi %s', $session->coach->name, $session->customer_name),
                $session->coachFee(),
            ),
        ] : [];

        $this->poster->sync($session, $entries);
    }

    /** BR-14: overlap dalam menit pada coach & tanggal yang sama. */
    public function coachClash(int $coachId, CarbonImmutable $date, int $startHour, int $minutes, ?int $exceptId = null): bool
    {
        return $this->coachAvailability->hasConflict($coachId, $date, $startHour, $minutes, $exceptId);
    }

    /** BR-15: reservasi lapangan terkait sesi. */
    private function syncReservation(CoachSession $session, User $by): void
    {
        if ($session->booking_managed) {
            return;
        }
        // Selalu muat ulang dari DB: relasi bisa ter-cache null sebelum reservasi dibuat
        // (tanpa ini, ubah jadwal membuat reservasi kedua & yang lama tertinggal).
        $reservation = $session->reservation_id ? Reservation::query()->find($session->reservation_id) : null;
        $activeReservation = $reservation && ! $reservation->isCancelled() ? $reservation : null;
        $needsCourt = $session->court_id !== null && $session->status !== CoachSessionStatus::Cancelled;

        if (! $needsCourt) {
            if ($activeReservation) {
                $this->cancelReservation->handle(
                    $activeReservation,
                    __('Sesi coach #:id dibatalkan / tanpa lapangan', ['id' => $session->id]),
                    $activeReservation->paid_amount,
                    $by,
                );
            }

            return;
        }

        $payload = [
            'date' => $session->date->toDateString(),
            'court_id' => (int) $session->court_id,
            'start_hour' => $session->start_hour,
            'duration_hours' => (int) ceil($session->duration_minutes / 60),
            'customer_id' => $session->customer_id,
            'customer_name' => $session->customer_name,
            'customer_phone' => null,
            'source' => 'other',
            'racket_qty' => $activeReservation->racket_qty ?? 0,
            'discount_amount' => $activeReservation->discount_amount ?? 0,
            'notes' => __('Sesi coach :coach', ['coach' => $session->coach->name]),
        ];

        if ($activeReservation) {
            $this->updateReservation->handle($activeReservation, $payload, $by);

            return;
        }

        $created = $this->createReservation->handle($payload + [
            'payment_mode' => 'dp',
            'payment_amount' => 0,
            'payment_method' => 'cash',
        ], $by);

        $session->reservation_id = $created->id;
        $session->save();
        $session->setRelation('reservation', $created);
    }
}

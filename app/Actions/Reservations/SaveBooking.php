<?php

declare(strict_types=1);

namespace App\Actions\Reservations;

use App\Actions\Coaching\CancelBookingCoaching;
use App\Actions\Coaching\SaveCoachSession;
use App\Enums\CoachSessionStatus;
use App\Exceptions\ReservationConflictException;
use App\Models\Coach;
use App\Models\CoachSession;
use App\Models\Reservation;
use App\Models\User;
use App\Services\Coaching\BookingCoachingService;
use App\Services\Coaching\CoachAvailabilityService;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * @phpstan-type BookingFields array{date: string, court_id: int, start_hour: int, duration_hours: int, community_id?: int|null, is_trial?: bool, customer_id?: int|null, customer_name?: string|null, customer_phone?: string|null, source: string, racket_qty?: int, discount_amount?: int, notes?: string|null, coaching_enabled?: bool|null, coach_id?: int|null, participant_count?: int|null}
 * @phpstan-type NewBookingFields array{date: string, court_id: int, start_hour: int, duration_hours: int, community_id?: int|null, is_trial?: bool, customer_id?: int|null, customer_name?: string|null, customer_phone?: string|null, source: string, racket_qty?: int, discount_amount?: int, notes?: string|null, coaching_enabled?: bool|null, coach_id?: int|null, participant_count?: int|null, payment_mode: 'full'|'dp', payment_amount?: int|null, payment_method?: string|null, recurring_group?: string|null}
 */
final class SaveBooking
{
    public function __construct(
        private readonly CreateReservation $createReservation,
        private readonly UpdateReservation $updateReservation,
        private readonly BookingCoachingService $pricing,
        private readonly CoachAvailabilityService $availability,
        private readonly SaveCoachSession $sessions,
        private readonly CancelBookingCoaching $cancelCoaching,
    ) {}

    /** @param NewBookingFields $data */
    public function create(array $data, User $by): Reservation
    {
        return $this->run(null, $data, $by, fn (): Reservation => $this->createReservation->handle($data, $by));
    }

    /** @param BookingFields $data */
    public function update(Reservation $reservation, array $data, User $by): Reservation
    {
        return $this->run($reservation, $data, $by, fn (): Reservation => $this->updateReservation->handle($reservation, $data, $by));
    }

    /** @param array<string, mixed> $data
     * @param  Closure(): Reservation  $save
     */
    private function run(?Reservation $reservation, array $data, User $by, Closure $save): Reservation
    {
        Validator::make($data, ['coaching_enabled' => ['nullable', 'boolean']])->validate();
        // BR-141: keadaan paket hanya untuk member.view; booking paket yang sudah ada boleh diubah.
        if (($data['use_member_package'] ?? false) && $reservation?->membership_period_id === null) {
            abort_unless($by->can('member.view'), 403);
        }
        $enabled = isset($data['coaching_enabled']) ? (bool) $data['coaching_enabled'] : null;
        if ($enabled === true) {
            abort_unless($by->can('coach-session.manage'), 403);
            Validator::make($data, ['coach_id' => ['required', 'integer', 'exists:coaches,id'], 'participant_count' => ['required', 'integer', 'between:1,65535']], [], ['coach_id' => 'coach', 'participant_count' => 'jumlah peserta'])->validate();
        }

        return DB::transaction(function () use ($reservation, $data, $by, $save, $enabled): Reservation {
            $before = $reservation ? $this->activeSession($reservation->id) : null;
            $ids = array_values(array_filter([$before?->coach_id, $enabled ? (int) ($data['coach_id'] ?? 0) : null]));
            $this->availability->lock($ids);
            $saved = $save();
            $session = $this->activeSession($saved->id, true);
            // BR-140: coaching booking trial juga Rp 0; berubah trial = hitung ulang tarif.
            $trialChanged = $reservation !== null && $reservation->is_trial !== $saved->is_trial;
            if ($session?->id !== $before?->id || $session?->coach_id !== $before?->coach_id) {
                throw ValidationException::withMessages(['coach_id' => __('Coaching booking ini sudah berubah. Muat ulang sebelum menyimpan.')]);
            }
            if ($session && ! $session->booking_managed) {
                if ($enabled !== null || ! $this->sameBooking($session, $saved)) {
                    throw ValidationException::withMessages(['coach_id' => __('Jadwal dan coaching sesi lama diubah melalui menu Sesi Coach.')]);
                }

                return $saved;
            }
            if ($enabled === false && $session) {
                abort_unless($by->can('coach-session.manage'), 403);
                $this->cancelCoaching->handle($saved, $by);
            } elseif ($enabled === true || ($enabled === null && $session && ($trialChanged || ! $this->sameBooking($session, $saved)))) {
                abort_unless($by->can('coach-session.manage'), 403);
                $coach = Coach::query()->findOrFail($enabled ? (int) $data['coach_id'] : $session->coach_id);
                $count = $enabled ? (int) $data['participant_count'] : $session->participant_count;
                $price = $saved->is_trial
                    ? $this->pricing->trialPrice($coach, $session)
                    : $this->pricing->price($coach, $count, $trialChanged ? null : $session);
                $this->pricing->combinedAmount($saved->total_amount, $price['amount']);
                if ($this->availability->hasConflict($coach->id, CarbonImmutable::parse($saved->date->toDateString()), $saved->start_hour, $saved->duration_hours * 60, $session?->id)) {
                    throw ReservationConflictException::withMessages(['coach_id' => __('Coach sudah memiliki sesi pada jadwal tersebut.')]);
                }
                $new = $session === null;
                $changedCoach = $new || $session->coach_id !== $coach->id;
                $session ??= new CoachSession(['created_by' => $by->id, 'status' => CoachSessionStatus::Scheduled]);
                $session->fill([
                    'booking_managed' => true, 'reservation_id' => $saved->id,
                    'date' => $saved->date->toDateString(), 'start_hour' => $saved->start_hour,
                    'duration_minutes' => $saved->duration_hours * 60, 'court_id' => $saved->court_id,
                    'customer_id' => $saved->customer_id, 'customer_name' => $saved->customer_name,
                    'coach_id' => $coach->id, 'participant_count' => $count, 'participant_rate_snapshot' => $price['rate'],
                ]);
                if ($changedCoach || $trialChanged || $saved->is_trial) {
                    $session->rate_snapshot = $saved->is_trial ? 0 : $coach->rate_per_hour;
                    $session->fee_snapshot = $saved->is_trial ? 0 : $coach->fee_per_hour;
                }
                $session->save();
                $session->setRelation('coach', $coach);
                $this->sessions->post($session);
                activity('coach')->performedOn($session)->causedBy($by)->event($new ? 'created' : 'updated')
                    ->log(sprintf('%s coaching booking %s — %s, %d peserta', $new ? 'Menambah' : 'Mengubah', $saved->code, $coach->name, $count));
            }

            return $saved->unsetRelation('coachSession');
        }, attempts: 3);
    }

    private function activeSession(int $reservationId, bool $lock = false): ?CoachSession
    {
        return CoachSession::query()->where('reservation_id', $reservationId)->where('status', '!=', CoachSessionStatus::Cancelled)
            ->latest('id')->when($lock, fn ($query) => $query->lockForUpdate())->first();
    }

    private function sameBooking(CoachSession $session, Reservation $booking): bool
    {
        return $session->date->toDateString() === $booking->date->toDateString() && $session->court_id === $booking->court_id
            && $session->start_hour === $booking->start_hour && $session->duration_minutes === $booking->duration_hours * 60
            && $session->customer_id === $booking->customer_id && $session->customer_name === $booking->customer_name;
    }
}

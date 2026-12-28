<?php

declare(strict_types=1);

namespace App\Services\Coaching;

use App\Enums\CoachSessionStatus;
use App\Models\Coach;
use App\Models\CoachSession;
use App\Models\Reservation;
use App\Models\User;
use Brick\Math\BigInteger;
use Brick\Math\Exception\MathException;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

final class BookingCoachingService
{
    public function __construct(private readonly CoachAvailabilityService $availability) {}

    /**
     * @return array{coaching_amount: int, booking_total_amount: int, coach_has_conflict: bool, coaching_label: string|null, participant_count: int|null, rate_per_participant_session: int|null}
     */
    public function quote(User $by, CarbonImmutable $date, int $startHour, int $durationHours, int $courtAmount, ?bool $enabled, ?int $coachId, ?int $participants, ?int $reservationId, bool $trial = false): array
    {
        $session = $reservationId === null ? null : CoachSession::query()->with('coach')->where('reservation_id', $reservationId)
            ->where('status', '!=', CoachSessionStatus::Cancelled)->latest('id')->first();
        if ($enabled !== null && $session && ! $session->booking_managed) {
            throw ValidationException::withMessages(['coach_id' => __('Coaching sesi lama diubah melalui menu Sesi Coach.')]);
        }
        $amount = 0;
        $rate = null;
        $label = null;
        $conflict = false;
        if ($enabled === true || ($enabled === null && $session)) {
            if ($enabled === true) {
                abort_unless($by->can('coach-session.manage'), 403);
            }
            $coach = $enabled === true ? Coach::query()->findOrFail($coachId) : $session->coach;
            $participants = $enabled === true ? ($participants ?? 0) : $session->participant_count;
            if ($session && ! $session->booking_managed) {
                $amount = $session->customerAmount();
            } else {
                // BR-140: trial gratis; keluar dari trial memakai tarif coach terbaru.
                $wasTrial = $reservationId !== null && (bool) Reservation::query()->whereKey($reservationId)->value('is_trial');
                $price = $trial
                    ? $this->trialPrice($coach, $session)
                    : $this->price($coach, $participants, $wasTrial ? null : $session);
                $amount = $price['amount'];
                $rate = $price['rate'];
            }
            $label = $coach->name;
            $conflict = $this->availability->hasConflict($coach->id, $date, $startHour, $durationHours * 60, $session?->id);
        }

        return ['coaching_amount' => $amount, 'booking_total_amount' => $this->combinedAmount($courtAmount, $amount),
            'coach_has_conflict' => $conflict, 'coaching_label' => $label,
            'participant_count' => $label === null ? null : $participants, 'rate_per_participant_session' => $rate];
    }

    /** @return list<array{id: int, name: string, rate_per_participant_session: int|null}> */
    public function options(): array
    {
        return array_values(Coach::query()->active()->orderBy('name')->get()->map(fn (Coach $coach): array => [
            'id' => $coach->id, 'name' => $coach->name, 'rate_per_participant_session' => $coach->rate_per_participant_session,
        ])->all());
    }

    /**
     * BR-140: coaching booking trial Rp 0 untuk pelanggan dan fee coach.
     *
     * @return array{rate: int, amount: int}
     */
    public function trialPrice(Coach $coach, ?CoachSession $session = null): array
    {
        $existing = $session?->booking_managed && $session->status !== CoachSessionStatus::Cancelled && $session->coach_id === $coach->id;
        if (! $existing && ! $coach->is_active) {
            throw ValidationException::withMessages(['coach_id' => __('Coach tidak aktif.')]);
        }

        return ['rate' => 0, 'amount' => 0];
    }

    /** @return array{rate: int, amount: int} */
    public function price(Coach $coach, int $participants, ?CoachSession $session = null): array
    {
        Validator::make(['participant_count' => $participants], ['participant_count' => ['required', 'integer', 'between:1,65535']], [], ['participant_count' => 'jumlah peserta'])->validate();
        $existing = $session?->booking_managed && $session->status !== CoachSessionStatus::Cancelled && $session->coach_id === $coach->id;
        if (! $existing && ! $coach->is_active) {
            throw ValidationException::withMessages(['coach_id' => __('Coach tidak aktif.')]);
        }
        $rate = $existing ? $session->participant_rate_snapshot : $coach->rate_per_participant_session;
        if ($rate === null) {
            throw ValidationException::withMessages(['coach_id' => __('Tarif per peserta per sesi untuk coach ini belum diatur.')]);
        }

        try {
            return ['rate' => $rate, 'amount' => CoachPricingService::perParticipantSession($rate, $participants)];
        } catch (MathException) {
            throw ValidationException::withMessages(['participant_count' => __('Total coaching melebihi batas nominal yang didukung sistem.')]);
        }
    }

    public function combinedAmount(int $courtAmount, int $coachingAmount): int
    {
        return $this->integer(BigInteger::of($courtAmount)->plus($coachingAmount));
    }

    private function integer(BigInteger $amount): int
    {
        try {
            return $amount->toInt();
        } catch (MathException) {
            throw ValidationException::withMessages(['participant_count' => __('Total coaching melebihi batas nominal yang didukung sistem.')]);
        }
    }
}

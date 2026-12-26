<?php

declare(strict_types=1);

namespace App\Actions\Reservations;

use App\Models\Reservation;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Tandai booking trial sudah/belum dihubungi lewat WhatsApp (BR-140).
 */
final class MarkTrialFollowUp
{
    public function handle(Reservation $reservation, bool $done, User $by): Reservation
    {
        return DB::transaction(function () use ($reservation, $done, $by): Reservation {
            /** @var Reservation $locked */
            $locked = Reservation::query()->lockForUpdate()->findOrFail($reservation->id);
            if (! $locked->is_trial || $locked->isCancelled()) {
                throw ValidationException::withMessages(['follow_up' => __('Hanya booking trial yang aktif yang bisa ditandai.')]);
            }
            if ($done === ($locked->trial_followed_up_at !== null)) {
                return $locked;
            }

            $locked->forceFill([
                'trial_followed_up_at' => $done ? now() : null,
                'trial_followed_up_by' => $done ? $by->id : null,
            ])->save();

            activity('reservation')->performedOn($locked)->causedBy($by)->event($done ? 'trial_followed_up' : 'trial_follow_up_reset')
                ->log(sprintf($done ? 'Menandai trial %s sudah dihubungi' : 'Membatalkan tanda dihubungi trial %s', $locked->code));

            return $locked;
        });
    }
}

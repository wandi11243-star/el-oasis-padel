<?php

declare(strict_types=1);

namespace App\Actions\Coaching;

use App\Enums\CoachSessionStatus;
use App\Models\CoachSession;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Tandai sesi selesai (dipakai juga oleh coach untuk sesi miliknya, F2-03).
 * Posting keuangan BR-32.
 */
final class CompleteCoachSession
{
    public function __construct(private readonly SaveCoachSession $save) {}

    public function handle(CoachSession $session, User $by): CoachSession
    {
        if ($session->status === CoachSessionStatus::Cancelled) {
            throw ValidationException::withMessages(['status' => __('Sesi yang batal tidak bisa ditandai selesai.')]);
        }

        return DB::transaction(function () use ($session, $by): CoachSession {
            $session->update(['status' => CoachSessionStatus::Completed]);
            $this->save->post($session);

            activity('coach')->performedOn($session)->causedBy($by)->event('completed')
                ->log("Menandai selesai sesi coach #{$session->id} — {$session->customer_name}");

            return $session;
        });
    }
}

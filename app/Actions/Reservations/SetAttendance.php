<?php

declare(strict_types=1);

namespace App\Actions\Reservations;

use App\Enums\Attendance;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class SetAttendance
{
    public function handle(Reservation $reservation, ?Attendance $attendance, User $by): Reservation
    {
        return DB::transaction(function () use ($reservation, $attendance, $by): Reservation {
            $locked = Reservation::query()->lockForUpdate()->findOrFail($reservation->id);
            if ($locked->isCancelled()) {
                throw ValidationException::withMessages(['attendance' => __('Kehadiran reservasi yang sudah batal tidak bisa diubah.')]);
            }
            if ($locked->attendance === $attendance) {
                return $locked;
            }

            $before = $locked->attendance;
            $locked->update(['attendance' => $attendance]);
            activity('reservation')->performedOn($locked)->causedBy($by)->event('attendance_updated')
                ->withProperties(['old' => ['attendance' => $before?->value], 'attributes' => ['attendance' => $attendance?->value]])
                ->log(sprintf('Mengubah kehadiran %s: %s → %s', $locked->code, $before?->label() ?? 'Belum dicatat', $attendance?->label() ?? 'Belum dicatat'));

            return $locked;
        });
    }
}

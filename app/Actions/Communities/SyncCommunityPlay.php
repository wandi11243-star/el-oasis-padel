<?php

declare(strict_types=1);

namespace App\Actions\Communities;

use App\Enums\Attendance;
use App\Enums\ReservationStatus;
use App\Models\Community;
use App\Models\Reservation;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SyncCommunityPlay
{
    public function lock(?int $old, ?int $new): void
    {
        $ids = array_values(array_unique(array_filter([$old, $new], fn (?int $id): bool => $id !== null)));
        if ($ids === []) {
            return;
        }

        $records = Community::withTrashed()->whereKey($ids)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
        if ($new !== null && $new !== $old && ($records->get($new) === null || $records->get($new)->trashed())) {
            throw ValidationException::withMessages(['community_id' => 'Komunitas sudah tidak tersedia.']);
        }
    }

    public function handle(?int $community, string $date): void
    {
        if ($community === null) {
            return;
        }

        $plays = DB::table('community_plays')->where('community_id', $community)->where('played_on', $date);
        $existing = (clone $plays)->lockForUpdate()->first();
        if ($existing?->origin === 'manual') {
            return;
        }

        $bookings = Reservation::query()->where('community_id', $community)->where('date', $date)
            ->where('status', '!=', ReservationStatus::Cancelled->value)
            ->where(fn ($query) => $query->whereNull('attendance')->orWhere('attendance', '!=', Attendance::NoShow->value))
            ->orderBy('start_hour')->orderBy('id')->sharedLock()->get();

        $first = $bookings->first();
        if ($first === null) {
            $plays->delete();

            return;
        }

        $hours = [];
        foreach ($bookings as $booking) {
            foreach (range($booking->start_hour, $booking->start_hour + $booking->duration_hours - 1) as $hour) {
                $hours[$hour] = true;
            }
        }

        $values = [
            'origin' => 'reservation',
            'start_hour' => sprintf('%02d:00', $first->start_hour),
            'play_minutes' => count($hours) * 60,
            'court_minutes' => $bookings->sum('duration_hours') * 60,
            'court_id' => $bookings->pluck('court_id')->unique()->count() === 1 ? $first->court_id : null,
            'courts_count' => $bookings->pluck('court_id')->unique()->count(),
            'booker_customer_id' => $first->customer_id,
            'booker_name' => $first->customer_name,
            'booking_channel' => $first->source->label(),
            'updated_at' => now(),
        ];

        if ($existing !== null) {
            $plays->update($values);
        } else {
            DB::table('community_plays')->insert([
                ...$values, 'community_id' => $community, 'played_on' => $date, 'created_at' => now(),
            ]);
        }
    }
}

<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Court;
use App\Models\CourtBlock;
use App\Models\ReservationSlot;
use App\Settings\ClubSettings;
use Carbon\CarbonInterface;
use Illuminate\Validation\ValidationException;

/**
 * Ketersediaan lapangan (docs/04 BR-10..BR-13). Pengecekan ini untuk pesan
 * yang ramah; jaminan akhir anti double-booking ada di UNIQUE reservation_slots.
 */
final class AvailabilityService
{
    public function __construct(private readonly ClubSettings $settings) {}

    /** BR-10 */
    public function assertWithinOperatingHours(int $startHour, int $durationHours): void
    {
        $open = $this->settings->open_hour;
        $close = $this->settings->close_hour;

        if ($startHour < $open) {
            throw ValidationException::withMessages([
                'start_hour' => __('Sebelum jam buka (:hour).', ['hour' => self::hour($open)]),
            ]);
        }

        if ($durationHours < 1 || $startHour + $durationHours > $close) {
            throw ValidationException::withMessages([
                'duration_hours' => __('Melebihi jam tutup (:hour).', ['hour' => self::hour($close)]),
            ]);
        }
    }

    public function assertCourtIsActive(int $courtId): void
    {
        if (! Court::query()->whereKey($courtId)->where('is_active', true)->exists()) {
            throw ValidationException::withMessages([
                'court_id' => __('Lapangan tidak aktif atau tidak ditemukan.'),
            ]);
        }
    }

    /**
     * BR-11/13: bentrok bila ada slot reservasi lain (non-batal) di jam yang sama.
     * Reservasi batal tidak punya slot, jadi otomatis tidak dihitung.
     */
    public function hasCourtConflict(
        CarbonInterface $date,
        int $courtId,
        int $startHour,
        int $durationHours,
        ?int $exceptReservationId = null,
    ): bool {
        if (CourtBlock::query()->where('court_id', $courtId)->whereDate('date', $date->toDateString())
            ->where('start_hour', '<', $startHour + $durationHours)->where('end_hour', '>', $startHour)->exists()) {
            return true;
        }

        return ReservationSlot::query()
            ->where('court_id', $courtId)
            ->whereDate('date', $date->toDateString())
            ->whereBetween('hour', [$startHour, $startHour + $durationHours - 1])
            ->when($exceptReservationId, fn ($q, $id) => $q->where('reservation_id', '!=', $id))
            ->exists();
    }

    public static function hour(int $hour): string
    {
        return str_pad((string) $hour, 2, '0', STR_PAD_LEFT).':00';
    }
}

<?php

declare(strict_types=1);

namespace App\Actions\Settings;

use App\Models\PriceSlot;
use App\Models\User;
use App\Services\PricingService;
use App\Settings\ClubSettings;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Ganti seluruh slot tarif sekaligus (M11 tab Tarif). Slot harus berurutan,
 * tidak overlap, dan menutup seluruh jam operasional. Reservasi lama tidak
 * berubah karena harganya snapshot (BR-06).
 */
final class UpdatePriceSlots
{
    public function __construct(private readonly ClubSettings $settings) {}

    /**
     * @param  list<array{name: string, start_hour: int, end_hour: int, weekday_price: int, weekend_price: int}>  $slots
     */
    public function handle(array $slots, User $by): void
    {
        $errors = PricingService::coverageErrors($slots, $this->settings->open_hour, $this->settings->close_hour);

        if ($errors !== []) {
            throw ValidationException::withMessages(['slots' => $errors]);
        }

        DB::transaction(function () use ($slots, $by): void {
            PriceSlot::query()->delete();

            foreach (collect($slots)->sortBy('start_hour') as $slot) {
                PriceSlot::query()->create($slot);
            }

            activity('settings')->causedBy($by)->event('updated')
                ->withProperties(['attributes' => ['slots' => $slots]])
                ->log('Mengubah slot tarif lapangan');
        });
    }
}

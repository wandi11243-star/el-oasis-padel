<?php

declare(strict_types=1);

namespace App\Actions\Settings;

use App\Enums\RevenueRecognition;
use App\Jobs\ResyncReservationPostings;
use App\Models\PriceSlot;
use App\Models\User;
use App\Services\PricingService;
use App\Settings\ClubSettings;
use Illuminate\Validation\ValidationException;

/**
 * Simpan sebagian ClubSettings + catat perubahan. Ganti mode pengakuan omset
 * memicu posting ulang semua reservasi (BR-31a).
 */
final class UpdateClubSettings
{
    public function __construct(private readonly ClubSettings $settings) {}

    /**
     * @param  array<string, mixed>  $values  hanya properti ClubSettings
     */
    public function handle(array $values, User $by): void
    {
        $before = [];
        $after = [];

        if (isset($values['open_hour'], $values['close_hour'])) {
            $errors = PricingService::coverageErrors(
                PriceSlot::query()->get(['name', 'start_hour', 'end_hour'])->toArray(),
                (int) $values['open_hour'],
                (int) $values['close_hour'],
            );

            if ($errors !== []) {
                throw ValidationException::withMessages([
                    'close_hour' => __('Jam operasional baru belum tertutup slot tarif: :errors Ubah tab Tarif dulu.', [
                        'errors' => implode(' ', $errors),
                    ]),
                ]);
            }
        }

        foreach ($values as $key => $value) {
            if ($key === 'revenue_recognition' && is_string($value)) {
                $value = RevenueRecognition::from($value);
            }

            $current = $this->settings->{$key};

            if ($current !== $value) {
                $before[$key] = $current instanceof \BackedEnum ? $current->value : $current;
                $after[$key] = $value instanceof \BackedEnum ? $value->value : $value;
                $this->settings->{$key} = $value;
            }
        }

        if ($after === []) {
            return;
        }

        $this->settings->save();

        activity('settings')->causedBy($by)->event('updated')
            ->withProperties(['old' => $before, 'attributes' => $after])
            ->log('Mengubah pengaturan klub');

        if (array_key_exists('revenue_recognition', $after)) {
            ResyncReservationPostings::dispatch();
        }
    }
}

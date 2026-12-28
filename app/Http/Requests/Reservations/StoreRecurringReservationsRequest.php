<?php

declare(strict_types=1);

namespace App\Http\Requests\Reservations;

use Closure;

class StoreRecurringReservationsRequest extends StoreReservationRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        // BR-141: jam paket dipilih per booking, bukan untuk seri mingguan.
        return array_replace(parent::rules(), [
            'weeks' => ['required', 'integer', 'between:1,12'],
            'use_member_package' => ['nullable', 'boolean', function (string $attribute, mixed $value, Closure $fail): void {
                if (filter_var($value, FILTER_VALIDATE_BOOLEAN)) {
                    $fail('Jam paket member dipilih per booking, tidak untuk booking berulang.');
                }
            }],
        ]);
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return parent::attributes() + ['weeks' => 'jumlah minggu'];
    }
}

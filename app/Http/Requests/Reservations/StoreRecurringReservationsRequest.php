<?php

declare(strict_types=1);

namespace App\Http\Requests\Reservations;

class StoreRecurringReservationsRequest extends StoreReservationRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return parent::rules() + ['weeks' => ['required', 'integer', 'between:1,12']];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return parent::attributes() + ['weeks' => 'jumlah minggu'];
    }
}

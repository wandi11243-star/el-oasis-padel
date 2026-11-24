<?php

declare(strict_types=1);

namespace App\Http\Requests\Reservations;

use App\Enums\PaymentMethod;
use Illuminate\Validation\Rule;

class StoreReservationRequest extends ReservationRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return parent::rules() + [
            'payment_mode' => ['required', Rule::in(['full', 'dp'])],
            'payment_amount' => ['required_if:payment_mode,dp', 'nullable', 'integer', 'min:0'],
            'payment_method' => ['required', Rule::enum(PaymentMethod::class)],
        ];
    }

    /**
     * @return array{
     *     date: string, court_id: int, start_hour: int, duration_hours: int,
     *     community_id?: int|null,
     *     customer_id: int|null, customer_name: string|null, customer_phone: string|null,
     *     source: string, racket_qty: int, discount_amount: int, notes: string|null,
     *     payment_mode: 'full'|'dp', payment_amount: int|null, payment_method: string,
     *     coaching_enabled: bool|null, coach_id: int|null, participant_count: int|null,
     * }
     */
    public function storePayload(): array
    {
        return $this->payload() + [
            'payment_mode' => $this->string('payment_mode')->toString() === 'dp' ? 'dp' : 'full',
            'payment_amount' => $this->filled('payment_amount') ? $this->integer('payment_amount') : null,
            'payment_method' => $this->string('payment_method')->toString(),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return parent::attributes() + [
            'payment_amount' => 'nominal DP',
            'payment_method' => 'metode bayar',
        ];
    }
}

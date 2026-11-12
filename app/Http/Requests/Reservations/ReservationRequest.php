<?php

declare(strict_types=1);

namespace App\Http\Requests\Reservations;

use App\Enums\BookingSource;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validasi bentuk input reservasi (create & update). Aturan bisnis
 * (jam operasional, bentrok, diskon) dicek di Action/Service.
 */
class ReservationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // izin dicek middleware route `can:`
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'date' => ['required', 'date_format:Y-m-d'],
            'court_id' => ['required', 'integer', Rule::exists('courts', 'id')],
            'start_hour' => ['required', 'integer', 'between:0,23'],
            'duration_hours' => ['required', 'integer', 'between:1,4'],
            'customer_id' => ['nullable', 'integer', Rule::exists('customers', 'id')],
            'customer_name' => ['required_without:customer_id', 'nullable', 'string', 'max:100'],
            'customer_phone' => ['nullable', 'string', 'max:20'],
            'source' => ['required', Rule::enum(BookingSource::class)],
            'racket_qty' => ['required', 'integer', 'between:0,12'],
            'discount_amount' => ['required', 'integer', 'min:0'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * Input tervalidasi dengan tipe yang jelas untuk Action.
     *
     * @return array{
     *     date: string, court_id: int, start_hour: int, duration_hours: int,
     *     customer_id: int|null, customer_name: string|null, customer_phone: string|null,
     *     source: string, racket_qty: int, discount_amount: int, notes: string|null,
     * }
     */
    public function payload(): array
    {
        $this->validated();

        return [
            'date' => $this->string('date')->toString(),
            'court_id' => $this->integer('court_id'),
            'start_hour' => $this->integer('start_hour'),
            'duration_hours' => $this->integer('duration_hours'),
            'customer_id' => $this->filled('customer_id') ? $this->integer('customer_id') : null,
            'customer_name' => $this->filled('customer_name') ? $this->string('customer_name')->trim()->toString() : null,
            'customer_phone' => $this->filled('customer_phone') ? $this->string('customer_phone')->toString() : null,
            'source' => $this->string('source')->toString(),
            'racket_qty' => $this->integer('racket_qty'),
            'discount_amount' => $this->integer('discount_amount'),
            'notes' => $this->filled('notes') ? $this->string('notes')->toString() : null,
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'date' => 'tanggal',
            'court_id' => 'lapangan',
            'start_hour' => 'jam mulai',
            'duration_hours' => 'durasi',
            'customer_name' => 'nama pelanggan',
            'customer_phone' => 'no. HP',
            'source' => 'sumber booking',
            'racket_qty' => 'jumlah raket',
            'discount_amount' => 'diskon',
        ];
    }
}

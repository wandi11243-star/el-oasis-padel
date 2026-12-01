<?php

declare(strict_types=1);

namespace App\Services\Members;

use App\Services\CustomerResolver;
use App\Settings\ClubSettings;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Validator;

final class MemberInput
{
    public function __construct(private readonly CustomerResolver $customers, private readonly ClubSettings $settings) {}

    /**
     * @param  array<string, mixed>  $data
     * @return array{customer_id: int, monthly_fee: int, start_date: string, end_date: string}
     */
    public function resolve(array $data): array
    {
        $validated = Validator::make($data, [
            'customer_id' => ['nullable', 'integer', 'exists:customers,id'],
            'customer_name' => ['required_without:customer_id', 'nullable', 'string', 'max:100'],
            'customer_phone' => ['nullable', 'string', 'max:20'],
            'monthly_fee' => ['nullable', 'integer', 'min:0'],
            'start_date' => ['nullable', 'date_format:Y-m-d'],
            'end_date' => ['nullable', 'date_format:Y-m-d'],
            'record_first_payment' => ['sometimes', 'boolean'],
        ], [], ['customer_name' => 'nama pelanggan', 'monthly_fee' => 'biaya membership per bulan', 'start_date' => 'tanggal mulai', 'end_date' => 'aktif sampai'])->validate();

        $start = CarbonImmutable::parse($validated['start_date'] ?? today()->toDateString());
        $end = CarbonImmutable::parse($validated['end_date'] ?? $start->addMonthNoOverflow()->toDateString());
        Validator::make(['end_date' => $end->toDateString()], [
            'end_date' => ['after_or_equal:'.$start->toDateString()],
        ], [], ['end_date' => 'aktif sampai'])->validate();

        [$customerId] = $this->customers->resolve([
            'customer_id' => isset($validated['customer_id']) ? (int) $validated['customer_id'] : null,
            'customer_name' => $validated['customer_name'] ?? null,
            'customer_phone' => $validated['customer_phone'] ?? null,
        ], persistWithoutPhone: true);
        assert($customerId !== null);

        return ['customer_id' => $customerId,
            'monthly_fee' => (int) ($validated['monthly_fee'] ?? $this->settings->default_member_fee),
            'start_date' => $start->toDateString(), 'end_date' => $end->toDateString()];
    }
}

<?php

declare(strict_types=1);

namespace App\Services\Members;

use App\Services\CustomerResolver;
use App\Settings\ClubSettings;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

final class MemberInput
{
    public function __construct(private readonly CustomerResolver $customers, private readonly ClubSettings $settings) {}

    /** @param array<string, mixed> $data */
    public function customer(array $data): int
    {
        $validated = Validator::make($data, [
            'customer_id' => ['nullable', 'integer', 'exists:customers,id'],
            'customer_name' => ['required_without:customer_id', 'nullable', 'string', 'max:100'],
            'customer_phone' => ['nullable', 'string', 'max:20'],
        ], [], ['customer_name' => 'nama pelanggan'])->validate();

        [$customerId] = $this->customers->resolve([
            'customer_id' => isset($validated['customer_id']) ? (int) $validated['customer_id'] : null,
            'customer_name' => $validated['customer_name'] ?? null,
            'customer_phone' => $validated['customer_phone'] ?? null,
        ], persistWithoutPhone: true);
        assert($customerId !== null);

        return $customerId;
    }

    /**
     * BR-141: paket yang dipilih dan masa berlakunya (1 bulan sejak mulai).
     *
     * @param  array<string, mixed>  $data
     * @return array{package: array{hours: int, discount_percent: int, price: int}, start: CarbonImmutable, end: CarbonImmutable}
     */
    public function package(array $data): array
    {
        $hours = array_map(fn (array $package): int => (int) $package['hours'], $this->settings->member_packages);
        $validated = Validator::make($data, [
            'package_hours' => ['required', 'integer', Rule::in($hours)],
            'start_date' => ['nullable', 'date_format:Y-m-d'],
        ], ['package_hours.in' => __('Pilih paket yang tersedia di Pengaturan.')], ['package_hours' => 'paket', 'start_date' => 'tanggal mulai'])->validate();

        $package = $this->settings->memberPackage((int) $validated['package_hours']);
        assert($package !== null);
        $start = CarbonImmutable::parse($validated['start_date'] ?? today()->toDateString());

        return ['package' => $package, 'start' => $start, 'end' => $start->addMonthNoOverflow()];
    }
}

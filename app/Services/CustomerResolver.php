<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Customer;

/**
 * Pelanggan dari input form: pakai customer_id, atau buat/hubungkan via
 * no. HP (dinormalisasi). Tanpa HP → hanya nama; khusus member gunakan
 * persistWithoutPhone agar tetap tersimpan (customer_id wajib).
 * Dipakai reservasi, sesi coach, member.
 */
final class CustomerResolver
{
    /**
     * @param  array{customer_id?: int|null, customer_name?: string|null, customer_phone?: string|null}  $data
     * @return array{0: int|null, 1: string}
     */
    public function resolve(array $data, bool $persistWithoutPhone = false): array
    {
        if (! empty($data['customer_id'])) {
            $customer = Customer::query()->findOrFail($data['customer_id']);

            return [$customer->id, $customer->name];
        }

        $name = trim((string) ($data['customer_name'] ?? '')) ?: __('Tanpa nama');
        $phone = Customer::normalizePhone($data['customer_phone'] ?? null);

        if ($phone === null) {
            if ($persistWithoutPhone) {
                $customer = Customer::query()->create(['name' => $name]);

                return [$customer->id, $customer->name];
            }

            return [null, $name];
        }

        $customer = Customer::query()->firstOrCreate(['phone' => $phone], ['name' => $name]);

        return [$customer->id, $customer->name];
    }
}

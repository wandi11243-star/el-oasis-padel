<?php

declare(strict_types=1);

use App\Models\Holiday;
use App\Services\PricingService;
use Carbon\CarbonImmutable;
use Illuminate\Validation\ValidationException;

// docs/04 BR-01..BR-05 — tarif default prototype (ClubDefaultsSeeder)
// 2026-11-11 = Rabu, 2026-11-13 = Jumat, 2026-11-14 = Sabtu

function pricing(): PricingService
{
    return app(PricingService::class);
}

it('weekday slot Pagi 1 jam = 150.000', function () {
    $q = pricing()->quote(CarbonImmutable::parse('2026-11-11'), 7, 1);

    expect($q->court_amount)->toBe(150000)
        ->and($q->total_amount)->toBe(150000)
        ->and($q->is_weekend)->toBeFalse()
        ->and($q->slot_name)->toBe('Pagi');
});

it('weekend slot Malam 1 jam = 300.000', function () {
    $q = pricing()->quote(CarbonImmutable::parse('2026-11-14'), 19, 1);

    expect($q->court_amount)->toBe(300000)->and($q->is_weekend)->toBeTrue();
});

it('booking lintas slot dihitung per jam (Jumat 17:00 2 jam = 180.000 + 250.000)', function () {
    $q = pricing()->quote(CarbonImmutable::parse('2026-11-13'), 17, 2);

    expect($q->court_amount)->toBe(430000)
        ->and($q->slot_name)->toBe('Sore → Malam')
        ->and(array_column($q->hours, 'price'))->toBe([180000, 250000]);
});

it('tanggal libur dihitung harga weekend', function () {
    Holiday::factory()->create(['date' => '2026-11-11', 'name' => 'Libur contoh']);

    expect(pricing()->quote(CarbonImmutable::parse('2026-11-11'), 7, 1)->court_amount)->toBe(200000);
});

it('menambah sewa raket dan mengurangi diskon', function () {
    $q = pricing()->quote(CarbonImmutable::parse('2026-11-11'), 7, 1, racketQty: 2, discountAmount: 20000);

    expect($q->racket_amount)->toBe(70000)
        ->and($q->discount_amount)->toBe(20000)
        ->and($q->total_amount)->toBe(200000);
});

it('menolak diskon melebihi subtotal', function () {
    pricing()->quote(CarbonImmutable::parse('2026-11-11'), 7, 1, discountAmount: 150001);
})->throws(ValidationException::class);

describe('validasi slot tarif (M11)', function () {
    it('slot default prototype valid', function () {
        $slots = [
            ['name' => 'Pagi', 'start_hour' => 6, 'end_hour' => 10],
            ['name' => 'Siang', 'start_hour' => 10, 'end_hour' => 15],
            ['name' => 'Sore', 'start_hour' => 15, 'end_hour' => 18],
            ['name' => 'Malam', 'start_hour' => 18, 'end_hour' => 23],
        ];

        expect(PricingService::coverageErrors($slots, 6, 23))->toBe([]);
    });

    it('mendeteksi jam yang belum punya tarif', function () {
        $errors = PricingService::coverageErrors([
            ['name' => 'Pagi', 'start_hour' => 6, 'end_hour' => 10],
            ['name' => 'Malam', 'start_hour' => 18, 'end_hour' => 22],
        ], 6, 23);

        expect($errors)->toContain('Jam 10:00–18:00 belum punya tarif.')
            ->toContain('Jam 22:00–23:00 belum punya tarif.');
    });

    it('mendeteksi slot tumpang tindih', function () {
        $errors = PricingService::coverageErrors([
            ['name' => 'Pagi', 'start_hour' => 6, 'end_hour' => 12],
            ['name' => 'Siang', 'start_hour' => 10, 'end_hour' => 23],
        ], 6, 23);

        expect($errors)->toContain('Slot Siang tumpang tindih dengan slot sebelumnya.');
    });
});

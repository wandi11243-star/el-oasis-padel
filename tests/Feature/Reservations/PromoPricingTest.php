<?php

declare(strict_types=1);

use App\Actions\Reservations\CreateReservation;
use App\Models\Court;
use App\Models\PriceSlot;
use App\Models\User;
use App\Services\Reservations\ReservationBillService;
use App\Settings\ClubSettings;
use Illuminate\Support\Facades\DB;

// BR-142 — promo otomatis atas sewa lapangan; price list Desember 2026

beforeEach(function () {
    $settings = app(ClubSettings::class);
    $settings->promo_enabled = true;
    $settings->promo_percent = 20;
    $settings->promo_label = 'Promo pre-opening';
    $settings->save();
    $this->court = Court::query()->ordered()->firstOrFail();
});

it('promo memotong sewa lapangan saja, tersimpan, dan masuk tagihan serta posting', function () {
    $by = User::factory()->withRole('cashier')->create();
    // Rabu 11 Nov 2026 pukul 8–10: 2 × Rp 150.000; raket 1 × Rp 35.000.
    $booking = app(CreateReservation::class)->handle(['date' => '2026-11-11', 'court_id' => $this->court->id, 'start_hour' => 8,
        'duration_hours' => 2, 'customer_name' => 'Rani', 'source' => 'walk_in', 'racket_qty' => 1, 'discount_amount' => 10000,
        'payment_mode' => 'full'], $by);

    expect($booking->only(['court_amount', 'promo_amount', 'racket_amount', 'discount_amount', 'total_amount']))
        ->toBe(['court_amount' => 300000, 'promo_amount' => 60000, 'racket_amount' => 35000, 'discount_amount' => 10000, 'total_amount' => 265000])
        ->and((int) $booking->transactions()->sum('amount'))->toBe(265000)
        ->and(collect(app(ReservationBillService::class)->data($booking)['separate'][0]['lines'])->pluck('amount')->all())
        ->toContain(-60000);

    $this->actingAs($by)->getJson(route('reservations.quote', ['date' => '2026-11-11', 'court_id' => $this->court->id,
        'start_hour' => 8, 'duration_hours' => 1]))
        ->assertOk()->assertJsonPath('promo_amount', 30000)->assertJsonPath('promo_label', 'Promo pre-opening 20%')
        ->assertJsonPath('total_amount', 120000);
});

it('promo mati tidak memotong harga', function () {
    $settings = app(ClubSettings::class);
    $settings->promo_enabled = false;
    $settings->save();
    $this->actingAs(User::factory()->withRole('cashier')->create())->getJson(route('reservations.quote', ['date' => '2026-11-11',
        'court_id' => $this->court->id, 'start_hour' => 8, 'duration_hours' => 1]))
        ->assertOk()->assertJsonPath('promo_amount', 0)->assertJsonPath('promo_label', null)->assertJsonPath('total_amount', 150000);
});

it('migrasi price list hanya mengganti tarif awal pemasangan', function () {
    $settings = app(ClubSettings::class);
    $settings->promo_enabled = false;
    $settings->save();
    $migration = require database_path('settings/2026_12_28_000002_apply_price_list_december_2026.php');
    $migration->up();

    expect(PriceSlot::query()->orderBy('start_hour')->get()->map(fn (PriceSlot $s) => [$s->start_hour, $s->end_hour, $s->weekday_price, $s->weekend_price])->all())
        ->toBe([[6, 12, 200000, 200000], [12, 17, 250000, 250000], [17, 22, 325000, 350000], [22, 24, 200000, 200000]])
        ->and(app(ClubSettings::class)->refresh()->close_hour)->toBe(24)
        ->and(app(ClubSettings::class)->promo_enabled)->toBeTrue();

    DB::table('price_slots')->where('start_hour', 6)->update(['weekday_price' => 210000]);
    $migration->up();
    expect(PriceSlot::query()->where('start_hour', 6)->value('weekday_price'))->toBe(210000);
});

<?php

declare(strict_types=1);

use App\Actions\Coaching\CompleteCoachSession;
use App\Actions\Reservations\SaveBooking;
use App\Enums\ReservationStatus;
use App\Models\Coach;
use App\Models\CoachSession;
use App\Models\Court;
use App\Models\Reservation;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Validation\ValidationException;

// BR-140 — booking trial gratis dan tidak masuk keuangan.

beforeEach(function () {
    $this->by = User::factory()->withRole('owner')->create();
    $this->coach = Coach::factory()->create(['rate_per_participant_session' => 150000]);
    $this->court = Court::query()->ordered()->firstOrFail();
});

function trialFreeInput(array $overrides = []): array
{
    return array_replace([
        'date' => '2026-11-11', 'court_id' => test()->court->id, 'start_hour' => 16, 'duration_hours' => 2,
        'customer_name' => 'Pemain Baru', 'customer_phone' => '081234567890', 'source' => 'instagram',
        'racket_qty' => 2, 'discount_amount' => 0, 'payment_mode' => 'full', 'payment_method' => 'cash',
        'coaching_enabled' => true, 'coach_id' => test()->coach->id, 'participant_count' => 3, 'is_trial' => true,
    ], $overrides);
}

function trialLedgerCount(): int
{
    return Transaction::query()->count();
}

it('booking trial beserta raket dan coaching bernilai Rp 0 tanpa pembayaran maupun transaksi', function () {
    $booking = app(SaveBooking::class)->create(trialFreeInput(), $this->by);
    $session = $booking->coachSession()->firstOrFail();

    expect($booking->is_trial)->toBeTrue()
        ->and($booking->racket_qty)->toBe(2)
        ->and([$booking->court_amount, $booking->racket_amount, $booking->promo_amount, $booking->discount_amount, $booking->total_amount])
        ->toBe([0, 0, 0, 0, 0])
        ->and($booking->paid_amount)->toBe(0)
        ->and($booking->status)->toBe(ReservationStatus::Paid)
        ->and($booking->payments()->count())->toBe(0)
        ->and($session->customerAmount())->toBe(0)
        ->and($session->coachFee())->toBe(0);

    app(CompleteCoachSession::class)->handle($session, $this->by);
    expect(trialLedgerCount())->toBe(0);
});

it('melepas tanda trial menghitung ulang harga dan tarif coach terbaru', function () {
    $booking = app(SaveBooking::class)->create(trialFreeInput(), $this->by);
    $input = trialFreeInput(['is_trial' => false]);
    unset($input['payment_mode'], $input['payment_method'], $input['coaching_enabled'], $input['coach_id'], $input['participant_count']);
    $input['customer_id'] = $booking->customer_id;

    $updated = app(SaveBooking::class)->update($booking, $input, $this->by);
    $session = CoachSession::query()->where('reservation_id', $booking->id)->firstOrFail();

    expect($updated->is_trial)->toBeFalse()
        ->and($updated->total_amount)->toBeGreaterThan(0)
        ->and($updated->status)->toBe(ReservationStatus::DownPayment)
        ->and($session->participant_rate_snapshot)->toBe(150000)
        ->and($session->customerAmount())->toBe(450000)
        ->and($session->coachFee())->toBeGreaterThan(0);
    expect(trialLedgerCount())->toBeGreaterThan(0);
});

it('booking yang sudah dibayar tidak bisa dijadikan trial sebelum dananya dikembalikan', function () {
    $booking = app(SaveBooking::class)->create(trialFreeInput(['is_trial' => false, 'coaching_enabled' => false]), $this->by);
    expect($booking->paid_amount)->toBeGreaterThan(0);
    $input = trialFreeInput(['customer_id' => $booking->customer_id]);
    unset($input['payment_mode'], $input['payment_method'], $input['coaching_enabled'], $input['coach_id'], $input['participant_count']);

    expect(fn () => app(SaveBooking::class)->update($booking, $input, $this->by))
        ->toThrow(ValidationException::class, 'Catat pengembalian dananya dulu');
    expect($booking->fresh()->is_trial)->toBeFalse();
});

it('booking trial tidak memakai jam paket member', function () {
    expect(fn () => app(SaveBooking::class)->create(trialFreeInput(['coaching_enabled' => false, 'use_member_package' => true]), $this->by))
        ->toThrow(ValidationException::class, 'tidak memakai jam paket member');
    expect(Reservation::query()->count())->toBe(0);
});

it('quote trial menampilkan gratis termasuk coaching', function () {
    $this->actingAs($this->by)->getJson(route('reservations.quote', [
        'date' => '2026-11-11', 'court_id' => $this->court->id, 'start_hour' => 16, 'duration_hours' => 2,
        'racket_qty' => 2, 'discount_amount' => 0, 'coaching_enabled' => 1, 'coach_id' => $this->coach->id,
        'participant_count' => 3, 'is_trial' => 1,
    ]))->assertOk()->assertJson([
        'trial' => true, 'court_amount' => 0, 'racket_amount' => 0, 'total_amount' => 0,
        'coaching_amount' => 0, 'booking_total_amount' => 0,
    ]);
});

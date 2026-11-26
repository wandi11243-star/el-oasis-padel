<?php

declare(strict_types=1);

use App\Enums\PaymentState;
use App\Http\Presenters\ReservationPresenter;
use App\Models\Reservation;

// BR-114: keadaan pembayaran untuk tampilan diturunkan di server.

function bookingWith(array $attributes): Reservation
{
    return Reservation::factory()->make(array_merge([
        'total_amount' => 300000,
        'paid_amount' => 0,
        'status' => 'down_payment',
    ], $attributes));
}

it('menurunkan keadaan pembayaran dari nominal dan status', function (array $attributes, PaymentState $expected) {
    expect(bookingWith($attributes)->paymentState())->toBe($expected);
})->with([
    'belum bayar' => [['paid_amount' => 0], PaymentState::Unpaid],
    'DP sebagian' => [['paid_amount' => 100000], PaymentState::Partial],
    'kurang satu rupiah masih DP' => [['paid_amount' => 299999], PaymentState::Partial],
    'lunas' => [['paid_amount' => 300000, 'status' => 'paid'], PaymentState::Paid],
    'tagihan nol dianggap lunas' => [['total_amount' => 0, 'status' => 'paid'], PaymentState::Paid],
    'batal tanpa uang' => [['status' => 'cancelled'], PaymentState::Cancelled],
    'batal dengan uang hangus' => [['paid_amount' => 100000, 'status' => 'cancelled'], PaymentState::Cancelled],
]);

it('mengirim payment_state ke frontend', function () {
    $booking = Reservation::factory()->create(['total_amount' => 300000, 'paid_amount' => 100000, 'status' => 'down_payment']);

    expect(ReservationPresenter::row($booking->load(['court', 'customer', 'coachSession'])))
        ->toMatchArray(['payment_state' => 'partial', 'remaining_amount' => 200000]);
});

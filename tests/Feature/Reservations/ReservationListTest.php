<?php

declare(strict_types=1);

use App\Actions\Reservations\CancelReservation;
use App\Actions\Reservations\CreateReservation;
use App\Actions\Reservations\DeleteReservation;
use App\Enums\PaymentState;
use App\Models\Court;
use App\Models\Reservation;
use App\Models\User;
use App\Services\Reservations\ReservationListService;
use Inertia\Testing\AssertableInertia as Assert;

// BR-118 — filter pembayaran dan ringkasan Daftar Reservasi

beforeEach(function (): void {
    $this->travelTo(now()->setDate(2026, 11, 27)->setTime(10, 0));
    $this->owner = User::factory()->withRole('owner')->create();
    $this->court = Court::query()->ordered()->firstOrFail();
});

function listBooking(string $name, int $hour, int $paid, ?string $date = null): Reservation
{
    return app(CreateReservation::class)->handle([
        'date' => $date ?? '2026-11-27', 'court_id' => test()->court->id, 'start_hour' => $hour, 'duration_hours' => 1,
        'customer_name' => $name, 'source' => 'walk_in', 'payment_mode' => 'dp', 'payment_amount' => $paid,
    ], test()->owner);
}

/** @return array{unpaid: Reservation, partial: Reservation, paid: Reservation, cancelled: Reservation} */
function listDay(): array
{
    $unpaid = listBooking('Belum Bayar', 8, 0);
    $partial = listBooking('Baru DP', 9, 50000);
    $paid = listBooking('Sudah Lunas', 10, 0);
    $paid->forceFill(['paid_amount' => $paid->total_amount, 'status' => 'paid'])->save();
    $cancelled = listBooking('Dibatalkan', 11, 40000);
    app(CancelReservation::class)->handle($cancelled, 'Tidak jadi', 0, test()->owner);
    app(DeleteReservation::class)->handle(listBooking('Terhapus', 12, 0), test()->owner);
    listBooking('Hari Lain', 13, 0, '2026-11-28');

    return ['unpaid' => $unpaid->fresh(), 'partial' => $partial->fresh(), 'paid' => $paid->fresh(), 'cancelled' => $cancelled->fresh()];
}

it('menyaring daftar menurut keadaan bayar, selaras dengan BR-114', function (string $payment, array $names): void {
    $bookings = listDay();

    $this->actingAs($this->owner)->get(route('reservations.index', ['payment' => $payment]))->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters.payment', $payment)
            ->where('reservations.data', fn ($rows) => collect($rows)->pluck('customer_name')->all() === $names));

    foreach ($bookings as $state => $booking) {
        expect($booking->paymentState())->toBe(PaymentState::from($state));
    }
})->with([
    'belum lunas' => ['outstanding', ['Belum Bayar', 'Baru DP']],
    'belum bayar' => ['unpaid', ['Belum Bayar']],
    'DP' => ['partial', ['Baru DP']],
    'lunas' => ['paid', ['Sudah Lunas']],
    'batal' => ['cancelled', ['Dibatalkan']],
]);

it('menghitung ringkasan periode tanpa terpengaruh filter pembayaran', function (): void {
    $bookings = listDay();
    $live = [$bookings['unpaid'], $bookings['partial'], $bookings['paid']];
    $expected = [
        'bookings' => 3,
        'revenue' => array_sum(array_map(fn (Reservation $r): int => $r->total_amount, $live)),
        'outstanding' => 2,
        'outstanding_amount' => $bookings['unpaid']->remainingAmount() + $bookings['partial']->remainingAmount(),
        'unpaid' => 1,
        'partial' => 1,
        'paid' => 1,
        'cancelled' => 1,
    ];
    $this->actingAs($this->owner);

    foreach ([null, 'paid', 'cancelled'] as $payment) {
        $this->get(route('reservations.index', array_filter(['payment' => $payment])))
            ->assertInertia(fn (Assert $page) => $page->where('overview', $expected));
    }
});

it('ringkasan mengikuti pencarian dan mode periode', function (): void {
    listDay();
    $this->actingAs($this->owner);

    $this->get(route('reservations.index', ['q' => 'Baru DP']))->assertInertia(fn (Assert $page) => $page
        ->where('overview.bookings', 1)->where('overview.partial', 1)->where('overview.unpaid', 0));
    $this->get(route('reservations.index', ['mode' => 'all']))->assertInertia(fn (Assert $page) => $page
        ->where('overview.bookings', 4)->where('overview.unpaid', 2));
    $this->get(route('reservations.index', ['date' => '2026-01-01']))->assertInertia(fn (Assert $page) => $page
        ->where('overview.bookings', 0)->where('overview.outstanding_amount', 0));
});

it('tautan lama dengan status tetap bekerja', function (string $status, string $payment): void {
    $this->actingAs($this->owner)->get(route('reservations.index', ['status' => $status]))->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('filters.payment', $payment)->missing('filters.status'));
})->with([['down_payment', 'outstanding'], ['paid', 'paid'], ['cancelled', 'cancelled']]);

it('menolak filter pembayaran yang tidak dikenal dan akun tanpa izin', function (): void {
    $this->actingAs($this->owner)->getJson(route('reservations.index', ['payment' => 'lunas']))->assertJsonValidationErrors('payment');
    $this->actingAs(User::factory()->withRole('investor')->create())->get(route('reservations.index'))->assertForbidden();
});

it('tautan notifikasi lama dan daftar kosong aman', function (): void {
    expect(app(ReservationListService::class)->fromStatus(null))->toBeNull()
        ->and(app(ReservationListService::class)->fromStatus('tidak-ada'))->toBeNull();
    $this->actingAs($this->owner)->get(route('reservations.index', ['mode' => 'date', 'date' => '2026-11-27', 'q' => 'RSV-TIDAK-ADA']))
        ->assertOk()->assertInertia(fn (Assert $page) => $page->has('reservations.data', 0)->where('filters.payment', null));
});

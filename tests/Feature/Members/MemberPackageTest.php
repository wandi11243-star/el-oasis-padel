<?php

declare(strict_types=1);

use App\Actions\Members\RegisterMember;
use App\Actions\Members\RenewMember;
use App\Actions\Reservations\CancelReservation;
use App\Actions\Reservations\UpdateReservation;
use App\Models\Court;
use App\Models\Customer;
use App\Models\Member;
use App\Models\Reservation;
use App\Models\Transaction;
use App\Models\User;

// BR-141 — booking memakai jam paket member yang sudah dibayar di muka

beforeEach(function () {
    $this->travelTo(now()->setDate(2026, 11, 11)->setTime(10, 0));
    $this->cashier = User::factory()->withRole('cashier')->create();
    $this->member = app(RegisterMember::class)->handle(['customer_name' => 'Nadia Member', 'package_hours' => 10], $this->cashier);
});

function packageBooking(Member $member, string $date, int $hour = 8, array $extra = []): array
{
    return array_merge([
        'date' => $date, 'court_id' => Court::query()->firstOrFail()->id, 'start_hour' => $hour, 'duration_hours' => 2,
        'customer_id' => $member->customer_id, 'source' => 'walk_in', 'racket_qty' => 1, 'discount_amount' => 0,
        'payment_mode' => 'full', 'payment_method' => 'cash', 'use_member_package' => true,
    ], $extra);
}

it('booking memakai jam paket: sewa lapangan Rp 0, raket tetap dibayar, jam terpotong', function () {
    $this->actingAs($this->cashier)->post(route('reservations.store'), packageBooking($this->member, '2026-11-20'))
        ->assertSessionHasNoErrors();

    $booking = Reservation::query()->sole();
    expect($booking->member_id)->toBe($this->member->id)
        ->and($booking->membership_period_id)->toBe($this->member->periods()->sole()->id)
        ->and($booking->court_amount)->toBe(0)
        ->and($booking->promo_amount)->toBe(0)
        ->and($booking->total_amount)->toBe(35000)
        ->and($booking->status->value)->toBe('paid')
        ->and(Transaction::query()->where('description', 'like', 'Sewa lapangan%')->count())->toBe(0);

    $this->getJson(route('reservations.quote', ['date' => '2026-11-21', 'court_id' => $booking->court_id, 'start_hour' => 8,
        'duration_hours' => 3, 'customer_id' => $this->member->customer_id, 'use_member_package' => 1]))
        ->assertOk()->assertJsonPath('membership.remaining', 8)->assertJsonPath('membership.hours', 10)
        ->assertJsonPath('court_amount', 0)->assertJsonPath('member_package', true);
});

it('menolak bila sisa jam kurang, setelah masa berlaku, atau bukan member; batal mengembalikan jam', function () {
    $as = $this->actingAs($this->cashier);
    foreach (['2026-11-20', '2026-11-21', '2026-11-22', '2026-11-23'] as $date) {
        $as->post(route('reservations.store'), packageBooking($this->member, $date))->assertSessionHasNoErrors();
    }
    // Sisa 2 jam: booking 3 jam ditolak, 2 jam diterima.
    $as->post(route('reservations.store'), packageBooking($this->member, '2026-11-24', 8, ['duration_hours' => 3]))
        ->assertSessionHasErrors(['use_member_package' => 'Sisa jam paket 2 jam, booking ini 3 jam. Perpendek booking atau bayar harga normal.']);
    $as->post(route('reservations.store'), packageBooking($this->member, '2026-11-24'))->assertSessionHasNoErrors();
    $as->post(route('reservations.store'), packageBooking($this->member, '2026-11-25'))->assertSessionHasErrors('use_member_package');

    // Tanpa paket tetap bisa booking harga normal.
    $as->post(route('reservations.store'), packageBooking($this->member, '2026-11-25', 8, ['use_member_package' => false]))->assertSessionHasNoErrors();
    expect(Reservation::query()->whereDate('date', '2026-11-25')->sole()->court_amount)->toBeGreaterThan(0);

    app(CancelReservation::class)->handle(Reservation::query()->whereDate('date', '2026-11-20')->sole(), 'Batal', 0, $this->cashier);
    $as->post(route('reservations.store'), packageBooking($this->member, '2026-11-26'))->assertSessionHasNoErrors();

    // Lewat masa berlaku (11 Des) atau bukan member.
    $as->post(route('reservations.store'), packageBooking($this->member, '2026-12-12', 8, ['duration_hours' => 1]))->assertSessionHasErrors('use_member_package');
    $stranger = Member::factory()->make(['customer_id' => Customer::factory()->create()->id]);
    $as->post(route('reservations.store'), packageBooking($stranger, '2026-11-27'))->assertSessionHasErrors('use_member_package');
    $as->post(route('reservations.recurring.store'), packageBooking($this->member, '2026-11-27') + ['weeks' => 2])->assertSessionHasErrors('use_member_package');
});

it('paket baru dipakai setelah paket lama habis; sisa paket lama dipakai lebih dulu', function () {
    $as = $this->actingAs($this->cashier);
    $as->post(route('reservations.store'), packageBooking($this->member, '2026-11-20', 8, ['duration_hours' => 9]))->assertSessionHasNoErrors();
    $new = app(RenewMember::class)->handle($this->member, ['package_hours' => 20], $this->cashier);
    $as->post(route('reservations.store'), packageBooking($this->member, '2026-11-21', 8, ['duration_hours' => 1]))->assertSessionHasNoErrors();
    $as->post(route('reservations.store'), packageBooking($this->member, '2026-11-22', 8, ['duration_hours' => 2]))->assertSessionHasNoErrors();

    expect(Reservation::query()->whereDate('date', '2026-11-21')->sole()->membership_period_id)->not->toBe($new->id)
        ->and(Reservation::query()->whereDate('date', '2026-11-22')->sole()->membership_period_id)->toBe($new->id);
});

it('ubah booking tetap memakai paket bila tidak dikirim, dan bisa dilepas ke harga normal', function () {
    $as = $this->actingAs($this->cashier);
    $as->post(route('reservations.store'), packageBooking($this->member, '2026-11-20', 8, ['payment_mode' => 'dp', 'payment_amount' => 0]))->assertSessionHasNoErrors();
    $booking = Reservation::query()->sole();

    $data = packageBooking($this->member, '2026-11-24', 10);
    unset($data['use_member_package'], $data['payment_mode'], $data['payment_method']);
    app(UpdateReservation::class)->handle($booking, $data, $this->cashier);
    expect($booking->fresh()->membership_period_id)->not->toBeNull()->and($booking->fresh()->court_amount)->toBe(0);

    $as->put(route('reservations.update', $booking), packageBooking($this->member, '2026-11-24', 10, ['use_member_package' => false]))->assertSessionHasNoErrors();
    expect($booking->fresh()->membership_period_id)->toBeNull()->and($booking->fresh()->court_amount)->toBeGreaterThan(0);
});

it('pengguna tanpa member.view tidak bisa memakai paket dan tidak melihat keadaan paket', function () {
    $clerk = User::factory()->create()->givePermissionTo(['reservation.view', 'reservation.create']);
    $this->actingAs($clerk)->post(route('reservations.store'), packageBooking($this->member, '2026-11-20'))->assertForbidden();
    $this->getJson(route('reservations.quote', ['date' => '2026-11-20', 'court_id' => Court::query()->firstOrFail()->id, 'start_hour' => 8,
        'duration_hours' => 2, 'customer_id' => $this->member->customer_id, 'use_member_package' => 1]))
        ->assertOk()->assertJsonPath('membership', null)->assertJsonPath('member_package', false);
});

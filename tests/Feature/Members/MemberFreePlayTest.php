<?php

declare(strict_types=1);

use App\Actions\Members\RenewMember;
use App\Actions\Reservations\CancelReservation;
use App\Models\Court;
use App\Models\Customer;
use App\Models\Member;
use App\Models\Reservation;
use App\Models\Transaction;
use App\Models\User;
use App\Settings\ClubSettings;

// BR-125 — jatah main gratis membership

beforeEach(function () {
    $this->travelTo(now()->setDate(2026, 11, 11)->setTime(10, 0));
    $settings = app(ClubSettings::class);
    $settings->member_free_plays = 2;
    $settings->save();
    $this->member = Member::factory()->create([
        'start_date' => '2026-11-11', 'end_date' => '2026-12-11',
        'customer_id' => Customer::factory()->create(['name' => 'Nadia Member'])->id,
    ]);
    $this->cashier = User::factory()->withRole('cashier')->create();
});

function freeBooking(Member $member, string $date, int $hour = 8, array $extra = []): array
{
    return array_merge([
        'date' => $date, 'court_id' => Court::query()->firstOrFail()->id, 'start_hour' => $hour, 'duration_hours' => 2,
        'customer_id' => $member->customer_id, 'source' => 'walk_in', 'racket_qty' => 1, 'discount_amount' => 0,
        'payment_mode' => 'full', 'payment_method' => 'cash', 'member_free_play' => true,
    ], $extra);
}

it('booking member memakai jatah: sewa lapangan Rp 0, raket tetap dibayar', function () {
    $this->actingAs($this->cashier)->post(route('reservations.store'), freeBooking($this->member, '2026-11-20'))
        ->assertSessionHasNoErrors();

    $booking = Reservation::query()->sole();
    expect($booking->member_id)->toBe($this->member->id)
        ->and($booking->court_amount)->toBe(0)
        ->and($booking->racket_amount)->toBe(35000)
        ->and($booking->total_amount)->toBe(35000)
        ->and($booking->status->value)->toBe('paid')
        ->and(Transaction::query()->where('description', 'like', 'Sewa lapangan%')->count())->toBe(0)
        ->and((int) Transaction::query()->sum('amount'))->toBe(35000);
});

it('jatah habis menolak booking gratis; booking batal mengembalikan jatah', function () {
    $as = $this->actingAs($this->cashier);
    $as->post(route('reservations.store'), freeBooking($this->member, '2026-11-20', 8))->assertSessionHasNoErrors();
    $as->post(route('reservations.store'), freeBooking($this->member, '2026-11-21', 8))->assertSessionHasNoErrors();
    $as->post(route('reservations.store'), freeBooking($this->member, '2026-11-22', 8))->assertSessionHasErrors('member_free_play');

    // Tanpa jatah tetap bisa booking dengan harga normal.
    $as->post(route('reservations.store'), freeBooking($this->member, '2026-11-22', 8, ['member_free_play' => false]))->assertSessionHasNoErrors();
    expect(Reservation::query()->whereDate('date', '2026-11-22')->sole()->court_amount)->toBeGreaterThan(0);

    app(CancelReservation::class)->handle(Reservation::query()->whereDate('date', '2026-11-20')->sole(), 'Batal', 0, $this->cashier);
    $as->post(route('reservations.store'), freeBooking($this->member, '2026-11-23', 8))->assertSessionHasNoErrors();
});

it('jatah mulai lagi setiap bulan membership dan sisa tidak dibawa', function () {
    $as = $this->actingAs($this->cashier);
    $as->post(route('reservations.store'), freeBooking($this->member, '2026-11-12', 8))->assertSessionHasNoErrors();
    $as->post(route('reservations.store'), freeBooking($this->member, '2026-12-11', 8))->assertSessionHasNoErrors();
    // Bulan pertama 11 Nov sampai 11 Des sudah terpakai dua kali.
    $as->post(route('reservations.store'), freeBooking($this->member, '2026-11-11', 8))->assertSessionHasErrors('member_free_play');
    // Setelah 11 Des membership berakhir.
    $as->post(route('reservations.store'), freeBooking($this->member, '2026-12-12', 8))->assertSessionHasErrors('member_free_play');

    app(RenewMember::class)->handle($this->member, $this->cashier); // berakhir 11 Jan 2027

    // Bulan baru: 11 Des sampai 11 Jan; booking 11 Des pindah ke bulan baru.
    $as->post(route('reservations.store'), freeBooking($this->member, '2026-12-20', 8))->assertSessionHasNoErrors();
    $as->post(route('reservations.store'), freeBooking($this->member, '2027-01-05', 8))->assertSessionHasErrors('member_free_play');
    // Bulan lama sekarang 11 Nov sampai 10 Des: satu jatah kembali tersedia.
    $as->post(route('reservations.store'), freeBooking($this->member, '2026-11-30', 8))->assertSessionHasNoErrors();
});

it('menolak pelanggan yang bukan member, jatah 0, dan booking berulang', function () {
    $as = $this->actingAs($this->cashier);
    $stranger = Member::factory()->make(['customer_id' => Customer::factory()->create()->id]);
    $as->post(route('reservations.store'), freeBooking($stranger, '2026-11-20'))->assertSessionHasErrors('member_free_play');
    $as->post(route('reservations.store'), freeBooking($this->member, '2026-11-20', 8, ['customer_id' => null, 'customer_name' => 'Nadia']))
        ->assertSessionHasErrors('member_free_play');
    $as->post(route('reservations.recurring.store'), freeBooking($this->member, '2026-11-20') + ['weeks' => 2])
        ->assertSessionHasErrors('member_free_play');

    $settings = app(ClubSettings::class);
    $settings->member_free_plays = 0;
    $settings->save();
    $as->post(route('reservations.store'), freeBooking($this->member, '2026-11-20'))->assertSessionHasErrors('member_free_play');
    expect(Reservation::query()->count())->toBe(0);
});

it('ubah booking tetap gratis tanpa menghitung dirinya, dan bisa dilepas ke harga normal', function () {
    $as = $this->actingAs($this->cashier);
    $as->post(route('reservations.store'), freeBooking($this->member, '2026-11-20', 8, ['payment_mode' => 'dp', 'payment_amount' => 0]))->assertSessionHasNoErrors();
    $as->post(route('reservations.store'), freeBooking($this->member, '2026-11-21', 8))->assertSessionHasNoErrors();
    $booking = Reservation::query()->whereDate('date', '2026-11-20')->sole();

    $as->put(route('reservations.update', $booking), freeBooking($this->member, '2026-11-24', 10))->assertSessionHasNoErrors();
    expect($booking->fresh()->member_id)->toBe($this->member->id)->and($booking->fresh()->court_amount)->toBe(0);

    $as->put(route('reservations.update', $booking), freeBooking($this->member, '2026-11-24', 10, ['member_free_play' => false]))->assertSessionHasNoErrors();
    expect($booking->fresh()->member_id)->toBeNull()->and($booking->fresh()->court_amount)->toBeGreaterThan(0);
});

it('quote menunjukkan sisa jatah dan harga gratis hanya untuk member.view', function () {
    $query = ['date' => '2026-11-20', 'court_id' => Court::query()->firstOrFail()->id, 'start_hour' => 8, 'duration_hours' => 2,
        'racket_qty' => 0, 'customer_id' => $this->member->customer_id, 'member_free_play' => 1];

    $this->actingAs($this->cashier)->getJson(route('reservations.quote', $query))
        ->assertOk()
        ->assertJsonPath('court_amount', 0)
        ->assertJsonPath('total_amount', 0)
        ->assertJsonPath('membership.remaining', 2)
        ->assertJsonPath('membership.cycle_start', '2026-11-11')
        ->assertJsonPath('membership.cycle_end', '2026-12-11');

    $viewer = User::factory()->create()->givePermissionTo('reservation.view');
    $this->actingAs($viewer)->getJson(route('reservations.quote', $query))
        ->assertOk()
        ->assertJsonPath('membership', null)
        ->assertJson(fn ($json) => $json->where('court_amount', fn ($amount) => $amount > 0)->etc());
});

it('pengguna tanpa member.view tidak bisa memakai jatah', function () {
    $clerk = User::factory()->create()->givePermissionTo(['reservation.view', 'reservation.create']);
    $this->actingAs($clerk)->post(route('reservations.store'), freeBooking($this->member, '2026-11-20'))->assertForbidden();
});

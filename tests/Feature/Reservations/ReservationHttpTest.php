<?php

declare(strict_types=1);

use App\Enums\ReservationStatus;
use App\Models\Community;
use App\Models\Court;
use App\Models\Customer;
use App\Models\Reservation;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

// M2 — Reservasi lewat HTTP (F1-07, F1-08), BR-07

beforeEach(function () {
    $this->court = Court::query()->ordered()->firstOrFail();
    $this->cashier = User::factory()->withRole('cashier')->create();
});

function bookingPayload(array $overrides = []): array
{
    return array_merge([
        'date' => '2026-11-11',
        'court_id' => test()->court->id,
        'start_hour' => 18,
        'duration_hours' => 2,
        'customer_name' => 'Siska',
        'customer_phone' => '+62 812-3456-7890',
        'source' => 'whatsapp',
        'racket_qty' => 0,
        'discount_amount' => 0,
        'payment_mode' => 'dp',
        'payment_amount' => 100000,
        'payment_method' => 'transfer',
    ], $overrides);
}

it('kasir bisa membuka jadwal & daftar, investor tidak', function () {
    $this->actingAs($this->cashier)->get(route('reservations.schedule', ['date' => '2026-11-11']))
        ->assertInertia(fn (Assert $page) => $page
            ->component('reservations/Schedule')
            ->where('date', '2026-11-11')
            ->has('courts', 3)
            ->where('openHour', 6)
            ->where('can.create', true)
            ->where('can.delete', false)
        );

    $this->actingAs($this->cashier)->get(route('reservations.index'))->assertOk();

    $investor = User::factory()->withRole('investor')->create();
    $this->actingAs($investor)->get(route('reservations.schedule'))->assertForbidden();
    $this->actingAs($investor)->post(route('reservations.store'), bookingPayload())->assertForbidden();
});

it('endpoint quote menghitung harga & mendeteksi bentrok (BR-07)', function () {
    $this->actingAs($this->cashier)
        ->getJson(route('reservations.quote', ['date' => '2026-11-13', 'court_id' => $this->court->id, 'start_hour' => 17, 'duration_hours' => 2, 'racket_qty' => 1]))
        ->assertOk()
        ->assertJson([
            'court_amount' => 430000,
            'racket_amount' => 35000,
            'total_amount' => 465000,
            'slot_name' => 'Sore → Malam',
            'is_weekend' => false,
            'has_conflict' => false,
        ]);

    $this->actingAs($this->cashier)->post(route('reservations.store'), bookingPayload(['date' => '2026-11-13']));

    $this->actingAs($this->cashier)
        ->getJson(route('reservations.quote', ['date' => '2026-11-13', 'court_id' => $this->court->id, 'start_hour' => 19, 'duration_hours' => 1]))
        ->assertJson(['has_conflict' => true]);
});

it('endpoint quote menolak jam melewati jam tutup', function () {
    $this->actingAs($this->cashier)
        ->getJson(route('reservations.quote', ['date' => '2026-11-11', 'court_id' => $this->court->id, 'start_hour' => 22, 'duration_hours' => 2]))
        ->assertStatus(422)
        ->assertJsonValidationErrors('duration_hours');
});

it('menyimpan booking & membuat pelanggan dari no. HP yang dinormalisasi', function () {
    $this->actingAs($this->cashier)->post(route('reservations.store'), bookingPayload())
        ->assertSessionHasNoErrors()
        ->assertRedirect();

    $r = Reservation::query()->with('customer')->sole();
    expect($r->status)->toBe(ReservationStatus::DownPayment)
        ->and($r->paid_amount)->toBe(100000)
        ->and($r->customer?->phone)->toBe('081234567890');

    // Booking kedua dengan no. HP sama → pelanggan yang sama.
    $this->actingAs($this->cashier)->post(route('reservations.store'), bookingPayload(['start_hour' => 8, 'customer_phone' => '0812 3456 7890']));
    expect(Customer::query()->count())->toBe(1);
});

it('menampilkan error validasi bentrok di form', function () {
    $this->actingAs($this->cashier)->post(route('reservations.store'), bookingPayload());

    $this->actingAs($this->cashier)->post(route('reservations.store'), bookingPayload(['start_hour' => 19, 'duration_hours' => 1]))
        ->assertSessionHasErrors(['start_hour' => 'Jadwal bentrok — pilih jam/lapangan lain.']);
});

it('pembayaran & pembatalan lewat HTTP', function () {
    $this->actingAs($this->cashier)->post(route('reservations.store'), bookingPayload());
    $r = Reservation::query()->sole();

    $this->actingAs($this->cashier)->post(route('reservations.payments.store', $r), ['amount' => 400000, 'method' => 'cash'])
        ->assertSessionHasNoErrors();
    expect($r->fresh()?->status)->toBe(ReservationStatus::Paid);

    $this->actingAs($this->cashier)->getJson(route('reservations.payments.index', $r))->assertJsonCount(2);

    $this->actingAs($this->cashier)->post(route('reservations.cancel', $r), ['refund_amount' => 0])
        ->assertSessionHasErrors('reason');

    $this->actingAs($this->cashier)->post(route('reservations.cancel', $r), ['reason' => 'Hujan', 'refund_amount' => 500000])
        ->assertSessionHasNoErrors();
    expect($r->fresh()?->status)->toBe(ReservationStatus::Cancelled);
});

it('hanya owner/manager yang boleh menghapus', function () {
    $this->actingAs($this->cashier)->post(route('reservations.store'), bookingPayload());
    $r = Reservation::query()->sole();

    $this->actingAs($this->cashier)->delete(route('reservations.destroy', $r))->assertForbidden();
    $this->actingAs(User::factory()->withRole('manager')->create())->delete(route('reservations.destroy', $r))
        ->assertSessionHasNoErrors();

    expect(Reservation::query()->count())->toBe(0);
});

it('daftar bisa difilter per bulan dengan ringkasan omset non-batal', function () {
    $this->actingAs($this->cashier)->post(route('reservations.store'), bookingPayload());
    $this->actingAs($this->cashier)->post(route('reservations.store'), bookingPayload(['date' => '2026-12-01']));

    $this->actingAs($this->cashier)->get(route('reservations.index', ['mode' => 'month', 'month' => '2026-11']))
        ->assertInertia(fn (Assert $page) => $page
            ->component('reservations/Index')
            ->has('reservations.data', 1)
            ->where('summary.count', 1)
            ->where('summary.revenue', 500000)
            ->where('reservations.data.0.customer_phone', '081234567890')
        );
});

it('pencarian pelanggan by nama & no. HP', function () {
    Customer::factory()->create(['name' => 'Budi Santoso', 'phone' => '081111111111']);
    Customer::factory()->create(['name' => 'Andi', 'phone' => '082222222222']);

    $this->actingAs($this->cashier)->getJson(route('customers.search', ['q' => 'budi']))
        ->assertJsonCount(1)->assertJsonPath('0.name', 'Budi Santoso');

    $this->actingAs($this->cashier)->getJson(route('customers.search', ['q' => '0822']))
        ->assertJsonCount(1)->assertJsonPath('0.name', 'Andi');
});

it('menerima quote dan booking lebih dari empat jam hingga jam tutup', function () {
    $payload = bookingPayload(['start_hour' => 17, 'duration_hours' => 6]);
    $this->actingAs($this->cashier)->getJson(route('reservations.quote', $payload))
        ->assertOk()->assertJson(['has_conflict' => false]);
    $this->post(route('reservations.store'), $payload)->assertSessionHasNoErrors();
    $booking = Reservation::query()->sole();
    expect($booking->duration_hours)->toBe(6)
        ->and($booking->slots()->count())->toBe(6);
    $this->put(route('reservations.update', $booking), bookingPayload(['start_hour' => 16, 'duration_hours' => 7]))
        ->assertSessionHasNoErrors();
    expect($booking->fresh()->duration_hours)->toBe(7);
});

it('menolak booking panjang yang melewati jam tutup', function () {
    $this->actingAs($this->cashier)->post(route('reservations.store'), bookingPayload(['start_hour' => 18, 'duration_hours' => 6]))
        ->assertSessionHasErrors('duration_hours');
    expect(Reservation::query()->count())->toBe(0);
});

it('syncs two courts into one community play and rolls up changes, no-shows and cancellations', function () {
    $community = Community::query()->create(['name' => 'Lokal Padel', 'status' => 'aktif']);
    $otherCourt = Court::query()->whereKeyNot($this->court->id)->firstOrFail();
    $payload = bookingPayload(['community_id' => $community->getKey()]);
    $this->actingAs($this->cashier)->post(route('reservations.store'), $payload)->assertRedirect();
    $this->post(route('reservations.store'), [...$payload, 'court_id' => $otherCourt->id])->assertRedirect();
    [$first, $second] = Reservation::query()->orderBy('id')->get()->all();

    $this->assertDatabaseCount('community_plays', 1);
    $this->assertDatabaseHas('community_plays', [
        'community_id' => $community->getKey(), 'played_on' => '2026-11-11', 'origin' => 'reservation',
        'play_minutes' => 120, 'court_minutes' => 240, 'courts_count' => 2,
    ]);
    $this->post(route('reservations.attendance', $second), ['attendance' => 'no_show'])->assertRedirect();
    $this->assertDatabaseHas('community_plays', ['play_minutes' => 120, 'court_minutes' => 120, 'courts_count' => 1]);
    $this->put(route('reservations.update', $first), [...$payload, 'date' => '2026-11-12'])->assertRedirect();
    $this->assertDatabaseMissing('community_plays', ['played_on' => '2026-11-11']);
    $this->assertDatabaseHas('community_plays', ['played_on' => '2026-11-12']);
    $this->post(route('reservations.cancel', $first), ['reason' => 'Uji', 'refund_amount' => 0])->assertRedirect();
    $this->assertDatabaseCount('community_plays', 0);
});

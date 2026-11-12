<?php

declare(strict_types=1);

use App\Actions\Reservations\CancelReservation;
use App\Actions\Reservations\CreateReservation;
use App\Actions\Reservations\DeleteReservation;
use App\Models\Court;
use App\Models\Reservation;
use App\Models\Transaction;
use App\Models\User;
use App\Services\Reservations\ScheduleLiveService;
use Carbon\CarbonImmutable;
use Inertia\Testing\AssertableInertia as Assert;

function liveScheduleBooking(?string $phone = '081234567890'): Reservation
{
    $owner = User::factory()->withRole('owner')->create();

    return app(CreateReservation::class)->handle([
        'date' => '2026-11-12', 'court_id' => Court::query()->ordered()->firstOrFail()->id,
        'start_hour' => 10, 'duration_hours' => 2, 'customer_name' => 'Tamu <Oasis>',
        'customer_phone' => $phone, 'source' => 'walk_in', 'payment_mode' => 'dp', 'payment_amount' => 0,
    ], $owner)->load(['court', 'customer']);
}

it('defines exact fifteen minute phase boundaries in Jakarta without changing business data', function () {
    $booking = liveScheduleBooking();
    $before = Transaction::count();
    $live = app(ScheduleLiveService::class)->snapshot([$booking], CarbonImmutable::parse('2026-11-12'), true);
    $timing = $live['bookings'][$booking->id];
    $dates = array_map(fn ($phase) => $phase['until'] === null ? null : CarbonImmutable::createFromTimestampMs($phase['until'])->setTimezone('Asia/Jakarta')->format('Y-m-d H:i:s'), $timing['phases']);
    expect($dates)->toBe(['2026-11-12 09:45:00', '2026-11-12 10:00:00', '2026-11-12 11:45:00', '2026-11-12 12:00:00', null]);
    expect(array_column($timing['phases'], 'key'))->toBe(['scheduled', 'starting_soon', 'ongoing', 'ending_soon', 'finished']);
    expect($timing['phases'][1]['countdown_to'])->toBe($timing['starts_at']);
    expect($timing['phases'][3]['countdown_to'])->toBe($timing['ends_at']);
    expect($timing['phases'][4]['contact'])->toBeNull();
    expect(Transaction::count())->toBe($before);
    expect($booking->refresh()->status->value)->toBe('down_payment');
    expect($booking->attendance)->toBeNull();
});

it('uses a server clock and Jakarta day bounds independently of the selected historical date', function () {
    $this->travelTo(CarbonImmutable::parse('2026-11-12 17:00:01', 'UTC'));
    $live = app(ScheduleLiveService::class)->snapshot([], CarbonImmutable::parse('2026-06-08'), false);
    expect($live['server_now'])->toBe(CarbonImmutable::parse('2026-11-13 00:00:01', 'Asia/Jakarta')->getTimestampMs());
    expect($live['day_start'])->toBe(CarbonImmutable::parse('2026-06-08 00:00:00', 'Asia/Jakarta')->getTimestampMs());
    expect($live['day_end'])->toBe(CarbonImmutable::parse('2026-06-09 00:00:00', 'Asia/Jakarta')->getTimestampMs());
});

it('excludes cancelled and deleted reservations even from an explicit live snapshot', function () {
    $booking = liveScheduleBooking();
    $owner = User::query()->whereKey($booking->created_by)->firstOrFail();
    app(CancelReservation::class)->handle($booking, 'Uji pembatalan', 0, $owner);
    $service = app(ScheduleLiveService::class);
    expect($service->snapshot([$booking->refresh()], CarbonImmutable::parse('2026-11-12'), true)['bookings'])->toBe([]);
    app(DeleteReservation::class)->handle($booking, $owner);
    expect($service->snapshot([$booking], CarbonImmutable::parse('2026-11-12'), true)['bookings'])->toBe([]);
});

it('builds only safe WhatsApp links with an encoded draft and no automatic send', function (?string $phone, bool $valid) {
    $booking = liveScheduleBooking($phone);
    $live = app(ScheduleLiveService::class)->snapshot([$booking], CarbonImmutable::parse('2026-11-12'), true);
    $phases = $live['bookings'][$booking->id]['phases'];
    if ($valid) {
        expect($phases[1]['contact']['url'])->toStartWith('https://wa.me/6281234567890?text=');
        expect(rawurldecode($phases[1]['contact']['url']))->toContain('Tamu <Oasis>', '10:00–12:00 WIB', 'konfirmasi kedatangannya');
        expect(rawurldecode($phases[3]['contact']['url']))->toContain('berakhir pukul 12:00 WIB');
    } else {
        expect($phases[1]['contact']['url'])->toBeNull();
        expect($phases[1]['contact']['hint'])->not->toBeNull();
    }
})->with([[null, false], ['123', false], ['081234567890', true], ['+62 812-3456-7890', true], ['81234567890', true]]);

it('gates follow-up payloads by server permission for grid and table including revocation', function (string $view) {
    $booking = liveScheduleBooking();
    $viewer = User::factory()->create();
    $viewer->givePermissionTo('reservation.view');
    $url = route('reservations.schedule', ['date' => '2026-11-12', 'view' => $view]);
    $path = 'live.bookings.'.$booking->id.'.phases.1.contact';
    $this->actingAs($viewer)->get($url)->assertInertia(fn (Assert $page) => $page->where($path, null));
    $viewer->givePermissionTo('reservation.update');
    $this->actingAs($viewer->fresh())->get($url)->assertInertia(fn (Assert $page) => $page->where($path.'.url', fn ($url) => str_starts_with($url, 'https://wa.me/')));
    $viewer->revokePermissionTo('reservation.update');
    $this->actingAs($viewer->fresh())->get($url)->assertInertia(fn (Assert $page) => $page->where($path, null));
    $this->actingAs(User::factory()->create())->get($url)->assertForbidden();
})->with(['grid', 'table']);

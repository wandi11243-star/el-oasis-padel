<?php

declare(strict_types=1);

use App\Actions\CourtBlocks\CreateCourtBlock;
use App\Actions\Reservations\CancelReservation;
use App\Actions\Reservations\CreateReservation;
use App\Actions\Reservations\DeleteReservation;
use App\Models\Court;
use App\Models\Holiday;
use App\Models\Reservation;
use App\Models\Transaction;
use App\Models\User;
use Carbon\CarbonImmutable;
use Inertia\Testing\AssertableInertia as Assert;

function scheduleViewBooking(User $by, Court $court, string $date): Reservation
{
    return app(CreateReservation::class)->handle([
        'date' => $date, 'court_id' => $court->id, 'start_hour' => 10,
        'duration_hours' => 2, 'customer_name' => 'Pemain '.$date,
        'source' => 'walk_in', 'payment_mode' => 'dp', 'payment_amount' => 0,
    ], $by);
}

beforeEach(function () {
    $this->by = User::factory()->withRole('owner')->create();
    $this->court = Court::query()->ordered()->firstOrFail();
});

it('opens the daily floor plan by default and uses the server date', function () {
    $this->travelTo(CarbonImmutable::parse('2026-11-11 12:00:00', 'Asia/Jakarta'));
    $this->actingAs($this->by)->get(route('reservations.schedule'))->assertInertia(fn (Assert $page) => $page
        ->where('date', '2026-11-11')->where('today', '2026-11-11')
        ->where('range.type', 'daily')->where('view', 'map')->has('days', 1)
        ->where('range.previous_date', '2026-11-10')->where('range.next_date', '2026-11-12')
        ->where('tableReservations', null));
});

it('shows one day on the floor plan whatever period is asked', function (string $period): void {
    scheduleViewBooking($this->by, $this->court, '2026-11-11');
    $this->actingAs($this->by)->get(route('reservations.schedule', ['date' => '2026-11-11', 'period' => $period, 'view' => 'map']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('view', 'map')->where('range.type', 'daily')
            ->where('range.start_date', '2026-11-11')->where('range.end_date', '2026-11-11')
            ->has('days', 1)->has('reservations', 1)->where('tableReservations', null));
})->with(['daily', 'weekly', 'monthly']);

it('keeps a link without a view on the period it asks for', function (string $period, string $view): void {
    $this->actingAs($this->by)->get(route('reservations.schedule', ['date' => '2026-11-11', 'period' => $period]))
        ->assertInertia(fn (Assert $page) => $page->where('view', $view)->where('range.type', $period));
})->with([['daily', 'map'], ['weekly', 'grid'], ['monthly', 'grid']]);

it('supports both views for every schedule period', function (string $period, string $view, string $start, string $end, int $cells) {
    scheduleViewBooking($this->by, $this->court, '2026-11-11');
    $this->actingAs($this->by)->get(route('reservations.schedule', ['date' => '2026-11-11', 'period' => $period, 'view' => $view]))
        ->assertInertia(fn (Assert $page) => $page
            ->component('reservations/Schedule')->where('view', $view)->where('range.type', $period)
            ->where('range.start_date', $start)->where('range.end_date', $end)->has('days', $cells)
            ->where('summary.bookings', 1)->where('summary.hours_sold', 2)
            ->has($view === 'grid' ? 'reservations' : 'tableReservations.data', 1)
            ->where('can.create', true));
})->with([
    ['daily', 'grid', '2026-11-11', '2026-11-11', 1],
    ['daily', 'table', '2026-11-11', '2026-11-11', 1],
    ['weekly', 'grid', '2026-11-09', '2026-11-15', 7],
    ['weekly', 'table', '2026-11-09', '2026-11-15', 7],
    ['monthly', 'grid', '2026-11-01', '2026-11-30', 42],
    ['monthly', 'table', '2026-11-01', '2026-11-30', 42],
]);

it('includes week boundaries across years and excludes cancelled deleted and outside bookings', function () {
    foreach (['2026-12-27', '2026-12-28', '2027-01-03', '2027-01-04'] as $date) {
        scheduleViewBooking($this->by, $this->court, $date);
    }
    $cancelled = scheduleViewBooking($this->by, $this->court, '2026-12-29');
    app(CancelReservation::class)->handle($cancelled, 'Tidak jadi', 0, $this->by);
    $deleted = scheduleViewBooking($this->by, $this->court, '2026-12-30');
    app(DeleteReservation::class)->handle($deleted, $this->by);
    $ledger = Transaction::query()->count();
    $this->actingAs($this->by)->get(route('reservations.schedule', ['date' => '2027-01-01', 'period' => 'weekly']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('range.start_date', '2026-12-28')->where('range.end_date', '2027-01-03')
            ->has('reservations', 2)->where('reservations.0.date', '2026-12-28')
            ->where('reservations.1.date', '2027-01-03')->where('summary.bookings', 2)
            ->where('days.1.bookings', 0)->where('days.2.bookings', 0));
    expect(Transaction::query()->count())->toBe($ledger);
});

it('handles leap months and month navigation without overflow', function () {
    $this->actingAs($this->by)->get(route('reservations.schedule', ['date' => '2028-02-29', 'period' => 'monthly']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('range.start_date', '2028-02-01')->where('range.end_date', '2028-02-29')
            ->where('range.previous_date', '2028-01-01')->where('range.next_date', '2028-03-01')
            ->has('days', 35)->where('days.0.date', '2028-01-31')->where('days.0.in_period', false)
            ->where('days.29.date', '2028-02-29')->where('days.29.in_period', true));
});

it('preserves court block capacity and holiday metadata over the whole week', function () {
    $inactive = Court::query()->whereKeyNot($this->court->id)->orderByDesc('id')->firstOrFail();
    $inactive->update(['is_active' => false]);
    foreach ([[$this->court, '2026-11-10'], [$inactive, '2026-11-11'], [$this->court, '2026-11-16']] as [$court, $date]) {
        app(CreateCourtBlock::class)->handle([
            'court_id' => $court->id, 'date' => $date, 'start_hour' => 6, 'end_hour' => 8, 'reason' => 'Perawatan',
        ], $this->by);
    }
    Holiday::query()->create(['date' => '2026-11-11', 'name' => 'Hari libur klub']);
    scheduleViewBooking($this->by, $this->court, '2026-11-09');
    scheduleViewBooking($this->by, $this->court, '2026-11-15');
    $this->actingAs($this->by)->get(route('reservations.schedule', ['date' => '2026-11-11', 'period' => 'weekly']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('courts', 2)->has('blocks', 2)->where('summary.capacity_hours', 236)
            ->where('summary.hours_sold', 4)->where('summary.occupancy', 1.7)
            ->where('days.0.is_weekend', false)->where('days.2.is_weekend', true)
            ->where('days.6.is_weekend', true)->where('isWeekend', true));
});

it('paginates table data on the server without changing period totals or links', function () {
    for ($day = 1; $day <= 26; $day++) {
        scheduleViewBooking($this->by, $this->court, sprintf('2026-11-%02d', $day));
    }
    $this->actingAs($this->by)->get(route('reservations.schedule', ['date' => '2026-11-11', 'period' => 'monthly', 'view' => 'table', 'page' => 2]))
        ->assertInertia(fn (Assert $page) => $page
            ->has('reservations', 0)->has('tableReservations.data', 1)->where('tableReservations.total', 26)
            ->where('tableReservations.data.0.date', '2026-11-26')->where('summary.bookings', 26)
            ->where('summary.hours_sold', 52)
            ->where('tableReservations.first_page_url', fn ($url) => str_contains($url, 'period=monthly') && str_contains($url, 'view=table')));
});

it('authorizes all periods and views by permission and keeps view-only accounts read-only', function (string $view) {
    $viewer = User::factory()->create();
    $viewer->givePermissionTo('reservation.view');
    foreach (['daily', 'weekly', 'monthly'] as $period) {
        $url = route('reservations.schedule', ['period' => $period, 'view' => $view]);
        $this->actingAs($viewer)->get($url)->assertInertia(fn (Assert $page) => $page
            ->where('can.create', false)->where('can.update', false)->where('can.delete', false));
        $this->actingAs(User::factory()->withRole('investor')->create())->get($url)->assertForbidden();
    }
})->with(['map', 'grid', 'table']);

it('rejects invalid schedule filters before loading data', function (array $query, string $field) {
    $this->actingAs($this->by)->getJson(route('reservations.schedule', $query))->assertUnprocessable()->assertJsonValidationErrors($field);
})->with([
    [['period' => 'yearly'], 'period'],
    [['view' => 'unknown'], 'view'],
    [['date' => '2026-02-30'], 'date'],
]);

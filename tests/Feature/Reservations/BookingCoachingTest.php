<?php

declare(strict_types=1);

use App\Actions\Coaching\CompleteCoachSession;
use App\Actions\Coaching\DeleteCoachSession;
use App\Actions\Coaching\SaveCoachSession;
use App\Actions\Reservations\CancelReservation;
use App\Actions\Reservations\CreateRecurringReservations;
use App\Actions\Reservations\DeleteReservation;
use App\Actions\Reservations\SaveBooking;
use App\Enums\CoachSessionStatus;
use App\Enums\ReservationStatus;
use App\Exceptions\ReservationConflictException;
use App\Models\Coach;
use App\Models\CoachSession;
use App\Models\Court;
use App\Models\Customer;
use App\Models\Payment;
use App\Models\Reservation;
use App\Models\ReservationSlot;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Activitylog\Models\Activity;

beforeEach(function () {
    $this->by = User::factory()->withRole('owner')->create();
    $this->coach = Coach::factory()->create(['rate_per_participant_session' => 150000]);
    $this->court = Court::query()->ordered()->firstOrFail();
});

function coachingBookingInput(array $overrides = []): array
{
    return array_replace([
        'date' => '2026-11-11', 'court_id' => test()->court->id, 'start_hour' => 16, 'duration_hours' => 2,
        'customer_name' => 'Murid Booking', 'source' => 'whatsapp', 'racket_qty' => 0, 'discount_amount' => 0,
        'payment_mode' => 'full', 'payment_method' => 'cash', 'coaching_enabled' => true,
        'coach_id' => test()->coach->id, 'participant_count' => 3,
    ], $overrides);
}

function bookingCoachLedger(CoachSession $session): array
{
    return Transaction::query()->with('category')->where('source_type', 'coach_session')->where('source_id', $session->id)
        ->get()->mapWithKeys(fn (Transaction $row): array => [$row->category->slug => $row->amount])->all();
}

it('creates one booking and one linked session with a per-participant session snapshot', function () {
    $booking = app(SaveBooking::class)->create(coachingBookingInput(), $this->by);
    $session = $booking->coachSession()->firstOrFail();
    expect(Reservation::count())->toBe(1)->and(CoachSession::count())->toBe(1)
        ->and($booking->slots()->count())->toBe(2)
        ->and($booking->total_amount)->toBe(360000)->and($booking->paid_amount)->toBe(360000)
        ->and($session->participant_count)->toBe(3)->and($session->participant_rate_snapshot)->toBe(150000)
        ->and($session->customerAmount())->toBe(450000)->and($session->coachFee())->toBe(400000)
        ->and($session->booking_managed)->toBeTrue()->and($session->reservation_id)->toBe($booking->id)
        ->and(bookingCoachLedger($session))->toBe([]);
    expect(Activity::query()->where('subject_type', 'coach_session')->where('subject_id', $session->id)->exists())->toBeTrue();
});

it('posts coaching income and hourly fee once when completed, separate from court payments', function () {
    $booking = app(SaveBooking::class)->create(coachingBookingInput(), $this->by);
    $session = $booking->coachSession()->firstOrFail();
    app(CompleteCoachSession::class)->handle($session, $this->by);
    app(CompleteCoachSession::class)->handle($session->refresh(), $this->by);
    expect(bookingCoachLedger($session))->toEqual(['coach_booking' => 450000, 'coach_fee' => 400000]);
    expect($booking->refresh()->paid_amount)->toBe(360000)->and($booking->payments()->count())->toBe(1);
});

it('preserves sold rates and hourly fees while rescheduling and changing participant count', function () {
    $booking = app(SaveBooking::class)->create(coachingBookingInput(), $this->by);
    $session = $booking->coachSession()->firstOrFail();
    app(CompleteCoachSession::class)->handle($session, $this->by);
    $this->coach->update(['rate_per_participant_session' => 999999, 'fee_per_hour' => 999999]);
    $updated = app(SaveBooking::class)->update($booking, coachingBookingInput(['duration_hours' => 3, 'participant_count' => 4]), $this->by);
    $session->refresh();
    expect($session->duration_minutes)->toBe(180)->and($session->participant_rate_snapshot)->toBe(150000)
        ->and($session->fee_snapshot)->toBe(200000)->and($session->customerAmount())->toBe(600000)
        ->and($session->coachFee())->toBe(600000)->and($updated->slots()->count())->toBe(3)
        ->and(bookingCoachLedger($session))->toEqual(['coach_booking' => 600000, 'coach_fee' => 600000]);
});

it('takes the selected coach rate on coach changes without creating another court booking', function () {
    $booking = app(SaveBooking::class)->create(coachingBookingInput(), $this->by);
    $other = Coach::factory()->create(['rate_per_participant_session' => 200000, 'fee_per_hour' => 100000]);
    app(SaveBooking::class)->update($booking, coachingBookingInput(['coach_id' => $other->id]), $this->by);
    $session = $booking->coachSession()->firstOrFail();
    expect($session->coach_id)->toBe($other->id)->and($session->customerAmount())->toBe(600000)
        ->and($session->coachFee())->toBe(200000)->and(Reservation::count())->toBe(1)->and(CoachSession::count())->toBe(1);
});

it('rejects missing prices, inactive coaches and invalid participant counts atomically', function (array $coachChanges, int $participants) {
    $this->coach->update($coachChanges);
    expect(fn () => app(SaveBooking::class)->create(coachingBookingInput(['participant_count' => $participants]), $this->by))->toThrow(ValidationException::class);
    expect(Reservation::count())->toBe(0)->and(CoachSession::count())->toBe(0)->and(Payment::count())->toBe(0)
        ->and(ReservationSlot::count())->toBe(0)->and(Transaction::count())->toBe(0)->and(Customer::count())->toBe(0);
})->with([[['rate_per_participant_session' => null], 3], [['is_active' => false], 3], [[], 0], [[], -1], [[], 65536], [['rate_per_participant_session' => PHP_INT_MAX], 1]]);

it('rolls back a court booking if its coach conflicts and allows adjacent sessions', function () {
    app(SaveCoachSession::class)->handle(null, ['date' => '2026-11-11', 'start_hour' => 16, 'duration_minutes' => 120, 'coach_id' => $this->coach->id, 'customer_name' => 'Sesi lain', 'status' => 'scheduled'], $this->by);
    $customers = Customer::count();
    expect(fn () => app(SaveBooking::class)->create(coachingBookingInput(), $this->by))->toThrow(ReservationConflictException::class);
    expect(Reservation::count())->toBe(0)->and(Payment::count())->toBe(0)->and(Customer::count())->toBe($customers);
    $booking = app(SaveBooking::class)->create(coachingBookingInput(['start_hour' => 18]), $this->by);
    expect($booking->coachSession()->firstOrFail()->start_hour)->toBe(18);
});

it('cancels only the add-on when coaching is removed and preserves its old snapshot', function () {
    $booking = app(SaveBooking::class)->create(coachingBookingInput(), $this->by);
    $old = $booking->coachSession()->firstOrFail();
    app(CompleteCoachSession::class)->handle($old, $this->by);
    app(SaveBooking::class)->update($booking, coachingBookingInput(['coaching_enabled' => false]), $this->by);
    expect($old->refresh()->status)->toBe(CoachSessionStatus::Cancelled)->and(bookingCoachLedger($old))->toBe([])
        ->and($booking->refresh()->status)->toBe(ReservationStatus::Paid)->and($booking->slots()->count())->toBe(2);
    expect(fn () => app(SaveCoachSession::class)->handle($old, ['date' => '2026-11-11', 'start_hour' => 16, 'duration_minutes' => 120, 'coach_id' => $this->coach->id, 'court_id' => $booking->court_id, 'customer_id' => $booking->customer_id, 'status' => 'scheduled'], $this->by))->toThrow(ValidationException::class);
    $this->coach->update(['rate_per_participant_session' => 200000]);
    app(SaveBooking::class)->update($booking, coachingBookingInput(), $this->by);
    $new = $booking->coachSession()->firstOrFail();
    expect($new->id)->not->toBe($old->id)->and($new->customerAmount())->toBe(600000)
        ->and($old->refresh()->participant_rate_snapshot)->toBe(150000);
});

it('cancels add-ons and their ledger when the booking is cancelled or deleted', function (bool $delete) {
    $booking = app(SaveBooking::class)->create(coachingBookingInput(), $this->by);
    $session = $booking->coachSession()->firstOrFail();
    app(CompleteCoachSession::class)->handle($session, $this->by);
    if ($delete) {
        app(DeleteReservation::class)->handle($booking, $this->by);
    } else {
        app(CancelReservation::class)->handle($booking, 'Batal latihan', $booking->paid_amount, $this->by);
    }
    expect($session->refresh()->status)->toBe(CoachSessionStatus::Cancelled)->and(bookingCoachLedger($session))->toBe([]);
    expect(fn () => app(CompleteCoachSession::class)->handle($session, $this->by))->toThrow(ValidationException::class);
})->with([false, true]);

it('does not revive a cancelled add-on through an old complete-session instance', function () {
    $booking = app(SaveBooking::class)->create(coachingBookingInput(), $this->by);
    $stale = $booking->coachSession()->firstOrFail();
    app(CancelReservation::class)->handle($booking, 'Batal', 0, $this->by);
    expect(fn () => app(CompleteCoachSession::class)->handle($stale, $this->by))->toThrow(ValidationException::class);
    expect(fn () => app(SaveBooking::class)->update($booking, coachingBookingInput(), $this->by))->toThrow(ValidationException::class);
    expect($booking->refresh()->status)->toBe(ReservationStatus::Cancelled);
    expect(bookingCoachLedger($stale))->toBe([]);
});

it('does not cancel the court when a booking-managed coaching session is deleted', function () {
    $booking = app(SaveBooking::class)->create(coachingBookingInput(), $this->by);
    app(DeleteCoachSession::class)->handle($booking->coachSession()->firstOrFail(), $this->by);
    expect($booking->refresh()->status)->toBe(ReservationStatus::Paid)->and($booking->slots()->count())->toBe(2)->and($booking->coachSession)->toBeNull();
});

it('protects linked coaching geometry even for Owner while allowing session completion', function () {
    $booking = app(SaveBooking::class)->create(coachingBookingInput(), $this->by);
    $session = $booking->coachSession()->firstOrFail();
    $data = ['date' => '2026-11-11', 'start_hour' => 16, 'duration_minutes' => 120, 'coach_id' => $this->coach->id, 'court_id' => $booking->court_id, 'customer_id' => $booking->customer_id, 'status' => 'completed'];
    expect(fn () => app(SaveCoachSession::class)->handle($session, array_replace($data, ['start_hour' => 17]), $this->by))->toThrow(ValidationException::class);
    app(SaveCoachSession::class)->handle($session, $data, $this->by);
    expect(bookingCoachLedger($session))->toEqual(['coach_booking' => 450000, 'coach_fee' => 400000]);
    expect(Reservation::count())->toBe(1)->and($booking->refresh()->start_hour)->toBe(16);
});

it('quotes coaching and the combined total on the server while keeping payments court-only', function () {
    $this->actingAs($this->by)->getJson(route('reservations.quote', coachingBookingInput()))->assertOk()->assertJson([
        'total_amount' => 360000, 'coaching_amount' => 450000, 'booking_total_amount' => 810000,
        'rate_per_participant_session' => 150000, 'participant_count' => 3, 'coach_has_conflict' => false,
    ]);
    $this->actingAs($this->by)->post(route('reservations.store'), coachingBookingInput(['participant_rate_snapshot' => 1, 'coaching_amount' => 1]))->assertRedirect();
    expect(Reservation::query()->firstOrFail()->paid_amount)->toBe(360000);
    expect(CoachSession::query()->firstOrFail()->customerAmount())->toBe(450000);
});

it('keeps racket charges and court discounts separate from the participant price', function () {
    $this->actingAs($this->by)->getJson(route('reservations.quote', coachingBookingInput(['racket_qty' => 1, 'discount_amount' => 10000])))
        ->assertOk()->assertJson(['total_amount' => 385000, 'coaching_amount' => 450000, 'booking_total_amount' => 835000]);
});

it('does not convert old linked hourly sessions when editing reservation details', function () {
    $legacy = app(SaveCoachSession::class)->handle(null, ['date' => '2026-11-11', 'start_hour' => 16, 'duration_minutes' => 120, 'coach_id' => $this->coach->id, 'court_id' => $this->court->id, 'customer_name' => 'Sesi lama', 'status' => 'scheduled'], $this->by);
    $booking = $legacy->reservation()->firstOrFail();
    $input = coachingBookingInput(['coaching_enabled' => null, 'customer_id' => $booking->customer_id, 'customer_name' => $booking->customer_name, 'notes' => 'Catatan baru']);
    app(SaveBooking::class)->update($booking, $input, $this->by);
    expect($legacy->refresh()->participant_rate_snapshot)->toBeNull()->and($legacy->customerAmount())->toBe(600000);
    expect(fn () => app(SaveBooking::class)->update($booking, array_replace($input, ['start_hour' => 18]), $this->by))->toThrow(ValidationException::class);
    expect($booking->refresh()->start_hour)->toBe(16);
});

it('quotes the saved add-on rate instead of a newly edited catalog rate', function () {
    $booking = app(SaveBooking::class)->create(coachingBookingInput(), $this->by);
    $this->coach->update(['rate_per_participant_session' => 999999]);
    $this->actingAs($this->by)->getJson(route('reservations.quote', coachingBookingInput(['except_id' => $booking->id])))
        ->assertOk()->assertJson(['coaching_amount' => 450000, 'rate_per_participant_session' => 150000, 'coach_has_conflict' => false, 'has_conflict' => false]);
});

it('requires coaching permission on HTTP create update and quote independently of reservation permissions', function () {
    $staff = User::factory()->create();
    $staff->givePermissionTo(['reservation.view', 'reservation.create', 'reservation.update']);
    $this->actingAs($staff)->post(route('reservations.store'), coachingBookingInput())->assertForbidden();
    $this->actingAs($staff)->getJson(route('reservations.quote', coachingBookingInput()))->assertForbidden();
    expect(Reservation::count())->toBe(0);
    $booking = app(SaveBooking::class)->create(coachingBookingInput(), $this->by);
    $this->actingAs($staff)->put(route('reservations.update', $booking), coachingBookingInput(['coaching_enabled' => false]))->assertForbidden();
    expect($booking->coachSession()->firstOrFail()->status)->toBe(CoachSessionStatus::Scheduled);
    $this->actingAs($staff)->get(route('reservations.schedule', ['date' => '2026-11-11']))->assertInertia(fn (Assert $page) => $page->where('can.coaching', false)->has('coachingOptions', 0));
    $staff->givePermissionTo('coach-session.manage');
    $this->actingAs($staff->fresh())->put(route('reservations.update', $booking), coachingBookingInput(['coaching_enabled' => false]))->assertRedirect();
    expect($booking->refresh()->coachSession)->toBeNull();
});

it('skips recurring coach conflicts and applies payment to the first successful court booking only', function () {
    app(SaveCoachSession::class)->handle(null, ['date' => '2026-11-11', 'start_hour' => 16, 'duration_minutes' => 120, 'coach_id' => $this->coach->id, 'customer_name' => 'Bentrok', 'status' => 'scheduled'], $this->by);
    $result = app(CreateRecurringReservations::class)->handle(coachingBookingInput(), 3, $this->by);
    expect($result->created)->toHaveCount(2)->and($result->skipped)->toHaveCount(1)
        ->and($result->skipped[0]['reason'])->toContain('Coach')
        ->and(array_column($result->created, 'paid_amount'))->toBe([360000, 0])
        ->and(CoachSession::query()->where('booking_managed', true)->count())->toBe(2);
});

it('keeps legacy hourly coaching unchanged and exposes server-only session quotes', function () {
    $session = app(SaveCoachSession::class)->handle(null, ['date' => '2026-11-11', 'start_hour' => 16, 'duration_minutes' => 120, 'coach_id' => $this->coach->id, 'customer_name' => 'Sesi lama', 'status' => 'scheduled'], $this->by);
    expect($session->customerAmount())->toBe(600000)->and($session->participant_rate_snapshot)->toBeNull();
    $this->actingAs($this->by)->getJson(route('coach-sessions.quote', ['coach_id' => $this->coach->id, 'duration_minutes' => 90, 'except_id' => $session->id]))->assertOk()->assertJson(['pay' => 450000, 'fee' => 300000, 'margin' => 150000]);
    $this->actingAs(User::factory()->withRole('investor')->create())->getJson(route('coach-sessions.quote', ['coach_id' => $this->coach->id, 'duration_minutes' => 90]))->assertForbidden();
});

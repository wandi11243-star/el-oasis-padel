<?php

declare(strict_types=1);

use App\Actions\Reservations\CreateReservation;
use App\Actions\Reservations\MarkTrialFollowUp;
use App\Actions\Reservations\UpdateReservation;
use App\Enums\Attendance;
use App\Models\Court;
use App\Models\Reservation;
use App\Models\User;
use App\Services\Reservations\TrialFollowUpService;
use App\Settings\ClubSettings;
use Carbon\CarbonImmutable;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Activitylog\Models\Activity;

// F6-39 — Booking trial dan follow-up WhatsApp (BR-140)

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-11-12 10:30', 'Asia/Jakarta'));
    $this->court = Court::query()->ordered()->firstOrFail();
    $this->cashier = User::factory()->withRole('cashier')->create();
});

function trialBooking(array $overrides = []): Reservation
{
    return app(CreateReservation::class)->handle(array_merge([
        'date' => '2026-11-11', 'court_id' => test()->court->id, 'start_hour' => 8, 'duration_hours' => 1,
        'customer_name' => 'Nadia', 'customer_phone' => '0812-3456-7890', 'source' => 'instagram',
        'payment_mode' => 'full', 'is_trial' => true,
    ], $overrides), test()->cashier);
}

it('menyimpan tanda trial lewat form booking dan mempertahankannya saat tidak dikirim', function () {
    $this->actingAs($this->cashier)->post(route('reservations.store'), [
        'date' => '2026-11-13', 'court_id' => $this->court->id, 'start_hour' => 9, 'duration_hours' => 1,
        'customer_name' => 'Rani', 'customer_phone' => '081234567890', 'source' => 'whatsapp',
        'racket_qty' => 0, 'discount_amount' => 0, 'payment_mode' => 'full', 'payment_method' => 'cash', 'is_trial' => true,
    ])->assertSessionHasNoErrors();
    $booking = Reservation::query()->latest('id')->firstOrFail();
    expect($booking->is_trial)->toBeTrue();

    $payload = ['date' => '2026-11-13', 'court_id' => $this->court->id, 'start_hour' => 9, 'duration_hours' => 1,
        'customer_id' => $booking->customer_id, 'source' => 'instagram', 'racket_qty' => 0, 'discount_amount' => 0];
    $this->actingAs($this->cashier)->put(route('reservations.update', $booking), $payload)->assertSessionHasNoErrors();
    expect($booking->fresh()->is_trial)->toBeTrue();
});

it('membagi trial menjadi perlu dihubungi, sudah dihubungi, dan belum main', function () {
    $finished = trialBooking();
    $todayDone = trialBooking(['date' => '2026-11-12', 'start_hour' => 8, 'duration_hours' => 2, 'customer_name' => 'Budi']);
    $ongoing = trialBooking(['date' => '2026-11-12', 'start_hour' => 10, 'customer_name' => 'Citra']);
    $future = trialBooking(['date' => '2026-11-20', 'customer_name' => 'Dewi']);
    $noShow = trialBooking(['customer_name' => 'Eko', 'start_hour' => 9]);
    $noShow->update(['attendance' => Attendance::NoShow]);
    trialBooking(['customer_name' => 'Biasa', 'is_trial' => false, 'start_hour' => 11]);
    $contacted = trialBooking(['customer_name' => 'Fajar', 'start_hour' => 12]);
    app(MarkTrialFollowUp::class)->handle($contacted, true, $this->cashier);

    $this->actingAs($this->cashier)->get(route('reservations.trials.index'))->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('reservations/Trials')
            ->where('counts', ['pending' => 2, 'done' => 1, 'upcoming' => 2])
            ->where('trials.data.0.id', $todayDone->id)
            ->where('trials.data.1.id', $finished->id)
            ->where('trials.data.1.whatsapp_url', fn (string $url) => str_starts_with($url, 'https://wa.me/6281234567890?text=Halo%20Nadia'))
            ->where('numbers', ['6281234567890'])
            ->where('can.update', true));

    $this->actingAs($this->cashier)->get(route('reservations.trials.index', ['tab' => 'upcoming']))
        ->assertInertia(fn (Assert $page) => $page->where('trials.data.0.id', $ongoing->id)
            ->where('trials.data.1.id', $future->id)->where('trials.data.0.message', null)->where('numbers', []));
});

it('mengisi template pesan dengan data booking', function () {
    app(ClubSettings::class)->fill(['trial_follow_up_message' => 'Hai {nama}! {tanggal} {jam} di {lapangan}, {klub}.'])->save();
    $booking = trialBooking();
    $row = app(TrialFollowUpService::class)->row($booking->load('court', 'customer'));

    expect($row['message'])->toBe('Hai Nadia! 11 November 2026 08.00–09.00 di '.$this->court->name.', '.app(ClubSettings::class)->club_name.'.');
});

it('menandai dan membatalkan tanda dihubungi dengan log, hanya untuk trial aktif', function () {
    $booking = trialBooking();
    $this->actingAs($this->cashier)->post(route('reservations.trials.mark', $booking), ['done' => true])->assertSessionHasNoErrors();
    expect($booking->fresh()->trial_followed_up_by)->toBe($this->cashier->id);
    $this->actingAs($this->cashier)->post(route('reservations.trials.mark', $booking), ['done' => false]);
    expect($booking->fresh()->trial_followed_up_at)->toBeNull()
        ->and(Activity::query()->whereIn('event', ['trial_followed_up', 'trial_follow_up_reset'])->count())->toBe(2);

    $regular = trialBooking(['is_trial' => false, 'start_hour' => 10]);
    expect(fn () => app(MarkTrialFollowUp::class)->handle($regular, true, $this->cashier))->toThrow(ValidationException::class);
});

it('menghapus catatan follow-up bila tanda trial dilepas', function () {
    $booking = trialBooking();
    app(MarkTrialFollowUp::class)->handle($booking, true, $this->cashier);
    app(UpdateReservation::class)->handle($booking->fresh(), [
        'date' => '2026-11-11', 'court_id' => $this->court->id, 'start_hour' => 8, 'duration_hours' => 1,
        'customer_id' => $booking->customer_id, 'source' => 'instagram', 'is_trial' => false,
    ], $this->cashier);

    expect($booking->fresh())->is_trial->toBeFalse()->trial_followed_up_at->toBeNull()->trial_followed_up_by->toBeNull();
});

it('template hanya bisa diubah pemegang settings.operational', function () {
    $this->actingAs($this->cashier)->put(route('club-settings.trial-message'), ['trial_follow_up_message' => 'Hai {nama}'])->assertForbidden();
    $investor = User::factory()->withRole('investor')->create();
    $this->actingAs($investor)->get(route('reservations.trials.index'))->assertForbidden();

    $owner = User::factory()->withRole('owner')->create();
    $this->actingAs($owner)->put(route('club-settings.trial-message'), ['trial_follow_up_message' => '  Hai {nama}  '])->assertSessionHasNoErrors();
    expect(app(ClubSettings::class)->refresh()->trial_follow_up_message)->toBe('Hai {nama}');
    $this->actingAs($owner)->put(route('club-settings.trial-message'), ['trial_follow_up_message' => ''])->assertSessionHasErrors('trial_follow_up_message');
});

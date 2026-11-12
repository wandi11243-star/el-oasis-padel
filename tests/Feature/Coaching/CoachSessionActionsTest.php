<?php

declare(strict_types=1);

use App\Actions\Coaching\CompleteCoachSession;
use App\Actions\Coaching\DeleteCoachSession;
use App\Actions\Coaching\SaveCoachSession;
use App\Enums\CoachSessionStatus;
use App\Enums\ReservationStatus;
use App\Models\Coach;
use App\Models\CoachSession;
use App\Models\Court;
use App\Models\Reservation;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Validation\ValidationException;

// M4 — Sesi coach: BR-14, BR-15 (ADR-008), BR-32
// 2026-11-11 Rabu. Coach: tarif 300.000/jam, fee 200.000/jam. Sore 180.000/jam.

beforeEach(function () {
    $this->user = User::factory()->withRole('manager')->create();
    $this->coach = Coach::factory()->create(['name' => 'Coach Rafa']);
    $this->court = Court::query()->ordered()->firstOrFail();
});

function coachSession(array $overrides = [], ?CoachSession $existing = null): CoachSession
{
    return app(SaveCoachSession::class)->handle($existing, array_merge([
        'date' => '2026-11-11',
        'start_hour' => 16,
        'duration_minutes' => 60,
        'coach_id' => test()->coach->id,
        'customer_name' => 'Maya',
        'status' => 'scheduled',
    ], $overrides), test()->user);
}

it('menyimpan snapshot tarif & fee coach', function () {
    $s = coachSession(['duration_minutes' => 90]);
    test()->coach->update(['rate_per_hour' => 999999]);

    expect($s->fresh()?->rate_snapshot)->toBe(300000)
        ->and($s->customerAmount())->toBe(450000)
        ->and($s->coachFee())->toBe(300000);
});

it('menolak sesi coach yang overlap (BR-14), sesi batal tidak dihitung', function () {
    $first = coachSession(['duration_minutes' => 90]); // 16:00–17:30

    expect(fn () => coachSession(['start_hour' => 17]))->toThrow(ValidationException::class, 'Coach sudah ada sesi');

    coachSession(['status' => 'cancelled'], $first);
    expect(coachSession(['start_hour' => 17])->exists)->toBeTrue();
});

it('sesi dengan lapangan membuat reservasi DP 0 harga normal (BR-15)', function () {
    $s = coachSession(['court_id' => $this->court->id, 'duration_minutes' => 90]);
    $r = $s->reservation()->firstOrFail();

    expect($r->duration_hours)->toBe(2) // 90 menit dibulatkan ke atas
        ->and($r->total_amount)->toBe(360000)
        ->and($r->paid_amount)->toBe(0)
        ->and($r->status)->toBe(ReservationStatus::DownPayment)
        ->and($r->notes)->toBe('Sesi coach Coach Rafa');
});

it('ubah jadwal sesi ikut memindahkan reservasi; tanpa lapangan → reservasi batal', function () {
    $s = coachSession(['court_id' => $this->court->id]);

    $s = coachSession(['court_id' => $this->court->id, 'start_hour' => 18], $s);
    expect($s->reservation()->firstOrFail()->start_hour)->toBe(18);

    $s = coachSession(['court_id' => null, 'start_hour' => 18], $s);
    expect($s->reservation()->firstOrFail()->status)->toBe(ReservationStatus::Cancelled);
});

it('bentrok lapangan membatalkan penyimpanan sesi', function () {
    coachSession(['court_id' => $this->court->id]);
    $other = Coach::factory()->create();

    expect(fn () => coachSession(['coach_id' => $other->id, 'court_id' => $this->court->id]))
        ->toThrow(ValidationException::class, 'Jadwal bentrok');
    expect(CoachSession::query()->count())->toBe(1);
});

it('selesai → income Coach Booking & expense Fee Coach; kembali terjadwal → hilang (BR-32)', function () {
    $s = coachSession(['duration_minutes' => 120]);
    $s = app(CompleteCoachSession::class)->handle($s, $this->user);

    $rows = Transaction::query()->with('category')->where('source_type', 'coach_session')->get()
        ->mapWithKeys(fn (Transaction $t) => [$t->category->slug => $t->amount])->all();
    expect($rows)->toEqual(['coach_booking' => 600000, 'coach_fee' => 400000]);

    coachSession(['duration_minutes' => 120, 'status' => 'scheduled'], $s);
    expect(Transaction::query()->where('source_type', 'coach_session')->count())->toBe(0);
});

it('hapus sesi membatalkan reservasi & menghapus transaksinya', function () {
    $s = coachSession(['court_id' => $this->court->id, 'status' => 'completed']);
    $reservationId = $s->reservation_id;

    app(DeleteCoachSession::class)->handle($s, $this->user);

    expect(CoachSession::query()->count())->toBe(0)
        ->and(Reservation::query()->find($reservationId)?->status)->toBe(ReservationStatus::Cancelled)
        ->and(Transaction::query()->where('source_type', 'coach_session')->count())->toBe(0);
});

it('coach nonaktif tidak bisa dipilih untuk sesi baru', function () {
    $this->coach->update(['is_active' => false]);
    coachSession();
})->throws(ValidationException::class, 'Coach tidak aktif');

it('sesi batal tidak bisa ditandai selesai', function () {
    $s = coachSession(['status' => CoachSessionStatus::Cancelled->value]);
    app(CompleteCoachSession::class)->handle($s, $this->user);
})->throws(ValidationException::class);

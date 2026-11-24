<?php

declare(strict_types=1);

use App\Actions\CourtBlocks\CreateCourtBlock;
use App\Actions\Reservations\CreateRecurringReservations;
use App\Actions\Reservations\CreateReservation;
use App\Enums\ReservationStatus;
use App\Enums\RevenueRecognition;
use App\Models\Community;
use App\Models\Court;
use App\Models\Customer;
use App\Models\Holiday;
use App\Models\Payment;
use App\Models\Reservation;
use App\Models\ReservationSlot;
use App\Models\Transaction;
use App\Models\User;
use App\Settings\ClubSettings;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Spatie\Activitylog\Models\Activity;

beforeEach(function () {
    $this->travelTo(now()->setDate(2026, 11, 11)->setTime(10, 0));
});

function recurringBookingInput(array $overrides = []): array
{
    return array_merge([
        'date' => '2026-11-11', 'court_id' => Court::query()->ordered()->firstOrFail()->id,
        'start_hour' => 18, 'duration_hours' => 2, 'customer_name' => 'Nadia',
        'customer_phone' => '081234567890', 'source' => 'whatsapp', 'racket_qty' => 0,
        'discount_amount' => 0, 'notes' => 'Latihan mingguan', 'payment_mode' => 'full', 'payment_method' => 'cash',
    ], $overrides);
}

it('empat minggu dengan satu booking bentrok membuat tiga dan melaporkan satu tanggal', function () {
    $by = User::factory()->withRole('cashier')->create();
    $conflict = app(CreateReservation::class)->handle(recurringBookingInput(['date' => '2026-11-18', 'customer_name' => 'Booking lain', 'customer_phone' => null]), $by);
    $result = app(CreateRecurringReservations::class)->handle(recurringBookingInput(['payment_mode' => 'dp', 'payment_amount' => 100000, 'racket_qty' => 1]), 4, $by);
    expect(array_column($result->created, 'date'))->toBe(['2026-11-11', '2026-11-25', '2026-12-02'])
        ->and($result->skipped)->toHaveCount(1)
        ->and($result->skipped[0]['date'])->toBe('2026-11-18')
        ->and($result->skipped[0]['reason'])->toContain('Jadwal bentrok')
        ->and(Str::isUuid($result->recurring_group))->toBeTrue()
        ->and(Reservation::query()->where('recurring_group', $result->recurring_group)->count())->toBe(3)
        ->and(array_column($result->created, 'paid_amount'))->toBe([100000, 0, 0])
        ->and(array_column($result->created, 'total_amount'))->toBe([535000, 535000, 535000]);
    $ids = array_column($result->created, 'id');
    expect(ReservationSlot::query()->whereIn('reservation_id', $ids)->count())->toBe(6)
        ->and(Payment::query()->whereIn('payable_id', $ids)->count())->toBe(1)
        ->and((int) Transaction::query()->where('source_type', 'reservation')->whereIn('source_id', $ids)->sum('amount'))->toBe(535000 * 3)
        ->and($conflict->fresh()->customer_name)->toBe('Booking lain')
        ->and($conflict->slots()->count())->toBe(2)
        ->and(Activity::query()->where('event', 'recurring_created')->where('causer_id', $by->id)->count())->toBe(1);
});

it('pembayaran awal berpindah ke booking pertama yang berhasil setelah tanggal awal diblokir', function (string $mode, int $paid) {
    $by = User::factory()->create();
    $input = recurringBookingInput(['payment_mode' => $mode, 'payment_amount' => 100000]);
    app(CreateCourtBlock::class)->handle(['court_id' => $input['court_id'], 'date' => $input['date'],
        'start_hour' => 18, 'end_hour' => 20, 'reason' => 'Perawatan'], $by);
    $result = app(CreateRecurringReservations::class)->handle($input, 3, $by);
    expect(array_column($result->created, 'date'))->toBe(['2026-11-18', '2026-11-25'])
        ->and(array_column($result->created, 'paid_amount'))->toBe([$paid, 0])
        ->and($result->skipped[0]['reason'])->toBe('Lapangan diblokir: Perawatan')
        ->and(Payment::query()->count())->toBe(1)
        ->and((int) Payment::query()->sum('amount'))->toBe($paid)
        ->and(Customer::query()->count())->toBe(1)
        ->and(Reservation::query()->orderBy('date')->get()[1]->status)->toBe(ReservationStatus::DownPayment);
})->with([['full', 500000], ['dp', 100000]]);

it('semua tanggal bentrok dilaporkan tanpa pelanggan reservasi pembayaran atau posting yatim', function () {
    $by = User::factory()->create();
    $input = recurringBookingInput();
    foreach (['2026-11-11', '2026-11-18'] as $date) {
        app(CreateCourtBlock::class)->handle(['court_id' => $input['court_id'], 'date' => $date,
            'start_hour' => 18, 'end_hour' => 20, 'reason' => 'Perawatan'], $by);
    }
    $result = app(CreateRecurringReservations::class)->handle($input, 2, $by);
    expect($result->created)->toBe([])->and($result->skipped)->toHaveCount(2)
        ->and(Reservation::query()->count())->toBe(0)->and(ReservationSlot::query()->count())->toBe(0)
        ->and(Payment::query()->count())->toBe(0)->and(Transaction::query()->count())->toBe(0)
        ->and(Customer::query()->count())->toBe(0)
        ->and(Activity::query()->where('event', 'recurring_created')->count())->toBe(0);
});

it('harga dan posting dihitung ulang untuk setiap tanggal termasuk hari libur', function () {
    $by = User::factory()->create();
    Holiday::query()->create(['date' => '2026-11-18', 'name' => 'Libur klub']);
    $result = app(CreateRecurringReservations::class)->handle(recurringBookingInput(['start_hour' => 8, 'duration_hours' => 1]), 3, $by);
    expect(array_column($result->created, 'total_amount'))->toBe([150000, 200000, 150000])
        ->and(array_column($result->created, 'paid_amount'))->toBe([150000, 0, 0])
        ->and(Transaction::query()->orderBy('date')->get()->map(fn ($entry) => [$entry->date->toDateString(), $entry->amount])->all())
        ->toBe([['2026-11-11', 150000], ['2026-11-18', 200000], ['2026-11-25', 150000]]);
});

it('mode omset paid hanya memposting pembayaran booking pertama', function () {
    $settings = app(ClubSettings::class);
    $settings->revenue_recognition = RevenueRecognition::Paid;
    $settings->save();
    $by = User::factory()->create();
    $result = app(CreateRecurringReservations::class)->handle(recurringBookingInput(['payment_mode' => 'dp', 'payment_amount' => 100000]), 3, $by);
    expect($result->created)->toHaveCount(3)->and((int) Transaction::query()->sum('amount'))->toBe(100000)
        ->and(Transaction::query()->sole()->date->toDateString())->toBe('2026-11-11')
        ->and(Transaction::query()->sole()->source_id)->toBe($result->created[0]['id']);
});

it('maksimal dua belas minggu termasuk tanggal awal dan melintasi pergantian tahun', function () {
    $result = app(CreateRecurringReservations::class)->handle(recurringBookingInput(), 12, User::factory()->create());
    expect($result->created)->toHaveCount(12)->and($result->skipped)->toBe([])
        ->and($result->created[0]['date'])->toBe('2026-11-11')
        ->and($result->created[11]['date'])->toBe('2027-01-27')
        ->and(ReservationSlot::query()->count())->toBe(24)
        ->and(Payment::query()->count())->toBe(1);
});

it('batas jumlah minggu divalidasi langsung oleh Action sebelum mutasi', function (int $weeks) {
    expect(fn () => app(CreateRecurringReservations::class)->handle(recurringBookingInput(), $weeks, User::factory()->create()))
        ->toThrow(ValidationException::class);
    expect(Reservation::query()->count())->toBe(0)->and(Customer::query()->count())->toBe(0);
})->with([-1, 0, 13, 100]);

it('validasi non-bentrok tidak ditelan sebagai tanggal dilewati dan membatalkan batch', function () {
    $by = User::factory()->create();
    Holiday::query()->create(['date' => '2026-11-11', 'name' => 'Libur klub']);
    // Minggu pertama valid (tarif 200rb), minggu kedua diskon melebihi tarif 150rb.
    expect(fn () => app(CreateRecurringReservations::class)->handle(recurringBookingInput([
        'start_hour' => 8, 'duration_hours' => 1, 'discount_amount' => 175000,
    ]), 2, $by))->toThrow(ValidationException::class);
    expect(Reservation::query()->count())->toBe(0)->and(Payment::query()->count())->toBe(0)
        ->and(Customer::query()->count())->toBe(0)->and(Transaction::query()->count())->toBe(0);
});

it('kegagalan tak terduga membatalkan seluruh batch tanpa mempertahankan pembayaran parsial', function () {
    $by = User::factory()->create();
    $input = recurringBookingInput();
    $logsBefore = Activity::query()->count();
    Reservation::created(function (Reservation $reservation): void {
        if ($reservation->date->toDateString() === '2026-11-18') {
            throw new RuntimeException('Simulasi kegagalan database');
        }
    });
    try {
        expect(fn () => app(CreateRecurringReservations::class)->handle($input, 3, $by))
            ->toThrow(RuntimeException::class, 'Simulasi kegagalan database');
    } finally {
        Reservation::flushEventListeners();
        Reservation::clearBootedModels();
    }
    expect(Reservation::query()->count())->toBe(0)->and(ReservationSlot::query()->count())->toBe(0)
        ->and(Payment::query()->count())->toBe(0)->and(Transaction::query()->count())->toBe(0)
        ->and(Customer::query()->count())->toBe(0)->and(Activity::query()->count())->toBe($logsBefore);
});

it('kasir dapat membuat batch dan menerima rincian hasil melalui flash Inertia', function () {
    $by = User::factory()->withRole('cashier')->create();
    $this->actingAs($by)->from(route('reservations.schedule'))->post(route('reservations.recurring.store'), recurringBookingInput(['weeks' => 2, 'recurring_group' => 'grup-dari-client']))
        ->assertRedirect(route('reservations.schedule'))->assertSessionHasNoErrors()
        ->assertInertiaFlash('recurring_reservations.created.0.date', '2026-11-11')
        ->assertInertiaFlash('recurring_reservations.created.1.paid_amount', 0)
        ->assertInertiaFlash('recurring_reservations.skipped', [])
        ->assertInertiaFlash('toast.type', 'success');
    expect(Reservation::query()->where('recurring_group', 'grup-dari-client')->count())->toBe(0)
        ->and(Reservation::query()->distinct()->pluck('recurring_group'))->toHaveCount(1);
});

it('hasil parsial dikirim sebagai peringatan beserta alasan tanggal dilewati', function () {
    $by = User::factory()->withRole('cashier')->create();
    app(CreateReservation::class)->handle(recurringBookingInput(['date' => '2026-11-18']), $by);
    $this->actingAs($by)->post(route('reservations.recurring.store'), recurringBookingInput(['weeks' => 4]))
        ->assertSessionHasNoErrors()->assertInertiaFlash('toast.type', 'warning')
        ->assertInertiaFlash('recurring_reservations.skipped.0.date', '2026-11-18')
        ->assertInertiaFlash('recurring_reservations.created.2.date', '2026-12-02');
});

it('HTTP memvalidasi jumlah minggu termasuk untuk Owner', function (mixed $weeks) {
    $this->actingAs(User::factory()->withRole('owner')->create())
        ->post(route('reservations.recurring.store'), recurringBookingInput(['weeks' => $weeks]))->assertSessionHasErrors('weeks');
    expect(Reservation::query()->count())->toBe(0);
})->with([0, 13, 1.5, 'abc', null]);

it('investor coach dan user tanpa izin create ditolak', function (string $role) {
    $this->actingAs(User::factory()->withRole($role)->create())->post(route('reservations.recurring.store'), recurringBookingInput(['weeks' => 2]))->assertForbidden();
    expect(Reservation::query()->count())->toBe(0);
})->with(['investor', 'coach']);

it('izin create granular cukup tanpa nama peran dan view saja tidak cukup', function () {
    $viewer = User::factory()->create();
    $viewer->givePermissionTo('reservation.view');
    $this->actingAs($viewer)->post(route('reservations.recurring.store'), recurringBookingInput(['weeks' => 2]))->assertForbidden();
    $creator = User::factory()->create();
    $creator->givePermissionTo('reservation.create');
    $this->actingAs($creator)->post(route('reservations.recurring.store'), recurringBookingInput(['weeks' => 2]))->assertSessionHasNoErrors();
    expect(Reservation::query()->count())->toBe(2);
});

it('booking biasa tetap tanpa grup dan batch terpisah mendapat UUID berbeda', function () {
    $by = User::factory()->withRole('cashier')->create();
    $this->actingAs($by)->post(route('reservations.store'), recurringBookingInput())->assertSessionHasNoErrors();
    expect(Reservation::query()->sole()->recurring_group)->toBeNull();
    $one = app(CreateRecurringReservations::class)->handle(recurringBookingInput(['date' => '2026-11-12']), 1, $by);
    $two = app(CreateRecurringReservations::class)->handle(recurringBookingInput(['date' => '2026-11-13']), 1, $by);
    expect($one->recurring_group)->not->toBe($two->recurring_group);
});

it('syncs recurring community bookings without replacing a manual play for the same date', function (): void {
    $actor = User::factory()->withRole('manager')->create();
    $community = Community::query()->create(['name' => 'Komunitas rutin', 'city' => 'Pekanbaru', 'status' => 'aktif']);
    DB::table('community_plays')->insert([
        'community_id' => $community->getKey(), 'played_on' => '2026-11-11',
        'origin' => 'manual', 'play_minutes' => 60, 'court_minutes' => 60, 'courts_count' => 1, 'notes' => 'Riwayat asli',
    ]);
    $result = app(CreateRecurringReservations::class)->handle(recurringBookingInput(['community_id' => $community->getKey()]), 2, $actor);
    expect($result->created)->toHaveCount(2);
    $this->assertDatabaseHas('community_plays', ['played_on' => '2026-11-11', 'origin' => 'manual', 'notes' => 'Riwayat asli']);
    $this->assertDatabaseHas('community_plays', ['played_on' => '2026-11-18', 'origin' => 'reservation', 'play_minutes' => 120]);
    $this->actingAs($actor)->delete(route('reservations.destroy', $result->created[0]['id']))->assertRedirect();
    $this->delete(route('reservations.destroy', $result->created[1]['id']))->assertRedirect();
    $this->assertDatabaseCount('community_plays', 1);
    $this->assertDatabaseHas('community_plays', ['played_on' => '2026-11-11', 'origin' => 'manual', 'notes' => 'Riwayat asli']);
});

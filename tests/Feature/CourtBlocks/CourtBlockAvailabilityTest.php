<?php

declare(strict_types=1);

use App\Actions\CourtBlocks\CreateCourtBlock;
use App\Actions\Reservations\CreateReservation;
use App\Actions\Reservations\UpdateReservation;
use App\Models\Court;
use App\Models\CourtBlock;
use App\Models\Reservation;
use App\Models\ReservationSlot;
use App\Models\Transaction;
use App\Models\User;
use App\Services\AvailabilityService;
use App\Services\Dashboard\CourtCapacityService;
use App\Services\Dashboard\MetricsService;
use App\Services\Dashboard\PeriodResolver;
use Carbon\CarbonImmutable;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;

function courtBlockBooking(User $by, Court $court, int $start = 8): Reservation
{
    return app(CreateReservation::class)->handle([
        'date' => '2026-11-11', 'court_id' => $court->id, 'start_hour' => $start,
        'duration_hours' => 2, 'customer_name' => 'Nadia', 'source' => 'walk_in', 'payment_mode' => 'full',
    ], $by);
}

function existingCourtBlock(Court $court, array $overrides = []): CourtBlock
{
    return app(CreateCourtBlock::class)->handle(array_merge([
        'court_id' => $court->id, 'date' => '2026-11-11', 'start_hour' => 10,
        'end_hour' => 12, 'reason' => 'Perawatan lapangan',
    ], $overrides), User::factory()->create());
}

it('blokir terdeteksi quote hanya pada tanggal lapangan dan jam yang bertumpuk (BR-11)', function () {
    $court = Court::query()->ordered()->firstOrFail();
    existingCourtBlock($court);
    $availability = app(AvailabilityService::class);
    $date = CarbonImmutable::parse('2026-11-11');
    expect($availability->hasCourtConflict($date, $court->id, 10, 1))->toBeTrue()
        ->and($availability->hasCourtConflict($date, $court->id, 9, 2))->toBeTrue()
        ->and($availability->hasCourtConflict($date, $court->id, 8, 2))->toBeFalse()
        ->and($availability->hasCourtConflict($date, $court->id, 12, 1))->toBeFalse()
        ->and($availability->hasCourtConflict($date->addDay(), $court->id, 10, 1))->toBeFalse();
    $other = Court::query()->where('id', '!=', $court->id)->firstOrFail();
    expect($availability->hasCourtConflict($date, $other->id, 10, 1))->toBeFalse();
});

it('booking baru di blokir ditolak dengan alasan dan tanpa posting atau slot (BR-11)', function () {
    $by = User::factory()->create();
    $court = Court::query()->ordered()->firstOrFail();
    existingCourtBlock($court);
    try {
        courtBlockBooking($by, $court, 10);
        test()->fail('Booking pada blokir harus ditolak.');
    } catch (ValidationException $exception) {
        expect($exception->errors()['start_hour'][0])->toBe('Lapangan diblokir: Perawatan lapangan');
    }
    expect(Reservation::query()->count())->toBe(0)->and(ReservationSlot::query()->count())->toBe(0)
        ->and(Transaction::query()->count())->toBe(0);
});

it('edit ke jam blokir dibatalkan dan slot serta posting lama tetap', function () {
    $by = User::factory()->create();
    $court = Court::query()->ordered()->firstOrFail();
    $booking = courtBlockBooking($by, $court);
    existingCourtBlock($court);
    $amount = (int) Transaction::query()->sum('amount');
    expect(fn () => app(UpdateReservation::class)->handle($booking, [
        'date' => '2026-11-11', 'court_id' => $court->id, 'start_hour' => 10,
        'duration_hours' => 2, 'customer_name' => 'Nadia', 'source' => 'walk_in',
    ], $by))->toThrow(ValidationException::class);
    expect($booking->fresh()->start_hour)->toBe(8)
        ->and($booking->slots()->orderBy('hour')->pluck('hour')->all())->toBe([8, 9])
        ->and((int) Transaction::query()->sum('amount'))->toBe($amount);
});

it('kapasitas dan tren harian bulanan tahunan mengurangi jam blokir (BR-55)', function () {
    $by = User::factory()->create();
    $court = Court::query()->ordered()->firstOrFail();
    courtBlockBooking($by, $court);
    existingCourtBlock($court);
    $metrics = app(MetricsService::class);
    $resolver = app(PeriodResolver::class);
    $day = $resolver->resolve('daily', '2026-11-11', null, null);
    $month = $resolver->resolve('monthly', null, 11, 2026);
    $year = $resolver->resolve('yearly', null, null, 2026);
    expect($metrics->operations($day)['capacity_hours'])->toBe(49)
        ->and($metrics->operations($day)['occupancy'])->toBe(4.1)
        ->and($metrics->operations($month)['capacity_hours'])->toBe(3 * 17 * 30 - 2)
        ->and($metrics->operations($year)['capacity_hours'])->toBe(3 * 17 * 365 - 2)
        ->and($metrics->occupancyTrend($month)['values'][10])->toBe(4.1)
        ->and($metrics->occupancyTrend($year)['values'][10])->toBe(round(2 / (3 * 17 * 30 - 2) * 100, 1));
});

it('kapasitas hanya mengurangi lapangan aktif dan jam di dalam operasional', function () {
    $court = Court::query()->ordered()->firstOrFail();
    Court::query()->where('id', '!=', $court->id)->update(['is_active' => false]);
    CourtBlock::factory()->create(['court_id' => $court->id, 'start_hour' => 0, 'end_hour' => 8]);
    // Data historis/import dapat bertumpuk: setiap jam hanya dikurangi sekali.
    CourtBlock::factory()->create(['court_id' => $court->id, 'start_hour' => 7, 'end_hour' => 9]);
    CourtBlock::factory()->create(['court_id' => Court::query()->where('is_active', false)->firstOrFail()->id]);
    $date = CarbonImmutable::parse('2026-11-11');
    expect(app(CourtCapacityService::class)->daily($date, $date))->toBe(['2026-11-11' => 14]);
});

it('blokir seluruh jam menghasilkan kapasitas nol tanpa pembagian nol', function () {
    $court = Court::query()->ordered()->firstOrFail();
    Court::query()->where('id', '!=', $court->id)->update(['is_active' => false]);
    existingCourtBlock($court, ['start_hour' => 0, 'end_hour' => 24]);
    $period = app(PeriodResolver::class)->resolve('daily', '2026-11-11', null, null);
    expect(app(MetricsService::class)->operations($period)['capacity_hours'])->toBe(0)
        ->and(app(MetricsService::class)->operations($period)['occupancy'])->toBe(0.0)
        ->and(app(MetricsService::class)->occupancyTrend($period)['values'])->toBe([0.0]);
});

it('jadwal mengirim blokir dan ringkasan server serta quote melaporkan bentrok', function () {
    $court = Court::query()->ordered()->firstOrFail();
    $block = existingCourtBlock($court);
    $this->actingAs(User::factory()->withRole('cashier')->create());
    $this->get(route('reservations.schedule', ['date' => '2026-11-11']))->assertInertia(fn (Assert $page) => $page
        ->has('blocks', 1)->where('blocks.0.id', $block->id)->where('blocks.0.reason', 'Perawatan lapangan')
        ->where('summary.capacity_hours', 49));
    $this->getJson(route('reservations.quote', ['date' => '2026-11-11', 'court_id' => $court->id, 'start_hour' => 10, 'duration_hours' => 2]))
        ->assertOk()->assertJsonPath('has_conflict', true);
});

it('lapangan dengan blokir tidak bisa dihapus melalui pengaturan', function () {
    $court = Court::query()->ordered()->firstOrFail();
    existingCourtBlock($court);
    $this->actingAs(User::factory()->withRole('manager')->create())
        ->delete(route('club-settings.courts.destroy', $court))->assertSessionHasErrors('court');
    expect($court->fresh())->not->toBeNull();
});

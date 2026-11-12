<?php

declare(strict_types=1);

use App\Actions\CourtBlocks\CreateCourtBlock;
use App\Actions\CourtBlocks\DeleteCourtBlock;
use App\Actions\Reservations\CancelReservation;
use App\Actions\Reservations\CreateReservation;
use App\Models\Court;
use App\Models\CourtBlock;
use App\Models\Reservation;
use App\Models\Transaction;
use App\Models\User;
use App\Services\Dashboard\CourtCapacityService;
use Carbon\CarbonImmutable;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Activitylog\Models\Activity;

function managedCourtBlockData(Court $court, array $overrides = []): array
{
    return array_merge(['court_id' => $court->id, 'date' => '2026-11-11',
        'start_hour' => 10, 'end_hour' => 12, 'reason' => 'Perawatan lapangan'], $overrides);
}

it('manager membuat dan menghapus blokir melalui pengaturan serta semua mutasi tercatat', function () {
    $by = User::factory()->withRole('manager')->create();
    $court = Court::query()->ordered()->firstOrFail();
    $this->actingAs($by)->post(route('club-settings.court-blocks.store'), managedCourtBlockData($court))->assertSessionHasNoErrors();
    $block = CourtBlock::query()->sole();
    expect((int) $block->getAttribute('created_by'))->toBe($by->id);
    $this->get(route('club-settings.show', ['tab' => 'courts']))->assertInertia(fn (Assert $page) => $page
        ->component('club-settings/Index')->has('courtBlocks', 1)->where('courtBlocks.0.id', $block->id)
        ->where('courtBlocks.0.date', '2026-11-11')->where('courtBlocks.0.reason', 'Perawatan lapangan'));
    $this->delete(route('club-settings.court-blocks.destroy', $block))->assertSessionHasNoErrors();
    expect(CourtBlock::query()->count())->toBe(0)
        ->and(Activity::query()->where('log_name', 'court_block')->where('event', 'blocked')->where('causer_id', $by->id)->count())->toBe(1)
        ->and(Activity::query()->where('log_name', 'court_block')->where('event', 'unblocked')->where('causer_id', $by->id)->count())->toBe(1);
});

it('blokir bertumpuk ditolak termasuk overlap sebagian dan mencakup seluruh blokir', function (int $start, int $end) {
    $by = User::factory()->create();
    $court = Court::query()->ordered()->firstOrFail();
    app(CreateCourtBlock::class)->handle(managedCourtBlockData($court), $by);
    expect(fn () => app(CreateCourtBlock::class)->handle(managedCourtBlockData($court, ['start_hour' => $start, 'end_hour' => $end]), $by))
        ->toThrow(ValidationException::class);
    expect(CourtBlock::query()->count())->toBe(1)
        ->and(Activity::query()->where('event', 'blocked')->count())->toBe(1);
})->with([[10, 12], [9, 11], [11, 13], [9, 13], [10, 11]]);

it('blokir berdampingan dan lapangan atau tanggal berbeda diperbolehkan', function () {
    $by = User::factory()->create();
    $court = Court::query()->ordered()->firstOrFail();
    $other = Court::query()->where('id', '!=', $court->id)->firstOrFail();
    foreach ([[], ['start_hour' => 8, 'end_hour' => 10], ['start_hour' => 12, 'end_hour' => 14],
        ['court_id' => $other->id], ['date' => '2026-11-12']] as $data) {
        app(CreateCourtBlock::class)->handle(managedCourtBlockData($court, $data), $by);
    }
    expect(CourtBlock::query()->count())->toBe(5);
});

it('blokir pada booking aktif ditolak dan tidak mengubah slot pembayaran atau pengeluaran', function () {
    $by = User::factory()->withRole('owner')->create();
    $court = Court::query()->ordered()->firstOrFail();
    $booking = app(CreateReservation::class)->handle([
        'date' => '2026-11-11', 'court_id' => $court->id, 'start_hour' => 10, 'duration_hours' => 2,
        'customer_name' => 'Nadia', 'source' => 'walk_in', 'payment_mode' => 'full',
    ], $by);
    $amount = (int) Transaction::query()->sum('amount');
    $this->actingAs($by)->post(route('club-settings.court-blocks.store'), managedCourtBlockData($court))->assertSessionHasErrors('start_hour');
    expect(CourtBlock::query()->count())->toBe(0)->and($booking->slots()->count())->toBe(2)
        ->and($booking->payments()->count())->toBe(1)->and((int) Transaction::query()->sum('amount'))->toBe($amount);

    app(CancelReservation::class)->handle($booking, 'Dibatalkan pelanggan', $booking->paid_amount, $by);
    $block = app(CreateCourtBlock::class)->handle(managedCourtBlockData($court), $by);
    expect($block->start_hour)->toBe(10)->and($booking->slots()->count())->toBe(0);
});

it('hapus blokir memulihkan kapasitas dan memperbolehkan booking kembali', function () {
    $by = User::factory()->create();
    $court = Court::query()->ordered()->firstOrFail();
    $block = app(CreateCourtBlock::class)->handle(managedCourtBlockData($court), $by);
    $date = CarbonImmutable::parse('2026-11-11');
    expect(app(CourtCapacityService::class)->daily($date, $date)['2026-11-11'])->toBe(49);
    app(DeleteCourtBlock::class)->handle($block, $by);
    expect(app(CourtCapacityService::class)->daily($date, $date)['2026-11-11'])->toBe(51);
    $booking = app(CreateReservation::class)->handle([
        'date' => '2026-11-11', 'court_id' => $court->id, 'start_hour' => 10, 'duration_hours' => 2,
        'customer_name' => 'Nadia', 'source' => 'walk_in', 'payment_mode' => 'full',
    ], $by);
    expect($booking->slots()->count())->toBe(2)->and(Reservation::query()->count())->toBe(1);
});

it('validasi Action menolak jam urutan tanggal lapangan dan alasan tidak valid', function (array $data) {
    $by = User::factory()->create();
    $court = Court::query()->ordered()->firstOrFail();
    expect(fn () => app(CreateCourtBlock::class)->handle(managedCourtBlockData($court, $data), $by))->toThrow(ValidationException::class);
    expect(CourtBlock::query()->count())->toBe(0);
})->with([
    [['start_hour' => -1]], [['start_hour' => 24]], [['start_hour' => 10.5]],
    [['end_hour' => 25]], [['end_hour' => 0]], [['end_hour' => 10]], [['end_hour' => 9]],
    [['date' => '2026-02-30']], [['court_id' => 999999]], [['reason' => '']], [['reason' => str_repeat('a', 256)]],
]);

it('kasir investor dan coach tidak boleh mengelola blokir', function (string $role) {
    $by = User::factory()->create();
    $court = Court::query()->ordered()->firstOrFail();
    $block = app(CreateCourtBlock::class)->handle(managedCourtBlockData($court), $by);
    $this->actingAs(User::factory()->withRole($role)->create());
    $this->post(route('club-settings.court-blocks.store'), managedCourtBlockData($court))->assertForbidden();
    $this->delete(route('club-settings.court-blocks.destroy', $block))->assertForbidden();
    expect(CourtBlock::query()->count())->toBe(1);
})->with(['cashier', 'investor', 'coach']);

it('peran custom dengan settings.operational dapat mengelola blokir', function () {
    $by = User::factory()->create();
    $by->givePermissionTo('settings.operational');
    $court = Court::query()->ordered()->firstOrFail();
    $this->actingAs($by)->post(route('club-settings.court-blocks.store'), managedCourtBlockData($court))->assertSessionHasNoErrors();
    $block = CourtBlock::query()->sole();
    $this->delete(route('club-settings.court-blocks.destroy', $block))->assertSessionHasNoErrors();
    expect(CourtBlock::query()->count())->toBe(0);
});

<?php

declare(strict_types=1);

use App\Actions\Reservations\CreateReservation;
use App\Models\Court;
use App\Models\Transaction;
use App\Models\User;
use App\Services\Dashboard\MetricsService;
use App\Services\Dashboard\PeriodResolver;
use Inertia\Testing\AssertableInertia;
use Inertia\Testing\AssertableInertia as Assert;

// M1 Dashboard v1 (F1-10) — docs/04 BR-50..BR-58

it('periode mingguan dari hari Rabu = Senin s/d Minggu (BR-50)', function () {
    $p = app(PeriodResolver::class)->resolve('weekly', '2026-11-11', null, null);

    expect($p->start->toDateString())->toBe('2026-11-09')
        ->and($p->end->toDateString())->toBe('2026-11-15')
        ->and($p->label)->toBe('Mingguan — 9 Nov s/d 15 Nov 2026');
});

it('label bulanan & harian berbahasa Indonesia', function () {
    $r = app(PeriodResolver::class);

    expect($r->resolve('monthly', '2026-11-11', 7, 2026)->label)->toBe('Bulanan — Juli 2026')
        ->and($r->resolve('daily', '2026-11-11', null, null)->label)->toBe('Harian — Rabu, 11 November 2026');
});

it('grafik per hari untuk ≤ 62 hari, per bulan untuk tahunan (BR-57)', function () {
    $r = app(PeriodResolver::class);
    $m = app(MetricsService::class);

    expect($m->trend($r->resolve('monthly', null, 11, 2026))['labels'])->toHaveCount(30)
        ->and($m->trend($r->resolve('yearly', null, null, 2026))['labels'])
        ->toBe(['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des']);
});

it('KPI bulanan dihitung dari buku besar & reservasi non-batal (BR-52..55)', function () {
    $owner = User::factory()->withRole('owner')->create();
    $court = Court::query()->ordered()->firstOrFail();
    $book = fn (array $o) => app(CreateReservation::class)->handle(array_merge([
        'date' => '2026-11-11', 'court_id' => $court->id, 'start_hour' => 18, 'duration_hours' => 2,
        'customer_name' => 'A', 'source' => 'walk_in', 'payment_mode' => 'full',
    ], $o), $owner);

    $book([]);                                  // 500.000, 2 jam
    $book(['start_hour' => 8, 'duration_hours' => 1]); // 150.000, 1 jam
    Transaction::factory()->create(['date' => '2026-11-12', 'amount' => 350000]);              // F&B
    Transaction::factory()->expense()->create(['date' => '2026-11-15', 'amount' => 1000000]); // listrik
    Transaction::factory()->create(['date' => '2026-10-31', 'amount' => 999999]);             // bulan lain

    $this->actingAs($owner)->get(route('dashboard', ['period' => 'monthly', 'month' => 11, 'year' => 2026]))
        ->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard')
            ->where('periodLabel', 'Bulanan — November 2026')
            ->where('financials.revenue', 1000000)
            ->where('financials.expenses', 1000000)
            ->where('financials.profit', 0)
            ->where('financials.target', 450000000)
            ->where('operations.bookings', 2)
            ->where('operations.hours_sold', 3)
            ->where('operations.capacity_hours', 3 * 17 * 30)
            ->missing('trend') // deferred
            ->loadDeferredProps(fn (Assert $reload) => $reload
                ->where('trend.revenue.10', 650000)
                ->where('trend.profit.14', -1000000)
                ->has('occupancy.values', 30)
            )
        );
});

it('kasir tidak menerima data keuangan sama sekali', function () {
    Transaction::factory()->create(['date' => '2026-11-12']);

    $this->actingAs(User::factory()->withRole('cashier')->create())->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('canFinancials', false)
            ->where('financials', null)
            ->where('trend', null)
            ->has('operations')
        );
});

it('default periode mengikuti tanggal data terakhir (BR-51)', function () {
    Transaction::factory()->create(['date' => '2026-07-16']);

    $this->actingAs(User::factory()->withRole('investor')->create())->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('periodLabel', 'Bulanan — Juli 2026')
            ->where('filters.month', 7)
            ->where('hasData', true)
        );
});

it('menandai apakah periode yang dilihat memuat hari ini menurut server', function (array $query, bool $current): void {
    $this->travelTo(now()->setDate(2026, 11, 26)->setTime(10, 0));

    $this->actingAs(User::factory()->withRole('owner')->create())
        ->get(route('dashboard', $query))->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('today', '2026-11-26')->where('isCurrentPeriod', $current));
})->with([
    'bulan ini' => [['period' => 'monthly', 'year' => 2026, 'month' => 11], true],
    'bulan lalu' => [['period' => 'monthly', 'year' => 2026, 'month' => 10], false],
    'hari ini' => [['period' => 'daily', 'date' => '2026-11-26'], true],
    'kemarin' => [['period' => 'daily', 'date' => '2026-11-25'], false],
    'minggu ini dari Senin' => [['period' => 'weekly', 'date' => '2026-11-23'], true],
    'minggu lalu' => [['period' => 'weekly', 'date' => '2026-11-22'], false],
    'tahun ini' => [['period' => 'yearly', 'year' => 2026], true],
    'tahun depan' => [['period' => 'yearly', 'year' => 2027], false],
]);

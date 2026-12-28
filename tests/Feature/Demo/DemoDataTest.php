<?php

declare(strict_types=1);

use App\Actions\Demo\LoadDemoData;
use App\Models\ClubEvent;
use App\Models\Coach;
use App\Models\CoachSession;
use App\Models\Customer;
use App\Models\Employee;
use App\Models\Member;
use App\Models\Partnership;
use App\Models\PayrollRun;
use App\Models\Reservation;
use App\Models\ReservationSlot;
use App\Models\Transaction;
use App\Models\TransactionCategory;
use App\Models\User;
use App\Services\Dashboard\MetricsService;
use App\Services\Dashboard\PeriodResolver;
use App\Settings\ClubSettings;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoUsersSeeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->travelTo(now()->setDate(2026, 7, 16)->setTime(18, 0));
});

it('data contoh punya snapshot Juni tetap dan mengikuti alur bisnis nyata', function () {
    $this->seed(DemoUsersSeeder::class);
    $before = now()->toIso8601String();
    // Faker's destructor reseeds MT; collect objects left by previous tests first.
    gc_collect_cycles();
    mt_srand(99);
    $nextRandom = mt_rand();
    mt_srand(99);
    // Measure the generator itself, excluding console test doubles and their RNG use.
    app(LoadDemoData::class)->handle();
    expect(mt_rand())->toBe($nextRandom);
    $metrics = app(MetricsService::class);
    $period = app(PeriodResolver::class)->resolve('monthly', null, 6, 2026);
    $f = $metrics->financials($period);
    $o = $metrics->operations($period);
    $snapshot = ['revenue' => $f['revenue'], 'expenses' => $f['expenses'], 'profit' => $f['profit'], 'bookings' => $o['bookings'], 'hours_sold' => $o['hours_sold'], 'capacity_hours' => $o['capacity_hours'], 'occupancy' => $o['occupancy'], 'coach_sessions' => $o['coach_sessions'], 'active_members' => $o['active_members']];
    expect($snapshot)->toBe(['revenue' => 279830000, 'expenses' => 96290000, 'profit' => 183540000, 'bookings' => 423, 'hours_sold' => 574, 'capacity_hours' => 1530, 'occupancy' => 37.5, 'coach_sessions' => 27, 'active_members' => 3]);
    $sum = fn (string $slug) => (int) Transaction::query()->whereBetween('date', ['2026-06-01', '2026-06-30'])->where('category_id', TransactionCategory::idFor($slug))->sum('amount');
    expect($sum('membership'))->toBe(19825000)->and($sum('salary'))->toBe(24000000)->and($sum('event_registration'))->toBe(36000000)->and($sum('event_cost'))->toBe(12500000)->and($sum('sponsorship'))->toBe(60000000);
    expect(CoachSession::query()->distinct()->count('coach_id'))->toBe(3);
    expect(Coach::count())->toBe(3)->and(ClubEvent::count())->toBe(4)->and(Partnership::count())->toBe(3)->and(Member::count())->toBe(10)->and(Employee::count())->toBe(5)->and(Customer::count())->toBe(40)->and(PayrollRun::count())->toBe(2);
    expect(Reservation::query()->min('date'))->toBe('2026-06-01')->and(Reservation::query()->max('date'))->toBe('2026-07-16');
    expect(Transaction::query()->where('source_type', 'payroll_run')->pluck('date')->map(fn ($date) => $date->toDateString())->sort()->values()->all())->toBe(['2026-06-01', '2026-07-01']);
    expect(ReservationSlot::count())->toBe((int) Reservation::query()->where('status', '!=', 'cancelled')->sum('duration_hours'))
        ->and(CoachSession::query()->whereNotNull('reservation_id')->count())->toBe(CoachSession::count())
        ->and(Reservation::query()->where('status', 'cancelled')->count())->toBeGreaterThan(0)
        ->and(Reservation::query()->where('status', 'down_payment')->count())->toBeGreaterThan(0)
        ->and(now()->toIso8601String())->toBe($before);
    $this->assertGuest();
    $this->actingAs(User::query()->where('email', 'owner@eloasis.test')->firstOrFail())->get(route('dashboard', ['month' => 6, 'year' => 2026]))
        ->assertInertia(fn (Assert $page) => $page->where('financials.revenue', $f['revenue'])->where('operations.hours_sold', $o['hours_sold']));
    $rows = Transaction::count();
    expect(fn () => app(LoadDemoData::class)->handle())->toThrow(RuntimeException::class, 'sudah ada');
    expect(Transaction::count())->toBe($rows);
});

it('seeder ditolak di production sebelum membuat data', function () {
    $environment = app()->environment();
    app()->instance('env', 'production');
    try {
        expect(fn () => app(LoadDemoData::class)->handle())->toThrow(RuntimeException::class, 'production');
    } finally {
        app()->instance('env', $environment);
    }
    expect(User::count())->toBe(0)->and(Transaction::count())->toBe(0);
});

it('data operasional yang sudah ada tidak ditimpa', function () {
    $this->seed(DemoUsersSeeder::class);
    $customer = Customer::factory()->create();
    expect(fn () => app(LoadDemoData::class)->handle())->toThrow(RuntimeException::class, 'sudah ada');
    expect(Customer::sole()->id)->toBe($customer->id)->and(Transaction::count())->toBe(0);
});

it('pengaturan khusus tidak diganti oleh data contoh', function () {
    $this->seed(DemoUsersSeeder::class);
    $settings = app(ClubSettings::class);
    $settings->racket_price = 10000;
    $settings->save();
    expect(fn () => app(LoadDemoData::class)->handle())->toThrow(RuntimeException::class, 'pengaturan');
    expect($settings->racket_price)->toBe(10000)->and(Customer::count())->toBe(0);
});

it('kegagalan posting rollback data contoh serta memulihkan clock dan auth', function () {
    $this->seed(DemoUsersSeeder::class);
    $before = now()->toIso8601String();
    $fail = true;
    Transaction::creating(function () use (&$fail): void {
        if ($fail) {
            throw new RuntimeException('gagal posting contoh');
        }
    });
    try {
        expect(fn () => app(LoadDemoData::class)->handle())->toThrow(RuntimeException::class, 'gagal posting');
    } finally {
        $fail = false;
    }
    expect(Transaction::count())->toBe(0)->and(Customer::count())->toBe(0)->and(Employee::count())->toBe(0)->and(Coach::count())->toBe(1)
        ->and(now()->toIso8601String())->toBe($before)->and(Auth::user())->toBeNull();
    $lock = Cache::lock('el-oasis:demo-data', 3600);
    expect($lock->get())->toBeTrue();
    $lock->release();
});

it('data contoh tidak otomatis dipanggil oleh DatabaseSeeder', function () {
    $this->seed(DatabaseSeeder::class);
    expect(Reservation::count())->toBe(0)->and(Member::count())->toBe(0)->and(Transaction::count())->toBe(0);
});

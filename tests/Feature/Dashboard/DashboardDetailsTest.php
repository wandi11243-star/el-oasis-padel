<?php

declare(strict_types=1);

use App\Actions\Coaching\SaveCoachSession;
use App\Actions\Events\RecordEventFinance;
use App\Actions\Reservations\CancelReservation;
use App\Actions\Reservations\CreateReservation;
use App\Actions\Reservations\DeleteReservation;
use App\Enums\EventStatus;
use App\Enums\PartnershipStatus;
use App\Enums\RevenueRecognition;
use App\Enums\TransactionType;
use App\Models\ClubEvent;
use App\Models\Coach;
use App\Models\Court;
use App\Models\Partnership;
use App\Models\Transaction;
use App\Models\TransactionCategory;
use App\Models\User;
use App\Services\Dashboard\DashboardDetailsService;
use App\Services\Dashboard\MetricsService;
use App\Services\Dashboard\Period;
use App\Services\Dashboard\PeriodResolver;
use App\Settings\ClubSettings;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->travelTo(now()->setDate(2026, 11, 11)->setTime(10, 0));
});

function dashboardMonth(): Period
{
    return app(PeriodResolver::class)->resolve('monthly', null, 11, 2026);
}

it('komposisi memakai ledger positif dalam periode dan diurutkan terbesar (BR-59)', function () {
    Transaction::factory()->create(['date' => '2026-11-01', 'amount' => 100000, 'category_id' => TransactionCategory::idFor('fnb')]);
    Transaction::factory()->create(['date' => '2026-11-30', 'amount' => 200000, 'category_id' => TransactionCategory::idFor('fnb')]);
    Transaction::factory()->create(['date' => '2026-11-11', 'amount' => 500000, 'category_id' => TransactionCategory::idFor('pro_shop')]);
    Transaction::factory()->create(['date' => '2026-11-11', 'amount' => 0, 'category_id' => TransactionCategory::idFor('membership')]);
    Transaction::factory()->create(['date' => '2026-10-31', 'amount' => 9000000]);
    Transaction::factory()->create(['date' => '2026-12-01', 'amount' => 8000000]);
    Transaction::factory()->expense()->create(['date' => '2026-11-11', 'amount' => 700000]);
    $service = app(DashboardDetailsService::class);
    $income = $service->categoryAmounts(dashboardMonth(), TransactionType::Income);
    $expense = $service->categoryAmounts(dashboardMonth(), TransactionType::Expense);
    expect(array_column($income, 'slug'))->toBe(['pro_shop', 'fnb'])
        ->and(array_column($income, 'amount'))->toBe([500000, 300000])
        ->and($expense)->toHaveCount(1)->and($expense[0]['amount'])->toBe(700000);
});

it('proyeksi event tidak masuk komposisi sebelum posting dan pendapatan lain mengecualikan sewa (BR-59/60)', function () {
    $by = User::factory()->create();
    $event = ClubEvent::factory()->create(['start_date' => '2026-11-11', 'end_date' => '2026-11-11']);
    $service = app(DashboardDetailsService::class);
    expect($service->categoryAmounts(dashboardMonth(), TransactionType::Income))->toBe([]);
    $by->givePermissionTo('event.post-finance');
    app(RecordEventFinance::class)->handle($event, ['type' => 'income', 'amount' => 15000000, 'date' => '2026-11-11', 'description' => 'Penerimaan peserta', 'method' => 'cash', 'token' => (string) Str::uuid()], $by);
    Transaction::factory()->create(['date' => '2026-11-11', 'amount' => 500000, 'category_id' => TransactionCategory::idFor('court_rental')]);
    Transaction::factory()->create(['date' => '2026-11-11', 'amount' => 35000, 'category_id' => TransactionCategory::idFor('racket_rental')]);
    Transaction::factory()->create(['date' => '2026-11-11', 'amount' => 100000, 'category_id' => TransactionCategory::idFor('fnb')]);
    $other = $service->otherIncome(dashboardMonth());
    expect(array_column($other, 'slug'))->toBe(['event_registration', 'fnb'])
        ->and(array_column($other, 'amount'))->toBe([15000000, 100000]);
});

it('sumber booking memakai jumlah dan total tagihan non-batal dalam periode meski belum dibayar (BR-60)', function () {
    $settings = app(ClubSettings::class);
    $settings->revenue_recognition = RevenueRecognition::Paid;
    $settings->save();
    $by = User::factory()->create();
    $book = fn (array $data) => app(CreateReservation::class)->handle(array_merge([
        'date' => '2026-11-11', 'court_id' => Court::query()->ordered()->firstOrFail()->id,
        'start_hour' => 8, 'duration_hours' => 1, 'customer_name' => 'Nadia',
        'source' => 'whatsapp', 'payment_mode' => 'dp', 'payment_amount' => 0,
    ], $data), $by);
    $book([]);
    $book(['start_hour' => 9]);
    $book(['start_hour' => 10, 'source' => 'walk_in']);
    $cancelled = $book(['start_hour' => 11, 'source' => 'instagram']);
    app(CancelReservation::class)->handle($cancelled, 'Batal', 0, $by);
    $deleted = $book(['start_hour' => 12, 'source' => 'other']);
    app(DeleteReservation::class)->handle($deleted, $by);
    $book(['date' => '2026-10-11', 'source' => 'other']);
    expect(app(DashboardDetailsService::class)->bookingSources(dashboardMonth()))->toBe([
        ['source' => 'whatsapp', 'count' => 2, 'amount' => 300000],
        ['source' => 'walk_in', 'count' => 1, 'amount' => 120000],
    ])->and(Transaction::query()->count())->toBe(0);
});

it('event mendatang memakai hari ini status urutan dan batas lima (BR-61)', function () {
    $ongoing = ClubEvent::factory()->create(['start_date' => '2026-11-10', 'end_date' => '2026-11-11', 'status' => EventStatus::Ongoing]);
    for ($day = 12; $day <= 18; $day++) {
        ClubEvent::factory()->create(['start_date' => sprintf('2026-11-%02d', $day), 'end_date' => sprintf('2026-11-%02d', $day)]);
    }
    ClubEvent::factory()->create(['start_date' => '2026-11-01', 'end_date' => '2026-11-10']);
    ClubEvent::factory()->create(['status' => EventStatus::Completed]);
    ClubEvent::factory()->create(['status' => EventStatus::Cancelled]);
    $events = app(DashboardDetailsService::class)->upcomingEvents();
    expect($events)->toHaveCount(5)->and($events[0]['id'])->toBe($ongoing->id)
        ->and(array_column($events, 'start_date'))->toBe(['2026-11-10', '2026-11-12', '2026-11-13', '2026-11-14', '2026-11-15'])
        ->and($events[0])->not->toHaveKey('registration_fee')->not->toHaveKey('budget')->not->toHaveKey('actual_cost');
});

it('promo hanya status aktif maksimal enam tanpa nilai kontrak atau biaya (BR-61)', function () {
    for ($day = 1; $day <= 8; $day++) {
        Partnership::factory()->create(['start_date' => sprintf('2026-11-%02d', $day)]);
    }
    foreach ([PartnershipStatus::Draft, PartnershipStatus::Completed, PartnershipStatus::Cancelled] as $status) {
        Partnership::factory()->create(['start_date' => '2026-12-01', 'status' => $status]);
    }
    $rows = app(DashboardDetailsService::class)->activePartnerships();
    expect($rows)->toHaveCount(6)->and($rows[0]['start_date'])->toBe('2026-11-08')
        ->and(array_unique(array_column($rows, 'status')))->toBe(['active'])
        ->and($rows[0])->not->toHaveKey('contract_value')->not->toHaveKey('cost');
});

it('KPI sesi coach menghitung sesi non-batal di rentang (BR-56)', function () {
    $by = User::factory()->create();
    $coach = Coach::factory()->create();
    foreach ([['2026-11-11', 8, 'scheduled'], ['2026-11-11', 10, 'completed'], ['2026-11-11', 12, 'cancelled'], ['2026-10-11', 8, 'scheduled']] as [$date, $hour, $status]) {
        app(SaveCoachSession::class)->handle(null, ['date' => $date, 'start_hour' => $hour, 'duration_minutes' => 60,
            'coach_id' => $coach->id, 'customer_name' => 'Murid', 'status' => $status], $by);
    }
    expect(app(MetricsService::class)->operations(dashboardMonth())['coach_sessions'])->toBe(2);
});

it('owner manager dan investor menerima detail keuangan melalui deferred props', function (string $role) {
    Transaction::factory()->create(['date' => '2026-11-11', 'amount' => 123456]);
    $this->actingAs(User::factory()->withRole($role)->create())->get(route('dashboard', ['month' => 11, 'year' => 2026]))
        ->assertInertia(fn (Assert $page) => $page->missing('revenueComposition')->missing('bookingSources')
            ->loadDeferredProps('financial-details', fn (Assert $reload) => $reload
                ->where('revenueComposition.0.amount', 123456)->where('otherIncomeByCategory.0.amount', 123456)
                ->where('bookingSources', [])->where('expenseByCategory', [])));
})->with(['owner', 'manager', 'investor']);

it('kasir tidak menerima detail keuangan termasuk permintaan partial langsung', function () {
    Transaction::factory()->create(['date' => '2026-11-11', 'amount' => 987654321]);
    ClubEvent::factory()->create();
    Partnership::factory()->create();
    $response = $this->actingAs(User::factory()->withRole('cashier')->create())->get(route('dashboard'));
    $response
        ->assertInertia(fn (Assert $page) => $page->where('financials', null)->where('trend', null)
            ->where('revenueComposition', null)->where('expenseByCategory', null)->where('bookingSources', null)->where('otherIncomeByCategory', null)
            ->loadDeferredProps('club-activity', fn (Assert $reload) => $reload->has('upcomingEvents', 1)->has('activePartnerships', 1)
                ->missing('upcomingEvents.0.registration_fee')->missing('activePartnerships.0.contract_value')));
    $this->withHeaders(['X-Inertia' => 'true', 'X-Inertia-Version' => $response->inertiaPage()['version'], 'X-Inertia-Partial-Component' => 'Dashboard',
        'X-Inertia-Partial-Data' => 'revenueComposition,expenseByCategory,bookingSources,otherIncomeByCategory'])
        ->get(route('dashboard'))->assertOk()->assertJsonPath('props.revenueComposition', null)
        ->assertJsonPath('props.expenseByCategory', null)->assertJsonPath('props.bookingSources', null)->assertJsonPath('props.otherIncomeByCategory', null);
});

it('izin keuangan yang dicabut tidak dapat diambil melalui deferred request lama', function () {
    Transaction::factory()->create(['date' => '2026-11-11', 'amount' => 100000]);
    $user = User::factory()->create();
    $user->givePermissionTo(['dashboard.view', 'dashboard.view-financials']);
    $response = $this->actingAs($user)->get(route('dashboard'))->assertInertia(fn (Assert $page) => $page->missing('revenueComposition'));
    $user->revokePermissionTo('dashboard.view-financials');
    $this->withHeaders(['X-Inertia' => 'true', 'X-Inertia-Version' => $response->inertiaPage()['version'], 'X-Inertia-Partial-Component' => 'Dashboard', 'X-Inertia-Partial-Data' => 'revenueComposition'])
        ->get(route('dashboard'))->assertOk()->assertJsonPath('props.revenueComposition', null);
});

it('kegiatan klub tetap tampil tanpa transaksi dan tidak mengikuti periode dashboard', function () {
    $event = ClubEvent::factory()->create();
    $program = Partnership::factory()->create();
    $this->actingAs(User::factory()->withRole('cashier')->create())->get(route('dashboard', ['month' => 1, 'year' => 2020]))
        ->assertInertia(fn (Assert $page) => $page->where('hasData', true)->where('operations.coach_sessions', 0)
            ->loadDeferredProps('club-activity', fn (Assert $reload) => $reload
                ->where('upcomingEvents.0.id', $event->id)->where('activePartnerships.0.id', $program->id)));
});

it('detail dashboard kosong mengembalikan daftar kosong dengan aman', function () {
    $details = app(DashboardDetailsService::class);
    expect($details->categoryAmounts(dashboardMonth(), TransactionType::Income))->toBe([])
        ->and($details->categoryAmounts(dashboardMonth(), TransactionType::Expense))->toBe([])
        ->and($details->otherIncome(dashboardMonth()))->toBe([])->and($details->bookingSources(dashboardMonth()))->toBe([])
        ->and($details->upcomingEvents())->toBe([])->and($details->activePartnerships())->toBe([])
        ->and(app(MetricsService::class)->hasData())->toBeFalse();
});

<?php

declare(strict_types=1);

use App\Enums\CoachSessionStatus;
use App\Models\Coach;
use App\Models\CoachSession;
use App\Models\Customer;
use App\Models\Member;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

// BR-136 — analitik coach

beforeEach(function () {
    $this->travelTo(now()->setDate(2026, 11, 24)->setTime(10, 0));
});

function analyticsSession(Coach $coach, array $attributes): CoachSession
{
    return CoachSession::factory()->create($attributes + ['coach_id' => $coach->id, 'duration_minutes' => 60, 'status' => CoachSessionStatus::Completed]);
}

it('menghitung panggilan, jam, status, dan customer unik per bulan', function () {
    $coach = Coach::factory()->create(['name' => 'Rafa']);
    Coach::factory()->create(['name' => 'Dina']);
    $x = Customer::factory()->create(['name' => 'Xena']);
    $y = Customer::factory()->create(['name' => 'Yudi']);
    Member::factory()->create(['customer_id' => $x->id, 'end_date' => '2026-12-31']);
    analyticsSession($coach, ['date' => '2026-11-02', 'customer_id' => $x->id, 'customer_name' => 'Xena']);
    analyticsSession($coach, ['date' => '2026-11-10', 'customer_id' => $x->id, 'customer_name' => 'Xena', 'duration_minutes' => 90, 'status' => CoachSessionStatus::Scheduled]);
    analyticsSession($coach, ['date' => '2026-11-12', 'customer_id' => $y->id, 'customer_name' => 'Yudi', 'duration_minutes' => 120, 'booking_managed' => true, 'participant_count' => 3]);
    analyticsSession($coach, ['date' => '2026-11-05', 'customer_id' => $y->id, 'customer_name' => 'Yudi', 'status' => CoachSessionStatus::Cancelled]);
    analyticsSession($coach, ['date' => '2026-10-20', 'customer_id' => $x->id, 'customer_name' => 'Xena']);

    $this->actingAs(User::factory()->withRole('manager')->create())->get(route('coach-sessions.index', ['month' => '2026-11']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters.analytics', 'month')
            ->where('analytics.totals', ['calls' => 3, 'minutes' => 270, 'average_minutes' => 90, 'completed' => 2, 'scheduled' => 1,
                'cancelled' => 1, 'customers' => 2, 'members' => 1, 'participants' => 5])
            ->has('analytics.coaches', 2)
            ->where('analytics.coaches.0.name', 'Rafa')
            ->where('analytics.coaches.0.calls', 3)->where('analytics.coaches.0.minutes', 270)
            ->where('analytics.coaches.0.cancelled', 1)->where('analytics.coaches.0.customers_count', 2)
            ->where('analytics.coaches.0.members_count', 1)->where('analytics.coaches.0.last_session', '2026-11-12')
            ->where('analytics.coaches.0.customers.0', ['customer_id' => $x->id, 'name' => 'Xena', 'is_member' => true,
                'calls' => 2, 'minutes' => 150, 'last_session' => '2026-11-10'])
            ->where('analytics.coaches.0.customers.1.is_member', false)
            ->where('analytics.coaches.1.name', 'Dina')->where('analytics.coaches.1.calls', 0));
});

it('semua waktu mencakup bulan lain dan filter coach membatasi hasil', function () {
    $rafa = Coach::factory()->create(['name' => 'Rafa']);
    $dina = Coach::factory()->create(['name' => 'Dina']);
    analyticsSession($rafa, ['date' => '2026-11-02', 'customer_name' => 'Tamu A']);
    analyticsSession($rafa, ['date' => '2026-10-02', 'customer_name' => 'Tamu A']);
    analyticsSession($dina, ['date' => '2026-10-03', 'customer_name' => 'Tamu B']);
    $this->actingAs(User::factory()->withRole('manager')->create());

    $this->get(route('coach-sessions.index', ['month' => '2026-11', 'analytics' => 'all']))
        ->assertInertia(fn (Assert $page) => $page->where('filters.analytics', 'all')
            ->where('analytics.totals.calls', 3)->where('analytics.totals.customers', 2));
    $this->get(route('coach-sessions.index', ['month' => '2026-11', 'analytics' => 'all', 'coach' => $rafa->id]))
        ->assertInertia(fn (Assert $page) => $page->where('analytics.totals.calls', 2)->has('analytics.coaches', 1)
            ->where('analytics.coaches.0.customers_count', 1)->where('analytics.coaches.0.customers.0.calls', 2));
    $this->get(route('coach-sessions.index', ['analytics' => 'tahun']))->assertSessionHasErrors('analytics');
});

it('sesi tanpa customer_id dikelompokkan menurut nama murid', function () {
    $coach = Coach::factory()->create();
    analyticsSession($coach, ['date' => '2026-11-02', 'customer_id' => null, 'customer_name' => 'Budi Walkin']);
    analyticsSession($coach, ['date' => '2026-11-03', 'customer_id' => null, 'customer_name' => ' budi walkin ']);

    $this->actingAs(User::factory()->withRole('manager')->create())->get(route('coach-sessions.index', ['month' => '2026-11']))
        ->assertInertia(fn (Assert $page) => $page->where('analytics.totals.customers', 1)
            ->where('analytics.coaches.0.customers.0.customer_id', null)->where('analytics.coaches.0.customers.0.calls', 2));
});

it('coach hanya melihat analitik miliknya sendiri', function () {
    $user = User::factory()->withRole('coach')->create();
    $own = Coach::factory()->create(['name' => 'Milik Saya', 'user_id' => $user->id]);
    $other = Coach::factory()->create(['name' => 'Coach Lain']);
    analyticsSession($own, ['date' => '2026-11-02', 'customer_name' => 'A']);
    analyticsSession($other, ['date' => '2026-11-02', 'customer_name' => 'B']);
    analyticsSession($other, ['date' => '2026-11-03', 'customer_name' => 'C']);

    $this->actingAs($user)->get(route('coach-sessions.index', ['month' => '2026-11', 'coach' => $other->id]))
        ->assertInertia(fn (Assert $page) => $page->where('analytics.totals.calls', 0)->has('analytics.coaches', 0));
    $this->get(route('coach-sessions.index', ['month' => '2026-11']))
        ->assertInertia(fn (Assert $page) => $page->where('analytics.totals.calls', 1)->has('analytics.coaches', 1)
            ->where('analytics.coaches.0.name', 'Milik Saya')->where('analytics.totals.customers', 1));
});

it('coach nonaktif tanpa sesi tidak ditampilkan', function () {
    Coach::factory()->create(['name' => 'Pensiun', 'is_active' => false]);
    $this->actingAs(User::factory()->withRole('manager')->create())->get(route('coach-sessions.index'))
        ->assertInertia(fn (Assert $page) => $page->has('analytics.coaches', 0));
});

it('tabel sesi berhalaman tetapi ringkasan bulan menghitung semua sesi', function () {
    $coach = Coach::factory()->create();
    foreach (range(1, 27) as $i) {
        analyticsSession($coach, ['date' => '2026-11-'.str_pad((string) min($i, 28), 2, '0', STR_PAD_LEFT), 'customer_name' => 'Murid '.$i]);
    }
    $this->actingAs(User::factory()->withRole('manager')->create());

    $this->get(route('coach-sessions.index', ['month' => '2026-11']))->assertInertia(fn (Assert $page) => $page
        ->has('sessions', 25)->where('pagination.total', 27)->where('pagination.last_page', 2)
        ->where('summary.count', 27)->where('analytics.totals.calls', 27));
    $this->get(route('coach-sessions.index', ['month' => '2026-11', 'page' => 2]))->assertInertia(fn (Assert $page) => $page
        ->has('sessions', 2)->where('sessions.1.customer_name', 'Murid 27')->where('summary.count', 27));
});

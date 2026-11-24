<?php

declare(strict_types=1);

use App\Models\Community;
use App\Models\Customer;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

it('records one play per WIB date and keeps minutes across courts separate', function (): void {
    $this->travelTo(Carbon::parse('2026-11-23 17:30:00', 'UTC'));
    $community = Community::query()->create(['name' => 'Rally', 'status' => 'aktif']);
    $customer = Customer::factory()->create();
    DB::table('community_members')->insert(['community_id' => $community->getKey(), 'customer_id' => $customer->id]);
    $this->actingAs(User::factory()->create()->assignRole('cashier'));
    $fields = [
        'played_on' => '2026-11-24', 'booker_name' => 'Pembooking uji', 'start_hour' => '08:00', 'play_minutes' => 120, 'court_minutes' => 360,
        'courts_count' => 3, 'player_count' => 12, 'has_promo' => false, 'attendees' => [$customer->id],
    ];
    $this->post(route('communities.plays.store', $community), $fields)->assertRedirect();
    $this->post(route('communities.plays.store', $community), $fields)->assertSessionHasErrors('played_on');
    $this->post(route('communities.plays.store', $community), [...$fields, 'played_on' => '2026-11-25'])->assertSessionHasErrors('played_on');
    $id = DB::table('community_plays')->value('id');
    $this->assertDatabaseHas('community_play_attendees', ['play_id' => $id, 'customer_id' => $customer->id]);
    $this->delete(route('communities.plays.destroy', [$community, $id]))->assertForbidden();

    $this->get(route('communities.plays.index', $community))->assertOk()->assertInertia(
        fn (Assert $page) => $page->component('communities/Plays')->where('summary.count', 1)->where('summary.court_minutes', 360),
    );
});

it('ranks actual play dates and compares current and previous periods in Jakarta time', function (): void {
    $this->travelTo(Carbon::parse('2026-11-23 16:30:00', 'UTC'));
    $community = Community::query()->create(['name' => 'Rally', 'status' => 'aktif', 'routine_days' => [7]]);
    foreach ([
        ['2026-08-01', '08:00', null],
        ['2026-10-17', '08:00', 6],
        ['2026-10-24', '08:00', 12],
        ['2026-11-07', '08:00', 10],
        ['2026-11-14', '08:00', null],
        ['2026-11-24', '08:00', 100],
    ] as [$date, $time, $players]) {
        DB::table('community_plays')->insert([
            'community_id' => $community->getKey(), 'played_on' => $date, 'start_hour' => $time,
            'play_minutes' => 120, 'court_minutes' => 120, 'courts_count' => 1, 'player_count' => $players,
        ]);
    }
    $empty = Community::query()->create(['name' => 'Belum Main', 'status' => 'prospek']);
    $archived = Community::query()->create(['name' => 'Arsip', 'status' => 'nonaktif']);
    $archived->delete();
    $this->actingAs(User::factory()->create()->assignRole('cashier'));
    $this->get(route('communities.analytics', ['period' => 30]))->assertOk()->assertInertia(
        fn (Assert $page) => $page->component('communities/Analytics')
            ->has('rows', 2)->where('rows.0.count', 2)->where('rows.0.previous_count', 2)
            ->where('rows.0.trend', 0)->where('rows.0.days_since', 9)
            ->where('rows.0.first_play', '2026-08-01')->where('rows.0.last_play', '2026-11-14')
            ->where('rows.0.favorite_days', ['Sabtu'])->where('rows.0.routine_days', ['Minggu'])
            ->where('rows.0.matrix.Sabtu.Pagi', 2)->where('rows.0.average_players', 10)
            ->where('rows.1.id', $empty->getKey())->where('rows.1.status', 'Belum pernah main'),
    );
});

it('shows overdue and inactive communities even if they have no plays in the selected period', function (): void {
    $this->travelTo(Carbon::parse('2026-11-24 09:00:00', 'Asia/Jakarta'));
    foreach (['Terlambat' => ['2026-10-01', '2026-10-08', '2026-10-15'], 'Lama' => ['2026-08-01']] as $name => $dates) {
        $community = Community::query()->create(['name' => $name, 'status' => 'aktif']);
        foreach ($dates as $date) {
            DB::table('community_plays')->insert([
                'community_id' => $community->getKey(), 'played_on' => $date,
                'play_minutes' => 60, 'court_minutes' => 60, 'courts_count' => 1,
            ]);
        }
    }
    $this->actingAs(User::factory()->create()->assignRole('manager'));
    $this->get(route('communities.analytics', ['period' => 30]))->assertOk()->assertInertia(
        fn (Assert $page) => $page->where('rows.0.status', 'Telat dari pola')->where('rows.1.status', 'Lama tidak main'),
    );
    $this->actingAs(User::factory()->create()->assignRole('investor'))->get(route('communities.analytics'))->assertForbidden();
});

it('filters monthly and custom dates inclusively and compares the same number of previous days', function (): void {
    $this->travelTo(Carbon::parse('2026-11-24 09:00:00', 'Asia/Jakarta'));
    $community = Community::query()->create(['name' => 'Padel akhir pekan', 'status' => 'aktif']);
    foreach (['2026-10-31', '2026-11-01', '2026-11-02', '2026-11-03', '2026-11-24', '2026-11-25'] as $date) {
        DB::table('community_plays')->insert([
            'community_id' => $community->getKey(), 'played_on' => $date,
            'play_minutes' => 60, 'court_minutes' => 60, 'courts_count' => 1,
        ]);
    }
    $this->actingAs(User::factory()->create()->assignRole('cashier'));
    $this->get(route('communities.analytics', ['period' => 'month', 'month' => '2026-11']))
        ->assertOk()->assertInertia(fn (Assert $page) => $page->where('rows.0.count', 4)
        ->where('rows.0.series.2026-11-24', 1)->missing('rows.0.series.2026-11-25')
        ->where('rows.0.weekdays.Minggu', 1));
    $this->get(route('communities.analytics', ['period' => 'range', 'from' => '2026-11-02', 'to' => '2026-11-03']))
        ->assertOk()->assertInertia(fn (Assert $page) => $page->where('rows.0.count', 2)
        ->where('rows.0.previous_count', 2)->where('rows.0.series.2026-11-02', 1)
        ->missing('rows.0.series.2026-11-01'));
    $this->get(route('communities.analytics', ['period' => 'range', 'from' => '2026-11-03', 'to' => '2026-11-02']))
        ->assertSessionHasErrors('from');
});

it('shows the seven PDF follow-up conditions and hides contact notes without permission', function (): void {
    $this->travelTo(Carbon::parse('2026-11-24 00:30:00', 'Asia/Jakarta'));
    $old = Community::query()->create(['name' => 'A Lama', 'status' => 'aktif']);
    $late = Community::query()->create(['name' => 'B Telat', 'status' => 'aktif']);
    $stale = Community::query()->create(['name' => 'C Prospek Lama', 'status' => 'prospek']);
    Community::query()->create(['name' => 'D Prospek Baru', 'status' => 'prospek']);
    DB::table('community_contacts')->insert([
        'community_id' => $stale->getKey(), 'contacted_on' => '2026-10-31', 'channel' => 'whatsapp',
        'summary' => 'Uji', 'next_action' => 'Detail pribadi pengurus', 'next_action_on' => '2026-11-24',
    ]);
    foreach (['2026-07-01' => $old, '2026-10-01' => $late, '2026-10-02' => $late, '2026-10-03' => $late, '2026-10-04' => $late] as $day => $community) {
        DB::table('community_plays')->insert([
            'community_id' => $community->getKey(), 'played_on' => $day,
            'booker_name' => $day === '2026-10-03' ? ' budi ' : 'Budi',
            'play_minutes' => 120, 'court_minutes' => 120, 'courts_count' => 1,
            'has_promo' => $day !== '2026-10-04',
        ]);
    }
    $this->actingAs(User::factory()->create()->assignRole('manager'));
    $this->get(route('communities.analytics', ['period' => 30]))->assertOk()->assertInertia(
        fn (Assert $page) => $page->has('alerts', 7)
            ->where('alerts.0.priority', 1)->where('alerts.1.message', 'Tindak lanjut 2026-11-24: Detail pribadi pengurus.')
            ->where('alerts.3.message', '100% booking hanya lewat Budi.')
            ->where('alerts.4.message', '75% main pakai promo.'),
    );
    $this->actingAs(User::factory()->create()->givePermissionTo('community.analytics'));
    $this->get(route('communities.analytics'))->assertOk()->assertInertia(
        fn (Assert $page) => $page->has('alerts', 4),
    );
});

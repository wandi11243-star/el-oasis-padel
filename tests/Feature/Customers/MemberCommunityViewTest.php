<?php

declare(strict_types=1);

use App\Models\Community;
use App\Models\Customer;
use App\Models\Member;
use App\Models\MembershipPeriod;
use App\Models\User;
use App\Services\Customers\MemberDirectoryService;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

// BR-115 — ringkasan dan kartu Member & Komunitas

beforeEach(function (): void {
    $this->travelTo(now()->setDate(2026, 11, 24)->setTime(10, 0));
});

function duesUntil(Customer $customer, string $endDate): Member
{
    return Member::factory()->create(['customer_id' => $customer->id, 'start_date' => '2026-01-01', 'end_date' => $endDate]);
}

function communityNamed(string $name, string $status = 'aktif'): Community
{
    return Community::query()->create(['name' => $name, 'city' => 'Pekanbaru', 'status' => $status]);
}

it('menentukan keadaan iuran dari tanggal berakhir, dengan batas jatuh tempo 7 hari', function (?string $end, string $state): void {
    expect(app(MemberDirectoryService::class)->duesState($end))->toBe($state);
})->with([
    'bukan member' => [null, 'none'],
    'berakhir kemarin' => ['2026-11-23', 'expired'],
    'berakhir hari ini' => ['2026-11-24', 'due_soon'],
    'tujuh hari lagi' => ['2026-12-01', 'due_soon'],
    'delapan hari lagi' => ['2026-12-02', 'active'],
]);

it('menghitung ringkasan per orang memakai tanggal berakhir terbaru', function (): void {
    $renewed = Customer::factory()->create();
    duesUntil($renewed, '2026-10-01');
    duesUntil($renewed, '2027-01-01');
    duesUntil(Customer::factory()->create(), '2026-11-24');
    duesUntil(Customer::factory()->create(), '2026-12-01');
    duesUntil(Customer::factory()->create(), '2026-11-23');
    communityNamed('Aktif Satu');
    communityNamed('Prospek', 'prospek');
    communityNamed('Arsip')->delete();

    expect(app(MemberDirectoryService::class)->kpis(true, true))->toBe([
        'personal_members' => 4,
        'active_dues' => 3,
        'due_soon' => 2,
        'active_communities' => 1,
    ])->and(app(MemberDirectoryService::class)->kpis(false, false))->toBe([
        'personal_members' => null,
        'active_dues' => null,
        'due_soon' => null,
        'active_communities' => null,
    ]);
});

it('melengkapi kartu personal dan komunitas di direktori', function (): void {
    $customer = Customer::factory()->create(['name' => 'Alfa Padel', 'phone' => '081200000001']);
    duesUntil($customer, '2026-11-30');
    $community = communityNamed('Beta Padel');
    DB::table('community_members')->insert(['community_id' => $community->getKey(), 'customer_id' => $customer->id]);
    DB::table('community_officers')->insert(['community_id' => $community->getKey(), 'leader_of' => $community->getKey(), 'name' => 'Rara']);
    foreach (['2026-11-24', '2026-10-26', '2026-10-25'] as $date) {
        DB::table('community_plays')->insert([
            'community_id' => $community->getKey(), 'played_on' => $date,
            'play_minutes' => 60, 'court_minutes' => 60, 'courts_count' => 1,
        ]);
    }
    $this->actingAs(User::factory()->create()->givePermissionTo(['customer.view', 'community.view', 'member.view']));

    $this->get(route('customer-directory.index'))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('entries.data.0.phone', '081200000001')
        ->where('entries.data.0.communities', ['Beta Padel'])
        ->where('entries.data.0.dues', ['state' => 'due_soon', 'end_date' => '2026-11-30'])
        ->where('entries.data.1.member_count', 1)
        // 26 Oktober adalah hari ke-30 terhitung hari ini; 25 Oktober sudah di luar.
        ->where('entries.data.1.plays_30_days', 2)
        ->where('entries.data.1.leader_name', 'Rara')
        ->where('kpis.due_soon', 1)
        ->where('filters.view', 'cards'));
    $this->get(route('customer-directory.index', ['view' => 'table']))->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('filters.view', 'table'));
    $this->get(route('communities.index'))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('communities.data.0.member_count', 1)
        ->where('communities.data.0.plays_30_days', 2)
        ->where('communities.data.0.pic_name', null));
});

it('tidak mengirim iuran, komunitas, atau nama PIC tanpa izinnya', function (): void {
    $customer = Customer::factory()->create();
    duesUntil($customer, '2026-12-31');
    $pic = User::factory()->create(['name' => 'Staf PIC']);
    $community = communityNamed('Beta Padel');
    $community->forceFill(['pic_user_id' => $pic->id])->save();
    DB::table('community_members')->insert(['community_id' => $community->getKey(), 'customer_id' => $customer->id]);

    $this->actingAs(User::factory()->create()->givePermissionTo('customer.view'));
    $this->get(route('customer-directory.index'))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->has('entries.data', 1)
        ->where('entries.data.0.dues', null)
        ->where('entries.data.0.communities', [])
        ->where('kpis.active_dues', null)
        ->where('kpis.active_communities', null));
    $this->get(route('customers.show', $customer))->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('dues', null)->where('communities', null));

    $this->actingAs(User::factory()->create()->givePermissionTo('community.view'));
    $this->get(route('communities.index'))->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('communities.data.0.pic_name', null));

    $this->actingAs(User::factory()->create()->givePermissionTo(['community.view', 'community.contact']));
    $this->get(route('communities.index'))->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('communities.data.0.pic_name', 'Staf PIC'));
});

it('menampilkan komunitas dan riwayat iuran di profil orang', function (): void {
    $customer = Customer::factory()->create();
    $member = duesUntil($customer, '2026-12-31');
    MembershipPeriod::factory()->create([
        'member_id' => $member->id, 'period_start' => '2026-11-01', 'period_end' => '2026-12-31',
        'amount' => 150000, 'kind' => 'renewal', 'is_paid' => true,
    ]);
    $community = communityNamed('Beta Padel');
    DB::table('community_members')->insert(['community_id' => $community->getKey(), 'customer_id' => $customer->id]);
    $this->actingAs(User::factory()->create()->givePermissionTo(['customer.view', 'community.view', 'member.view']));

    $this->get(route('customers.show', $customer))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('dues.state', 'active')
        ->where('dues.end_date', '2026-12-31')
        ->where('dues.periods.0.amount', 150000)
        ->where('communities.0.name', 'Beta Padel'));
});

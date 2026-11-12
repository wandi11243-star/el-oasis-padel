<?php

declare(strict_types=1);

use App\Actions\Members\DeleteMember;
use App\Actions\Members\RegisterMember;
use App\Actions\Members\RenewMember;
use App\Actions\Members\UpdateMember;
use App\Models\Customer;
use App\Models\Member;
use App\Models\MembershipPeriod;
use App\Models\Transaction;
use App\Models\User;
use App\Settings\ClubSettings;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Activitylog\Models\Activity;

beforeEach(function () {
    $this->travelTo(now()->setDate(2026, 11, 11)->setTime(10, 0));
});

function registerTestMember(User $by, array $data = []): Member
{
    return app(RegisterMember::class)->handle(array_merge(['customer_name' => 'Nadia'], $data), $by);
}

it('pendaftaran memakai default pengaturan dan menyimpan pelanggan tanpa HP (BR-40)', function () {
    $settings = app(ClubSettings::class);
    $settings->default_member_fee = 1750000;
    $settings->save();
    $by = User::factory()->withRole('cashier')->create();
    $member = registerTestMember($by);

    expect($member->start_date->toDateString())->toBe('2026-11-11')
        ->and($member->end_date->toDateString())->toBe('2026-12-11')
        ->and($member->monthly_fee)->toBe(1750000)
        ->and($member->customer->name)->toBe('Nadia')
        ->and($member->periods()->sole()->is_paid)->toBeFalse()
        ->and(Transaction::query()->count())->toBe(0);
});

it('pendaftaran berbayar memposting iuran pada tanggal mulai (BR-35)', function () {
    $by = User::factory()->withRole('cashier')->create();
    $member = registerTestMember($by, ['start_date' => '2026-10-01', 'monthly_fee' => 1800000, 'record_first_payment' => true]);
    $period = $member->periods()->sole();
    $entry = $period->transactions()->sole();
    expect($period->kind)->toBe('registration')->and($period->is_paid)->toBeTrue()
        ->and($entry->date->toDateString())->toBe('2026-10-01')
        ->and($entry->amount)->toBe(1800000)
        ->and($entry->source_type)->toBe('membership_period')
        ->and($entry->category->slug)->toBe('membership');
});

it('memakai pelanggan terpilih dan menormalisasi HP pelanggan baru', function () {
    $by = User::factory()->create();
    $customer = Customer::factory()->create();
    $existing = registerTestMember($by, ['customer_id' => $customer->id]);
    $new = registerTestMember($by, ['customer_phone' => '+62 812-3456-7890']);
    expect($existing->customer_id)->toBe($customer->id)
        ->and($new->customer->phone)->toBe('081234567890');
});

it('memperpanjang dari akhir aktif atau hari ini serta posting hari ini (BR-35/41)', function (string $oldEnd, string $base, string $newEnd) {
    $by = User::factory()->create();
    $member = registerTestMember($by, ['start_date' => '2026-09-01', 'end_date' => $oldEnd]);
    $period = app(RenewMember::class)->handle($member, $by);
    expect($period->period_start->toDateString())->toBe($base)
        ->and($period->period_end->toDateString())->toBe($newEnd)
        ->and($member->fresh()->end_date->toDateString())->toBe($newEnd)
        ->and($period->kind)->toBe('renewal')
        ->and($period->is_paid)->toBeTrue()
        ->and($period->transactions()->sole()->date->toDateString())->toBe('2026-11-11')
        ->and($period->transactions()->sole()->amount)->toBe($member->monthly_fee);
})->with([
    'aktif' => ['2026-11-30', '2026-11-30', '2026-12-30'],
    'berakhir hari ini' => ['2026-11-11', '2026-11-11', '2026-12-11'],
    'expired' => ['2026-11-10', '2026-11-11', '2026-12-11'],
    'akhir bulan' => ['2027-01-31', '2027-01-31', '2027-02-28'],
]);

it('default pendaftaran akhir bulan tidak melompati Februari', function () {
    $member = registerTestMember(User::factory()->create(), ['start_date' => '2028-01-31']);
    expect($member->end_date->toDateString())->toBe('2028-02-29');
});

it('edit tidak mengubah snapshot riwayat dan posting lama; perpanjangan memakai iuran baru', function () {
    $by = User::factory()->create();
    $member = registerTestMember($by, ['record_first_payment' => true]);
    $period = $member->periods()->sole();
    $entry = $period->transactions()->sole();
    $snapshot = $period->getAttributes();
    app(UpdateMember::class)->handle($member, ['customer_id' => $member->customer_id, 'monthly_fee' => 2000000,
        'start_date' => '2026-10-01', 'end_date' => '2026-12-31'], $by);
    expect($period->fresh()->getAttributes())->toBe($snapshot)
        ->and($entry->fresh()->amount)->toBe(1500000);
    $renewal = app(RenewMember::class)->handle($member, $by);
    expect($renewal->amount)->toBe(2000000)->and($renewal->period_start->toDateString())->toBe('2026-12-31');
});

it('perpanjangan membaca ulang model agar tidak menimpa periode sebelumnya', function () {
    $by = User::factory()->create();
    $member = registerTestMember($by);
    app(RenewMember::class)->handle($member, $by);
    app(RenewMember::class)->handle($member, $by);
    expect($member->fresh()->end_date->toDateString())->toBe('2027-02-11')
        ->and($member->periods()->count())->toBe(3)
        ->and(Transaction::query()->count())->toBe(2);
});

it('hapus membersihkan semua periode dan posting tanpa menghapus pelanggan (BR-38)', function () {
    $by = User::factory()->create();
    $member = registerTestMember($by, ['record_first_payment' => true]);
    app(RenewMember::class)->handle($member, $by);
    app(DeleteMember::class)->handle($member, $by);
    expect(Member::query()->count())->toBe(0)->and(MembershipPeriod::query()->count())->toBe(0)
        ->and(Transaction::query()->count())->toBe(0)->and(Customer::query()->count())->toBe(1)
        ->and(Activity::query()->where('log_name', 'member')->where('event', 'renewed')->exists())->toBeTrue();
});

it('menolak data tidak valid tanpa membuat pelanggan atau periode', function (array $data) {
    $by = User::factory()->create();
    expect(fn () => registerTestMember($by, $data))->toThrow(ValidationException::class);
    expect(Member::query()->count())->toBe(0)->and(MembershipPeriod::query()->count())->toBe(0)
        ->and(Customer::query()->count())->toBe(0)->and(Transaction::query()->count())->toBe(0);
})->with([
    [['monthly_fee' => -1]], [['monthly_fee' => 10.5]],
    [['start_date' => '2026-11-11', 'end_date' => '2026-11-10']],
    [['customer_id' => 999999]], [['customer_name' => '']], [['record_first_payment' => 'yes']],
]);

it('kasir mengelola member, melihat potensi iuran dan KPI tidak tergantung filter (BR-42/56)', function () {
    $cashier = User::factory()->withRole('cashier')->create();
    $this->actingAs($cashier)->post(route('members.store'), ['customer_name' => 'Hari ini', 'end_date' => '2026-11-11', 'monthly_fee' => 1000000])->assertSessionHasNoErrors();
    $member = Member::query()->sole();
    registerTestMember($cashier, ['start_date' => '2026-10-01', 'end_date' => '2026-11-10', 'monthly_fee' => 9999999]);
    $this->get(route('members.index'))->assertInertia(fn (Assert $page) => $page->component('members/Index')
        ->where('summary', ['total' => 2, 'active' => 1, 'potential' => 1000000])->where('can.manage', true)->where('can.renew', true));
    $this->get(route('dashboard', ['month' => 1, 'year' => 2020]))->assertInertia(fn (Assert $page) => $page
        ->where('operations.active_members', 1)->where('hasData', true)->where('financials', null));
    $this->put(route('members.update', $member), ['customer_id' => $member->customer_id, 'monthly_fee' => 2000000, 'start_date' => '2026-11-11', 'end_date' => '2026-11-11'])->assertSessionHasNoErrors();
    $this->post(route('members.renew', $member))->assertSessionHasNoErrors();
    $this->delete(route('customers.destroy', $member->customer_id))->assertSessionHasErrors('customer');
    $this->delete(route('members.destroy', $member))->assertSessionHasNoErrors();
});

it('investor ditolak semua endpoint member', function () {
    $member = registerTestMember(User::factory()->create());
    $this->actingAs(User::factory()->withRole('investor')->create());
    $this->get(route('members.index'))->assertForbidden();
    $this->post(route('members.store'), [])->assertForbidden();
    $this->put(route('members.update', $member), [])->assertForbidden();
    $this->post(route('members.renew', $member))->assertForbidden();
    $this->delete(route('members.destroy', $member))->assertForbidden();
});

it('izin granular berlaku tanpa cek nama peran', function () {
    $member = registerTestMember(User::factory()->create());
    $user = User::factory()->create();
    $user->givePermissionTo(['member.view', 'member.renew']);
    $this->actingAs($user)->get(route('members.index'))->assertInertia(fn (Assert $page) => $page
        ->where('can.manage', false)->where('can.renew', true));
    $this->post(route('members.renew', $member))->assertSessionHasNoErrors();
    $this->put(route('members.update', $member), [])->assertForbidden();
    $this->delete(route('members.destroy', $member))->assertForbidden();
});

it('izin member.manage cukup untuk pencarian pelanggan tanpa customer.view', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('member.manage');
    $customer = Customer::factory()->create(['name' => 'Nadia Putri']);
    $this->actingAs($user)->getJson(route('members.customer-search', ['q' => 'Nadia']))
        ->assertOk()->assertJsonPath('0.id', $customer->id);
    $this->getJson(route('customers.search', ['q' => 'Nadia']))->assertForbidden();
    $this->actingAs(User::factory()->withRole('investor')->create())
        ->getJson(route('members.customer-search', ['q' => 'Nadia']))->assertForbidden();
});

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

// BR-141 — membership paket jam dibayar di muka

beforeEach(function () {
    $this->travelTo(now()->setDate(2026, 11, 11)->setTime(10, 0));
});

function registerTestMember(User $by, array $data = []): Member
{
    return app(RegisterMember::class)->handle(array_merge(['customer_name' => 'Nadia', 'package_hours' => 10], $data), $by);
}

it('pendaftaran membeli paket dari pengaturan, berlaku sebulan, dan langsung diposting', function () {
    $settings = app(ClubSettings::class);
    $settings->member_packages = [['hours' => 10, 'discount_percent' => 30, 'price' => 2000000], ['hours' => 20, 'discount_percent' => 50, 'price' => 3000000]];
    $settings->save();
    $by = User::factory()->withRole('cashier')->create();
    $member = registerTestMember($by, ['package_hours' => 20]);
    $period = $member->periods()->sole();
    $entry = $period->transactions()->sole();

    expect($member->start_date->toDateString())->toBe('2026-11-11')
        ->and($member->end_date->toDateString())->toBe('2026-12-11')
        ->and($member->customer->name)->toBe('Nadia')
        ->and($period->only(['hours', 'discount_percent', 'amount', 'kind', 'is_paid']))
        ->toBe(['hours' => 20, 'discount_percent' => 50, 'amount' => 3000000, 'kind' => 'registration', 'is_paid' => true])
        ->and($entry->date->toDateString())->toBe('2026-11-11')
        ->and($entry->amount)->toBe(3000000)
        ->and($entry->category->slug)->toBe('membership');
});

it('memakai pelanggan terpilih, menormalisasi HP, dan menolak pelanggan yang sudah member', function () {
    $by = User::factory()->create();
    $customer = Customer::factory()->create();
    $existing = registerTestMember($by, ['customer_id' => $customer->id]);
    $new = registerTestMember($by, ['customer_name' => 'Baru', 'customer_phone' => '+62 812-3456-7890']);
    expect($existing->customer_id)->toBe($customer->id)
        ->and($new->customer->phone)->toBe('081234567890');
    expect(fn () => registerTestMember($by, ['customer_id' => $customer->id]))->toThrow(ValidationException::class);
});

it('beli paket baru mulai hari ini atau tanggal pilihan, masa member ikut diperpanjang', function () {
    $by = User::factory()->create();
    $member = registerTestMember($by, ['start_date' => '2026-11-01']);
    $period = app(RenewMember::class)->handle($member, ['package_hours' => 20], $by);
    expect($period->period_start->toDateString())->toBe('2026-11-11')
        ->and($period->period_end->toDateString())->toBe('2026-12-11')
        ->and($period->kind)->toBe('renewal')->and($period->hours)->toBe(20)
        ->and($member->fresh()->end_date->toDateString())->toBe('2026-12-11')
        ->and($period->transactions()->sole()->amount)->toBe(3250000);

    $later = app(RenewMember::class)->handle($member, ['package_hours' => 10, 'start_date' => '2027-01-31'], $by);
    expect($later->period_end->toDateString())->toBe('2027-02-28')
        ->and($member->fresh()->end_date->toDateString())->toBe('2027-02-28')
        ->and($member->periods()->count())->toBe(3)
        ->and(Transaction::query()->count())->toBe(3);
});

it('edit hanya mengubah pelanggan; paket dan posting lama tetap', function () {
    $by = User::factory()->create();
    $member = registerTestMember($by);
    $period = $member->periods()->sole();
    $snapshot = $period->getAttributes();
    $other = Customer::factory()->create();
    app(UpdateMember::class)->handle($member, ['customer_id' => $other->id, 'package_hours' => 20], $by);
    expect($member->fresh()->customer_id)->toBe($other->id)
        ->and($period->fresh()->getAttributes())->toBe($snapshot)
        ->and($period->transactions()->sole()->amount)->toBe(2275000);
});

it('hapus membersihkan semua periode dan posting tanpa menghapus pelanggan (BR-38)', function () {
    $by = User::factory()->create();
    $member = registerTestMember($by);
    app(RenewMember::class)->handle($member, ['package_hours' => 10], $by);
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
    [['package_hours' => 15]], [['package_hours' => null]], [['start_date' => '11/11/2026']],
    [['customer_id' => 999999]], [['customer_name' => '']],
]);

it('kasir mengelola member dan melihat ringkasan paket', function () {
    $cashier = User::factory()->withRole('cashier')->create();
    $this->actingAs($cashier)->post(route('members.store'), ['customer_name' => 'Hari ini', 'package_hours' => 10])->assertSessionHasNoErrors();
    $member = Member::query()->sole();
    registerTestMember($cashier, ['customer_name' => 'Lama', 'start_date' => '2026-09-01']);
    $this->get(route('members.index'))->assertInertia(fn (Assert $page) => $page->component('members/Index')
        ->where('summary', ['total' => 2, 'active' => 1, 'sales_this_month' => 4550000, 'remaining_hours' => 10])
        ->where('packages.1.hours', 20)->where('can.manage', true)->where('can.renew', true));
    $this->get(route('dashboard', ['month' => 1, 'year' => 2020]))->assertInertia(fn (Assert $page) => $page
        ->where('operations.active_members', 1)->where('hasData', true)->where('financials', null));
    $this->put(route('members.update', $member), ['customer_id' => $member->customer_id])->assertSessionHasNoErrors();
    $this->post(route('members.renew', $member), ['package_hours' => 20])->assertSessionHasNoErrors();
    $this->post(route('members.renew', $member), [])->assertSessionHasErrors('package_hours');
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
    $this->post(route('members.renew', $member), ['package_hours' => 10])->assertSessionHasNoErrors();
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

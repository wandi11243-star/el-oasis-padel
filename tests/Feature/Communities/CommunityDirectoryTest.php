<?php

declare(strict_types=1);

use App\Models\Community;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

it('lets staff create a community and rejects duplicate names in the same city', function (): void {
    $cashier = User::factory()->create()->assignRole('cashier');
    $fields = ['name' => 'Oasis Social', 'status' => 'prospek', 'city' => 'Jakarta'];
    $this->actingAs($cashier)->post(route('communities.store'), $fields)->assertRedirect();
    $record = Community::query()->sole();
    $this->assertDatabaseHas('communities', [...$fields, 'created_by' => $cashier->id]);

    $this->post(route('communities.store'), $fields)->assertSessionHasErrors('name');
    $this->post(route('communities.store'), [...$fields, 'city' => 'Bandung'])->assertRedirect();

    $this->get(route('communities.index', ['status' => 'aktif']))->assertOk()->assertInertia(
        fn (Assert $page) => $page->component('communities/Index')->has('communities.data', 0),
    );
    $this->delete(route('communities.destroy', $record))->assertForbidden();
    $this->actingAs(User::factory()->create()->assignRole('manager'))->delete(route('communities.destroy', $record))->assertRedirect();
    $this->assertSoftDeleted($record);
    $this->get(route('communities.show', $record))->assertNotFound();
});

it('scopes officers and members to their community and limits membership and chair duplicates', function (): void {
    $community = Community::query()->create(['name' => 'Oasis Social', 'status' => 'aktif']);
    $other = Community::query()->create(['name' => 'Oasis Pagi', 'status' => 'aktif']);
    $customer = Customer::factory()->create();
    $cashier = User::factory()->create()->assignRole('cashier');
    $this->actingAs($cashier);

    $officer = ['name' => 'Rani', 'is_leader' => true, 'phone' => '081234567890'];
    $this->post(route('communities.officers.store', $community), $officer)->assertRedirect();
    $this->post(route('communities.officers.store', $community), $officer)->assertSessionHasErrors('is_leader');
    $id = DB::table('community_officers')->value('id');
    $this->put(route('communities.officers.update', [$other, $id]), $officer)->assertNotFound();
    $this->delete(route('communities.officers.destroy', [$community, $id]))->assertForbidden();

    $this->post(route('communities.members.store', $community), ['customer_id' => $customer->id])->assertRedirect();
    $this->post(route('communities.members.store', $community), ['customer_id' => $customer->id])->assertSessionHasErrors('customer_id');
    $this->post(route('communities.members.store', $other), ['customer_id' => $customer->id])->assertRedirect();
    $member = DB::table('community_members')->where('community_id', $community->getKey())->value('id');
    $this->put(route('communities.members.update', [$community, $member]), ['notes' => 'Pemain rutin'])->assertRedirect();
    $this->assertDatabaseHas('community_members', ['id' => $member, 'customer_id' => $customer->id, 'notes' => 'Pemain rutin']);

    $community->forceFill(['pic_user_id' => $cashier->id])->save();
    $this->get(route('communities.show', $community))->assertInertia(
        fn (Assert $page) => $page->where('picName', $cashier->name),
    );

    $viewer = User::factory()->create()->givePermissionTo('community.view');
    $this->actingAs($viewer)->get(route('communities.show', $community))->assertOk()->assertInertia(
        fn (Assert $page) => $page->component('communities/Detail')
            ->where('picName', null)
            ->where('officers.0.name', 'Rani')->missing('officers.0.phone')
            ->where('members.0.customer_id', $customer->id),
    );
    $audit = DB::table('activity_log')->where('log_name', 'community')->where('event', 'officer_saved')->sole();
    expect(json_encode($audit))->not->toContain('081234567890');
    $this->actingAs($cashier)->delete(route('customers.destroy', $customer))->assertSessionHasErrors('customer');
});

it('allows contact follow-up, with deletion reserved for authorized managers', function (): void {
    $community = Community::query()->create(['name' => 'Oasis Social', 'status' => 'aktif']);
    $cashier = User::factory()->create()->assignRole('cashier');
    $this->actingAs($cashier)->post(route('communities.contacts.store', $community), [
        'contacted_on' => '2026-11-24',
        'channel' => 'whatsapp',
        'summary' => 'Tanya jadwal main.',
        'next_action' => 'Hubungi ketua',
        'next_action_on' => '2026-11-25',
    ])->assertRedirect();

    $id = DB::table('community_contacts')->value('id');
    $this->post(route('communities.contacts.complete', [$community, $id]))->assertRedirect();
    $this->assertDatabaseHas('community_contacts', ['id' => $id, 'contacted_by' => $cashier->id, 'next_action_done' => true]);
    $this->delete(route('communities.contacts.destroy', [$community, $id]))->assertForbidden();
    $this->actingAs(User::factory()->create()->assignRole('manager'))
        ->delete(route('communities.contacts.destroy', [$community, $id]))->assertRedirect();
    $this->assertDatabaseMissing('community_contacts', ['id' => $id]);
});

it('denies community access to unrelated roles', function (string $role): void {
    $this->actingAs(User::factory()->create()->assignRole($role))
        ->get(route('communities.index'))->assertForbidden();
})->with(['investor', 'coach', 'student']);

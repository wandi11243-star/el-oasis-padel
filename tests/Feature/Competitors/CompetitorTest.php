<?php

declare(strict_types=1);

use App\Models\Competitor;
use App\Models\PriceSlot;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

// BR-127: pendataan kompetitor padel.

function competitorPayload(array $overrides = []): array
{
    return array_replace([
        'name' => 'Padel Arena Selatan',
        'status' => 'operating',
        'area' => 'Jakarta Selatan',
        'address' => 'Jl. Contoh 1',
        'maps_url' => 'https://maps.app.goo.gl/abc',
        'distance_km' => 3.5,
        'courts_count' => 4,
        'court_type' => 'indoor',
        'open_time' => '06:00',
        'close_time' => '23:00',
        'offpeak_price' => 250000,
        'peak_price' => 400000,
        'facilities' => ['racket_rental', 'cafe'],
        'phone' => '0812-0000-1111',
        'instagram' => '@padelarena',
        'website' => 'https://padelarena.test',
        'opened_on' => '2026-06-01',
        'checked_on' => '2026-12-01',
        'notes' => 'Promo pagi 20%.',
    ], $overrides);
}

it('manager bisa menambah, mengubah, dan menghapus kompetitor', function (): void {
    $manager = User::factory()->create()->assignRole('manager');

    $this->actingAs($manager)->post(route('competitors.store'), competitorPayload())
        ->assertSessionHasNoErrors()->assertRedirect();

    $competitor = Competitor::query()->sole();
    expect($competitor->facilities)->toBe(['racket_rental', 'cafe'])
        ->and($competitor->offpeak_price)->toBe(250000)
        ->and($competitor->created_by)->toBe($manager->id);

    $this->actingAs($manager)->put(route('competitors.update', $competitor), competitorPayload(['status' => 'closed', 'facilities' => []]))
        ->assertSessionHasNoErrors();
    expect($competitor->fresh()?->status)->toBe('closed')->and($competitor->fresh()?->facilities)->toBe([]);

    $this->actingAs($manager)->delete(route('competitors.destroy', $competitor))->assertRedirect();
    expect(Competitor::query()->count())->toBe(0);
});

it('menolak isian yang tidak valid', function (): void {
    $manager = User::factory()->create()->assignRole('manager');

    $this->actingAs($manager)->post(route('competitors.store'), competitorPayload([
        'name' => '', 'status' => 'buka', 'maps_url' => 'http://maps.test', 'open_time' => '25:00',
        'facilities' => ['kolam'], 'instagram' => 'padel arena', 'checked_on' => now()->addDay()->toDateString(),
    ]))->assertSessionHasErrors(['name', 'status', 'maps_url', 'open_time', 'facilities.0', 'instagram', 'checked_on']);

    expect(Competitor::query()->count())->toBe(0);
});

it('halaman kompetitor membandingkan dengan tarif El Oasis', function (): void {
    PriceSlot::query()->delete();
    PriceSlot::query()->create(['name' => 'Pagi', 'start_hour' => 6, 'end_hour' => 16, 'weekday_price' => 300000, 'weekend_price' => 350000]);
    PriceSlot::query()->create(['name' => 'Malam', 'start_hour' => 16, 'end_hour' => 24, 'weekday_price' => 400000, 'weekend_price' => 450000]);
    Competitor::query()->create(['name' => 'B jauh', 'status' => 'operating', 'distance_km' => 9]);
    Competitor::query()->create(['name' => 'A tutup', 'status' => 'closed', 'distance_km' => 1]);
    Competitor::query()->create(['name' => 'C dekat', 'status' => 'operating', 'distance_km' => 2]);

    $this->actingAs(User::factory()->create()->assignRole('manager'))
        ->get(route('competitors.index'))
        ->assertInertia(fn (Assert $page) => $page->component('competitors/Index')
            ->where('competitors.0.name', 'C dekat')
            ->where('competitors.1.name', 'B jauh')
            ->where('competitors.2.name', 'A tutup')
            ->where('elOasis.offpeak_price', 300000)
            ->where('elOasis.peak_price', 450000)
            ->where('can.manage', true));
});

it('hanya yang berizin yang bisa melihat dan mengubah kompetitor', function (): void {
    $competitor = Competitor::query()->create(['name' => 'Rahasia', 'status' => 'operating']);

    $cashier = User::factory()->create()->assignRole('cashier');
    $this->actingAs($cashier)->get(route('competitors.index'))->assertForbidden();

    $viewer = User::factory()->create()->givePermissionTo('competitor.view');
    $this->actingAs($viewer)->get(route('competitors.index'))
        ->assertInertia(fn (Assert $page) => $page->where('can.manage', false));
    $this->actingAs($viewer)->post(route('competitors.store'), competitorPayload())->assertForbidden();
    $this->actingAs($viewer)->delete(route('competitors.destroy', $competitor))->assertForbidden();

    expect(Competitor::query()->count())->toBe(1);
});

it('saves optional membership promo and coaches on the corresponding competitor', function (): void {
    $manager = User::factory()->create()->assignRole('manager');
    $this->actingAs($manager)->post(route('competitors.store'), competitorPayload([
        'membership_promos' => ['Diskon 20% pendaftaran pertama', 'Gratis satu sesi latihan'],
        'membership_coaches' => [
            ['name' => 'Coach Dina', 'price_per_session' => 250000],
            ['name' => 'Coach Raka', 'price_per_session' => null],
        ],
    ]))->assertSessionHasNoErrors();
    $competitor = Competitor::query()->sole();
    $this->get(route('competitors.index'))->assertInertia(fn (Assert $page) => $page
        ->where('competitors.0.membership_promos', ['Diskon 20% pendaftaran pertama', 'Gratis satu sesi latihan'])
        ->where('competitors.0.membership_coaches', [
            ['name' => 'Coach Dina', 'price_per_session' => 250000],
            ['name' => 'Coach Raka', 'price_per_session' => null],
        ]));
    $this->put(route('competitors.update', $competitor), competitorPayload(['membership_coaches' => [['name' => str_repeat('a', 101), 'price_per_session' => 1]]]))
        ->assertSessionHasErrors('membership_coaches.0.name');
    $this->put(route('competitors.update', $competitor), competitorPayload(['membership_coaches' => [['name' => 'Coach Dina', 'price_per_session' => -1]]]))
        ->assertSessionHasErrors('membership_coaches.0.price_per_session');
    $this->put(route('competitors.update', $competitor), competitorPayload(['membership_coaches' => [['name' => '', 'price_per_session' => 100000]]]))
        ->assertSessionHasErrors('membership_coaches.0.name');
    $this->put(route('competitors.update', $competitor), competitorPayload(['membership_promos' => [str_repeat('a', 2001)]]))
        ->assertSessionHasErrors('membership_promos.0');
    $this->put(route('competitors.update', $competitor), competitorPayload(['membership_promos' => ['Gratis satu sesi latihan']]))
        ->assertSessionHasNoErrors();
    expect($competitor->fresh()->membership_promos)->toBe(['Gratis satu sesi latihan']);

    $this->put(route('competitors.update', $competitor), competitorPayload(['membership_promos' => [], 'membership_coaches' => [['name' => 'Coach Dina', 'price_per_session' => 300000]]]))
        ->assertSessionHasNoErrors();
    expect($competitor->fresh()->membership_promos)->toBe([])
        ->and($competitor->fresh()->membership_coaches)->toBe([['name' => 'Coach Dina', 'price_per_session' => 300000]]);
});

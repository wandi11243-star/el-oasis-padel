<?php

declare(strict_types=1);

use App\Actions\Reservations\CreateReservation;
use App\Enums\RevenueRecognition;
use App\Jobs\ResyncReservationPostings;
use App\Models\Court;
use App\Models\PriceSlot;
use App\Models\TransactionCategory;
use App\Models\User;
use App\Settings\ClubSettings;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia as Assert;

// M11 — Pengaturan klub (F1-02), docs/02 izin per tab

function operationalPayload(array $overrides = []): array
{
    return array_merge([
        'club_name' => 'El Oasis Padel',
        'open_hour' => 6,
        'close_hour' => 23,
        'racket_price' => 40000,
        'member_packages' => [['hours' => 20, 'discount_percent' => 50, 'price' => 3250000], ['hours' => 10, 'discount_percent' => 30, 'price' => 2275000]],
        'promo_enabled' => false,
        'promo_percent' => 20,
        'promo_label' => 'Promo pre-opening',
    ], $overrides);
}

it('owner melihat semua tab termasuk investasi', function () {
    $this->actingAs(User::factory()->withRole('owner')->create())
        ->get(route('club-settings.show'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('club-settings/Index')
            ->has('courts', 3)
            ->has('priceSlots', 4)
            ->where('settings.investment_amount', 3500000000)
            ->where('can.investment', true)
        );
});

it('manager tidak menerima data investasi', function () {
    $this->actingAs(User::factory()->withRole('manager')->create())
        ->get(route('club-settings.show'))
        ->assertInertia(fn (Assert $page) => $page
            ->missing('settings.investment_amount')
            ->where('can.investment', false)
            ->where('can.revenueRecognition', false)
        );
});

it('kasir & investor tidak bisa membuka pengaturan', function (string $role) {
    $this->actingAs(User::factory()->withRole($role)->create())
        ->get(route('club-settings.show'))->assertForbidden();
})->with(['cashier', 'investor']);

it('manager bisa ubah operasional tapi tidak mode omset', function () {
    Queue::fake();
    $this->actingAs(User::factory()->withRole('manager')->create())
        ->put(route('club-settings.operational'), operationalPayload(['revenue_recognition' => 'paid']))
        ->assertSessionHasNoErrors();

    $settings = app(ClubSettings::class)->refresh();
    expect($settings->racket_price)->toBe(40000)
        ->and($settings->revenue_recognition)->toBe(RevenueRecognition::Full);
    Queue::assertNothingPushed();
});

it('owner ganti mode omset memicu resync (BR-31a)', function () {
    Queue::fake();
    $this->actingAs(User::factory()->withRole('owner')->create())
        ->put(route('club-settings.operational'), operationalPayload(['revenue_recognition' => 'paid']))
        ->assertSessionHasNoErrors();

    expect(app(ClubSettings::class)->refresh()->revenue_recognition)->toBe(RevenueRecognition::Paid);
    Queue::assertPushed(ResyncReservationPostings::class);
});

it('menolak jam operasional yang tidak tertutup slot tarif', function () {
    $this->actingAs(User::factory()->withRole('manager')->create())
        ->put(route('club-settings.operational'), operationalPayload(['close_hour' => 24]))
        ->assertSessionHasErrors('close_hour');
});

it('menyimpan slot tarif valid & menolak yang bolong', function () {
    $manager = User::factory()->withRole('manager')->create();
    $slots = [
        ['name' => 'Siang', 'start_hour' => 6, 'end_hour' => 17, 'weekday_price' => 100000, 'weekend_price' => 150000],
        ['name' => 'Malam', 'start_hour' => 17, 'end_hour' => 23, 'weekday_price' => 200000, 'weekend_price' => 250000],
    ];

    $this->actingAs($manager)->put(route('club-settings.price-slots'), ['slots' => $slots])
        ->assertSessionHasNoErrors();
    expect(PriceSlot::query()->count())->toBe(2);

    $slots[1]['start_hour'] = 18;
    $this->actingAs($manager)->put(route('club-settings.price-slots'), ['slots' => $slots])
        ->assertSessionHasErrors('slots');
    expect(PriceSlot::query()->count())->toBe(2);
});

it('lapangan dengan riwayat reservasi tidak bisa dihapus', function () {
    $manager = User::factory()->withRole('manager')->create();
    $court = Court::query()->firstOrFail();
    app(CreateReservation::class)->handle([
        'date' => '2026-11-11', 'court_id' => $court->id, 'start_hour' => 8, 'duration_hours' => 1,
        'customer_name' => 'A', 'source' => 'walk_in', 'payment_mode' => 'full',
    ], $manager);

    $this->actingAs($manager)->delete(route('club-settings.courts.destroy', $court))
        ->assertSessionHasErrors('court');
    expect($court->fresh())->not->toBeNull();
});

it('kategori sistem tidak bisa dihapus, kategori baru bisa', function () {
    $manager = User::factory()->withRole('manager')->create();
    $system = TransactionCategory::query()->where('slug', TransactionCategory::COURT_RENTAL)->firstOrFail();

    $this->actingAs($manager)->delete(route('club-settings.categories.destroy', $system))
        ->assertSessionHasErrors('category');

    $this->actingAs($manager)->post(route('club-settings.categories.store'), ['name' => 'Parkir', 'type' => 'income'])
        ->assertSessionHasNoErrors();
    $new = TransactionCategory::query()->where('name', 'Parkir')->firstOrFail();
    expect($new->slug)->toBe('parkir')->and($new->is_system)->toBeFalse();

    $this->actingAs($manager)->delete(route('club-settings.categories.destroy', $new))
        ->assertSessionHasNoErrors();
});

it('investasi hanya untuk owner', function () {
    $payload = [
        'investment_amount' => 4000000000, 'operation_start_date' => '2026-06-01',
        'target_monthly_revenue' => 500000000, 'target_monthly_profit' => 250000000,
    ];

    $this->actingAs(User::factory()->withRole('manager')->create())
        ->put(route('club-settings.investment'), $payload)->assertForbidden();

    $this->actingAs(User::factory()->withRole('owner')->create())
        ->put(route('club-settings.investment'), $payload)->assertSessionHasNoErrors();

    expect(app(ClubSettings::class)->refresh()->investment_amount)->toBe(4000000000);
});

it('menyimpan paket member terurut dan promo otomatis (BR-141, BR-142)', function () {
    $this->actingAs(User::factory()->withRole('owner')->create())
        ->put(route('club-settings.operational'), operationalPayload(['promo_enabled' => true, 'promo_percent' => 25]))
        ->assertSessionHasNoErrors();
    $settings = app(ClubSettings::class)->refresh();
    expect($settings->member_packages[0])->toEqual(['hours' => 10, 'discount_percent' => 30, 'price' => 2275000])
        ->and($settings->activePromoPercent())->toBe(25);

    $this->put(route('club-settings.operational'), operationalPayload([
        'member_packages' => [['hours' => 10, 'discount_percent' => 30, 'price' => 1], ['hours' => 10, 'discount_percent' => 50, 'price' => 2]],
        'promo_percent' => 0,
    ]))->assertSessionHasErrors(['member_packages.0.hours', 'promo_percent']);
});

<?php

declare(strict_types=1);

use App\Actions\Academy\SaveAcademyCatalog;
use App\Enums\EventVisibility;
use App\Models\ClubEvent;
use App\Models\Court;
use App\Models\CourtBlock;
use App\Models\User;
use App\Services\Academy\AcademyCalendar;
use App\Services\Dashboard\DashboardDetailsService;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;

// BR-139 — event internal tim dan private klien

beforeEach(function (): void {
    $this->travelTo(now()->setDate(2026, 12, 1)->setTime(10, 0));
    $this->owner = User::factory()->withRole('owner')->create();
});

/** @return array<string, mixed> */
function hiddenEventData(array $overrides = []): array
{
    return $overrides + [
        'name' => 'Gala PT Maju', 'type' => 'corporate', 'start_date' => '2026-12-10', 'end_date' => '2026-12-10',
        'target_participants' => 0, 'registered_count' => 0, 'registration_fee' => null, 'budget' => 0, 'actual_cost' => 0,
        'status' => 'planned', 'visibility' => 'private', 'client_name' => 'PT Maju', 'client_phone' => '0812-3456-7890',
    ];
}

it('menyimpan event private dengan klien dan event internal tanpa klien', function (): void {
    $this->actingAs($this->owner)->post(route('events.store'), hiddenEventData(['audience' => 'academy']))->assertSessionHasNoErrors();
    $this->post(route('events.store'), hiddenEventData(['name' => 'Rapat', 'type' => 'meeting', 'visibility' => 'internal', 'start_hour' => 9, 'end_hour' => 11]))
        ->assertSessionHasNoErrors();

    $private = ClubEvent::query()->where('name', 'Gala PT Maju')->firstOrFail();
    $internal = ClubEvent::query()->where('name', 'Rapat')->firstOrFail();
    expect($private->visibility)->toBe(EventVisibility::Private)->and($private->client_name)->toBe('PT Maju')->and($private->audience)->toBe('general')
        ->and($internal->visibility)->toBe(EventVisibility::Internal)->and($internal->client_name)->toBeNull()->and($internal->start_hour)->toBe(9);
});

it('mempertahankan sifat event bila form lain tidak mengirimnya, dan event lama tetap umum', function (): void {
    expect(ClubEvent::factory()->create()->fresh()->visibility)->toBe(EventVisibility::Public);
    $event = ClubEvent::factory()->create(['visibility' => 'private', 'client_name' => 'PT Maju', 'status' => 'planned']);
    $data = hiddenEventData(['name' => 'Baru']);
    unset($data['visibility'], $data['client_name'], $data['client_phone']);

    $this->actingAs($this->owner)->put(route('events.update', $event), $data)->assertSessionHasNoErrors();
    expect($event->fresh()->visibility)->toBe(EventVisibility::Private)->and($event->fresh()->client_name)->toBe('PT Maju');
});

it('menolak pendaftaran terbuka, jam terbalik, dan sifat yang tidak dikenal', function (array $input, string $field): void {
    $this->actingAs($this->owner)->post(route('events.store'), hiddenEventData($input))->assertSessionHasErrors($field);
    expect(ClubEvent::query()->count())->toBe(0);
})->with([
    'buka pendaftaran' => [['status' => 'registration_open'], 'status'],
    'jam terbalik' => [['start_hour' => 12, 'end_hour' => 9], 'end_hour'],
    'sifat lain' => [['visibility' => 'secret'], 'visibility'],
    'nomor bukan angka' => [['client_phone' => 'hubungi kasir'], 'client_phone'],
]);

it('menyaring kalender per kelompok; umum tidak memuat internal dan private', function (): void {
    foreach (['public', 'internal', 'private'] as $visibility) {
        ClubEvent::factory()->create(['name' => $visibility, 'visibility' => $visibility, 'status' => 'planned', 'start_date' => '2026-12-10', 'end_date' => '2026-12-10']);
    }
    $this->actingAs($this->owner);

    foreach (['all' => ['public', 'internal', 'private'], 'general' => ['public'], 'internal' => ['internal'], 'private' => ['private']] as $audience => $names) {
        $this->get(route('events.index', ['view' => 'calendar', 'month' => '2026-12', 'audience' => $audience]))->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('summary.upcoming', count($names))
                ->where('events', fn ($events) => collect($events)->pluck('name')->all() === $names));
    }
});

it('mengirim kontak klien hanya kepada yang boleh melihat data pelanggan', function (): void {
    ClubEvent::factory()->create(['visibility' => 'private', 'client_name' => 'PT Maju', 'client_phone' => '0812', 'status' => 'planned']);
    $viewer = User::factory()->create()->givePermissionTo('event.view');

    $this->actingAs($viewer)->get(route('events.index'))->assertInertia(fn (Assert $page) => $page
        ->where('events.0.visibility', 'private')->missing('events.0.client_name')->missing('events.0.client_phone'));
    $viewer->givePermissionTo('customer.view');
    $this->actingAs($viewer->fresh())->get(route('events.index'))->assertInertia(fn (Assert $page) => $page
        ->where('events.0.client_name', 'PT Maju')->where('events.0.client_phone', '0812'));
});

it('tidak menampilkan event tertutup di Academy, dan di Dashboard hanya bagi yang berizin event', function (): void {
    foreach (['public', 'internal', 'private'] as $visibility) {
        ClubEvent::factory()->create(['name' => $visibility, 'visibility' => $visibility, 'status' => 'ongoing', 'start_date' => '2026-12-10', 'end_date' => '2026-12-10']);
    }
    foreach ([$this->owner, User::factory()->withRole('student')->create(), User::factory()->withRole('coach')->create()] as $account) {
        $titles = collect(app(AcademyCalendar::class)->for($account, '2026-12-10', 'daily')['days'])->flatMap(fn ($day) => $day['entries'])->pluck('title')->all();
        expect($titles)->toBe(['public']);
    }

    $details = app(DashboardDetailsService::class);
    expect(array_column($details->upcomingEvents(), 'name'))->toBe(['public'])
        ->and(array_column($details->upcomingEvents(true), 'name'))->toBe(['public', 'internal', 'private']);
});

it('menyembunyikan nama acara di blokir lapangan dan memperbaruinya saat sifat berubah', function (): void {
    $slot = ['court_ids' => [Court::query()->firstOrFail()->id], 'start_hour' => 9, 'end_hour' => 12];
    $this->actingAs($this->owner)->post(route('events.store'), hiddenEventData($slot))->assertSessionHasNoErrors();
    $event = ClubEvent::query()->sole();
    $reason = fn (): string => CourtBlock::query()->where('club_event_id', $event->id)->sole()->reason;
    expect($reason())->toBe('Event private');

    $this->put(route('events.update', $event), hiddenEventData(['visibility' => 'public'] + $slot))->assertSessionHasNoErrors();
    expect($reason())->toBe('Event · Gala PT Maju')->and($event->fresh()->client_name)->toBeNull();
    $this->put(route('events.update', $event), hiddenEventData(['visibility' => 'internal'] + $slot))->assertSessionHasNoErrors();
    expect($reason())->toBe('Event internal');
});

it('memisahkan event tertutup dari kompetisi Academy', function (): void {
    $slot = ['court_ids' => [Court::query()->firstOrFail()->id], 'start_hour' => 9, 'end_hour' => 12];
    $tournament = fn (ClubEvent $event) => app(SaveAcademyCatalog::class)->handle('tournaments', [
        'club_event_id' => $event->id, 'name' => $event->name, 'format' => 'americano', 'date' => '2026-12-10', 'start_time' => '09:00',
        'courts' => 1, 'points' => 24, 'rounds' => 3,
    ] + $slot, $this->owner);
    $make = fn (string $visibility): ClubEvent => ClubEvent::factory()->create($slot + [
        'visibility' => $visibility, 'status' => 'planned', 'start_date' => '2026-12-10', 'end_date' => '2026-12-10',
    ]);
    expect(fn () => $tournament($make('private')))->toThrow(ValidationException::class, 'internal atau private');

    $linked = $make('public');
    $tournament($linked);
    $this->actingAs($this->owner)->put(route('events.update', $linked), hiddenEventData(['type' => 'tournament'] + $slot))
        ->assertSessionHasErrors('visibility');
    expect($linked->fresh()->visibility)->toBe(EventVisibility::Public);
});

<?php

declare(strict_types=1);

use App\Enums\Attendance;
use App\Enums\CoachSessionStatus;
use App\Enums\ReservationStatus;
use App\Models\Coach;
use App\Models\CoachSession;
use App\Models\Customer;
use App\Models\Member;
use App\Models\Reservation;
use App\Models\User;
use App\Services\Customers\CustomerActivityService;
use Inertia\Testing\AssertableInertia as Assert;

// BR-110 — kunjungan & lama main

beforeEach(function () {
    $this->travelTo(now()->setDate(2026, 11, 24)->setTime(10, 0));
});

function played(Customer $customer, string $date, array $attributes = []): Reservation
{
    return Reservation::factory()->create(['customer_id' => $customer->id, 'date' => $date] + $attributes + ['start_hour' => 8, 'duration_hours' => 2]);
}

function activityOf(Customer $customer): array
{
    $service = app(CustomerActivityService::class);

    return $service->forCustomers([$customer->id])[$customer->id] ?? $service->summaryRow([]);
}

it('beberapa booking di tanggal sama dihitung satu kali datang, lama main dijumlah', function () {
    $customer = Customer::factory()->create();
    played($customer, '2026-11-20');
    played($customer, '2026-11-20', ['start_hour' => 18, 'duration_hours' => 1]);
    played($customer, '2026-11-22', ['duration_hours' => 1]);

    expect(activityOf($customer))->toBe(['visits' => 2, 'play_minutes' => 240, 'average_minutes' => 120,
        'first_visit' => '2026-11-20', 'last_visit' => '2026-11-22']);
});

it('batal, tidak hadir, terhapus, dan belum mulai tidak dihitung', function () {
    $customer = Customer::factory()->create();
    played($customer, '2026-11-10', ['status' => ReservationStatus::Cancelled]);
    played($customer, '2026-11-11', ['attendance' => Attendance::NoShow]);
    played($customer, '2026-11-12')->delete();
    played($customer, '2026-11-25');
    played($customer, '2026-11-24', ['start_hour' => 11]);
    expect(activityOf($customer)['visits'])->toBe(0);

    played($customer, '2026-11-24', ['start_hour' => 10]);
    expect(activityOf($customer)['visits'])->toBe(1);
});

it('check-in lebih awal hari ini sudah dihitung datang', function () {
    $customer = Customer::factory()->create();
    played($customer, '2026-11-24', ['start_hour' => 11, 'attendance' => Attendance::CheckedIn]);
    expect(activityOf($customer)['visits'])->toBe(1);
});

it('sesi coach tanpa lapangan dihitung bila selesai, sesi yang punya reservasi tidak dihitung dua kali', function () {
    $customer = Customer::factory()->create();
    $reservation = played($customer, '2026-11-20');
    $session = fn (array $a) => CoachSession::factory()->create($a + ['customer_id' => $customer->id, 'status' => CoachSessionStatus::Completed]);
    $session(['date' => '2026-11-20', 'reservation_id' => $reservation->id, 'duration_minutes' => 120]);
    $session(['date' => '2026-11-21', 'duration_minutes' => 90]);
    $session(['date' => '2026-11-22', 'status' => CoachSessionStatus::Scheduled]);

    $activity = activityOf($customer);
    expect($activity['visits'])->toBe(2)->and($activity['play_minutes'])->toBe(210);
});

it('coach tersering hanya dari sesi selesai', function () {
    $customer = Customer::factory()->create();
    $rafa = Coach::factory()->create(['name' => 'Rafa']);
    $dina = Coach::factory()->create(['name' => 'Dina']);
    $add = fn (Coach $coach, CoachSessionStatus $status, string $date) => CoachSession::factory()->create([
        'customer_id' => $customer->id, 'coach_id' => $coach->id, 'status' => $status, 'date' => $date, 'duration_minutes' => 60]);
    $add($dina, CoachSessionStatus::Completed, '2026-11-01');
    $add($dina, CoachSessionStatus::Cancelled, '2026-11-02');
    $add($dina, CoachSessionStatus::Cancelled, '2026-11-03');
    $add($rafa, CoachSessionStatus::Completed, '2026-11-04');
    $add($rafa, CoachSessionStatus::Completed, '2026-11-05');

    expect(app(CustomerActivityService::class)->coaches([$customer->id])[$customer->id])->toBe([
        ['name' => 'Rafa', 'count' => 2, 'minutes' => 120], ['name' => 'Dina', 'count' => 1, 'minutes' => 60],
    ]);
});

it('daftar pelanggan bisa diurutkan, dibatasi rentang dan member, serta memuat peringkat', function () {
    $often = Customer::factory()->create(['name' => 'Zaki']);
    $long = Customer::factory()->create(['name' => 'Budi']);
    Customer::factory()->create(['name' => 'Ani']);
    played($often, '2026-11-20', ['duration_hours' => 1]);
    played($often, '2026-11-21', ['duration_hours' => 1]);
    played($long, '2026-06-01', ['duration_hours' => 4]);
    Member::factory()->create(['customer_id' => $often->id, 'end_date' => '2026-12-31']);
    Member::factory()->create(['customer_id' => $long->id, 'end_date' => '2026-07-31']);
    $this->actingAs(User::factory()->withRole('cashier')->create());

    $names = fn (array $query) => collect($this->get(route('customers.index', $query))->inertiaPage()['props']['customers']['data'])->pluck('name')->all();
    expect($names([]))->toBe(['Ani', 'Budi', 'Zaki'])
        ->and($names(['sort' => 'visits']))->toBe(['Zaki', 'Budi', 'Ani'])
        ->and($names(['sort' => 'play_minutes']))->toBe(['Budi', 'Zaki', 'Ani'])
        ->and($names(['sort' => 'last_visit']))->toBe(['Zaki', 'Budi', 'Ani'])
        ->and($names(['members' => 1]))->toBe(['Zaki'])
        ->and($names(['sort' => 'visits', 'q' => 'bud']))->toBe(['Budi']);

    $this->get(route('customers.index', ['range' => '30']))->assertInertia(fn (Assert $page) => $page
        ->has('topPlayers', 1)->where('topPlayers.0.name', 'Zaki')->where('topPlayers.0.is_member', true)
        ->where('topPlayers.0.visits', 2)->where('customers.data.1.visits', 0));
    $this->get(route('customers.index', ['sort' => 'phone']))->assertSessionHasErrors('sort');
});

it('rentang 30 hari inklusif hari ini', function () {
    $service = app(CustomerActivityService::class);
    expect($service->since('30')?->toDateString())->toBe('2026-10-26')->and($service->since('all'))->toBeNull();
});

it('profil pelanggan menampilkan ringkasan, kebiasaan, dan riwayat', function () {
    $customer = Customer::factory()->create(['name' => 'Rina']);
    played($customer, '2026-10-05', ['start_hour' => 18]);
    played($customer, '2026-10-12', ['start_hour' => 18]);
    $last = played($customer, '2026-11-20', ['start_hour' => 8]);

    $this->actingAs(User::factory()->withRole('cashier')->create())->get(route('customers.show', $customer))
        ->assertInertia(fn (Assert $page) => $page->component('customers/Show')
            ->where('customer.name', 'Rina')->where('customer.member', null)
            ->where('summary.visits', 3)->where('summary.play_minutes', 360)->where('summary.visits_per_month', 1.5)
            ->where('habits.day', ['label' => 'Senin', 'count' => 2])->where('habits.hour', ['label' => '18:00', 'count' => 2])
            ->has('monthly', 12)->where('monthly.10.visits', 2)->where('monthly.11.visits', 1)
            ->where('reservations.total', 3)->where('reservations.data.0.id', $last->id));
});

it('profil butuh customer.view dan pencarian pelanggan tetap berfungsi', function () {
    $customer = Customer::factory()->create();
    $this->actingAs(User::factory()->withRole('investor')->create())->get(route('customers.show', $customer))->assertForbidden();
    $this->actingAs(User::factory()->withRole('cashier')->create())->get(route('customers.search', ['q' => 'a']))->assertOk();
    $this->get(route('customers.show', 999999))->assertNotFound();
});

it('daftar member memuat kunjungan', function () {
    $customer = Customer::factory()->create();
    played($customer, '2026-11-20');
    Member::factory()->create(['customer_id' => $customer->id]);
    $this->actingAs(User::factory()->withRole('cashier')->create())->get(route('members.index'))
        ->assertInertia(fn (Assert $page) => $page->where('members.data.0.visits', 1)->where('members.data.0.play_minutes', 120)
            ->where('members.data.0.last_visit', '2026-11-20')->where('members.data.0.favorite_coach', null));
});

it('daftar member berhalaman, dicari dan diurutkan di server', function () {
    $busy = Customer::factory()->create(['name' => 'Zaki Sering', 'phone' => '081200001111']);
    played($busy, '2026-11-18');
    played($busy, '2026-11-19');
    Member::factory()->create(['customer_id' => $busy->id]);
    Member::factory()->count(26)->create();
    $this->actingAs(User::factory()->withRole('cashier')->create());

    $this->get(route('members.index'))->assertInertia(fn (Assert $page) => $page
        ->has('members.data', 25)->where('members.total', 27)->where('members.last_page', 2)
        ->where('filters', ['q' => null, 'sort' => 'newest']));
    $this->get(route('members.index', ['page' => 2]))->assertInertia(fn (Assert $page) => $page->has('members.data', 2));
    $this->get(route('members.index', ['sort' => 'visits']))->assertInertia(fn (Assert $page) => $page
        ->where('members.data.0.name', 'Zaki Sering')->where('members.data.0.visits', 2));
    $this->get(route('members.index', ['q' => '00001111']))->assertInertia(fn (Assert $page) => $page
        ->where('members.total', 1)->where('members.data.0.name', 'Zaki Sering'));
    $this->get(route('members.index', ['sort' => 'nama']))->assertSessionHasErrors('sort');
});

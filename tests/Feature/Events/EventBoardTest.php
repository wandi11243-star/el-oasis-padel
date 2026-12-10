<?php

declare(strict_types=1);

use App\Models\ClubEvent;
use App\Models\Court;
use App\Models\CourtBlock;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

// BR-117 — tampilan, rincian, dan poster event

beforeEach(function (): void {
    $this->travelTo(now()->setDate(2026, 11, 26)->setTime(10, 0));
    Storage::fake('public_uploads');
    $this->owner = User::factory()->withRole('owner')->create();
});

/** @return array<string, mixed> */
function eventData(array $overrides = []): array
{
    return $overrides + [
        'name' => 'El Oasis Open', 'type' => 'tournament', 'start_date' => '2026-12-05', 'end_date' => '2026-12-06',
        'target_participants' => 16, 'registered_count' => 4, 'registration_fee' => 250000, 'budget' => 1000000,
        'actual_cost' => 0, 'status' => 'registration_open', 'audience' => 'general',
    ];
}

function namedEvent(string $name, string $start, string $end, array $overrides = []): ClubEvent
{
    return ClubEvent::factory()->create($overrides + ['name' => $name, 'start_date' => $start, 'end_date' => $end]);
}

it('membuka grid secara bawaan dan menolak tampilan atau bulan yang tidak dikenal', function (): void {
    $this->actingAs($this->owner)->get(route('events.index'))->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('view', 'grid')->where('calendar', null)->where('linkedEvent', null));
    $this->getJson(route('events.index', ['view' => 'unknown']))->assertJsonValidationErrors('view');
    $this->getJson(route('events.index', ['month' => '2026-13']))->assertJsonValidationErrors('month');
});

it('mengirim ke kalender semua event yang beririsan dengan minggu-minggu bulan itu', function (): void {
    namedEvent('Lintas awal', '2026-11-20', '2026-12-02');
    namedEvent('Di tengah', '2026-12-10', '2026-12-10');
    namedEvent('Sepanjang', '2026-10-01', '2027-02-01');
    namedEvent('Awal Januari di minggu terakhir', '2027-01-02', '2027-01-02');
    namedEvent('Di luar', '2027-01-05', '2027-01-05');
    namedEvent('Sudah lewat', '2026-11-01', '2026-11-29');
    namedEvent('Academy', '2026-12-12', '2026-12-12', ['audience' => 'academy']);
    $this->actingAs($this->owner);

    $this->get(route('events.index', ['view' => 'calendar', 'month' => '2026-12', 'audience' => 'general']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('calendar.month', '2026-12')->where('calendar.previous', '2026-11')->where('calendar.next', '2027-01')
            ->where('calendar.start', '2026-11-30')->where('calendar.end', '2027-01-03')->has('calendar.days', 35)
            ->where('events', fn ($events) => collect($events)->pluck('name')->all()
                === ['Sepanjang', 'Lintas awal', 'Di tengah', 'Awal Januari di minggu terakhir']));
});

it('menghitung ringkasan sesuai kelompok peserta', function (): void {
    namedEvent('Mendatang', '2026-12-05', '2026-12-06', ['status' => 'registration_open', 'registered_count' => 7]);
    namedEvent('Bulan ini', '2026-11-28', '2026-11-28', ['status' => 'planned', 'registered_count' => 3]);
    namedEvent('Selesai bulan ini', '2026-11-02', '2026-11-02', ['status' => 'completed']);
    namedEvent('Batal', '2026-11-29', '2026-11-29', ['status' => 'cancelled', 'registered_count' => 9]);

    $this->actingAs($this->owner)->get(route('events.index'))->assertInertia(fn (Assert $page) => $page->where('summary', [
        'upcoming' => 2, 'registration_open' => 1, 'this_month' => 2, 'upcoming_registrants' => 10,
    ]));
});

it('tidak mengirim angka keuangan kepada akun yang hanya melihat', function (): void {
    $event = namedEvent('Rahasia', '2026-12-05', '2026-12-05', ['sponsor' => 'PT Sponsor']);
    $viewer = User::factory()->create()->givePermissionTo('event.view');

    $this->actingAs($viewer)->get(route('events.index', ['event' => $event->id]))->assertInertia(fn (Assert $page) => $page
        ->where('can.finance', false)
        ->where('events.0.registration_fee', 1500000)
        ->missing('events.0.budget')->missing('events.0.sponsor')->missing('events.0.received_amount')
        ->missing('events.0.finance_entries')->missing('events.0.projected_income')
        ->where('linkedEvent.name', 'Rahasia')->missing('linkedEvent.budget'));

    $this->actingAs($this->owner)->get(route('events.index'))->assertInertia(fn (Assert $page) => $page
        ->where('can.finance', true)->where('events.0.budget', 12000000)->where('events.0.sponsor', 'PT Sponsor'));
});

it('membuka tautan event walau filter menyembunyikannya, dan mengabaikan id yang tidak ada', function (): void {
    $event = namedEvent('Lama', '2026-01-05', '2026-01-05', ['status' => 'completed']);
    $this->actingAs($this->owner)->get(route('events.index', ['filter' => 'upcoming', 'event' => $event->id]))
        ->assertInertia(fn (Assert $page) => $page->has('events', 0)->where('linkedEvent.id', $event->id));
    $this->get(route('events.index', ['event' => 999999]))->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('linkedEvent', null));
});

it('mengunggah, mengganti, mempertahankan, dan menghapus poster', function (): void {
    $this->actingAs($this->owner)->post(route('events.store'), eventData(['poster' => UploadedFile::fake()->image('poster.jpg', 800, 1000)]))
        ->assertSessionHasNoErrors();
    $event = ClubEvent::query()->where('name', 'El Oasis Open')->firstOrFail();
    $first = $event->poster_path;
    expect($first)->toStartWith('events/');
    Storage::disk('public_uploads')->assertExists($first);

    // Menyimpan tanpa kolom poster (mis. dari dialog operasional) tidak menghapusnya.
    $this->put(route('events.update', $event), eventData(['name' => 'Ganti Nama']))->assertSessionHasNoErrors();
    expect($event->fresh()->poster_path)->toBe($first);

    // Form mengirim file lewat POST dengan _method=put.
    $this->post(route('events.update', $event), eventData(['_method' => 'put', 'poster' => UploadedFile::fake()->image('baru.png')]))
        ->assertSessionHasNoErrors();
    $second = $event->fresh()->poster_path;
    expect($second)->not->toBe($first);
    Storage::disk('public_uploads')->assertExists($second);
    Storage::disk('public_uploads')->assertMissing($first);

    $this->put(route('events.update', $event), eventData(['remove_poster' => true]))->assertSessionHasNoErrors();
    expect($event->fresh()->poster_path)->toBeNull();
    Storage::disk('public_uploads')->assertMissing($second);
});

it('menolak poster yang terlalu besar atau bukan gambar yang diizinkan', function (UploadedFile $file): void {
    $this->actingAs($this->owner)->post(route('events.store'), eventData(['poster' => $file]))->assertSessionHasErrors('poster');
    expect(ClubEvent::query()->count())->toBe(0)->and(Storage::disk('public_uploads')->allFiles())->toBe([]);
})->with([
    'lebih dari 2 MB' => fn () => UploadedFile::fake()->image('besar.jpg')->size(2049),
    'GIF' => fn () => UploadedFile::fake()->image('animasi.gif'),
    'PDF' => fn () => UploadedFile::fake()->create('poster.pdf', 100, 'application/pdf'),
    'SVG' => fn () => UploadedFile::fake()->create('poster.svg', 10, 'image/svg+xml'),
]);

it('tidak meninggalkan file bila penyimpanan event gagal', function (): void {
    // Lapangan diisi tanpa jam: ditolak oleh sinkronisasi blokir, di dalam transaksi.
    $this->actingAs($this->owner)->post(route('events.store'), eventData([
        'court_ids' => [Court::query()->firstOrFail()->id], 'poster' => UploadedFile::fake()->image('poster.jpg'),
    ]))->assertSessionHasErrors('start_hour');

    expect(ClubEvent::query()->count())->toBe(0)->and(Storage::disk('public_uploads')->allFiles())->toBe([]);
});

it('mengosongkan lapangan juga saat poster ikut dikirim', function (): void {
    $court = Court::query()->firstOrFail();
    $this->actingAs($this->owner)->post(route('events.store'), eventData(['court_ids' => [$court->id], 'start_hour' => 9, 'end_hour' => 12]))
        ->assertSessionHasNoErrors();
    $event = ClubEvent::query()->firstOrFail();
    expect(CourtBlock::query()->where('club_event_id', $event->id)->count())->toBe(2);

    // Seperti yang dikirim form: daftar kosong sebagai nilai kosong, bukan dihilangkan.
    $this->post(route('events.update', $event), eventData([
        '_method' => 'put', 'court_ids' => '', 'start_hour' => '', 'end_hour' => '', 'poster' => UploadedFile::fake()->image('p.webp'),
    ]))->assertSessionHasNoErrors();

    expect($event->fresh()->court_ids)->toBeNull()
        ->and(CourtBlock::query()->where('club_event_id', $event->id)->count())->toBe(0);
});

it('menghapus file poster bersama event dan menolak unggahan tanpa izin', function (): void {
    $this->actingAs($this->owner)->post(route('events.store'), eventData(['poster' => UploadedFile::fake()->image('poster.jpg')]));
    $event = ClubEvent::query()->firstOrFail();
    $path = $event->poster_path;

    $this->actingAs(User::factory()->create()->givePermissionTo('event.view'))
        ->post(route('events.update', $event), eventData(['_method' => 'put', 'poster' => UploadedFile::fake()->image('x.jpg')]))
        ->assertForbidden();
    expect($event->fresh()->poster_path)->toBe($path);

    $this->actingAs($this->owner)->delete(route('events.destroy', $event))->assertSessionHasNoErrors();
    Storage::disk('public_uploads')->assertMissing($path);
});

it('mengarahkan alamat poster ke host Team agar tampil juga di subdomain lain', function (): void {
    $event = namedEvent('Berposter', '2026-12-05', '2026-12-05');
    $event->forceFill(['poster_path' => 'events/abc.jpg'])->save();

    // Disk asli, bukan tiruan, agar alamat dasarnya /uploads seperti di server.
    Storage::forgetDisk('public_uploads');
    config(['academy.team_url' => null]);
    expect($event->posterUrl())->toEndWith('/uploads/events/abc.jpg');
    config(['academy.team_url' => 'https://team.eloasispadel.com/']);
    expect($event->posterUrl())->toBe('https://team.eloasispadel.com/uploads/events/abc.jpg');
});

it('kartu dan daftar hanya mengambil satu halaman, kalender tidak berhalaman', function (): void {
    ClubEvent::factory()->count(23)->create();
    $this->actingAs($this->owner);

    $this->get(route('events.index'))->assertInertia(fn (Assert $page) => $page
        ->has('events', 20)->where('pagination.total', 23)->where('pagination.last_page', 2)->missing('pagination.data'));
    $this->get(route('events.index', ['view' => 'list', 'page' => 2]))->assertInertia(fn (Assert $page) => $page
        ->has('events', 3)->where('pagination.current_page', 2));
    $this->get(route('events.index', ['view' => 'calendar']))->assertInertia(fn (Assert $page) => $page->where('pagination', null));
});

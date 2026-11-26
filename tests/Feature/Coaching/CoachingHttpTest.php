<?php

declare(strict_types=1);

use App\Actions\Coaching\SaveCoachSession;
use App\Enums\CoachSessionStatus;
use App\Models\ClubEvent;
use App\Models\Coach;
use App\Models\CoachSession;
use App\Models\Partnership;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

// F2-01..F2-05 lewat HTTP + akses peran (docs/02)

function makeSession(Coach $coach, User $by, array $o = []): CoachSession
{
    return app(SaveCoachSession::class)->handle(null, array_merge([
        'date' => today()->toDateString(), 'start_hour' => 16, 'duration_minutes' => 60,
        'coach_id' => $coach->id, 'customer_name' => 'Murid', 'status' => 'scheduled',
    ], $o), $by);
}

it('manager menambah coach dengan foto (disk public_uploads)', function () {
    Storage::fake('public_uploads');
    $manager = User::factory()->withRole('manager')->create();

    $this->actingAs($manager)->post(route('coaches.store'), [
        'name' => 'Coach Dinda', 'level' => 'intermediate', 'rate_per_hour' => 350000, 'fee_per_hour' => 230000,
        'is_active' => 1, 'photo' => UploadedFile::fake()->image('dinda.jpg', 300, 300),
    ])->assertSessionHasNoErrors();

    $coach = Coach::query()->sole();
    expect($coach->photo_path)->not->toBeNull()
        ->and($coach->photo_path)->toStartWith('coaches/')
        // Storage::fake memakai URL palsu; konfigurasi aslinya harus /uploads.
        ->and(config('filesystems.disks.public_uploads.url'))->toBe('/uploads');
    Storage::disk('public_uploads')->assertExists((string) $coach->photo_path);
});

it('coach dengan riwayat sesi tidak bisa dihapus (BR-46)', function () {
    $manager = User::factory()->withRole('manager')->create();
    $coach = Coach::factory()->create();
    makeSession($coach, $manager);

    $this->actingAs($manager)->delete(route('coaches.destroy', $coach))->assertSessionHasErrors('coach');
});

it('kartu coach menampilkan statistik bulan ini (BR-47)', function () {
    $manager = User::factory()->withRole('manager')->create();
    $coach = Coach::factory()->create();
    makeSession($coach, $manager, ['duration_minutes' => 90]);
    makeSession($coach, $manager, ['start_hour' => 18, 'status' => 'cancelled']);

    $this->actingAs(User::factory()->withRole('cashier')->create())->get(route('coaches.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('coaches/Index')
            ->where('coaches.0.month_sessions', 1)
            ->where('coaches.0.month_hours', 1.5)
            ->where('canManage', false)
        );
});

it('rincian profil membatasi pratinjau sesi sesuai izin', function () {
    $viewer = User::factory()->create();
    $viewer->givePermissionTo('coach.view', 'coach-session.view-own');
    $mine = Coach::factory()->create(['name' => 'Coach A', 'user_id' => $viewer->id, 'is_active' => true]);
    $other = Coach::factory()->create(['name' => 'Coach B', 'is_active' => true]);
    $next = CoachSession::factory()->for($mine)->create(['date' => today()->addDay()]);
    $past = CoachSession::factory()->for($mine)->create([
        'status' => CoachSessionStatus::Completed,
    ]);
    CoachSession::factory()->for($other)->create(['date' => today()->addDay()]);

    $this->actingAs($viewer)->get(route('coaches.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('coaches.0.session_details.upcoming', 1)
            ->where('coaches.0.session_details.upcoming.0.id', $next->id)
            ->has('coaches.0.session_details.recent', 1)
            ->where('coaches.0.session_details.recent.0.id', $past->id)
            ->where('coaches.1.session_details', null)
        );

    $viewer->revokePermissionTo('coach-session.view-own');
    $this->get(route('coaches.index'))
        ->assertInertia(fn (Assert $page) => $page->where('coaches.0.session_details', null));
});

it('akun coach hanya melihat & menyelesaikan sesi miliknya (F2-03)', function () {
    $manager = User::factory()->withRole('manager')->create();
    $coachUser = User::factory()->withRole('coach')->create();
    $mine = Coach::factory()->create(['user_id' => $coachUser->id]);
    $other = Coach::factory()->create();
    $mySession = makeSession($mine, $manager);
    $otherSession = makeSession($other, $manager);

    $this->actingAs($coachUser)->get(route('home'))->assertRedirect(route('coach-sessions.index'));

    $this->actingAs($coachUser)->get(route('coach-sessions.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('coach-sessions/Index')
            ->has('sessions', 1)
            ->where('sessions.0.id', $mySession->id)
            ->where('sessions.0.can_complete', true)
            ->where('summary.completed_count', 0)
            ->has('coaches', 1)
            ->where('canManage', false)
        );

    $this->actingAs($coachUser)->post(route('coach-sessions.complete', $otherSession))->assertForbidden();
    $this->actingAs($coachUser)->post(route('coach-sessions.complete', $mySession))->assertSessionHasNoErrors();
    $this->actingAs($coachUser)->delete(route('coach-sessions.destroy', $mySession))->assertForbidden();

    expect($mySession->fresh()?->status)->toBe(CoachSessionStatus::Completed);
});

it('kasir bisa mengelola sesi coach tapi tidak profil coach', function () {
    $cashier = User::factory()->withRole('cashier')->create();
    $coach = Coach::factory()->create();

    $this->actingAs($cashier)->post(route('coach-sessions.store'), [
        'date' => today()->toDateString(), 'start_hour' => 16, 'duration_minutes' => 120,
        'coach_id' => $coach->id, 'customer_name' => 'Yoga', 'status' => 'scheduled',
    ])->assertSessionHasNoErrors();

    $this->actingAs($cashier)->put(route('coaches.update', $coach), ['name' => 'X'])->assertForbidden();
});

it('event: kasir melihat, manager posting; investor melihat partnership', function () {
    $event = ClubEvent::factory()->create();
    $program = Partnership::factory()->create();

    $cashier = User::factory()->withRole('cashier')->create();
    $this->actingAs($cashier)->get(route('events.index'))
        ->assertInertia(fn (Assert $page) => $page->component('events/Index')->where('can.manage', false));
    $this->actingAs($cashier)->post(route('events.post-finance', $event))->assertForbidden();
    $this->actingAs($cashier)->get(route('partnerships.index'))->assertForbidden();

    $manager = User::factory()->withRole('manager')->create();
    $this->actingAs($manager)->post(route('events.record-finance', $event), ['type' => 'income', 'amount' => 100000, 'date' => today()->toDateString(), 'description' => 'Penerimaan peserta', 'method' => 'cash', 'token' => (string) Str::uuid()])->assertSessionHasNoErrors();
    $this->actingAs($manager)->get(route('events.index'))
        ->assertInertia(fn (Assert $page) => $page->where('events.0.received_amount', 100000));

    $investor = User::factory()->withRole('investor')->create();
    $this->actingAs($investor)->get(route('partnerships.index'))
        ->assertInertia(fn (Assert $page) => $page->has('programs', 1)->where('can.post', false));
    $this->actingAs($investor)->post(route('partnerships.post-finance', $program))->assertForbidden();
});

it('hapus event ikut menghapus entri keuangannya (BR-38)', function () {
    $manager = User::factory()->withRole('manager')->create();
    $event = ClubEvent::factory()->create();
    $this->actingAs($manager)->post(route('events.post-finance', $event));

    $this->actingAs($manager)->delete(route('events.destroy', $event))->assertSessionHasNoErrors();

    expect(Transaction::query()->where('source_type', 'club_event')->count())->toBe(0);
});

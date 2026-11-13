<?php

declare(strict_types=1);

use App\Actions\Academy\AcademyCompetition;
use App\Actions\Academy\EnrollAcademyStudent;
use App\Actions\Academy\SaveAcademyCatalog;
use App\Actions\Events\DeleteClubEvent;
use App\Actions\Events\PostEventFinance;
use App\Actions\Events\RecordEventFinance;
use App\Actions\Events\SaveClubEvent;
use App\Enums\EventStatus;
use App\Models\AcademyClass;
use App\Models\AcademyMatch;
use App\Models\AcademyPackage;
use App\Models\AcademyProgram;
use App\Models\AcademyStudent;
use App\Models\AcademyTournament;
use App\Models\ClubEvent;
use App\Models\Court;
use App\Models\Transaction;
use App\Models\User;
use App\Services\Academy\AcademyCalendar;
use App\Services\Academy\AcademyWorkspace;
use App\Services\Events\EventCatalogue;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;

function sharedClubEventInput(array $overrides = []): array
{
    return array_replace(['name' => 'Kegiatan Bersama', 'type' => 'community_day', 'start_date' => '2026-11-12', 'end_date' => '2026-11-14', 'registration_fee' => null, 'target_participants' => 40, 'registered_count' => 0, 'budget' => 300000, 'actual_cost' => 0, 'sponsor' => 'Sponsor', 'description' => 'Kegiatan klub', 'status' => 'registration_open'], $overrides);
}

function sharedCompetitionInput(array $overrides = []): array
{
    return array_replace(['name' => 'Kompetisi Bersama', 'format' => 'americano', 'date' => '2026-11-12', 'start_time' => '09:00', 'court_ids' => [Court::query()->ordered()->firstOrFail()->id], 'start_hour' => 9, 'end_hour' => 12, 'courts' => 1, 'points' => 21, 'rounds' => 1, 'program_id' => null, 'fee' => null, 'description' => 'Kompetisi'], $overrides);
}

function sharedCalendarClass(array $overrides = []): AcademyClass
{
    $class = app(SaveAcademyCatalog::class)->handle('classes', array_replace(['name' => 'Kelas Biru', 'cycle' => 'Siklus 1', 'program_id' => test()->program->id, 'coach_user_id' => test()->teacher->id, 'court_id' => Court::query()->ordered()->firstOrFail()->id, 'start_date' => '2026-11-09', 'days' => [1, 3], 'start_time' => '08:00', 'duration_minutes' => 90, 'weeks' => 1, 'capacity' => 4], $overrides), test()->owner);

    return AcademyClass::query()->findOrFail($class->getKey());
}

function sharedCalendarStudent(?User $account = null, string $name = 'Murid'): AcademyStudent
{
    $student = app(SaveAcademyCatalog::class)->handle('students', ['name' => $name, 'phone' => '081234567899', 'user_id' => $account?->id, 'program_id' => test()->program->id, 'side' => 'both', 'joined_on' => '2026-11-01', 'is_active' => true, 'video_consent' => false, 'partner_opt_in' => false, 'team_candidate' => false, 'notes' => null], test()->owner);

    return AcademyStudent::query()->findOrFail($student->getKey());
}

beforeEach(function () {
    URL::forceRootUrl('https://'.config('academy.host'));
    CarbonImmutable::setTestNow('2026-11-13 09:00:00');
    $this->owner = User::factory()->withRole('owner')->create();
    $this->teacher = User::factory()->withRole('coach')->create();
    $this->program = AcademyProgram::query()->where('slug', 'start')->firstOrFail();
    $this->actingAs($this->owner);
});
afterEach(fn () => CarbonImmutable::setTestNow());

it('kalender minggu Senin-Minggu berisi kelas berwarna tetap dan jam WIB', function () {
    $a = sharedCalendarClass();
    $b = sharedCalendarClass(['name' => 'Kelas Teal', 'start_time' => '10:00']);
    $calendar = app(AcademyCalendar::class)->for($this->owner, '2026-11-13', 'weekly');
    expect($calendar['days'])->toHaveCount(7)->and($calendar['days'][0]['date'])->toBe('2026-11-09')->and($calendar['days'][6]['date'])->toBe('2026-11-15');
    $rows = collect($calendar['days'])->flatMap(fn ($day) => $day['entries'])->where('kind', 'lesson');
    expect($rows)->toHaveCount(4)->and($rows->first()['time_label'])->toBe('08:00–09:30');
    $colors = collect($calendar['legend'])->keyBy('key');
    expect($colors['class-'.$a->id]['color'])->not->toBe($colors['class-'.$b->id]['color']);
    $monthly = app(AcademyCalendar::class)->for($this->owner, '2026-11-13', 'monthly');
    expect(collect($monthly['legend'])->firstWhere('key', 'class-'.$a->id)['color'])->toBe($colors['class-'.$a->id]['color']);
});

it('kalender bulan menangani Februari kabisat dan navigasi akhir bulan tanpa overflow', function () {
    $calendar = app(AcademyCalendar::class)->for($this->owner, '2028-02-29', 'monthly');
    expect(count($calendar['days']) % 7)->toBe(0)->and(collect($calendar['days'])->contains('date', '2028-02-29'))->toBeTrue();
    $january = app(AcademyCalendar::class)->for($this->owner, '2026-01-31', 'monthly');
    expect($january['next_date'])->toBe('2026-02-28')->and($january['previous_date'])->toBe('2025-12-31');
    $daily = app(AcademyCalendar::class)->for($this->owner, '2026-12-31', 'daily');
    expect($daily['days'])->toHaveCount(1)->and($daily['next_date'])->toBe('2027-01-01');
});

it('slot beririsan mendapat lajur terpisah dan sesi bersambung kembali satu lajur', function () {
    sharedCalendarClass();
    sharedCalendarClass(['name' => 'Kelas Lain', 'coach_user_id' => User::factory()->withRole('coach')->create()->id, 'court_id' => Court::query()->ordered()->skip(1)->firstOrFail()->id, 'start_time' => '08:30']);
    sharedCalendarClass(['name' => 'Kelas Lanjut', 'start_time' => '10:00']);
    $calendar = app(AcademyCalendar::class)->for($this->owner, '2026-11-09', 'daily');
    $entries = collect($calendar['days'][0]['entries'])->where('kind', 'lesson')->values();
    expect($entries[0]['lanes'])->toBe(2)->and($entries[1]['lanes'])->toBe(2)->and($entries[0]['lane'])->not->toBe($entries[1]['lane'])->and($entries[2]['lanes'])->toBe(1);
});

it('event lintas tanggal muncul per hari dan turnamen tertaut hanya satu entri kalender', function () {
    app(SaveClubEvent::class)->handle(sharedClubEventInput(), $this->owner);
    app(SaveAcademyCatalog::class)->handle('tournaments', sharedCompetitionInput(), $this->owner);
    $calendar = app(AcademyCalendar::class)->for($this->owner, '2026-11-13', 'weekly');
    $entries = collect($calendar['days'])->flatMap(fn ($day) => $day['entries']);
    expect($entries->where('kind', 'event'))->toHaveCount(3)->and($entries->where('kind', 'tournament'))->toHaveCount(1);
    expect($entries->firstWhere('kind', 'event')['color'])->not->toBe($entries->firstWhere('kind', 'tournament')['color']);
});

it('portal kalender hanya memuat kelas sendiri dan metadata event tanpa anggaran', function () {
    $class = sharedCalendarClass();
    sharedCalendarClass(['name' => 'Kelas Rahasia', 'start_time' => '10:00']);
    $account = User::factory()->withRole('student')->create();
    $student = sharedCalendarStudent($account);
    app(EnrollAcademyStudent::class)->handle(['student_id' => $student->id, 'package_id' => AcademyPackage::query()->where('program_id', $this->program->id)->firstOrFail()->id, 'class_id' => $class->id, 'start_date' => '2026-11-01', 'targets' => []], $this->owner);
    $event = app(SaveClubEvent::class)->handle(sharedClubEventInput(), $this->owner);
    app(SaveClubEvent::class)->handle(sharedClubEventInput(['name' => 'Draft Internal', 'status' => 'planned']), $this->owner);
    $calendar = app(AcademyCalendar::class)->for($account, '2026-11-13', 'weekly');
    $entries = collect($calendar['days'])->flatMap(fn ($day) => $day['entries']);
    expect($entries->where('kind', 'lesson'))->toHaveCount(2)->and($entries->contains('title', 'Draft Internal'))->toBeFalse();
    $row = app(EventCatalogue::class)->row($event, $account);
    expect($row)->not->toHaveKey('budget')->and($row)->not->toHaveKey('actual_cost')->and($row['can_manage'])->toBeFalse();
});

it('date dan periode kalender divalidasi di endpoint tanpa mengganti database', function () {
    $this->getJson(route('academy.index', ['date' => '2026-02-30', 'period' => 'weekly']))->assertUnprocessable()->assertJsonValidationErrors('date');
    $this->getJson(route('academy.index', ['period' => 'bad']))->assertUnprocessable()->assertJsonValidationErrors('period');
    $this->get(route('academy.index', ['period' => 'monthly', 'date' => '2028-02-29']))->assertInertia(fn (Assert $p) => $p->component('academy/Index')->where('calendar.view', 'monthly'));
    expect((new ClubEvent)->getConnection()->getDatabaseName())->toBe((new AcademyTournament)->getConnection()->getDatabaseName());
});

it('buat turnamen Academy menghasilkan satu event Team tanpa posting uang', function () {
    $tournament = app(SaveAcademyCatalog::class)->handle('tournaments', sharedCompetitionInput(), $this->owner);
    expect(ClubEvent::query()->count())->toBe(1)->and(Transaction::query()->count())->toBe(0);
    $event = ClubEvent::query()->sole();
    expect($tournament->getAttribute('club_event_id'))->toBe($event->id)->and($event->registration_fee)->toBeNull()->and($event->status)->toBe(EventStatus::RegistrationOpen);
    app(SaveAcademyCatalog::class)->handle('tournaments', sharedCompetitionInput(['name' => 'Nama Baru', 'date' => '2026-11-14', 'fee' => 100000]), $this->owner, (int) $tournament->getKey());
    expect($event->fresh()->name)->toBe('Nama Baru')->and($event->fresh()->start_date->toDateString())->toBe('2026-11-14')->and($event->fresh()->registration_fee)->toBe(100000)->and(ClubEvent::query()->count())->toBe(1);
});

it('event Team dibaca Academy dan pengaturan kompetisi memakai event yang sama', function () {
    $event = app(SaveClubEvent::class)->handle(sharedClubEventInput(['type' => 'tournament']), $this->owner);
    $record = app(SaveAcademyCatalog::class)->handle('tournaments', sharedCompetitionInput(['club_event_id' => $event->id, 'name' => 'Nama kiriman usang', 'fee' => 999]), $this->owner);
    $tournament = AcademyTournament::query()->findOrFail($record->getKey());
    expect($tournament->name)->toBe($event->name)->and($tournament->fee)->toBeNull()->and(ClubEvent::query()->count())->toBe(1);
    app(SaveClubEvent::class)->handle(sharedClubEventInput(['type' => 'tournament', 'name' => 'Diubah Team', 'start_date' => '2026-11-15', 'end_date' => '2026-11-16', 'registration_fee' => 0, 'registered_count' => 999]), $this->owner, $event);
    expect($tournament->fresh()->name)->toBe('Diubah Team')->and($tournament->fresh()->date->toDateString())->toBe('2026-11-15')->and($tournament->fresh()->fee)->toBe(0)->and($event->fresh()->registered_count)->toBe(0);
    expect(app(AcademyWorkspace::class)->for($this->owner)['events'])->toHaveCount(1);
});

it('pendaftaran dan status tersinkron, tanggal terkunci sesudah mulai, pembatalan menutup skor', function () {
    $model = app(SaveAcademyCatalog::class)->handle('tournaments', sharedCompetitionInput(), $this->owner);
    $tournament = AcademyTournament::query()->findOrFail($model->getKey());
    $event = ClubEvent::query()->findOrFail($tournament->club_event_id);
    foreach (range(1, 4) as $i) {
        $student = sharedCalendarStudent(null, 'Murid '.$i);
        app(AcademyCompetition::class)->handle('join-tournament', ['id' => $tournament->id, 'student_id' => $student->id, 'join' => true], $this->owner);
    }
    expect($event->fresh()->registered_count)->toBe(4);
    app(AcademyCompetition::class)->handle('start-tournament', ['id' => $tournament->id], $this->owner);
    expect($event->fresh()->status)->toBe(EventStatus::Ongoing);
    expect(fn () => app(SaveClubEvent::class)->handle(sharedClubEventInput(['type' => 'tournament', 'start_date' => '2026-11-15', 'end_date' => '2026-11-15', 'status' => 'ongoing']), $this->owner, $event))->toThrow(ValidationException::class);
    expect(fn () => app(SaveClubEvent::class)->handle(sharedClubEventInput(['type' => 'tournament', 'end_date' => '2026-11-12', 'status' => 'completed']), $this->owner, $event))->toThrow(ValidationException::class);
    app(SaveClubEvent::class)->handle(sharedClubEventInput(['type' => 'tournament', 'end_date' => '2026-11-12', 'status' => 'cancelled']), $this->owner, $event);
    expect($tournament->fresh()->status)->toBe('cancelled');
    expect(fn () => app(AcademyCompetition::class)->handle('join-tournament', ['id' => $tournament->id, 'student_id' => $student->id, 'join' => true], $this->owner))->toThrow(ValidationException::class);
    $match = AcademyMatch::query()->sole();
    expect(fn () => app(AcademyCompetition::class)->handle('match', ['id' => $match->id, 'date' => '2026-11-12', 'team_a' => $match->team_a, 'team_b' => $match->team_b, 'score_a' => 12, 'score_b' => 9, 'stats' => []], $this->owner))->toThrow(ValidationException::class);
});

it('event tertaut tidak boleh dihapus atau ditautkan dua kali dan ledger tetap satu sumber', function () {
    $model = app(SaveAcademyCatalog::class)->handle('tournaments', sharedCompetitionInput(['fee' => 100000]), $this->owner);
    $tournament = AcademyTournament::query()->findOrFail($model->getKey());
    $event = ClubEvent::query()->findOrFail($tournament->club_event_id);
    expect(fn () => app(DeleteClubEvent::class)->handle($event, $this->owner))->toThrow(ValidationException::class);
    expect(fn () => app(SaveAcademyCatalog::class)->handle('tournaments', sharedCompetitionInput(['club_event_id' => $event->id]), $this->owner))->toThrow(ValidationException::class);
    $student = sharedCalendarStudent();
    app(AcademyCompetition::class)->handle('join-tournament', ['id' => $tournament->id, 'student_id' => $student->id, 'join' => true], $this->owner);
    if (! $event->financeEntries()->exists()) {
        app(RecordEventFinance::class)->handle($event, ['type' => 'income', 'amount' => 100000, 'date' => today()->toDateString(), 'description' => 'Bayar peserta', 'method' => 'cash', 'token' => (string) Str::uuid()], $this->owner);
    }
    app(PostEventFinance::class)->handle($event->fresh(), $this->owner);
    app(PostEventFinance::class)->handle($event->fresh(), $this->owner);
    expect(Transaction::query()->where('source_type', 'event_finance_entry')->count())->toBe(1)->and((int) Transaction::query()->sum('amount'))->toBe(100000);
});

it('biaya daftar belum ditetapkan tetap null dan posting biaya saja tidak menghasilkan pendapatan palsu', function () {
    $event = app(SaveClubEvent::class)->handle(sharedClubEventInput(['registered_count' => 10, 'registration_fee' => null, 'budget' => 200000]), $this->owner);
    app(RecordEventFinance::class)->handle($event, ['type' => 'expense', 'amount' => 200000, 'date' => today()->toDateString(), 'description' => 'Biaya dibayar', 'method' => 'cash', 'token' => (string) Str::uuid()], $this->owner);
    app(PostEventFinance::class)->handle($event, $this->owner);
    expect($event->fresh()->registration_fee)->toBeNull()->and($event->projectedIncome())->toBe(0)
        ->and(Transaction::query()->where('type', 'income')->count())->toBe(0)->and((int) Transaction::query()->where('type', 'expense')->sum('amount'))->toBe(200000);
});

<?php

declare(strict_types=1);

use App\Actions\Academy\AcademyCompetition;
use App\Actions\Academy\AcademyOperations;
use App\Actions\Academy\EnrollAcademyStudent;
use App\Actions\Academy\SaveAcademyCatalog;
use App\Actions\CourtBlocks\DeleteCourtBlock;
use App\Models\AcademyAssessment;
use App\Models\AcademyAttendance;
use App\Models\AcademyClass;
use App\Models\AcademyEnrollment;
use App\Models\AcademyMatch;
use App\Models\AcademyPackage;
use App\Models\AcademyProgram;
use App\Models\AcademyRequest;
use App\Models\AcademySession;
use App\Models\AcademyStudent;
use App\Models\Coach;
use App\Models\Court;
use App\Models\CourtBlock;
use App\Models\Transaction;
use App\Models\User;
use App\Services\Academy\AcademyCompetitionService;
use App\Services\Academy\AcademyRules;
use App\Services\Academy\AcademyWorkspace;
use App\Services\Coaching\CoachAvailabilityService;
use Carbon\CarbonImmutable;
use Database\Seeders\AcademyDefaultsSeeder;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;

function academyClassInput(array $overrides = []): array
{
    return array_replace(['name' => 'Kelas Academy A', 'cycle' => 'Siklus 1', 'program_id' => test()->program->id, 'coach_user_id' => test()->teacher->id, 'court_id' => test()->court->id, 'start_date' => '2026-11-02', 'days' => [1, 3], 'start_time' => '08:00', 'duration_minutes' => 90, 'weeks' => 2, 'capacity' => 4], $overrides);
}

function academyStudentInput(array $overrides = []): array
{
    return array_replace(['name' => 'Murid Academy', 'phone' => '081234567890', 'user_id' => null, 'program_id' => test()->program->id, 'side' => 'both', 'joined_on' => '2026-11-01', 'is_active' => true, 'video_consent' => false, 'partner_opt_in' => false, 'team_candidate' => false, 'notes' => null], $overrides);
}

function academyEnrollment(AcademyStudent $student, AcademyClass $class): AcademyEnrollment
{
    return app(EnrollAcademyStudent::class)->handle(['student_id' => $student->id, 'package_id' => test()->package->id, 'class_id' => $class->id, 'start_date' => '2026-11-01', 'targets' => ['Lob konsisten']], test()->owner);
}

beforeEach(function () {
    URL::forceRootUrl('https://'.config('academy.host'));
    CarbonImmutable::setTestNow('2026-11-13 09:00:00');
    $this->owner = User::factory()->withRole('owner')->create();
    $this->teacher = User::factory()->withRole('coach')->create();
    $this->program = AcademyProgram::query()->where('slug', 'start')->firstOrFail();
    $this->package = AcademyPackage::query()->where('program_id', $this->program->id)->firstOrFail();
    $this->court = Court::query()->ordered()->firstOrFail();
    $this->actingAs($this->owner);
});
afterEach(fn () => CarbonImmutable::setTestNow());

it('seed ulang tidak mengembalikan nama atau harga paket yang diubah pengguna', function () {
    $count = AcademyPackage::query()->count();
    $this->package->update(['name' => 'Paket Kustom', 'price' => 123000]);
    $this->seed(AcademyDefaultsSeeder::class);
    expect(AcademyPackage::query()->count())->toBe($count)->and($this->package->fresh()->name)->toBe('Paket Kustom')->and($this->package->fresh()->price)->toBe(123000);
});

it('akun Team yang sama masuk Academy dan root subdomain menuju Academy', function () {
    $this->get(route('academy.index'))->assertInertia(fn (Assert $page) => $page->component('academy/Index')->where('auth.user.id', $this->owner->id)->has('programs', 4)->where('portals.isAcademy', true));
    $this->get('http://academy.eloasispadel.com/')->assertRedirect('/academy');
    $this->actingAs(User::factory()->create())->get(route('academy.index'))->assertForbidden();
});

it('membuat seluruh sesi dan blokir dua jam secara atomik tanpa transaksi uang', function () {
    $class = app(SaveAcademyCatalog::class)->handle('classes', academyClassInput(), $this->owner);
    expect(AcademySession::query()->where('class_id', $class->id)->count())->toBe(4)->and(CourtBlock::query()->count())->toBe(4)->and(Transaction::query()->count())->toBe(0);
    $this->assertDatabaseHas('court_blocks', ['date' => '2026-11-02', 'start_hour' => 8, 'end_hour' => 10]);
    expect(fn () => app(SaveAcademyCatalog::class)->handle('classes', academyClassInput(['name' => 'Bentrok']), $this->owner))->toThrow(ValidationException::class);
    expect(AcademyClass::query()->count())->toBe(1)->and(CourtBlock::query()->count())->toBe(4);
});

it('bentrok pada tanggal terakhir menggagalkan seluruh batch dan jadwal lewat tutup ditolak', function () {
    CourtBlock::query()->create(['court_id' => $this->court->id, 'date' => '2026-11-11', 'start_hour' => 8, 'end_hour' => 10, 'reason' => 'Maintenance']);
    expect(fn () => app(SaveAcademyCatalog::class)->handle('classes', academyClassInput(), $this->owner))->toThrow(ValidationException::class);
    expect(AcademyClass::query()->count())->toBe(0)->and(AcademySession::query()->count())->toBe(0)->and(CourtBlock::query()->count())->toBe(1);
    expect(fn () => app(SaveAcademyCatalog::class)->handle('classes', academyClassInput(['start_time' => '22:00']), $this->owner))->toThrow(ValidationException::class);
});

it('coach Academy juga diblokir pada quote coaching Team', function () {
    app(SaveAcademyCatalog::class)->handle('classes', academyClassInput(), $this->owner);
    $coach = Coach::factory()->create(['user_id' => $this->teacher->id]);
    expect(app(CoachAvailabilityService::class)->hasConflict($coach->id, CarbonImmutable::parse('2026-11-02'), 8, 60))->toBeTrue()
        ->and(app(CoachAvailabilityService::class)->hasConflict($coach->id, CarbonImmutable::parse('2026-11-02'), 10, 60))->toBeFalse();
});

it('pembatalan membuka blokir milik kelas saja dan penghapusan manual dilindungi', function () {
    $class = app(SaveAcademyCatalog::class)->handle('classes', academyClassInput(), $this->owner);
    $block = CourtBlock::query()->firstOrFail();
    expect(fn () => app(DeleteCourtBlock::class)->handle($block, $this->owner))->toThrow(ValidationException::class);
    $other = CourtBlock::query()->create(['court_id' => $this->court->id, 'date' => '2026-11-03', 'start_hour' => 15, 'end_hour' => 16, 'reason' => 'Lainnya']);
    app(AcademyOperations::class)->handle('cancel-class', ['id' => $class->id], $this->owner);
    expect(CourtBlock::query()->pluck('id')->all())->toBe([$other->id])->and(AcademySession::query()->where('status', 'cancelled')->count())->toBe(4);
});

it('kapasitas kelas dan satu paket aktif per murid diperiksa server', function () {
    $class = app(SaveAcademyCatalog::class)->handle('classes', academyClassInput(['capacity' => 1]), $this->owner);
    $first = app(SaveAcademyCatalog::class)->handle('students', academyStudentInput(), $this->owner);
    $second = app(SaveAcademyCatalog::class)->handle('students', academyStudentInput(['name' => 'Murid Kedua']), $this->owner);
    academyEnrollment($first, $class);
    expect(fn () => academyEnrollment($second, $class))->toThrow(ValidationException::class);
    expect(fn () => academyEnrollment($first, $class))->toThrow(ValidationException::class);
    expect(AcademyEnrollment::query()->count())->toBe(1);
});

it('snapshot paket dan pembayaran otomatis hanya dicatat sekali', function () {
    $class = app(SaveAcademyCatalog::class)->handle('classes', academyClassInput(), $this->owner);
    $student = app(SaveAcademyCatalog::class)->handle('students', academyStudentInput(), $this->owner);
    $this->package->update(['price' => 500000]);
    $enrollment = academyEnrollment($student, $class);
    $this->package->update(['price' => 900000, 'sessions' => 30]);
    $payload = ['id' => $enrollment->id, 'amount' => 500000, 'date' => '2026-11-13', 'method' => 'transfer'];
    app(AcademyOperations::class)->handle('payment', $payload, $this->owner);
    expect($enrollment->fresh()->price_snapshot)->toBe(500000)->and($enrollment->fresh()->session_quota)->not->toBe(30)->and((int) Transaction::query()->where('source_type', 'academy_enrollment')->sum('amount'))->toBe(500000);
    expect(fn () => app(AcademyOperations::class)->handle('payment', $payload, $this->owner))->toThrow(ValidationException::class);
    expect(Transaction::query()->count())->toBe(1);
});

it('portal murid tidak menerima profil atau pembayaran murid lain dan tidak bisa memalsukan pemilik', function () {
    $account = User::factory()->withRole('student')->create();
    $own = app(SaveAcademyCatalog::class)->handle('students', academyStudentInput(['user_id' => $account->id]), $this->owner);
    $other = app(SaveAcademyCatalog::class)->handle('students', academyStudentInput(['name' => 'Rahasia', 'phone' => '0899999999']), $this->owner);
    $workspace = app(AcademyWorkspace::class)->for($account);
    expect(collect($workspace['students'])->pluck('id')->all())->toBe([$own->id]);
    $this->actingAs($account)->post(route('academy.action', 'preferences'), ['student_id' => $other->id, 'partner_opt_in' => true, 'video_consent' => true])->assertSessionHasNoErrors();
    expect($other->fresh()->partner_opt_in)->toBeFalse()->and($own->fresh()->partner_opt_in)->toBeTrue();
    $this->post(route('academy.store', 'students'), academyStudentInput())->assertForbidden();
    $this->post(route('academy.action', 'payment'), ['id' => 1, 'amount' => 1, 'date' => '2026-11-13', 'method' => 'cash'])->assertForbidden();
});

it('coach hanya mengubah sesi kelas yang diajar', function () {
    app(SaveAcademyCatalog::class)->handle('classes', academyClassInput(), $this->owner);
    $session = AcademySession::query()->firstOrFail();
    $payload = ['id' => $session->id, 'summary' => 'Sesi selesai', 'status' => 'completed', 'blocks' => $session->blocks, 'attendance' => []];
    $otherCoach = User::factory()->withRole('coach')->create();
    $this->actingAs($otherCoach)->post(route('academy.action', 'lesson'), $payload)->assertForbidden();
    $this->actingAs($this->teacher)->post(route('academy.action', 'lesson'), $payload)->assertSessionHasNoErrors();
    expect($session->fresh()->status)->toBe('completed');
});

it('absensi izin menghasilkan jatah pengganti terbatas dan pemakaian tidak bisa ganda', function () {
    $class = app(SaveAcademyCatalog::class)->handle('classes', academyClassInput(), $this->owner);
    $otherClass = app(SaveAcademyCatalog::class)->handle('classes', academyClassInput(['name' => 'B', 'start_time' => '10:00']), $this->owner);
    $student = app(SaveAcademyCatalog::class)->handle('students', academyStudentInput(), $this->owner);
    $enrollment = academyEnrollment($student, $class);
    $session = AcademySession::query()->where('class_id', $class->id)->firstOrFail();
    AcademyAttendance::query()->create(['session_id' => $session->id, 'enrollment_id' => $enrollment->id, 'status' => 'leave', 'is_makeup' => false]);
    $target = AcademySession::query()->where('class_id', $otherClass->id)->firstOrFail();
    app(AcademyOperations::class)->handle('makeup', ['session_id' => $target->id, 'enrollment_id' => $enrollment->id], $this->owner);
    expect(app(AcademyRules::class)->usage($enrollment)['makeup_left'])->toBe(0);
    expect(fn () => app(AcademyOperations::class)->handle('makeup', ['session_id' => $target->id, 'enrollment_id' => $enrollment->id], $this->owner))->toThrow(ValidationException::class);
});

it('evaluasi wajib lengkap, video memerlukan persetujuan, dan kenaikan melalui hasil server', function () {
    $class = app(SaveAcademyCatalog::class)->handle('classes', academyClassInput(), $this->owner);
    $student = app(SaveAcademyCatalog::class)->handle('students', academyStudentInput(), $this->owner);
    academyEnrollment($student, $class);
    $payload = ['student_id' => $student->id, 'class_id' => $class->id, 'stage' => 'final', 'date' => '2026-11-13', 'scores' => array_fill_keys(array_keys(AcademyRules::ASPECTS), 4), 'tests' => array_fill_keys(array_keys(AcademyRules::TESTS), 8), 'report' => '', 'notes' => '', 'video_url' => 'https://example.com/video'];
    $this->post(route('academy.action', 'assessment'), $payload)->assertSessionHasErrors('video_url');
    $payload['video_url'] = '';
    $this->post(route('academy.action', 'assessment'), $payload)->assertSessionHasNoErrors();
    $assessment = AcademyAssessment::query()->sole();
    expect($assessment->report)->not->toBe('');
    app(AcademyOperations::class)->handle('promote', ['assessment_id' => $assessment->id], $this->owner);
    expect($student->fresh()->program_id)->toBe(AcademyProgram::query()->where('slug', 'play')->value('id'));
});

it('Americano menghasilkan pemain unik per ronde, skor sah, rating dan klasemen server', function () {
    $students = collect(range(1, 8))->map(fn (int $i) => app(SaveAcademyCatalog::class)->handle('students', academyStudentInput(['name' => 'Murid '.$i]), $this->owner));
    $t = app(SaveAcademyCatalog::class)->handle('tournaments', ['name' => 'Turnamen', 'format' => 'americano', 'date' => '2026-11-12', 'start_time' => '09:00', 'court_ids' => Court::query()->ordered()->limit(2)->pluck('id')->all(), 'start_hour' => 9, 'end_hour' => 12, 'courts' => 2, 'points' => 21, 'rounds' => 3, 'program_id' => null, 'fee' => null, 'description' => 'Internal'], $this->owner);
    foreach ($students as $student) {
        app(AcademyCompetition::class)->handle('join-tournament', ['id' => $t->id, 'student_id' => $student->id, 'join' => true], $this->owner);
    }
    app(AcademyCompetition::class)->handle('start-tournament', ['id' => $t->id], $this->owner);
    $matches = AcademyMatch::query()->get();
    expect($matches)->toHaveCount(6);
    foreach ($matches->groupBy('round') as $round) {
        $players = $round->flatMap(fn (AcademyMatch $m): array => [...$m->team_a, ...$m->team_b]);
        expect($players->unique())->toHaveCount(8);
    }
    $m = $matches->first();
    app(AcademyCompetition::class)->handle('match', ['id' => $m->id, 'date' => '2026-11-12', 'team_a' => $m->team_a, 'team_b' => $m->team_b, 'score_a' => 15, 'score_b' => 6, 'stats' => []], $this->owner);
    expect($m->fresh()->round)->toBe($m->round);
    $standings = app(AcademyCompetitionService::class)->standings($t->fresh(), AcademyMatch::query()->get());
    expect($standings[0]['points'])->toBe(15);
    $ratings = app(AcademyCompetitionService::class)->ratings(AcademyStudent::query()->get(), AcademyMatch::query()->get());
    expect($ratings[$m->team_a[0]]['rating'])->toBeGreaterThan(900)->and($ratings[$m->team_b[0]]['rating'])->toBeLessThan(900);
    expect(fn () => app(AcademyCompetition::class)->handle('finish-tournament', ['id' => $t->id], $this->owner))->toThrow(ValidationException::class);
});

it('tanggal pada payload Academy tetap tanggal WIB tanpa mundur sehari', function () {
    app(SaveAcademyCatalog::class)->handle('classes', academyClassInput(), $this->owner);
    $workspace = app(AcademyWorkspace::class)->for($this->owner);
    expect($workspace['sessions']->first()->toArray()['date'])->toBe('2026-11-02')
        ->and($workspace['classes']->first()['start_date'])->toBe('2026-11-02');
});

it('halaman publik dan pengajuan asesmen tidak membuat akun atau paket', function () {
    $this->app['auth']->forgetGuards();
    $users = User::query()->count();
    $this->get(route('academy.start'))->assertInertia(fn (Assert $page) => $page->component('academy/Public')->where('auth.user', null)->has('programs', AcademyProgram::query()->where('is_active', true)->count())->missing('students'));
    $this->post(route('academy.apply'), ['name' => 'Calon Murid', 'phone' => '081234567899', 'experience' => 'Belum pernah bermain', 'package_id' => $this->package->id, 'status' => 'approved', 'created_by' => $this->owner->id])->assertSessionHasNoErrors();
    $inquiry = AcademyRequest::query()->sole();
    expect($inquiry->status)->toBe('pending')->and($inquiry->created_by)->toBeNull()->and(User::query()->count())->toBe($users)->and(AcademyEnrollment::query()->count())->toBe(0);
});

it('cookie login aman dipakai ulang pada host Academy dan penonaktifan akun berlaku bersama', function () {
    $this->app['auth']->forgetGuards();
    config(['session.driver' => 'database', 'session.cookie' => 'academy_test_session', 'session.domain' => '.eloasispadel.com', 'session.secure' => true, 'session.same_site' => 'lax']);
    $this->app['session']->forgetDrivers();
    $this->app->forgetInstance('session.store');
    $login = $this->post('https://team.eloasispadel.com/login', ['login' => $this->owner->username, 'password' => 'password']);
    $this->assertAuthenticatedAs($this->owner);
    $cookie = collect($login->headers->getCookies())->first(fn ($cookie) => $cookie->getName() === 'academy_test_session');
    expect($cookie)->not->toBeNull()->and($cookie->getDomain())->toBe('.eloasispadel.com')->and($cookie->isSecure())->toBeTrue()->and($cookie->isHttpOnly())->toBeTrue();
    $this->app['auth']->forgetGuards();
    $this->withUnencryptedCookie($cookie->getName(), $cookie->getValue())->get('https://academy.eloasispadel.com/academy')
        ->assertInertia(fn (Assert $page) => $page->component('academy/Index')->where('auth.user.id', $this->owner->id));
    $this->owner->update(['is_active' => false]);
    $this->app['auth']->forgetGuards();
    $this->get('https://academy.eloasispadel.com/academy')->assertRedirect('/login');
    $this->assertGuest();
});

it('nominal nol tetap berbeda dari harga belum ditetapkan dan tidak membuat ledger nol', function () {
    $this->package->update(['price' => 0]);
    $class = app(SaveAcademyCatalog::class)->handle('classes', academyClassInput(), $this->owner);
    $student = app(SaveAcademyCatalog::class)->handle('students', academyStudentInput(), $this->owner);
    $enrollment = academyEnrollment($student, $class);
    app(AcademyOperations::class)->handle('payment', ['id' => $enrollment->id, 'amount' => 0, 'date' => '2026-11-13', 'method' => 'other'], $this->owner);
    expect($enrollment->fresh()->paid_on)->not->toBeNull()->and($enrollment->fresh()->price_snapshot)->toBe(0)->and(Transaction::query()->count())->toBe(0);
});

it('tempat pengganti memanfaatkan peserta izin dan batal kelas melepaskan reservasi kuota', function () {
    $source = app(SaveAcademyCatalog::class)->handle('classes', academyClassInput(['capacity' => 1]), $this->owner);
    $target = app(SaveAcademyCatalog::class)->handle('classes', academyClassInput(['name' => 'Kelas B', 'start_time' => '10:00', 'capacity' => 1]), $this->owner);
    $first = app(SaveAcademyCatalog::class)->handle('students', academyStudentInput(), $this->owner);
    $second = app(SaveAcademyCatalog::class)->handle('students', academyStudentInput(['name' => 'Murid Kedua']), $this->owner);
    $a = academyEnrollment($first, $source);
    $b = academyEnrollment($second, $target);
    $from = AcademySession::query()->where('class_id', $source->id)->firstOrFail();
    $to = AcademySession::query()->where('class_id', $target->id)->firstOrFail();
    foreach ([[$from, $a], [$to, $b]] as [$session, $enrollment]) {
        AcademyAttendance::query()->create(['session_id' => $session->id, 'enrollment_id' => $enrollment->id, 'status' => 'leave', 'is_makeup' => false]);
    }
    app(AcademyOperations::class)->handle('makeup', ['session_id' => $to->id, 'enrollment_id' => $a->id], $this->owner);
    expect(app(AcademyRules::class)->usage($a)['makeup_left'])->toBe(0);
    app(AcademyOperations::class)->handle('cancel-class', ['id' => $target->id], $this->owner);
    expect(app(AcademyRules::class)->usage($a)['makeup_left'])->toBe(1);
});

it('kuota tidak dapat dilampaui dan izin yang sudah dipakai tidak dapat dihapus', function () {
    $class = app(SaveAcademyCatalog::class)->handle('classes', academyClassInput(), $this->owner);
    $student = app(SaveAcademyCatalog::class)->handle('students', academyStudentInput(), $this->owner);
    $enrollment = academyEnrollment($student, $class);
    $enrollment->update(['session_quota' => 1]);
    $sessions = AcademySession::query()->where('class_id', $class->id)->get();
    AcademyAttendance::query()->create(['session_id' => $sessions[0]->id, 'enrollment_id' => $enrollment->id, 'status' => 'present', 'is_makeup' => false]);
    $payload = ['id' => $sessions[1]->id, 'summary' => '', 'blocks' => $sessions[1]->blocks, 'status' => 'scheduled', 'attendance' => [['enrollment_id' => $enrollment->id, 'status' => 'absent', 'notes' => '']]];
    $this->post(route('academy.action', 'lesson'), $payload)->assertSessionHasErrors('attendance');
    expect(AcademyAttendance::query()->count())->toBe(1);
});

it('Mexicano menunggu skor lengkap dan tim tetap membentuk round robin', function (string $format) {
    $students = collect(range(1, 8))->map(fn (int $i) => app(SaveAcademyCatalog::class)->handle('students', academyStudentInput(['name' => 'Murid '.$i]), $this->owner));
    $tournament = app(SaveAcademyCatalog::class)->handle('tournaments', ['name' => 'Format '.$format, 'format' => $format, 'date' => '2026-11-12', 'start_time' => '09:00', 'court_ids' => Court::query()->ordered()->limit(2)->pluck('id')->all(), 'start_hour' => 9, 'end_hour' => 12, 'courts' => 2, 'points' => 21, 'rounds' => 2, 'program_id' => null, 'fee' => null, 'description' => 'Internal'], $this->owner);
    foreach ($students as $student) {
        app(AcademyCompetition::class)->handle('join-tournament', ['id' => $tournament->id, 'student_id' => $student->id, 'join' => true], $this->owner);
    }
    app(AcademyCompetition::class)->handle('start-tournament', ['id' => $tournament->id], $this->owner);
    if ($format === 'mexicano') {
        expect(fn () => app(AcademyCompetition::class)->handle('next-round', ['id' => $tournament->id], $this->owner))->toThrow(ValidationException::class);
    }
    foreach (AcademyMatch::query()->get() as $m) {
        app(AcademyCompetition::class)->handle('match', ['id' => $m->id, 'date' => '2026-11-12', 'team_a' => $m->team_a, 'team_b' => $m->team_b, 'score_a' => 12, 'score_b' => 9, 'stats' => []], $this->owner);
    }
    if ($format === 'mexicano') {
        app(AcademyCompetition::class)->handle('next-round', ['id' => $tournament->id], $this->owner);
        expect(AcademyMatch::query()->max('round'))->toBe(2);
    } else {
        expect($tournament->fresh()->teams)->toHaveCount(4)->and(AcademyMatch::query()->count())->toBe(6);
    }
})->with(['mexicano', 'teams']);

it('pengajuan izin terlambat memerlukan persetujuan khusus dan permintaan yang sama tidak digandakan', function () {
    $account = User::factory()->withRole('student')->create();
    $class = app(SaveAcademyCatalog::class)->handle('classes', academyClassInput(['start_date' => '2026-11-13', 'days' => [5], 'start_time' => '10:00']), $this->owner);
    $student = app(SaveAcademyCatalog::class)->handle('students', academyStudentInput(['user_id' => $account->id]), $this->owner);
    $enrollment = academyEnrollment($student, $class);
    $session = AcademySession::query()->where('class_id', $class->id)->firstOrFail();
    $payload = ['type' => 'leave', 'session_id' => $session->id, 'reason' => 'Sakit'];
    app(AcademyOperations::class)->handle('request', $payload, $account);
    expect(fn () => app(AcademyOperations::class)->handle('request', $payload, $account))->toThrow(ValidationException::class);
    $request = AcademyRequest::query()->sole();
    $decision = ['id' => $request->id, 'status' => 'approved', 'response' => 'Disetujui', 'allow_late' => false];
    expect(fn () => app(AcademyOperations::class)->handle('resolve-request', $decision, $this->owner))->toThrow(ValidationException::class);
    app(AcademyOperations::class)->handle('resolve-request', array_replace($decision, ['allow_late' => true]), $this->owner);
    expect(app(AcademyRules::class)->usage($enrollment)['leave'])->toBe(1)->and($request->fresh()->status)->toBe('approved');
});

// BR-138 — halaman staf hanya memuat data bagian yang dibuka, daftar panjang per halaman.
it('staf hanya menerima sesi bagian yang dibuka dan murid per halaman dengan pencarian server', function () {
    app(SaveAcademyCatalog::class)->handle('classes', academyClassInput(), $this->owner);
    app(SaveAcademyCatalog::class)->handle('classes', academyClassInput(['name' => 'Kelas Mendatang', 'start_date' => '2026-11-16']), $this->owner);
    foreach (range(1, 22) as $i) {
        app(SaveAcademyCatalog::class)->handle('students', academyStudentInput(['name' => sprintf('Murid %02d', $i), 'phone' => '0812000000'.str_pad((string) $i, 2, '0', STR_PAD_LEFT)]), $this->owner);
    }

    $this->get(route('academy.index'))->assertInertia(fn (Assert $page) => $page
        ->where('sessions', fn ($sessions) => collect($sessions)->every(fn ($s) => $s['date'] >= '2026-11-13' && $s['status'] === 'scheduled') && count($sessions) === 4)
        ->where('studentsPage', null)->where('classesPage', null));
    $this->get(route('academy.index', ['section' => 'classes']))->assertInertia(fn (Assert $page) => $page
        ->has('sessions', 0)->has('classesPage.data', 2)->where('classesPage.data.0.name', 'Kelas Mendatang'));
    $this->get(route('academy.index', ['section' => 'students']))->assertInertia(fn (Assert $page) => $page
        ->has('sessions', 0)->has('studentsPage.data', 20)->where('studentsPage.total', 22)->where('studentsPage.data.0.name', 'Murid 01'));
    $this->get(route('academy.index', ['section' => 'students', 'q' => '081200000022']))->assertInertia(fn (Assert $page) => $page
        ->where('studentsPage.total', 1)->where('studentsPage.data.0.name', 'Murid 22')->where('studentFilters.q', '081200000022'));
    $this->get(route('academy.index', ['section' => 'schedule', 'date' => '2026-11-16', 'period' => 'daily']))->assertInertia(fn (Assert $page) => $page
        ->where('sessions', fn ($sessions) => collect($sessions)->pluck('date')->map(fn ($d) => substr((string) $d, 0, 10))->unique()->values()->all() === ['2026-11-16']));
});

it('evaluasi, paket, dan laga persahabatan staf dikirim per halaman; profil memuat riwayat muridnya saja', function () {
    $class = app(SaveAcademyCatalog::class)->handle('classes', academyClassInput(['capacity' => 30]), $this->owner);
    $students = collect(range(1, 21))->map(fn (int $i) => app(SaveAcademyCatalog::class)->handle('students', academyStudentInput(['name' => 'Murid '.$i, 'phone' => '08130000'.str_pad((string) $i, 4, '0', STR_PAD_LEFT)]), $this->owner));
    $scores = array_fill_keys(array_keys(AcademyRules::ASPECTS), 3);
    foreach ($students as $i => $student) {
        academyEnrollment($student, $class);
        AcademyAssessment::query()->create(['student_id' => $student->id, 'class_id' => $class->id, 'coach_user_id' => $this->teacher->id, 'stage' => 'initial', 'date' => '2026-11-'.str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT), 'scores' => $scores, 'tests' => [], 'report' => 'Catatan '.$i]);
    }
    foreach (range(1, 21) as $i) {
        AcademyMatch::query()->create(['date' => '2026-11-10', 'team_a' => [$students[0]->id], 'team_b' => [$students[1]->id], 'score_a' => 6, 'score_b' => $i % 6, 'stats' => []]);
    }

    $this->get(route('academy.index', ['section' => 'assessments']))->assertInertia(fn (Assert $page) => $page
        ->has('assessmentsPage.data', 20)->where('assessmentsPage.total', 21)->where('assessmentsPage.data.0.student_id', $students[20]->id)
        ->has('assessments', 20));
    $this->get(route('academy.index', ['section' => 'students', 'profile' => $students[0]->id]))->assertInertia(fn (Assert $page) => $page
        ->where('profileStudentId', $students[0]->id)->has('assessments', 1)->where('assessments.0.student_id', $students[0]->id));
    $this->get(route('academy.index', ['section' => 'students']))->assertInertia(fn (Assert $page) => $page->has('assessments', 0));
    $this->get(route('academy.index', ['section' => 'packages']))->assertInertia(fn (Assert $page) => $page
        ->has('enrollmentsPage.data', 20)->where('enrollmentsPage.total', 21));
    $this->get(route('academy.index', ['section' => 'performance']))->assertInertia(fn (Assert $page) => $page
        ->has('friendlyMatchesPage.data', 20)->where('friendlyMatchesPage.total', 21)->has('matches', 0)
        ->has('ratings.'.$students[0]->id));
});

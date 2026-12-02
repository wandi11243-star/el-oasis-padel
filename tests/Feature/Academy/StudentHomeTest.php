<?php

declare(strict_types=1);

use App\Actions\Academy\CreateAcademyClass;
use App\Actions\Academy\EnrollAcademyStudent;
use App\Actions\Academy\SaveAcademyCatalog;
use App\Models\AcademyClass;
use App\Models\AcademyEnrollment;
use App\Models\AcademyPackage;
use App\Models\AcademyProgram;
use App\Models\AcademySession;
use App\Models\AcademyStudent;
use App\Models\Court;
use App\Models\User;
use App\Services\Academy\StudentHome;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\URL;
use Inertia\Testing\AssertableInertia as Assert;

// BR-133: Beranda murid di HP memakai ringkasan dari server.

beforeEach(function (): void {
    URL::forceRootUrl('https://'.config('academy.host'));
    CarbonImmutable::setTestNow('2026-12-02 12:00:00');
    $this->owner = User::factory()->withRole('owner')->create();
    $this->coach = User::factory()->withRole('coach')->create(['name' => 'Coach Uji']);
    $this->account = User::factory()->withRole('student')->create();
    $program = AcademyProgram::query()->where('slug', 'start')->firstOrFail();
    $this->court = Court::query()->ordered()->firstOrFail();

    /** @var AcademyStudent $student */
    $student = app(SaveAcademyCatalog::class)->handle('students', ['name' => 'Murid Uji', 'phone' => '081234567890', 'user_id' => $this->account->id, 'program_id' => $program->id, 'side' => 'both', 'joined_on' => '2026-11-01', 'is_active' => true, 'video_consent' => false, 'partner_opt_in' => false, 'team_candidate' => false, 'notes' => null], $this->owner);
    $this->student = $student;
    $this->class = app(CreateAcademyClass::class)->handle(['name' => 'Kelas Uji', 'cycle' => 'S1', 'program_id' => $program->id, 'coach_user_id' => $this->coach->id, 'court_id' => $this->court->id, 'start_date' => '2026-12-07', 'days' => [1], 'start_time' => '08:00', 'duration_minutes' => 90, 'weeks' => 2, 'capacity' => 4], $this->owner);
    $this->enrollment = app(EnrollAcademyStudent::class)->handle(['student_id' => $student->id, 'package_id' => AcademyPackage::query()->where('program_id', $program->id)->firstOrFail()->id, 'class_id' => $this->class->id, 'start_date' => '2026-12-07', 'targets' => ['Lob']], $this->owner);
});
afterEach(fn () => CarbonImmutable::setTestNow());

function studentHomeSummary(?CarbonImmutable $now = null): array
{
    return app(StudentHome::class)->summary(
        test()->student,
        AcademySession::query()->get(),
        AcademyClass::query()->get(),
        AcademyEnrollment::query()->get(),
        collect(),
        $now ?? CarbonImmutable::now(),
    );
}

it('memilih kelas terjadwal berikutnya, melewati yang dibatalkan, dan menandai yang berlangsung', function (): void {
    $sessions = AcademySession::query()->where('class_id', $this->class->id)->orderBy('date')->get();
    expect($sessions)->toHaveCount(2);

    expect(studentHomeSummary()['next_session'])->toMatchArray([
        'date' => '2026-12-07', 'start_time' => '08:00', 'end_time' => '09:30',
        'coach' => 'Coach Uji', 'court' => $this->court->name, 'is_today' => false, 'is_ongoing' => false,
    ]);

    $ongoing = studentHomeSummary(CarbonImmutable::parse('2026-12-07 08:30'));
    expect($ongoing['next_session'])->toMatchArray(['date' => '2026-12-07', 'is_today' => true, 'is_ongoing' => true]);

    $sessions->first()->forceFill(['status' => 'cancelled'])->save();
    expect(studentHomeSummary()['next_session']['date'])->toBe('2026-12-14');

    expect(studentHomeSummary(CarbonImmutable::parse('2026-12-14 10:00'))['next_session'])->toBeNull();
});

it('ringkasan paket dan evaluasi terakhir berasal dari data murid sendiri', function (): void {
    $summary = studentHomeSummary();

    expect($summary['packages'])->toHaveCount(1)
        ->and($summary['packages'][0])->toMatchArray(['is_paid' => false])
        ->and($summary['packages'][0]['total'])->toBeGreaterThan(0)
        ->and($summary['packages'][0]['left'])->toBe($summary['packages'][0]['total'])
        ->and($summary['last_assessment'])->toBeNull();
});

it('portal hanya mengirim ringkasan untuk murid', function (): void {
    $this->actingAs($this->account)->get('https://academy.eloasispadel.com/academy')->assertInertia(fn (Assert $page) => $page
        ->where('studentHome.next_session.class_name', 'Kelas Uji')
        ->has('studentHome.packages', 1));

    $this->actingAs($this->owner)->get('https://academy.eloasispadel.com/academy')->assertInertia(fn (Assert $page) => $page
        ->where('studentHome', null));
});

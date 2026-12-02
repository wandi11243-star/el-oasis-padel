<?php

declare(strict_types=1);

namespace App\Services\Academy;

use App\Models\AcademyAssessment;
use App\Models\AcademyAttendance;
use App\Models\AcademyClass;
use App\Models\AcademyEnrollment;
use App\Models\AcademyMatch;
use App\Models\AcademyPackage;
use App\Models\AcademyProgram;
use App\Models\AcademyRequest;
use App\Models\AcademySession;
use App\Models\AcademySetting;
use App\Models\AcademyStudent;
use App\Models\AcademyTournament;
use App\Models\ClubEvent;
use App\Models\Court;
use App\Models\User;
use App\Services\Events\EventCatalogue;

final class AcademyWorkspace
{
    public function __construct(private readonly AcademyRules $rules, private readonly AcademyCompetitionService $competition, private readonly StudentHome $home) {}

    /** @return array<string, mixed> */
    public function for(User $by, ?string $section = null): array
    {
        $manage = $by->can('academy.manage');
        $view = $by->can('academy.view') || $manage;
        $teach = $by->can('academy.teach');
        $finance = $by->can('academy.finance');
        $own = AcademyStudent::query()->where('user_id', $by->id)->first();
        $staff = $view || $teach;
        $classIds = $view ? AcademyClass::query()->pluck('id') : ($teach ? AcademyClass::query()->where('coach_user_id', $by->id)->pluck('id') : AcademyEnrollment::query()->where('student_id', $own->id ?? 0)->whereNotNull('class_id')->pluck('class_id'));
        $enrollmentIds = AcademyEnrollment::query()->where('student_id', $own->id ?? 0)->pluck('id');
        $guestSessions = AcademyAttendance::query()->whereIn('enrollment_id', $enrollmentIds)->where('is_makeup', true)->pluck('session_id');
        $sessionQuery = AcademySession::query()->where(fn ($q) => $q->whereIn('class_id', $classIds)->orWhereIn('id', $staff ? [] : $guestSessions));
        $sessions = $section !== null && ! in_array($section, ['overview', 'schedule', 'classes', 'students', 'assessments', 'performance', 'progress'], true) ? collect() : $sessionQuery->orderBy('date')->orderBy('start_time')->get();
        $visibleClasses = $classIds->merge($sessions->pluck('class_id'))->unique();
        $classes = AcademyClass::query()->whereIn('id', $visibleClasses)->orderByDesc('start_date')->get();
        $enrollments = $view ? AcademyEnrollment::query()->get() : ($teach ? AcademyEnrollment::query()->whereIn('class_id', $classIds)->orWhereIn('id', AcademyAttendance::query()->whereIn('session_id', $sessions->pluck('id'))->pluck('enrollment_id'))->get() : AcademyEnrollment::query()->where('student_id', $own->id ?? 0)->get());
        $students = $view ? AcademyStudent::query()->orderBy('name')->get() : AcademyStudent::query()->whereIn('id', $enrollments->pluck('student_id')->merge([$own->id ?? 0]))->orderBy('name')->get();
        $studentIds = $students->pluck('id');
        $this->rules->prime($enrollments, $classes);
        $assessments = $section !== null && $staff && ! in_array($section, ['students', 'assessments', 'performance', 'progress'], true) ? collect() : AcademyAssessment::query()->whereIn('student_id', $studentIds)->when(! $view && $staff, fn ($q) => $q->whereIn('class_id', $classIds))->orderBy('date')->get();
        $attendances = AcademyAttendance::query()->whereIn('session_id', $sessions->pluck('id'))->whereIn('enrollment_id', $enrollments->pluck('id'))->get();
        $competition = $section === null || in_array($section, ['performance', 'play', 'tournaments', 'progress'], true) || (! $staff && $section === 'overview');
        $allStudents = $competition ? AcademyStudent::query()->get() : $students;
        $matches = $competition ? AcademyMatch::query()->orderBy('date')->get() : collect();
        $ratings = $this->competition->ratings($allStudents, $matches);
        $tournaments = AcademyTournament::query()->when(! $view && ! $by->can('event.view'), fn ($q) => $q->where('status', '!=', 'draft'))->orderByDesc('date')->get();
        $allocations = ClubEvent::query()->whereIn('id', $tournaments->pluck('club_event_id'))->get()->keyBy('id');
        $publicPlayers = $allStudents->map(fn (AcademyStudent $s): array => ['id' => $s->id, 'name' => $s->name, 'program_id' => $s->program_id, 'side' => $s->side, 'partner_opt_in' => $s->partner_opt_in, 'rating' => $ratings[$s->id]['rating'] ?? 1000]);
        $partners = $own ? $publicPlayers->filter(fn (array $p): bool => $p['id'] !== $own->id && $p['partner_opt_in'] && $allStudents->firstWhere('id', $p['id'])?->is_active === true)->sortBy(fn (array $p): int => abs($p['rating'] - ($ratings[$own->id]['rating'] ?? 1000)))->take(12)->values() : [];
        $requestQuery = AcademyRequest::query()->when(! $view, fn ($q) => $q->where('created_by', $by->id));
        $requestSummary = (clone $requestQuery)->selectRaw('status, COUNT(*) as count')->groupBy('status')->pluck('count', 'status')->map(fn ($count): int => (int) $count)->all();
        $requests = $section === null ? $requestQuery->latest('id')->get() : ($section === 'overview' ? $requestQuery->where('status', 'pending')->latest('id')->limit(8)->get() : collect());
        $requestPackages = $manage ? AcademyPackage::query()->whereIn('id', $requests->pluck('package_id')->filter())->get()->keyBy('id') : collect();
        $teachers = User::query()->whereIn('id', $classes->pluck('coach_user_id'))->get(['id', 'name']);
        if ($manage) {
            $teachers = User::query()->where('is_active', true)->get()->filter(fn (User $u): bool => $u->canAny(['academy.teach', 'academy.manage']))->map(fn (User $u): array => ['id' => $u->id, 'name' => $u->name])->values();
        }

        return [
            'staff' => $staff, 'ownStudentId' => $own?->id,
            'studentHome' => ! $staff && $own && ($section === null || $section === 'overview') ? $this->home->summary($own, $sessions, $classes, $enrollments, $assessments) : null,
            'requestSummary' => $requestSummary,
            'can' => ['manage' => $manage, 'view' => $view, 'teach' => $teach, 'finance' => $finance, 'linkAccounts' => $by->can('user.manage')],
            'today' => today()->toDateString(), 'serverNow' => now()->toIso8601String(),
            'settings' => AcademySetting::query()->find(1), 'programs' => AcademyProgram::query()->orderBy('id')->get(),
            'packages' => AcademyPackage::query()->when(! $manage, fn ($q) => $q->where('is_active', true))->get(),
            'students' => $students,
            'classes' => $classes->map(fn (AcademyClass $c): array => $c->toArray() + ['can_teach' => $manage || ($teach && $c->coach_user_id === $by->id), 'current_week' => $this->rules->evaluationWeek($c->id)]),
            'sessions' => $sessions,
            'enrollments' => $enrollments->map(function (AcademyEnrollment $e) use ($finance, $own): array {
                $row = $e->toArray() + ['usage' => $this->rules->usage($e), 'is_paid' => $e->paid_on !== null];
                if (! $finance && $e->student_id !== $own?->id) {
                    unset($row['paid_amount'], $row['price_snapshot'], $row['payment_method']);
                }

                return $row;
            }),
            'attendances' => $attendances,
            'assessments' => $assessments->map(function (AcademyAssessment $a) use ($students): array {
                $row = $a->toArray() + ['promotion' => $this->rules->promotion($a)];
                if (! $students->firstWhere('id', $a->student_id)?->video_consent) {
                    $row['video_url'] = null;
                }

                return $row;
            }),
            'tournaments' => $tournaments->map(fn (AcademyTournament $t): array => $t->toArray() + ['court_ids' => $allocations->get($t->club_event_id)->court_ids ?? [], 'start_hour' => $allocations->get($t->club_event_id)?->start_hour, 'end_hour' => $allocations->get($t->club_event_id)?->end_hour, 'standings' => $this->competition->standings($t, $matches->where('tournament_id', $t->id)->values())]),
            'matches' => $staff ? $matches : $matches->filter(fn (AcademyMatch $m): bool => $m->tournament_id !== null || in_array($own?->id, [...$m->team_a, ...$m->team_b], true))->values(),
            'ratings' => $staff ? $ratings : ($own ? [$own->id => $ratings[$own->id]] : []),
            'players' => $publicPlayers, 'partners' => $partners,
            'requests' => $requests->map(fn (AcademyRequest $request): array => $request->toArray() + ['whatsapp_contact' => app(AcademyProspectContact::class)->for($by, $request, $requestPackages->get($request->package_id))]),
            'teachers' => $teachers, 'courts' => Court::query()->where('is_active', true)->get(['id', 'name']),
            'aspects' => AcademyRules::ASPECTS, 'tests' => AcademyRules::TESTS,
            'events' => app(EventCatalogue::class)->visible($by)->where('audience', 'academy')->orderByDesc('start_date')->get()
                ->map(fn (ClubEvent $event): array => app(EventCatalogue::class)->row($event, $by)),
            'canManageEvents' => $by->can('event.manage'),
        ];
    }
}

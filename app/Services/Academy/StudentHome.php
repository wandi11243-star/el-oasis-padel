<?php

declare(strict_types=1);

namespace App\Services\Academy;

use App\Models\AcademyAssessment;
use App\Models\AcademyClass;
use App\Models\AcademyEnrollment;
use App\Models\AcademyPackage;
use App\Models\AcademySession;
use App\Models\AcademyStudent;
use App\Models\Court;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Ringkasan Beranda murid di HP (plan 27 A2, BR-133): kelas berikutnya, sisa paket,
 * status pembayaran, dan evaluasi terakhir. Hanya data milik murid itu sendiri.
 */
final class StudentHome
{
    public function __construct(private readonly AcademyRules $rules) {}

    /**
     * @param  Collection<int, AcademySession>  $sessions
     * @param  Collection<int, AcademyClass>  $classes
     * @param  Collection<int, AcademyEnrollment>  $enrollments
     * @param  Collection<int, AcademyAssessment>  $assessments
     * @return array{next_session: array<string, mixed>|null, packages: list<array<string, mixed>>, last_assessment: array<string, mixed>|null}
     */
    public function summary(AcademyStudent $own, Collection $sessions, Collection $classes, Collection $enrollments, Collection $assessments, ?CarbonImmutable $now = null): array
    {
        $now ??= CarbonImmutable::now();
        $classesById = $classes->keyBy('id');

        return [
            'next_session' => $this->nextSession($sessions, $classesById, $now),
            'packages' => $this->packages($own, $enrollments),
            'last_assessment' => $this->lastAssessment($own, $assessments),
        ];
    }

    /**
     * @param  Collection<int, AcademySession>  $sessions
     * @param  Collection<int, AcademyClass>  $classes
     * @return array<string, mixed>|null
     */
    private function nextSession(Collection $sessions, Collection $classes, CarbonImmutable $now): ?array
    {
        foreach ($sessions->where('status', 'scheduled')->sortBy(fn (AcademySession $s): string => $s->date->toDateString().' '.$s->start_time) as $session) {
            $class = $classes->get($session->class_id);
            if (! $class) {
                continue;
            }
            $start = CarbonImmutable::parse($session->date->toDateString().' '.$session->start_time);
            $end = $start->addMinutes($class->duration_minutes);
            if ($end->lessThanOrEqualTo($now)) {
                continue;
            }

            return [
                'id' => $session->id, 'date' => $session->date->toDateString(), 'start_time' => $session->start_time, 'end_time' => $end->format('H:i'),
                'theme' => $session->theme, 'class_name' => $class->name, 'number' => $session->number,
                'coach' => User::query()->whereKey($class->coach_user_id)->value('name'),
                'court' => Court::query()->whereKey($class->court_id)->value('name'),
                'is_today' => $start->isSameDay($now), 'is_ongoing' => $start->lessThanOrEqualTo($now),
            ];
        }

        return null;
    }

    /**
     * @param  Collection<int, AcademyEnrollment>  $enrollments
     * @return list<array<string, mixed>>
     */
    private function packages(AcademyStudent $own, Collection $enrollments): array
    {
        $names = AcademyPackage::query()->whereIn('id', $enrollments->pluck('package_id'))->pluck('name', 'id');

        return array_values($enrollments->where('student_id', $own->id)->where('status', 'active')->map(function (AcademyEnrollment $e) use ($names): array {
            $usage = $this->rules->usage($e);

            return [
                'id' => $e->id, 'name' => (string) ($names[$e->package_id] ?? 'Paket'), 'left' => $usage['left'], 'total' => $usage['total'],
                'makeup_left' => $usage['makeup_left'], 'is_paid' => $e->paid_on !== null,
            ];
        })->all());
    }

    /**
     * @param  Collection<int, AcademyAssessment>  $assessments
     * @return array<string, mixed>|null
     */
    private function lastAssessment(AcademyStudent $own, Collection $assessments): ?array
    {
        /** @var AcademyAssessment|null $latest */
        $latest = $assessments->where('student_id', $own->id)->sortByDesc(fn (AcademyAssessment $a): string => $a->date->toDateString().str_pad((string) $a->id, 8, '0', STR_PAD_LEFT))->first();
        if (! $latest) {
            return null;
        }
        $promotion = $this->rules->promotion($latest);

        return ['id' => $latest->id, 'stage' => $latest->stage, 'date' => $latest->date->toDateString(), 'average' => $promotion['average'], 'ready' => $promotion['ready']];
    }
}

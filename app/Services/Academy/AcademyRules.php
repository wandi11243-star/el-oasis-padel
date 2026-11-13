<?php

declare(strict_types=1);

namespace App\Services\Academy;

use App\Models\AcademyAssessment;
use App\Models\AcademyAttendance;
use App\Models\AcademyClass;
use App\Models\AcademyEnrollment;
use App\Models\AcademyProgram;
use App\Models\AcademySession;

final class AcademyRules
{
    public const array ASPECTS = ['control' => 'Kontrol pukulan', 'serve' => 'Servis dan return', 'glass' => 'Bermain dengan kaca', 'positioning' => 'Posisi bermain', 'decisions' => 'Keputusan saat bermain', 'teamwork' => 'Kerja sama pasangan'];

    public const array TESTS = ['fh' => 'Forehand ke sasaran', 'bh' => 'Backhand ke sasaran', 'serve' => 'Servis masuk', 'ret' => 'Return ke sasaran', 'glass' => 'Pengembalian back-glass', 'volley' => 'Volley ke sasaran', 'lob' => 'Lob melewati net'];

    /** @return array{used: int, total: int, left: int, makeup_left: int, makeup_used: int, present: int, leave: int, absent: int} */
    public function usage(AcademyEnrollment $enrollment): array
    {
        $rows = AcademyAttendance::query()->where('enrollment_id', $enrollment->id)->whereIn('session_id', AcademySession::query()->where('status', '!=', 'cancelled')->select('id'))->get();
        $present = $rows->where('is_makeup', false)->where('status', 'present')->count();
        $leave = $rows->where('is_makeup', false)->where('status', 'leave')->count();
        $absent = $rows->where('is_makeup', false)->where('status', 'absent')->count();
        $makeup = $rows->where('is_makeup', true)->whereIn('status', ['present', 'absent'])->count();
        $earned = min($leave, $enrollment->makeup_quota);
        $used = $present + $absent + $makeup + max(0, $leave - $enrollment->makeup_quota);
        // Reserved makeup slots cannot be claimed a second time in another class.
        $reserved = $rows->where('is_makeup', true)->whereNull('status')->count();

        return ['used' => $used, 'total' => $enrollment->session_quota, 'left' => max(0, $enrollment->session_quota - $used), 'makeup_left' => max(0, $earned - $makeup - $reserved), 'makeup_used' => $makeup, 'present' => $present, 'leave' => $leave, 'absent' => $absent];
    }

    /** @return array{average: float, ready: bool, gaps: list<string>, next: string|null} */
    public function promotion(AcademyAssessment $assessment): array
    {
        $program = AcademyProgram::query()->findOrFail(AcademyClass::query()->findOrFail($assessment->class_id)->program_id);
        $scores = array_map(fn (mixed $v): float => (float) $v, $assessment->scores);
        $average = round(array_sum($scores) / max(1, count($scores)), 1);
        $rule = $program->promotion;
        $gaps = [];
        foreach (self::ASPECTS as $key => $label) {
            if ((float) ($scores[$key] ?? 0) < (float) ($rule['minEach'] ?? 5)) {
                $gaps[] = $label;
            }
        }

        return ['average' => $average, 'ready' => count($scores) === 6 && $average >= (float) ($rule['minAvg'] ?? 5) && $gaps === [], 'gaps' => $gaps, 'next' => isset($rule['nextId']) ? (string) $rule['nextId'] : null];
    }

    /**
     * @param  array<string, int|float>  $scores
     * @param  array<string, int>  $tests
     */
    public function report(array $scores, array $tests, ?AcademyAssessment $previous): string
    {
        arsort($scores);
        $best = (string) array_key_first($scores);
        $weak = (string) array_key_last($scores);
        $report = 'Aspek terkuat: '.(self::ASPECTS[$best] ?? $best).'. Fokus berikutnya: '.(self::ASPECTS[$weak] ?? $weak).'.';
        $improvements = [];
        foreach ($tests as $key => $value) {
            if ($previous && isset($previous->tests[$key])) {
                $improvements[$key] = $value - (int) $previous->tests[$key];
            }
        }
        arsort($improvements);
        $key = array_key_first($improvements);
        if ($key !== null && $improvements[$key] > 0) {
            $report .= ' '.(self::TESTS[$key] ?? $key).' meningkat dari '.(int) $previous?->tests[$key].'/10 menjadi '.$tests[$key].'/10 bola.';
        }

        return $report;
    }

    public function evaluationWeek(int $classId): int
    {
        return (int) (AcademySession::query()->where('class_id', $classId)->whereDate('date', '<=', today())->max('week') ?? 0);
    }
}

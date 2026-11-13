<?php

declare(strict_types=1);

namespace App\Actions\Academy;

use App\Actions\CourtBlocks\CreateCourtBlock;
use App\Models\AcademyClass;
use App\Models\AcademyProgram;
use App\Models\AcademySession;
use App\Models\Coach;
use App\Models\Court;
use App\Models\User;
use App\Services\Coaching\CoachAvailabilityService;
use App\Settings\ClubSettings;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class CreateAcademyClass
{
    public function __construct(private readonly CreateCourtBlock $blocker, private readonly CoachAvailabilityService $coaches, private readonly ClubSettings $settings) {}

    /** @param array<string, mixed> $data Validated by SaveAcademyCatalog */
    public function handle(array $data, User $by): AcademyClass
    {
        abort_unless($by->can('academy.manage'), 403);

        return DB::transaction(function () use ($data, $by): AcademyClass {
            $teacher = User::query()->lockForUpdate()->findOrFail((int) $data['coach_user_id']);
            if (! $teacher->is_active || ! $teacher->canAny(['academy.teach', 'academy.manage'])) {
                throw ValidationException::withMessages(['coach_user_id' => 'Pilih akun aktif yang memiliki izin mengajar Academy.']);
            }
            $profile = Coach::query()->where('user_id', $teacher->id)->lockForUpdate()->first();
            $court = Court::query()->lockForUpdate()->findOrFail((int) $data['court_id']);
            if (! $court->is_active) {
                throw ValidationException::withMessages(['court_id' => 'Lapangan tidak aktif.']);
            }
            if ($profile && ! $profile->is_active) {
                throw ValidationException::withMessages(['coach_user_id' => 'Profil coach tidak aktif.']);
            }
            $program = AcademyProgram::query()->findOrFail((int) $data['program_id']);
            if (! $program->is_active) {
                throw ValidationException::withMessages(['program_id' => 'Program belum aktif.']);
            }
            /** @var list<int> $days */
            $days = array_map('intval', (array) $data['days']);
            $time = (string) $data['start_time'];
            [$hour, $minute] = array_map('intval', explode(':', $time));
            $minutes = (int) $data['duration_minutes'];
            if ($hour * 60 + $minute < $this->settings->open_hour * 60 || $hour * 60 + $minute + $minutes > $this->settings->close_hour * 60) {
                throw ValidationException::withMessages(['start_time' => 'Sesi harus berada dalam jam operasional klub.']);
            }
            $class = AcademyClass::query()->create($data + ['status' => 'active']);
            $date = CarbonImmutable::parse((string) $data['start_date']);
            $total = count($days) * (int) $data['weeks'];
            for ($number = 1; $number <= $total; $date = $date->addDay()) {
                if (! in_array($date->dayOfWeek, $days, true)) {
                    continue;
                }
                // Match exact minute ranges for coach; Team court capacity is reserved per hour.
                $startMinute = $hour * 60 + $minute;
                $existing = AcademySession::query()->join('academy_classes', 'academy_classes.id', '=', 'academy_sessions.class_id')
                    ->where('academy_classes.coach_user_id', $teacher->id)->where('academy_sessions.status', '!=', 'cancelled')
                    ->whereDate('academy_sessions.date', $date->toDateString())->lockForUpdate()->get(['academy_sessions.start_time', 'academy_classes.duration_minutes']);
                foreach ($existing as $other) {
                    [$oh, $om] = array_map('intval', explode(':', (string) $other->getAttribute('start_time')));
                    $otherStart = $oh * 60 + $om;
                    if ($startMinute < $otherStart + (int) $other->getAttribute('duration_minutes') && $otherStart < $startMinute + $minutes) {
                        throw ValidationException::withMessages(['coach_user_id' => 'Coach memiliki sesi Academy lain pada '.$date->toDateString().'.']);
                    }
                }
                if ($profile && $this->coaches->hasConflict($profile->id, $date, $hour, $minutes + $minute)) {
                    throw ValidationException::withMessages(['coach_user_id' => 'Coach memiliki sesi Team pada '.$date->toDateString().'.']);
                }
                $block = $this->blocker->handle([
                    'court_id' => $class->court_id, 'date' => $date->toDateString(), 'start_hour' => $hour,
                    'end_hour' => (int) ceil(($startMinute + $minutes) / 60), 'reason' => 'Academy · '.$class->name.' · '.$time,
                ], $by);
                $week = intdiv($number - 1, count($days)) + 1;
                $part = ($number - 1) % count($days);
                /** @var array{theme?: string, tech?: string, drill?: string, game?: string} $curriculum */
                $curriculum = $program->curriculum[$week - 1] ?? [];
                $blocks = [
                    ['minutes' => 10, 'label' => 'Pemanasan dan gerak kaki', 'text' => 'Gerak kaki split-step dan pemanasan raket'],
                    ['minutes' => 20, 'label' => 'Teknik utama', 'text' => $curriculum['tech'] ?? 'Materi menyusul'],
                    ['minutes' => 25, 'label' => 'Latihan berulang dengan target', 'text' => $curriculum['drill'] ?? 'Materi menyusul'],
                    ['minutes' => 25, 'label' => 'Permainan dengan situasi tertentu', 'text' => $curriculum['game'] ?? 'Materi menyusul'],
                    ['minutes' => 10, 'label' => 'Umpan balik', 'text' => 'Satu hal membaik dan satu fokus berikutnya'],
                ];
                // Keep the lesson plan total equal to the selected session duration.
                $blocks[2]['minutes'] += $minutes - 90;
                AcademySession::query()->create([
                    'class_id' => $class->id, 'court_block_id' => $block->id, 'number' => $number, 'week' => $week,
                    'date' => $date, 'start_time' => $time, 'theme' => $curriculum['theme'] ?? 'Minggu '.$week,
                    'mode' => $part === 0 ? 'learn' : 'apply', 'blocks' => $blocks, 'status' => 'scheduled',
                ]);
                $number++;
            }

            return $class;
        });
    }
}

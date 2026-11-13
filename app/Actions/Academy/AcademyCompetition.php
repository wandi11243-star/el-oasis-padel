<?php

declare(strict_types=1);

namespace App\Actions\Academy;

use App\Models\AcademyMatch;
use App\Models\AcademyStudent;
use App\Models\ClubEvent;
use App\Models\User;
use App\Services\Academy\AcademyCompetitionService;
use App\Services\Events\SharedEventService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

final class AcademyCompetition
{
    public function __construct(private readonly AcademyCompetitionService $competition) {}

    /** @param array<string, mixed> $data */
    public function handle(string $operation, array $data, User $by): void
    {
        abort_unless($by->can('academy.access'), 403);
        DB::transaction(function () use ($operation, $data, $by): void {
            if ($operation === 'join-tournament') {
                $this->register($data, $by);

                return;
            }
            abort_unless($by->can('academy.manage'), 403);
            if ($operation === 'match') {
                $this->score($data);

                return;
            }
            $d = Validator::make($data, ['id' => ['required', 'integer']])->validate();
            $tournament = app(SharedEventService::class)->lockTournament((int) $d['id']);
            $matches = AcademyMatch::query()->where('tournament_id', $tournament->id)->get();
            if ($operation === 'finish-tournament') {
                app(SharedEventService::class)->assertCanComplete($tournament);
                $tournament->update(['status' => 'completed']);
                app(SharedEventService::class)->fromAcademy($tournament, $by);

                return;
            }
            /** @var list<int> $players */
            $players = array_map('intval', $tournament->registrations);
            if (count($players) < 4) {
                throw ValidationException::withMessages(['registrations' => 'Minimal empat peserta untuk memulai turnamen.']);
            }
            $ratings = $this->competition->ratings(AcademyStudent::query()->get(), AcademyMatch::query()->get());
            usort($players, fn (int $a, int $b): int => ($ratings[$b]['rating'] ?? 0) <=> ($ratings[$a]['rating'] ?? 0));
            $rounds = [];
            if ($operation === 'start-tournament') {
                if (empty(ClubEvent::query()->whereKey($tournament->club_event_id)->value('court_ids'))) {
                    throw ValidationException::withMessages(['court_ids' => 'Atur lapangan dan jam blokir melalui edit turnamen sebelum memulai kompetisi.']);
                }
                if ($tournament->status !== 'registration' || $matches->isNotEmpty()) {
                    throw ValidationException::withMessages(['tournament' => 'Turnamen sudah dimulai.']);
                }
                if ($tournament->format === 'teams') {
                    if (count($players) % 2 !== 0) {
                        throw ValidationException::withMessages(['registrations' => 'Format tim membutuhkan jumlah peserta genap.']);
                    }
                    $teams = [];
                    while (count($players) >= 2) {
                        $teams[] = ['id' => 'team-'.(count($teams) + 1), 'players' => [(int) array_shift($players), (int) array_pop($players)]];
                    }
                    $tournament->teams = $teams;
                    $rounds = $this->competition->teamRounds($teams, $tournament->courts);
                } elseif ($tournament->format === 'americano') {
                    $rounds = $this->competition->americano($players, $tournament->courts, $tournament->rounds, $tournament->id);
                } else {
                    $rounds = $this->competition->mexicano($players, $tournament->courts, 1);
                }
                $tournament->status = 'running';
                $tournament->save();
                app(SharedEventService::class)->fromAcademy($tournament, $by);
            } elseif ($operation === 'next-round') {
                if ($tournament->format !== 'mexicano' || $tournament->status !== 'running' || $matches->whereNull('score_a')->isNotEmpty() || (int) $matches->max('round') >= $tournament->rounds) {
                    throw ValidationException::withMessages(['tournament' => 'Lengkapi skor ronde berjalan; ronde berikutnya hanya untuk Mexicano.']);
                }
                $standings = $this->competition->standings($tournament, $matches);
                // Prefer players with fewer appearances, then current standing (fair benches).
                usort($standings, fn (array $a, array $b): int => $a['played'] <=> $b['played'] ?: $b['points'] <=> $a['points']);
                $ranked = array_map(fn (array $row): int => (int) $row['id'], $standings);
                $rounds = $this->competition->mexicano($ranked, $tournament->courts, (int) $matches->max('round') + 1);
            } else {
                abort(404);
            }
            foreach ($rounds as $row) {
                AcademyMatch::query()->create($row + ['tournament_id' => $tournament->id, 'date' => $tournament->date, 'stats' => []]);
            }
        });
    }

    /** @param array<string, mixed> $data */
    private function register(array $data, User $by): void
    {
        $d = Validator::make($data, ['id' => ['required', 'integer'], 'student_id' => ['nullable', 'integer'], 'join' => ['required', 'boolean']])->validate();
        $tournament = app(SharedEventService::class)->lockTournament((int) $d['id']);
        $student = $by->can('academy.manage') && isset($d['student_id'])
            ? AcademyStudent::query()->findOrFail((int) $d['student_id'])
            : AcademyStudent::query()->where('user_id', $by->id)->firstOrFail();
        if ($tournament->status !== 'registration' || ! $student->is_active || ($tournament->program_id !== null && $tournament->program_id !== $student->program_id)) {
            throw ValidationException::withMessages(['registrations' => 'Pendaftaran ditutup atau level murid tidak sesuai.']);
        }
        /** @var list<int> $ids */
        $ids = array_map('intval', $tournament->registrations);
        $ids = (bool) $d['join'] ? array_values(array_unique([...$ids, $student->id])) : array_values(array_diff($ids, [$student->id]));
        if (count($ids) > 64) {
            throw ValidationException::withMessages(['registrations' => 'Maksimal 64 peserta per turnamen.']);
        }
        $tournament->update(['registrations' => $ids]);
        app(SharedEventService::class)->fromAcademy($tournament, $by);
    }

    /** @param array<string, mixed> $data */
    private function score(array $data): void
    {
        $d = Validator::make($data, [
            'id' => ['nullable', 'integer'], 'date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'team_a' => ['required', 'array', 'size:2'], 'team_a.*' => ['required', 'integer', 'exists:academy_students,id', 'distinct'],
            'team_b' => ['required', 'array', 'size:2'], 'team_b.*' => ['required', 'integer', 'exists:academy_students,id', 'distinct'],
            'score_a' => ['required', 'integer', 'between:0,1000'], 'score_b' => ['required', 'integer', 'between:0,1000'],
            'stats' => ['present', 'array', 'max:4'], 'stats.*.w' => ['required', 'integer', 'between:0,1000'], 'stats.*.ue' => ['required', 'integer', 'between:0,1000'],
        ])->validate();
        /** @var list<int> $players */
        $players = array_map('intval', array_merge((array) $d['team_a'], (array) $d['team_b']));
        if (count(array_unique($players)) !== 4 || (int) $d['score_a'] + (int) $d['score_b'] === 0 || array_diff(array_map('intval', array_keys((array) $d['stats'])), $players) !== []) {
            throw ValidationException::withMessages(['score_a' => 'Empat pemain harus berbeda, statistik sesuai peserta, dan total poin harus lebih dari nol.']);
        }
        $match = isset($d['id']) ? AcademyMatch::query()->findOrFail((int) $d['id']) : new AcademyMatch;
        $tournament = $match->tournament_id ? app(SharedEventService::class)->lockTournament($match->tournament_id) : null;
        if ($match->exists) {
            $match = AcademyMatch::query()->lockForUpdate()->findOrFail($match->id);
        }
        if ($tournament) {
            if ($tournament->status === 'cancelled') {
                throw ValidationException::withMessages(['score_a' => 'Turnamen dibatalkan; skor tidak dapat diubah.']);
            }
            if ($match->team_a != $d['team_a'] || $match->team_b != $d['team_b'] || $match->date->toDateString() !== $d['date'] || (int) $d['score_a'] + (int) $d['score_b'] !== $tournament->points) {
                throw ValidationException::withMessages(['score_a' => 'Peserta dan tanggal mengikuti jadwal. Total skor harus '.$tournament->points.' poin.']);
            }
        }
        if (! $match->exists) {
            $match->fill(['round' => 1, 'court' => 1]);
        }
        $match->fill($d)->save();
    }
}

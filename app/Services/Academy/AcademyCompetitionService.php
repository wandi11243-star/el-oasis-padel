<?php

declare(strict_types=1);

namespace App\Services\Academy;

use App\Models\AcademyMatch;
use App\Models\AcademyStudent;
use App\Models\AcademyTournament;
use Illuminate\Support\Collection;

final class AcademyCompetitionService
{
    /**
     * @param  Collection<int, AcademyStudent>  $students
     * @param  Collection<int, AcademyMatch>  $matches
     * @return array<int, array{rating: int, start: int, played: int, won: int, lost: int, drawn: int, points_for: int, points_against: int, winners: int, errors: int, history: list<array{date: string, rating: int}>, log: list<array<string, mixed>>}>
     */
    public function ratings(Collection $students, Collection $matches): array
    {
        $ratings = [];
        foreach ($students as $student) {
            $base = ['start' => 900, 'play' => 1100, 'ready' => 1300, 'kids' => 900][$student->starting_level] ?? 1000;
            $ratings[$student->id] = ['rating' => (float) $base, 'start' => $base, 'played' => 0, 'won' => 0, 'lost' => 0, 'drawn' => 0, 'points_for' => 0, 'points_against' => 0, 'winners' => 0, 'errors' => 0, 'history' => [], 'log' => []];
        }
        $cancelled = AcademyTournament::query()->where('status', 'cancelled')->pluck('id')->all();
        $ordered = $matches->filter(fn (AcademyMatch $m): bool => $m->score_a !== null && $m->score_b !== null && ! in_array($m->tournament_id, $cancelled, true))->sortBy(fn (AcademyMatch $m): string => $m->date->toDateString().sprintf('%03d-%012d', $m->round, $m->id));
        foreach ($ordered as $match) {
            /** @var list<int> $a */
            $a = array_values(array_filter(array_map('intval', $match->team_a), fn (int $id): bool => isset($ratings[$id])));
            /** @var list<int> $b */
            $b = array_values(array_filter(array_map('intval', $match->team_b), fn (int $id): bool => isset($ratings[$id])));
            if (count($a) !== 2 || count($b) !== 2 || ($match->score_a + $match->score_b) === 0) {
                continue;
            }
            $averageA = array_sum(array_map(fn (int $id): float => $ratings[$id]['rating'], $a)) / count($a);
            $averageB = array_sum(array_map(fn (int $id): float => $ratings[$id]['rating'], $b)) / count($b);
            $expected = 1 / (1 + 10 ** (($averageB - $averageA) / 800));
            $delta = 48 * (($match->score_a / ($match->score_a + $match->score_b)) - $expected);
            foreach ([[$a, $b, $match->score_a, $match->score_b, $delta], [$b, $a, $match->score_b, $match->score_a, -$delta]] as [$team, $opponent, $for, $against, $change]) {
                foreach ($team as $id) {
                    $r = &$ratings[$id];
                    $r['rating'] += $change;
                    $r['played']++;
                    $r[$for > $against ? 'won' : ($for < $against ? 'lost' : 'drawn')]++;
                    $r['points_for'] += $for;
                    $r['points_against'] += $against;
                    /** @var array{w?: int, ue?: int} $stats */
                    $stats = $match->stats[$id] ?? [];
                    $r['winners'] += (int) ($stats['w'] ?? 0);
                    $r['errors'] += (int) ($stats['ue'] ?? 0);
                    $r['history'][] = ['date' => $match->date->toDateString(), 'rating' => (int) round($r['rating'])];
                    $r['log'][] = ['match_id' => $match->id, 'date' => $match->date->toDateString(), 'delta' => (int) round($change), 'partner' => array_values(array_diff($team, [$id])), 'opponents' => $opponent, 'for' => $for, 'against' => $against];
                    unset($r);
                }
            }
        }
        foreach ($ratings as &$rating) {
            $rating['rating'] = (int) round($rating['rating']);
        }

        return $ratings;
    }

    /**
     * @param  Collection<int, AcademyMatch>  $matches
     * @return list<array{id: string, players: list<int>, played: int, won: int, lost: int, drawn: int, points_for: int, points_against: int, points: int}>
     */
    public function standings(AcademyTournament $tournament, Collection $matches): array
    {
        $rows = [];
        /** @var list<int> $registrations */
        $registrations = array_map('intval', $tournament->registrations);
        /** @var list<array{id: string, players: list<int>}> $teams */
        $teams = $tournament->format === 'teams' ? $tournament->teams : array_map(fn (int $id): array => ['id' => (string) $id, 'players' => [$id]], $registrations);
        foreach ($teams as $team) {
            $rows[$team['id']] = ['id' => $team['id'], 'players' => $team['players'], 'played' => 0, 'won' => 0, 'lost' => 0, 'drawn' => 0, 'points_for' => 0, 'points_against' => 0, 'points' => 0];
        }
        foreach ($matches as $m) {
            if ($m->score_a === null || $m->score_b === null) {
                continue;
            }
            $keysA = $tournament->format === 'teams' ? [(string) $m->team_a_key] : array_map('strval', $m->team_a);
            $keysB = $tournament->format === 'teams' ? [(string) $m->team_b_key] : array_map('strval', $m->team_b);
            foreach ([[$keysA, $m->score_a, $m->score_b], [$keysB, $m->score_b, $m->score_a]] as [$keys, $for, $against]) {
                foreach ($keys as $key) {
                    if (! isset($rows[$key])) {
                        continue;
                    }
                    $rows[$key]['played']++;
                    $rows[$key][$for > $against ? 'won' : ($for < $against ? 'lost' : 'drawn')]++;
                    $rows[$key]['points_for'] += $for;
                    $rows[$key]['points_against'] += $against;
                    $rows[$key]['points'] += $tournament->format === 'teams' ? ($for > $against ? 3 : ($for === $against ? 1 : 0)) : $for;
                }
            }
        }
        $rows = array_values($rows);
        usort($rows, fn (array $a, array $b): int => $b['points'] <=> $a['points'] ?: ($b['points_for'] - $b['points_against']) <=> ($a['points_for'] - $a['points_against']) ?: $b['points_for'] <=> $a['points_for'] ?: strcmp($a['id'], $b['id']));

        return $rows;
    }

    /**
     * @param  list<int>  $players
     * @return list<array{round: int, court: int, team_a: list<int>, team_b: list<int>}>
     */
    public function americano(array $players, int $courts, int $rounds, int $seed): array
    {
        $partners = $opponents = $plays = [];
        $output = [];
        $size = min(intdiv(count($players), 4), $courts) * 4;
        $pair = fn (int $a, int $b): string => min($a, $b).'-'.max($a, $b);
        for ($round = 1; $round <= $rounds; $round++) {
            $active = $this->shuffled($players, $seed++);
            usort($active, fn (int $a, int $b): int => ($plays[$a] ?? 0) <=> ($plays[$b] ?? 0));
            $active = array_slice($active, 0, $size);
            $best = $active;
            $bestCost = PHP_INT_MAX;
            for ($trial = 0; $trial < 200; $trial++) {
                $candidate = $this->shuffled($active, $seed++);
                $cost = 0;
                foreach (array_chunk($candidate, 4) as [$a, $b, $c, $d]) {
                    $cost += 30 * (($partners[$pair($a, $b)] ?? 0) ** 2 + ($partners[$pair($c, $d)] ?? 0) ** 2);
                    foreach ([[$a, $c], [$a, $d], [$b, $c], [$b, $d]] as [$x, $y]) {
                        $cost += ($opponents[$pair($x, $y)] ?? 0) ** 2;
                    }
                }
                if ($cost < $bestCost) {
                    $best = $candidate;
                    $bestCost = $cost;
                }
            }
            foreach (array_chunk($best, 4) as $court => [$a, $b, $c, $d]) {
                $output[] = ['round' => $round, 'court' => $court + 1, 'team_a' => [$a, $b], 'team_b' => [$c, $d]];
                foreach ([[$a, $b], [$c, $d]] as [$x, $y]) {
                    $key = $pair($x, $y);
                    $partners[$key] = ($partners[$key] ?? 0) + 1;
                }
                foreach ([[$a, $c], [$a, $d], [$b, $c], [$b, $d]] as [$x, $y]) {
                    $key = $pair($x, $y);
                    $opponents[$key] = ($opponents[$key] ?? 0) + 1;
                }
                foreach ([$a, $b, $c, $d] as $id) {
                    $plays[$id] = ($plays[$id] ?? 0) + 1;
                }
            }
        }

        return $output;
    }

    /**
     * @param  list<int>  $players
     * @return list<int>
     */
    private function shuffled(array $players, int $seed): array
    {
        usort($players, fn (int $a, int $b): int => strcmp(hash('sha256', $seed.':'.$a), hash('sha256', $seed.':'.$b)));

        return $players;
    }

    /**
     * @param  list<int>  $ranked
     * @return list<array{round: int, court: int, team_a: list<int>, team_b: list<int>}>
     */
    public function mexicano(array $ranked, int $courts, int $round): array
    {
        $size = min(intdiv(count($ranked), 4), $courts) * 4;
        $output = [];
        foreach (array_chunk(array_slice($ranked, 0, $size), 4) as $court => [$a, $b, $c, $d]) {
            $output[] = ['round' => $round, 'court' => $court + 1, 'team_a' => [$a, $d], 'team_b' => [$b, $c]];
        }

        return $output;
    }

    /**
     * @param  list<array{id: string, players: list<int>}>  $teams
     * @return list<array{round: int, court: int, team_a: list<int>, team_b: list<int>, team_a_key: string, team_b_key: string}>
     */
    public function teamRounds(array $teams, int $courts): array
    {
        $rotation = $teams;
        if (count($rotation) % 2 !== 0) {
            $rotation[] = null;
        }
        $count = count($rotation);
        $output = [];
        $round = 1;
        for ($cycle = 0; $cycle < $count - 1; $cycle++) {
            $court = 1;
            for ($i = 0; $i < $count / 2; $i++) {
                $a = $rotation[$i];
                $b = $rotation[$count - 1 - $i];
                if (! $a || ! $b) {
                    continue;
                }
                if ($court > $courts) {
                    $round++;
                    $court = 1;
                }
                $output[] = ['round' => $round, 'court' => $court++, 'team_a' => $a['players'], 'team_b' => $b['players'], 'team_a_key' => $a['id'], 'team_b_key' => $b['id']];
            }
            $last = array_pop($rotation);
            array_splice($rotation, 1, 0, [$last]);
            $round++;
        }

        return $output;
    }
}

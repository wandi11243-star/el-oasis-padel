<?php

declare(strict_types=1);

namespace App\Services\Events;

use App\Enums\EventStatus;
use App\Enums\EventType;
use App\Models\AcademyMatch;
use App\Models\AcademyTournament;
use App\Models\ClubEvent;
use App\Models\User;
use Illuminate\Validation\ValidationException;

/** Called inside the caller's transaction. Lock order: event, tournament, match. */
final class SharedEventService
{
    public function lockTournament(int $id): AcademyTournament
    {
        $reference = AcademyTournament::query()->findOrFail($id);
        if ($reference->club_event_id !== null) {
            ClubEvent::query()->whereKey($reference->club_event_id)->lockForUpdate()->firstOrFail();
        }

        return AcademyTournament::query()->lockForUpdate()->findOrFail($id);
    }

    public function toAcademyStatus(EventStatus $status): string
    {
        return match ($status) {
            EventStatus::Planned => 'draft', EventStatus::RegistrationOpen => 'registration', EventStatus::Ongoing => 'running',
            EventStatus::Completed => 'completed', EventStatus::Cancelled => 'cancelled',
        };
    }

    /** @param array<string, mixed> $data */
    public function createForAcademy(array $data, User $by): ClubEvent
    {
        return ClubEvent::query()->create([
            'audience' => 'academy',
            'name' => $data['name'], 'type' => EventType::Tournament, 'start_date' => $data['date'], 'end_date' => $data['date'],
            'registration_fee' => $data['fee'] ?? null, 'target_participants' => 0, 'registered_count' => 0,
            'budget' => 0, 'actual_cost' => 0, 'description' => $data['description'] ?? null, 'status' => EventStatus::RegistrationOpen, 'created_by' => $by->id,
        ]);
    }

    public function fromAcademy(AcademyTournament $tournament, ?User $by = null): void
    {
        $event = ClubEvent::query()->findOrFail($tournament->club_event_id);
        $days = (int) $event->start_date->diffInDays($event->end_date);
        $status = match ($tournament->status) {
            'draft' => EventStatus::Planned, 'running' => EventStatus::Ongoing, 'completed' => EventStatus::Completed,
            'cancelled' => EventStatus::Cancelled, default => EventStatus::RegistrationOpen,
        };
        $event->update([
            'audience' => 'academy',
            'name' => $tournament->name, 'start_date' => $tournament->date->toDateString(), 'end_date' => $tournament->date->copy()->addDays($days)->toDateString(),
            'registration_fee' => $tournament->fee, 'registered_count' => count($tournament->registrations), 'description' => $tournament->description, 'status' => $status,
        ]);
        $actor = $by ?? User::query()->find($event->created_by);
        if ($actor) {
            app(EventCourtSchedule::class)->sync($event, $actor);
        }
    }

    public function assertCanComplete(AcademyTournament $tournament): void
    {
        $matches = AcademyMatch::query()->where('tournament_id', $tournament->id)->get();
        if ($tournament->status !== 'running' || $matches->isEmpty() || $matches->contains(fn (AcademyMatch $match): bool => $match->score_a === null || $match->score_b === null)
            || ($tournament->format === 'mexicano' && (int) $matches->max('round') < $tournament->rounds)) {
            throw ValidationException::withMessages(['status' => 'Selesaikan seluruh ronde dan skor dari Academy sebelum menutup turnamen.']);
        }
    }

    /** @param array<string, mixed> $data Validated event fields. */
    public function validateTeamChanges(ClubEvent $event, AcademyTournament $tournament, array $data): void
    {
        $hasMatches = AcademyMatch::query()->where('tournament_id', $tournament->id)->exists();
        if (! in_array($data['type'], [EventType::Tournament->value, EventType::Competition->value], true)) {
            throw ValidationException::withMessages(['type' => 'Event yang terhubung kompetisi Academy harus tetap berjenis turnamen atau kompetisi.']);
        }
        if ($hasMatches && ((string) $data['start_date'] !== $event->start_date->toDateString() || (string) $data['end_date'] !== $event->end_date->toDateString())) {
            throw ValidationException::withMessages(['start_date' => 'Tanggal tidak bisa dipindah setelah jadwal pertandingan terbentuk.']);
        }
        if ($hasMatches && (isset($data['registration_fee']) ? (int) $data['registration_fee'] : null) !== $event->registration_fee) {
            throw ValidationException::withMessages(['registration_fee' => 'Biaya daftar tidak dapat diubah setelah kompetisi dimulai.']);
        }
        $next = EventStatus::from((string) $data['status']);
        if ($next === EventStatus::Ongoing && $tournament->status !== 'running') {
            throw ValidationException::withMessages(['status' => 'Mulai kompetisi melalui Academy agar jadwal pertandingan dibuat.']);
        }
        if ($next === EventStatus::Completed && $tournament->status !== 'completed') {
            $this->assertCanComplete($tournament);
        }
        if ($hasMatches && in_array($next, [EventStatus::Planned, EventStatus::RegistrationOpen], true)) {
            throw ValidationException::withMessages(['status' => 'Kompetisi yang sudah memiliki pertandingan tidak dapat dikembalikan ke pendaftaran.']);
        }
    }

    public function fromTeam(ClubEvent $event, AcademyTournament $tournament): void
    {
        $tournament->update([
            'name' => $event->name, 'date' => $event->start_date->toDateString(), 'description' => $event->description,
            'fee' => $event->registration_fee, 'status' => $this->toAcademyStatus($event->status),
        ]);
    }
}

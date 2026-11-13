<?php

declare(strict_types=1);

namespace App\Actions\Events;

use App\Enums\EventStatus;
use App\Enums\EventType;
use App\Models\AcademyTournament;
use App\Models\ClubEvent;
use App\Models\User;
use App\Services\Events\EventCourtSchedule;
use App\Services\Events\SharedEventService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

final class SaveClubEvent
{
    public function __construct(private readonly SharedEventService $shared) {}

    /** @param array<string, mixed> $data */
    public function handle(array $data, User $by, ?ClubEvent $event = null): ClubEvent
    {
        abort_unless($by->can('event.manage'), 403);
        $d = Validator::make($data, [
            'court_ids' => ['sometimes', 'nullable', 'array', 'max:20'], 'court_ids.*' => ['integer', 'distinct', 'exists:courts,id'],
            'start_hour' => ['nullable', 'integer', 'between:0,23'], 'end_hour' => ['nullable', 'integer', 'between:1,24'],
            'audience' => ['sometimes', Rule::in(['general', 'academy'])],
            'name' => ['required', 'string', 'max:150'], 'type' => ['required', Rule::enum(EventType::class)],
            'start_date' => ['required', 'date_format:Y-m-d'], 'end_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'target_participants' => ['required', 'integer', 'between:0,1000000'], 'registered_count' => ['required', 'integer', 'between:0,1000000'],
            'registration_fee' => ['present', 'nullable', 'integer', 'between:0,1000000000000'],
            'budget' => ['required', 'integer', 'between:0,1000000000000'], 'actual_cost' => ['required', 'integer', 'between:0,1000000000000'],
            'sponsor' => ['nullable', 'string', 'max:150'], 'description' => ['nullable', 'string', 'max:2000'], 'status' => ['required', Rule::enum(EventStatus::class)],
        ])->validate();
        $d['end_date'] ??= $d['start_date'];

        return DB::transaction(function () use ($d, $by, $event): ClubEvent {
            $record = $event ? ClubEvent::query()->lockForUpdate()->findOrFail($event->id) : new ClubEvent;
            $tournament = $record->exists ? AcademyTournament::query()->where('club_event_id', $record->id)->lockForUpdate()->first() : null;
            if ($tournament) {
                $this->shared->validateTeamChanges($record, $tournament, $d);
                $d['registered_count'] = count($tournament->registrations);
            }
            $record->fill($d);
            if (! $record->exists) {
                $record->created_by = $by->id;
            }
            $record->save();
            if ($tournament) {
                $this->shared->fromTeam($record, $tournament);
            }

            if ($tournament && $record->audience !== 'academy') {
                $record->update(['audience' => 'academy']);
            }
            app(EventCourtSchedule::class)->sync($record, $by);

            return $record;
        });
    }
}

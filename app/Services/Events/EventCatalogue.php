<?php

declare(strict_types=1);

namespace App\Services\Events;

use App\Enums\EventStatus;
use App\Enums\EventVisibility;
use App\Models\ClubEvent;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

final class EventCatalogue
{
    /**
     * Event untuk portal Academy: internal dan private hanya ada di Team (BR-139).
     *
     * @return Builder<ClubEvent>
     */
    public function visible(User $by): Builder
    {
        return ClubEvent::query()->with('academyTournament:id,club_event_id,start_time')
            ->where('visibility', EventVisibility::Public)
            ->when(! $by->canAny(['event.view', 'academy.view', 'academy.manage']), fn ($query) => $query->where('status', '!=', EventStatus::Planned));
    }

    /** @return array<string, mixed> */
    public function row(ClubEvent $event, User $by): array
    {
        return [
            'id' => $event->id, 'name' => $event->name, 'type' => $event->type->value, 'type_label' => $event->type->label(),
            'audience' => $event->audience,
            'court_ids' => $event->court_ids ?? [], 'start_hour' => $event->start_hour, 'end_hour' => $event->end_hour,
            'start_date' => $event->start_date->toDateString(), 'end_date' => $event->end_date->toDateString(),
            'registration_fee' => $event->registration_fee, 'registered_count' => $event->registered_count,
            'description' => $event->description, 'status' => $event->status->value, 'status_label' => $event->status->label(),
            'academy_tournament_id' => $event->academyTournament?->id, 'start_time' => $event->academyTournament?->start_time,
            'can_manage' => $by->can('event.manage'),
            ...($by->can('event.manage') ? ['target_participants' => $event->target_participants, 'budget' => $event->budget, 'actual_cost' => $event->actual_cost, 'sponsor' => $event->sponsor] : []),
        ];
    }
}

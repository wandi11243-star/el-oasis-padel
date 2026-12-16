<?php

declare(strict_types=1);

namespace App\Actions\Events;

use App\Enums\EventStatus;
use App\Enums\EventType;
use App\Enums\EventVisibility;
use App\Models\AcademyTournament;
use App\Models\ClubEvent;
use App\Models\User;
use App\Services\Events\EventCourtSchedule;
use App\Services\Events\SharedEventService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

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
            'visibility' => ['sometimes', Rule::enum(EventVisibility::class)],
            'client_name' => ['sometimes', 'nullable', 'string', 'max:150'], 'client_phone' => ['sometimes', 'nullable', 'string', 'max:40', 'regex:/^[0-9+()\s-]+$/'],
            'name' => ['required', 'string', 'max:150'], 'type' => ['required', Rule::enum(EventType::class)],
            'start_date' => ['required', 'date_format:Y-m-d'], 'end_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'target_participants' => ['required', 'integer', 'between:0,1000000'], 'registered_count' => ['required', 'integer', 'between:0,1000000'],
            'registration_fee' => ['present', 'nullable', 'integer', 'between:0,1000000000000'],
            'budget' => ['required', 'integer', 'between:0,1000000000000'], 'actual_cost' => ['required', 'integer', 'between:0,1000000000000'],
            'sponsor' => ['nullable', 'string', 'max:150'], 'description' => ['nullable', 'string', 'max:2000'], 'status' => ['required', Rule::enum(EventStatus::class)],
            // Absent poster fields keep the current poster (other forms save events too).
            'poster' => ['sometimes', 'nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_poster' => ['sometimes', 'boolean'],
        ], [], ['poster' => 'poster', 'client_name' => 'nama klien', 'client_phone' => 'nomor WhatsApp klien'])->validate();
        $d['end_date'] ??= $d['start_date'];
        $upload = $d['poster'] ?? null;
        $remove = (bool) ($d['remove_poster'] ?? false);
        unset($d['poster'], $d['remove_poster']);

        // The new file is stored first; the old one goes only after the save held.
        $stored = null;
        if ($upload instanceof UploadedFile) {
            $stored = $upload->store('events', 'public_uploads');
            if ($stored === false) {
                throw ValidationException::withMessages(['poster' => 'Poster gagal disimpan. Coba unggah lagi.']);
            }
        }
        $previous = null;

        try {
            $saved = DB::transaction(function () use ($d, $by, $event, $stored, $remove, &$previous): ClubEvent {
                $record = $event ? ClubEvent::query()->lockForUpdate()->findOrFail($event->id) : new ClubEvent;
                $tournament = $record->exists ? AcademyTournament::query()->where('club_event_id', $record->id)->lockForUpdate()->first() : null;
                if ($tournament) {
                    $this->shared->validateTeamChanges($record, $tournament, $d);
                    $d['registered_count'] = count($tournament->registrations);
                }
                $record->fill($d);
                $this->applyVisibility($record, $tournament !== null);
                $previous = $record->poster_path;
                if ($stored !== null) {
                    $record->poster_path = $stored;
                } elseif ($remove) {
                    $record->poster_path = null;
                }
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
        } catch (Throwable $error) {
            if ($stored !== null) {
                Storage::disk('public_uploads')->delete($stored);
            }

            throw $error;
        }

        if ($previous !== null && $previous !== $saved->poster_path) {
            Storage::disk('public_uploads')->delete($previous);
        }

        return $saved;
    }

    /** BR-139: event internal/private tidak membuka pendaftaran dan tidak terhubung ke Academy. */
    private function applyVisibility(ClubEvent $event, bool $hasTournament): void
    {
        if ($event->visibility !== EventVisibility::Private) {
            $event->fill(['client_name' => null, 'client_phone' => null]);
        }
        if ($event->visibility === EventVisibility::Public) {
            return;
        }
        if ($hasTournament) {
            throw ValidationException::withMessages(['visibility' => 'Event yang terhubung kompetisi Academy harus tetap bersifat umum.']);
        }
        if ($event->status === EventStatus::RegistrationOpen) {
            throw ValidationException::withMessages(['status' => 'Event internal dan private tidak membuka pendaftaran. Pilih status lain.']);
        }
        if ($event->start_hour !== null && $event->end_hour !== null && $event->end_hour <= $event->start_hour) {
            throw ValidationException::withMessages(['end_hour' => 'Jam selesai harus setelah jam mulai.']);
        }
        $event->audience = 'general';
    }
}

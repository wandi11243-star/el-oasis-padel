<?php

declare(strict_types=1);

namespace App\Services\Events;

use App\Actions\CourtBlocks\CreateCourtBlock;
use App\Enums\EventStatus;
use App\Models\ClubEvent;
use App\Models\Court;
use App\Models\CourtBlock;
use App\Models\User;
use App\Settings\ClubSettings;
use Illuminate\Validation\ValidationException;

final class EventCourtSchedule
{
    /** Caller holds the event lock and transaction. */
    public function sync(ClubEvent $event, User $by): void
    {
        $existing = CourtBlock::query()->where('club_event_id', $event->id)->get();
        $ids = array_values(array_unique(array_map('intval', $event->court_ids ?? [])));
        Court::query()->whereIn('id', array_unique([...$ids, ...$existing->pluck('court_id')->all()]))->orderBy('id')->lockForUpdate()->get();
        $desired = [];
        if ($event->status !== EventStatus::Cancelled && $event->academyTournament && $ids === []) {
            throw ValidationException::withMessages(['court_ids' => 'Turnamen Academy wajib memiliki alokasi lapangan dan jam blokir.']);
        }
        if ($event->status !== EventStatus::Cancelled && $ids !== []) {
            $tournament = $event->academyTournament;
            if ($tournament && $event->start_hour !== null && $event->end_hour !== null) {
                [$hour,$minute] = array_map('intval', explode(':', $tournament->start_time));
                if ($hour * 60 + $minute < $event->start_hour * 60 || $hour * 60 + $minute >= $event->end_hour * 60) {
                    throw ValidationException::withMessages(['start_hour' => 'Jam mulai kompetisi harus berada dalam rentang blokir lapangan.']);
                }
            }
            if ($tournament && count($ids) < $tournament->courts) {
                throw ValidationException::withMessages(['court_ids' => 'Jumlah lapangan fisik belum mencukupi konfigurasi turnamen.']);
            }
            $hours = app(ClubSettings::class);
            if ($event->start_hour === null || $event->end_hour === null || $event->start_hour < $hours->open_hour || $event->end_hour > $hours->close_hour || $event->end_hour <= $event->start_hour) {
                throw ValidationException::withMessages(['start_hour' => 'Pilih jam mulai dan selesai dalam jam operasional.']);
            }
            if ($event->start_date->diffInDays($event->end_date) > 30 || Court::query()->whereIn('id', $ids)->where('is_active', true)->count() !== count($ids)) {
                throw ValidationException::withMessages(['court_ids' => 'Pilih lapangan aktif; rentang blokir maksimal 31 hari.']);
            }
            for ($day = $event->start_date->copy(); $day->lte($event->end_date); $day = $day->addDay()) {
                foreach ($ids as $id) {
                    $desired[] = ['court_id' => $id, 'date' => $day->toDateString(), 'start_hour' => $event->start_hour, 'end_hour' => $event->end_hour];
                }
            }
        }
        $key = static fn (array $row): string => implode('|', [$row['court_id'], $row['date'], $row['start_hour'], $row['end_hour']]);
        $old = $existing->map(fn (CourtBlock $b): string => $key(['court_id' => $b->court_id, 'date' => $b->date->toDateString(), 'start_hour' => $b->start_hour, 'end_hour' => $b->end_hour]))->sort()->values()->all();
        $new = collect($desired)->map($key)->sort()->values()->all();
        if ($old === $new) {
            foreach ($existing->where('reason', '!=', $event->blockReason()) as $block) {
                $block->update(['reason' => $event->blockReason()]);
            }

            return;
        }
        foreach ($existing as $block) {
            $block->delete();
        }
        foreach ($desired as $row) {
            $block = app(CreateCourtBlock::class)->handle($row + ['reason' => $event->blockReason()], $by);
            $block->update(['club_event_id' => $event->id]);
        }
        activity('event')->performedOn($event)->causedBy($by)->event('schedule_synced')->withProperties(['blocks' => count($desired)])->log('Sinkronisasi blok lapangan event.');
    }
}

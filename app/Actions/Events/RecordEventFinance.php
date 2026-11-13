<?php

declare(strict_types=1);

namespace App\Actions\Events;

use App\Models\ClubEvent;
use App\Models\EventFinanceEntry;
use App\Models\TransactionCategory;
use App\Models\User;
use App\Services\Finance\FinancePostingService;
use App\Services\Finance\PostingEntry;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class RecordEventFinance
{
    /** @param array<string,mixed> $data */
    public function handle(ClubEvent $event, array $data, User $by): EventFinanceEntry
    {
        abort_unless($by->can('event.post-finance'), 403);
        $d = Validator::make($data, ['type' => ['required', Rule::in(['income', 'expense'])], 'amount' => ['required', 'integer', 'between:1,1000000000000'], 'date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'], 'description' => ['required', 'string', 'max:255'], 'method' => ['required', Rule::in(['cash', 'transfer', 'qris', 'card', 'other'])], 'token' => ['required', 'uuid']])->validate();

        return DB::transaction(function () use ($event, $d, $by): EventFinanceEntry {
            $locked = ClubEvent::query()->lockForUpdate()->findOrFail($event->id);
            $existing = EventFinanceEntry::query()->where('token', $d['token'])->first();
            if ($existing) {
                if ($existing->club_event_id !== $locked->id || $existing->amount !== (int) $d['amount'] || $existing->type !== $d['type'] || $existing->description !== $d['description'] || $existing->date->toDateString() !== $d['date'] || $existing->method !== $d['method']) {
                    throw ValidationException::withMessages(['token' => 'Permintaan sudah dipakai untuk pencatatan berbeda.']);
                }

                return $existing;
            }
            if ($locked->transactions()->exists()) {
                throw ValidationException::withMessages(['event' => 'Rekonsiliasi posting estimasi lama terlebih dahulu agar tidak tercatat ganda.']);
            }
            $entry = EventFinanceEntry::query()->create($d + ['club_event_id' => $locked->id, 'created_by' => $by->id]);
            $this->post($entry);

            return $entry;
        });
    }

    public function post(EventFinanceEntry $entry): void
    {
        $posting = $entry->type === 'income' ? PostingEntry::income(TransactionCategory::EVENT_REGISTRATION, $entry->date, $entry->description, $entry->amount) : PostingEntry::expense(TransactionCategory::EVENT_COST, $entry->date, $entry->description, $entry->amount);
        app(FinancePostingService::class)->sync($entry, [$posting]);
    }
}

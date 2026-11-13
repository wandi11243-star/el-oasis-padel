<?php

declare(strict_types=1);

namespace App\Actions\Events;

use App\Models\ClubEvent;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Re-sync actual receipts only; estimates never create ledger entries. */
final class PostEventFinance
{
    public function handle(ClubEvent $event, User $by): void
    {
        abort_unless($by->can('event.post-finance'), 403);
        DB::transaction(function () use ($event): void {
            $locked = ClubEvent::query()->lockForUpdate()->findOrFail($event->id);
            if ($locked->transactions()->exists()) {
                throw ValidationException::withMessages(['event' => 'Rekonsiliasi posting estimasi lama terlebih dahulu.']);
            }
            $entries = $locked->financeEntries()->get();
            if ($entries->isEmpty()) {
                throw ValidationException::withMessages(['event' => 'Catat penerimaan atau biaya aktual. Pendaftar dan anggaran bukan transaksi.']);
            }
            foreach ($entries as $entry) {
                app(RecordEventFinance::class)->post($entry);
            }
        });
    }
}

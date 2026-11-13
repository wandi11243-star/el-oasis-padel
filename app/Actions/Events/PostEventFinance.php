<?php

declare(strict_types=1);

namespace App\Actions\Events;

use App\Models\ClubEvent;
use App\Models\TransactionCategory;
use App\Models\User;
use App\Services\Finance\FinancePostingService;
use App\Services\Finance\PostingEntry;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * BR-33: posting event ke keuangan (boleh diulang — idempoten).
 * Income "Event Bulanan" = pendaftar × biaya; expense "Event (Biaya)" =
 * realisasi bila ada, selain itu budget. Tanggal = tanggal mulai.
 */
final class PostEventFinance
{
    public function __construct(private readonly FinancePostingService $poster) {}

    public function handle(ClubEvent $event, User $by): void
    {
        DB::transaction(function () use ($event, $by): void {
            $event = ClubEvent::query()->lockForUpdate()->findOrFail($event->id);
            $income = $event->projectedIncome();
            $cost = $event->effectiveCost();

            if ($income === 0 && $cost === 0) {
                throw ValidationException::withMessages([
                    'event' => __('Belum ada pendaftar/biaya untuk diposting.'),
                ]);
            }

            $this->poster->sync($event, [
                PostingEntry::income(
                    TransactionCategory::EVENT_REGISTRATION,
                    $event->start_date,
                    sprintf('%s — pendaftaran %d × Rp %s', $event->name, $event->registered_count, number_format($event->registration_fee ?? 0, 0, ',', '.')),
                    $income,
                ),
                PostingEntry::expense(TransactionCategory::EVENT_COST, $event->start_date, "Biaya {$event->name}", $cost),
            ]);

            activity('event')->performedOn($event)->causedBy($by)->event('posted')
                ->withProperties(['attributes' => ['income' => $income, 'cost' => $cost]])
                ->log("Posting keuangan event {$event->name}");
        });
    }
}

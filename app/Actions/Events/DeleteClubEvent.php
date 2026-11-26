<?php

declare(strict_types=1);

namespace App\Actions\Events;

use App\Models\AcademyTournament;
use App\Models\ClubEvent;
use App\Models\CourtBlock;
use App\Models\User;
use App\Services\Finance\FinancePostingService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

final class DeleteClubEvent
{
    public function handle(ClubEvent $event, User $by): void
    {
        abort_unless($by->can('event.manage'), 403);
        $poster = DB::transaction(function () use ($event): ?string {
            $locked = ClubEvent::query()->lockForUpdate()->findOrFail($event->id);
            if ($locked->financeEntries()->exists()) {
                throw ValidationException::withMessages(['event' => 'Event memiliki penerimaan/biaya. Gunakan status Batal untuk menjaga riwayat keuangan.']);
            }
            if (AcademyTournament::query()->where('club_event_id', $locked->id)->exists()) {
                throw ValidationException::withMessages(['event' => 'Event ini memiliki data kompetisi Academy. Gunakan status Batal untuk menjaga riwayat peserta dan pertandingan.']);
            }
            app(FinancePostingService::class)->clear($locked);
            CourtBlock::query()->where('club_event_id', $locked->id)->get()->each->delete();
            $locked->delete();

            return $locked->poster_path;
        });

        if ($poster !== null) {
            Storage::disk('public_uploads')->delete($poster);
        }
    }
}

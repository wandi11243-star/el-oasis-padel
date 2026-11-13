<?php

declare(strict_types=1);

namespace App\Actions\CourtBlocks;

use App\Models\AcademySession;
use App\Models\Court;
use App\Models\CourtBlock;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class DeleteCourtBlock
{
    public function handle(CourtBlock $block, User $by): void
    {
        DB::transaction(function () use ($block, $by): void {
            Court::query()->whereKey($block->court_id)->lockForUpdate()->firstOrFail();
            $locked = CourtBlock::query()->lockForUpdate()->findOrFail($block->id);
            if ($locked->club_event_id !== null) {
                throw ValidationException::withMessages(['block' => 'Blokir dimiliki event. Ubah jadwal atau batalkan event untuk membukanya.']);
            }
            if (AcademySession::query()->where('court_block_id', $locked->id)->exists()) {
                throw ValidationException::withMessages(['block' => 'Blokir ini dimiliki Academy. Batalkan kelas dari Academy untuk membukanya.']);
            }
            activity('court_block')->performedOn($locked)->causedBy($by)->event('unblocked')
                ->log("Membuka blokir lapangan #{$locked->court_id} · {$locked->date->toDateString()} · {$locked->reason}");
            $locked->delete();
        });
    }
}

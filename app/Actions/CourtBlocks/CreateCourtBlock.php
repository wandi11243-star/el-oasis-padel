<?php

declare(strict_types=1);

namespace App\Actions\CourtBlocks;

use App\Models\Court;
use App\Models\CourtBlock;
use App\Models\ReservationSlot;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

final class CreateCourtBlock
{
    /** @param array<string, mixed> $data */
    public function handle(array $data, User $by): CourtBlock
    {
        $validated = Validator::make($data, [
            'court_id' => ['required', 'integer', 'exists:courts,id'],
            'date' => ['required', 'date_format:Y-m-d'],
            'start_hour' => ['required', 'integer', 'between:0,23'],
            'end_hour' => ['required', 'integer', 'between:1,24', 'gt:start_hour'],
            'reason' => ['required', 'string', 'max:255'],
        ], [], ['court_id' => 'lapangan', 'date' => 'tanggal', 'start_hour' => 'jam mulai', 'end_hour' => 'jam selesai', 'reason' => 'alasan blokir'])->validate();

        $courtId = (int) $validated['court_id'];
        $start = (int) $validated['start_hour'];
        $end = (int) $validated['end_hour'];

        return DB::transaction(function () use ($validated, $courtId, $start, $end, $by): CourtBlock {
            // Create/UpdateReservation memakai lock lapangan yang sama sebelum menulis slot.
            Court::query()->whereKey($courtId)->lockForUpdate()->firstOrFail();

            $reservation = ReservationSlot::query()->where('court_id', $courtId)->whereDate('date', $validated['date'])
                ->whereBetween('hour', [$start, $end - 1])->lockForUpdate()->first();
            if ($reservation !== null) {
                throw ValidationException::withMessages(['start_hour' => __('Jam blokir bertumpuk dengan booking aktif. Pilih jam lain.')]);
            }

            $existing = CourtBlock::query()->where('court_id', $courtId)->whereDate('date', $validated['date'])
                ->where('start_hour', '<', $end)->where('end_hour', '>', $start)->lockForUpdate()->first();
            if ($existing !== null) {
                throw ValidationException::withMessages(['start_hour' => __('Jam blokir bertumpuk dengan blokir lain. Pilih jam lain.')]);
            }

            $block = CourtBlock::query()->create([
                'court_id' => $courtId, 'date' => $validated['date'], 'start_hour' => $start,
                'end_hour' => $end, 'reason' => $validated['reason'], 'created_by' => $by->id,
            ]);
            activity('court_block')->performedOn($block)->causedBy($by)->event('blocked')
                ->log("Memblokir lapangan #{$courtId} · {$block->date->toDateString()} · {$start}:00–{$end}:00 · {$block->reason}");

            return $block;
        });
    }
}

<?php

declare(strict_types=1);

namespace App\Actions\Communities;

use App\Models\Community;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ManageCommunityPlay
{
    /** @param array<string, mixed> $fields */
    public function save(Community $community, ?int $play, array $fields, User $actor): void
    {
        DB::transaction(function () use ($community, $play, $fields, $actor): void {
            $record = Community::query()->whereKey($community->getKey())->lockForUpdate()->firstOrFail();
            $id = $record->getKey();
            $query = DB::table('community_plays')->where('community_id', $id);
            if ((clone $query)->where('played_on', $fields['played_on'])
                ->when($play !== null, fn ($query) => $query->where('id', '!=', $play))->exists()) {
                throw ValidationException::withMessages(['played_on' => 'Sudah ada catatan main pada tanggal itu. Ubah catatan yang ada.']);
            }

            $attendees = $fields['attendees'] ?? [];
            unset($fields['attendees']);
            if ($attendees !== [] && DB::table('community_members')->where('community_id', $id)
                ->whereIn('customer_id', $attendees)->count() !== count($attendees)) {
                throw ValidationException::withMessages(['attendees' => 'Pilih peserta dari anggota komunitas ini.']);
            }
            $fields['updated_at'] = now();

            if ($play === null) {
                $play = DB::table('community_plays')->insertGetId([...$fields, 'community_id' => $id, 'created_at' => now()]);
            } else {
                $query->where('id', $play)->where('origin', 'manual');
                abort_unless($query->exists(), 404);
                $query->update($fields);
                DB::table('community_play_attendees')->where('play_id', $play)->delete();
            }

            if ($attendees !== []) {
                DB::table('community_play_attendees')->insert(array_map(
                    fn (int $customer): array => ['play_id' => $play, 'customer_id' => $customer],
                    $attendees,
                ));
            }
            $this->log($record, $actor, $play, 'play_saved');
        });
    }

    public function remove(Community $community, int $play, User $actor): void
    {
        DB::transaction(function () use ($community, $play, $actor): void {
            $record = Community::query()->whereKey($community->getKey())->lockForUpdate()->firstOrFail();
            abort_unless(DB::table('community_plays')->where('community_id', $record->getKey())
                ->where('id', $play)->where('origin', 'manual')->delete() === 1, 404);
            $this->log($record, $actor, $play, 'play_deleted');
        });
    }

    private function log(Community $community, User $actor, int $play, string $event): void
    {
        activity('community')->performedOn($community)->causedBy($actor)->event($event)
            ->withProperties(['play_id' => $play])->log('Perubahan riwayat main komunitas');
    }
}

<?php

declare(strict_types=1);

namespace App\Actions\Communities;

use App\Models\Community;
use App\Models\User;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ManageCommunity
{
    /** @param array<string, mixed> $fields */
    public function save(?Community $community, array $fields, User $actor): Community
    {
        return DB::transaction(function () use ($community, $fields, $actor) {
            $record = $community === null
                ? new Community(['created_by' => $actor->id])
                : Community::query()->whereKey($community->getKey())->lockForUpdate()->firstOrFail();

            $record->fill($fields)->save();
            $this->log($record, $actor, $community === null ? 'created' : 'updated');

            return $record;
        });
    }

    public function archive(Community $community, User $actor): void
    {
        $this->change($community, $actor, 'archived', fn (Community $record) => $record->delete());
    }

    /** @param array<string, mixed> $fields */
    public function saveOfficer(Community $community, ?int $id, array $fields, User $actor): void
    {
        $this->change($community, $actor, 'officer_saved', function (Community $record) use ($id, $fields): void {
            $fields['leader_of'] = $fields['is_leader'] ? $record->getKey() : null;
            unset($fields['is_leader']);

            if ($fields['leader_of'] !== null && DB::table('community_officers')
                ->where('leader_of', $fields['leader_of'])
                ->when($id !== null, fn ($query) => $query->where('id', '!=', $id))
                ->exists()) {
                throw ValidationException::withMessages(['is_leader' => 'Komunitas sudah memiliki ketua. Ubah pengurus tersebut terlebih dahulu.']);
            }

            $this->writeChild('community_officers', $record, $id, $fields);
        });
    }

    /** @param array<string, mixed> $fields */
    public function saveMember(Community $community, ?int $id, array $fields, User $actor): void
    {
        $this->change($community, $actor, 'member_saved', function (Community $record) use ($id, $fields): void {
            if ($id === null && DB::table('community_members')->where('community_id', $record->getKey())
                ->where('customer_id', $fields['customer_id'])
                ->exists()) {
                throw ValidationException::withMessages(['customer_id' => 'Pelanggan ini sudah terdaftar di komunitas.']);
            }

            $this->writeChild('community_members', $record, $id, $fields);
        });
    }

    /** @param array<string, mixed> $fields */
    public function addContact(Community $community, array $fields, User $actor): void
    {
        $this->change($community, $actor, 'contact_added', fn (Community $record) => $this->writeChild(
            'community_contacts', $record, null, [...$fields, 'contacted_by' => $fields['contacted_by'] ?? $actor->id],
        ));
    }

    /** @param array<string, mixed> $fields */
    public function updateContact(Community $community, int $id, array $fields, User $actor): void
    {
        $this->change($community, $actor, 'contact_updated', fn (Community $record) => $this->writeChild(
            'community_contacts', $record, $id, $fields,
        ));
    }

    public function completeContact(Community $community, int $id, User $actor): void
    {
        $this->change($community, $actor, 'follow_up_completed', fn (Community $record) => $this->writeChild(
            'community_contacts', $record, $id, ['next_action_done' => true],
        ));
    }

    public function remove(Community $community, string $table, int $id, User $actor): void
    {
        $this->change($community, $actor, $table.'_deleted', function (Community $record) use ($table, $id): void {
            abort_unless(DB::table($table)->where('community_id', $record->getKey())->where('id', $id)->delete() === 1, 404);
        });
    }

    private function change(Community $community, User $actor, string $event, Closure $operation): void
    {
        DB::transaction(function () use ($community, $actor, $event, $operation): void {
            $record = Community::query()->whereKey($community->getKey())->lockForUpdate()->firstOrFail();
            $operation($record);
            $this->log($record, $actor, $event);
        });
    }

    /** @param array<string, mixed> $fields */
    private function writeChild(string $table, Community $community, ?int $id, array $fields): void
    {
        $query = DB::table($table);
        $fields['updated_at'] = now();

        if ($id === null) {
            $query->insert([...$fields, 'community_id' => $community->getKey(), 'created_at' => now()]);

            return;
        }

        $query->where('community_id', $community->getKey())->where('id', $id);
        abort_unless($query->exists(), 404);
        $query->update($fields);
    }

    private function log(Community $community, User $actor, string $event): void
    {
        activity('community')->performedOn($community)->causedBy($actor)->event($event)
            ->log('Perubahan data komunitas');
    }
}

<?php

declare(strict_types=1);

namespace App\Actions\Members;

use App\Models\Member;
use App\Models\User;
use App\Services\Members\MemberInput;
use Illuminate\Support\Facades\DB;

final class UpdateMember
{
    public function __construct(private readonly MemberInput $input) {}

    /** @param array<string, mixed> $data */
    public function handle(Member $member, array $data, User $by): Member
    {
        return DB::transaction(function () use ($member, $data, $by): Member {
            $locked = Member::query()->lockForUpdate()->findOrFail($member->id);
            $locked->update($this->input->resolve($data));
            activity('member')->performedOn($locked)->causedBy($by)->event('updated')
                ->log("Mengubah member #{$locked->id}; riwayat membership tetap");

            return $locked;
        });
    }
}

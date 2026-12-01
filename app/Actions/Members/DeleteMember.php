<?php

declare(strict_types=1);

namespace App\Actions\Members;

use App\Models\Member;
use App\Models\User;
use App\Services\Finance\FinancePostingService;
use Illuminate\Support\Facades\DB;

final class DeleteMember
{
    public function __construct(private readonly FinancePostingService $poster) {}

    public function handle(Member $member, User $by): void
    {
        DB::transaction(function () use ($member, $by): void {
            $locked = Member::query()->lockForUpdate()->findOrFail($member->id);
            foreach ($locked->periods()->get() as $period) {
                $this->poster->clear($period);
            }
            activity('member')->performedOn($locked)->causedBy($by)->event('deleted')
                ->log("Menghapus member #{$locked->id} beserta riwayat dan posting membership");
            $locked->delete();
        });
    }
}

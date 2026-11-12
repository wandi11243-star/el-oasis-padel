<?php

declare(strict_types=1);

namespace App\Actions\Members;

use App\Models\Member;
use App\Models\MembershipPeriod;
use App\Models\TransactionCategory;
use App\Models\User;
use App\Services\Finance\FinancePostingService;
use App\Services\Finance\PostingEntry;
use Illuminate\Support\Facades\DB;

final class RenewMember
{
    public function __construct(private readonly FinancePostingService $poster) {}

    public function handle(Member $member, User $by): MembershipPeriod
    {
        return DB::transaction(function () use ($member, $by): MembershipPeriod {
            $locked = Member::query()->lockForUpdate()->findOrFail($member->id);
            $base = $locked->isActive() ? $locked->end_date : today();
            $end = $base->addMonthNoOverflow();
            $period = $locked->periods()->create([
                'period_start' => $base, 'period_end' => $end, 'amount' => $locked->monthly_fee,
                'kind' => 'renewal', 'is_paid' => true, 'created_by' => $by->id,
            ]);
            $locked->update(['end_date' => $end]);
            $this->poster->sync($period, [PostingEntry::income(TransactionCategory::MEMBERSHIP,
                today(), "Perpanjangan member #{$locked->id}", $period->amount)]);
            activity('member')->performedOn($locked)->causedBy($by)->event('renewed')
                ->withProperties(['period_id' => $period->id, 'amount' => $period->amount, 'end_date' => $end->toDateString()])
                ->log("Memperpanjang member #{$locked->id} satu bulan");

            return $period;
        });
    }
}

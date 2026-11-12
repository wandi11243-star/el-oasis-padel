<?php

declare(strict_types=1);

namespace App\Actions\Members;

use App\Models\Member;
use App\Models\TransactionCategory;
use App\Models\User;
use App\Services\Finance\FinancePostingService;
use App\Services\Finance\PostingEntry;
use App\Services\Members\MemberInput;
use Illuminate\Support\Facades\DB;

final class RegisterMember
{
    public function __construct(private readonly MemberInput $input, private readonly FinancePostingService $poster) {}

    /** @param array<string, mixed> $data */
    public function handle(array $data, User $by): Member
    {
        return DB::transaction(function () use ($data, $by): Member {
            $member = Member::query()->create($this->input->resolve($data) + ['created_by' => $by->id]);
            $paid = (bool) ($data['record_first_payment'] ?? false);
            $period = $member->periods()->create([
                'period_start' => $member->start_date, 'period_end' => $member->end_date,
                'amount' => $member->monthly_fee, 'kind' => 'registration',
                'is_paid' => $paid, 'created_by' => $by->id,
            ]);
            if ($paid) {
                $this->poster->sync($period, [PostingEntry::income(TransactionCategory::MEMBERSHIP,
                    $member->start_date, "Pendaftaran member #{$member->id}", $period->amount)]);
            }

            activity('member')->performedOn($member)->causedBy($by)->event('registered')
                ->withProperties(['period_id' => $period->id, 'is_paid' => $paid])
                ->log("Mendaftarkan member #{$member->id}");

            return $member;
        });
    }
}

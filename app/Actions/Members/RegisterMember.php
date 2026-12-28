<?php

declare(strict_types=1);

namespace App\Actions\Members;

use App\Models\Member;
use App\Models\User;
use App\Services\Members\MemberInput;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** BR-141: daftar member = membeli paket jam pertama, dibayar di muka. */
final class RegisterMember
{
    public function __construct(private readonly MemberInput $input, private readonly RenewMember $packages) {}

    /** @param array<string, mixed> $data */
    public function handle(array $data, User $by): Member
    {
        $plan = $this->input->package($data);

        return DB::transaction(function () use ($data, $by, $plan): Member {
            $customerId = $this->input->customer($data);
            if (Member::query()->where('customer_id', $customerId)->lockForUpdate()->exists()) {
                throw ValidationException::withMessages(['customer_id' => __('Pelanggan ini sudah terdaftar sebagai member. Pakai Beli paket di daftar member.')]);
            }

            $member = Member::query()->create(['customer_id' => $customerId, 'start_date' => $plan['start']->toDateString(),
                'end_date' => $plan['end']->toDateString(), 'created_by' => $by->id]);
            $period = $this->packages->record($member, $plan, 'registration', $by);

            activity('member')->performedOn($member)->causedBy($by)->event('registered')
                ->withProperties(['period_id' => $period->id, 'hours' => $period->hours, 'amount' => $period->amount])
                ->log("Mendaftarkan member #{$member->id} dengan paket {$period->hours} jam");

            return $member;
        });
    }
}

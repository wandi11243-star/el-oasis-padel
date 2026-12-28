<?php

declare(strict_types=1);

namespace App\Actions\Members;

use App\Models\Member;
use App\Models\User;
use App\Services\Members\MemberInput;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Ubah pelanggan pemilik membership. Paket dan pembayarannya tidak diubah. */
final class UpdateMember
{
    public function __construct(private readonly MemberInput $input) {}

    /** @param array<string, mixed> $data */
    public function handle(Member $member, array $data, User $by): Member
    {
        return DB::transaction(function () use ($member, $data, $by): Member {
            $locked = Member::query()->lockForUpdate()->findOrFail($member->id);
            $customerId = $this->input->customer($data);
            if (Member::query()->where('customer_id', $customerId)->whereKeyNot($locked->id)->exists()) {
                throw ValidationException::withMessages(['customer_id' => __('Pelanggan ini sudah terdaftar sebagai member lain.')]);
            }
            $locked->update(['customer_id' => $customerId]);
            activity('member')->performedOn($locked)->causedBy($by)->event('updated')
                ->log("Mengubah member #{$locked->id}; paket dan pembayaran tetap");

            return $locked;
        });
    }
}

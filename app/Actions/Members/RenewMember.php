<?php

declare(strict_types=1);

namespace App\Actions\Members;

use App\Models\Member;
use App\Models\MembershipPeriod;
use App\Models\TransactionCategory;
use App\Models\User;
use App\Services\Finance\FinancePostingService;
use App\Services\Finance\PostingEntry;
use App\Services\Members\MemberInput;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * BR-141: beli paket jam baru untuk member yang sudah terdaftar. Paket baru
 * berlaku 1 bulan sejak tanggal mulainya; sisa jam paket lama tetap bisa
 * dipakai sampai paket lama berakhir. Pembayaran dicatat ke pendapatan.
 */
final class RenewMember
{
    public function __construct(private readonly FinancePostingService $poster, private readonly MemberInput $input) {}

    /** @param array<string, mixed> $data */
    public function handle(Member $member, array $data, User $by): MembershipPeriod
    {
        $plan = $this->input->package($data);

        return DB::transaction(function () use ($member, $plan, $by): MembershipPeriod {
            $locked = Member::query()->lockForUpdate()->findOrFail($member->id);
            $period = $this->record($locked, $plan, 'renewal', $by);
            $locked->update([
                'start_date' => $locked->start_date->min($period->period_start)->toDateString(),
                'end_date' => $locked->end_date->max($period->period_end)->toDateString(),
            ]);
            activity('member')->performedOn($locked)->causedBy($by)->event('renewed')
                ->withProperties(['period_id' => $period->id, 'hours' => $period->hours, 'amount' => $period->amount, 'end_date' => $period->period_end->toDateString()])
                ->log("Membeli paket {$period->hours} jam untuk member #{$locked->id}");

            return $period;
        });
    }

    /**
     * Simpan periode paket yang sudah dibayar dan posting pendapatannya.
     *
     * @param  array{package: array{hours: int, discount_percent: int, price: int}, start: CarbonImmutable, end: CarbonImmutable}  $plan
     */
    public function record(Member $member, array $plan, string $kind, User $by): MembershipPeriod
    {
        $period = $member->periods()->create([
            'period_start' => $plan['start']->toDateString(), 'period_end' => $plan['end']->toDateString(),
            'amount' => $plan['package']['price'], 'hours' => $plan['package']['hours'],
            'discount_percent' => $plan['package']['discount_percent'], 'kind' => $kind, 'is_paid' => true, 'created_by' => $by->id,
        ]);
        $this->poster->sync($period, [PostingEntry::income(TransactionCategory::MEMBERSHIP, today(),
            sprintf('%s paket %d jam member #%d', $kind === 'registration' ? 'Pendaftaran' : 'Pembelian', $period->hours, $member->id), $period->amount)]);

        return $period;
    }
}

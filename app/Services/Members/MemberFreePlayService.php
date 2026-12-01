<?php

declare(strict_types=1);

namespace App\Services\Members;

use App\Data\PriceQuote;
use App\Enums\ReservationStatus;
use App\Models\Customer;
use App\Models\Member;
use App\Models\Reservation;
use App\Settings\ClubSettings;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Validation\ValidationException;

/**
 * Jatah main gratis membership (BR-125). Member aktif pada tanggal main boleh
 * memakai `member_free_plays` booking per bulan membership dengan sewa lapangan
 * Rp 0. Bulan membership dihitung mundur dari tanggal berakhir, sehingga jatah
 * mulai lagi setiap kali diperpanjang; sisa jatah tidak dibawa. Booking batal
 * atau dihapus tidak memakai jatah.
 */
final class MemberFreePlayService
{
    public function __construct(private readonly ClubSettings $settings) {}

    /** Member yang masa aktifnya memuat tanggal itu. */
    public function memberFor(int $customerId, CarbonInterface $date): ?Member
    {
        return Member::query()->where('customer_id', $customerId)
            ->whereDate('start_date', '<=', $date->toDateString())
            ->whereDate('end_date', '>=', $date->toDateString())
            ->orderByDesc('end_date')->orderByDesc('id')->first();
    }

    /**
     * Bulan membership yang memuat tanggal itu. Bulan terakhir = [berakhir − 1 bulan,
     * berakhir]; sebelumnya [berakhir − (k+1) bulan, berakhir − k bulan − 1 hari].
     *
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    public function cycle(Member $member, CarbonInterface $date): array
    {
        $day = CarbonImmutable::parse($date->toDateString());
        $end = $member->end_date;

        for ($k = 0; $k < 1200; $k++) {
            $cycleEnd = $k === 0 ? $end : $end->subMonthsNoOverflow($k)->subDay();
            $cycleStart = $end->subMonthsNoOverflow($k + 1);
            if ($day->gte($cycleStart)) {
                return [$cycleStart->max($member->start_date), $cycleEnd];
            }
        }

        return [$member->start_date, $end];
    }

    public function used(Member $member, CarbonInterface $date, ?int $exceptId = null): int
    {
        [$from, $to] = $this->cycle($member, $date);

        return Reservation::query()->where('member_id', $member->id)
            ->where('status', '!=', ReservationStatus::Cancelled)
            ->whereDate('date', '>=', $from->toDateString())
            ->whereDate('date', '<=', $to->toDateString())
            ->when($exceptId, fn ($q, $id) => $q->whereKeyNot($id))
            ->count();
    }

    /**
     * Keadaan jatah untuk form booking.
     *
     * @return array{member_id: int|null, quota: int, used: int, remaining: int, cycle_start: string|null, cycle_end: string|null, reason: string|null}
     */
    public function status(?int $customerId, CarbonInterface $date, ?int $exceptId = null): array
    {
        $quota = max(0, $this->settings->member_free_plays);
        $empty = ['member_id' => null, 'quota' => $quota, 'used' => 0, 'remaining' => 0, 'cycle_start' => null, 'cycle_end' => null];

        if ($customerId === null) {
            return $empty + ['reason' => 'Pilih pelanggan member dari daftar pelanggan.'];
        }

        $member = $this->memberFor($customerId, $date);
        if ($member === null) {
            $name = Customer::query()->whereKey($customerId)->value('name') ?? 'Pelanggan ini';

            return $empty + ['reason' => "{$name} bukan member aktif pada tanggal main."];
        }

        [$from, $to] = $this->cycle($member, $date);
        $used = $this->used($member, $date, $exceptId);
        $remaining = max(0, $quota - $used);

        return [
            'member_id' => $member->id,
            'quota' => $quota,
            'used' => $used,
            'remaining' => $remaining,
            'cycle_start' => $from->toDateString(),
            'cycle_end' => $to->toDateString(),
            'reason' => match (true) {
                $quota === 0 => 'Jatah main gratis belum diatur di Pengaturan.',
                $remaining === 0 => sprintf('Jatah main gratis bulan ini sudah habis (%d dari %d terpakai, berlaku lagi mulai %s).',
                    $used, $quota, $to->addDay()->translatedFormat('j M Y')),
                default => null,
            },
        ];
    }

    /**
     * Kunci member, periksa ulang sisa jatah, dan kembalikan id member.
     * Harus dipanggil di dalam DB::transaction.
     */
    public function claim(?int $customerId, CarbonInterface $date, ?int $exceptId = null): int
    {
        $status = $this->status($customerId, $date, $exceptId);
        if ($status['member_id'] !== null) {
            Member::query()->whereKey($status['member_id'])->lockForUpdate()->first();
            $status = $this->status($customerId, $date, $exceptId);
        }

        if ($status['member_id'] === null || $status['reason'] !== null) {
            throw ValidationException::withMessages(['member_free_play' => $status['reason']]);
        }

        return $status['member_id'];
    }

    /** Sewa lapangan menjadi Rp 0; raket tetap dibayar, diskon tidak boleh melebihinya. */
    public function free(PriceQuote $quote): PriceQuote
    {
        if ($quote->discount_amount > $quote->racket_amount) {
            throw ValidationException::withMessages([
                'discount_amount' => __('Diskon tidak boleh melebihi subtotal (:amount).', [
                    'amount' => 'Rp '.number_format($quote->racket_amount, 0, ',', '.'),
                ]),
            ]);
        }

        return new PriceQuote(
            court_amount: 0,
            racket_amount: $quote->racket_amount,
            discount_amount: $quote->discount_amount,
            total_amount: $quote->racket_amount - $quote->discount_amount,
            is_weekend: $quote->is_weekend,
            slot_name: $quote->slot_name,
            hours: $quote->hours,
        );
    }
}

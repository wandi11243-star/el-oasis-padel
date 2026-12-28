<?php

declare(strict_types=1);

namespace App\Services\Finance;

use App\Enums\PaymentKind;
use App\Enums\RevenueRecognition;
use App\Models\Payment;
use App\Models\Reservation;
use App\Models\TransactionCategory;
use App\Settings\ClubSettings;

/**
 * Entri buku besar untuk satu reservasi (docs/04 BR-31, BR-23, ADR-005).
 *
 * - full : total (court − diskon, raket) diakui di TANGGAL MAIN, berapa pun yang dibayar.
 * - paid : per pembayaran, di TANGGAL BAYAR; nominal dialokasikan proporsional
 *          ke sewa lapangan & raket.
 * - batal: semua omset dihapus; sisa dana hangus → income "DP Hangus".
 */
final class ReservationPostings
{
    public function __construct(
        private readonly ClubSettings $settings,
        private readonly FinancePostingService $poster,
    ) {}

    public function sync(Reservation $reservation): void
    {
        $this->poster->sync($reservation, $this->entries($reservation));
    }

    /**
     * @return list<PostingEntry>
     */
    public function entries(Reservation $reservation): array
    {
        if ($reservation->trashed()) {
            return [];
        }

        $label = $this->label($reservation);

        if ($reservation->isCancelled()) {
            return [PostingEntry::income(
                TransactionCategory::FORFEITED_DEPOSIT,
                $reservation->cancelled_at ?? now(),
                "DP hangus {$label}",
                $reservation->forfeited_amount,
            )];
        }

        [$courtNet, $racketNet] = $this->netParts($reservation);

        if ($this->settings->revenue_recognition === RevenueRecognition::Full) {
            return [
                PostingEntry::income(TransactionCategory::COURT_RENTAL, $reservation->date, "Sewa lapangan {$label}", $courtNet),
                PostingEntry::income(TransactionCategory::RACKET_RENTAL, $reservation->date, "Sewa raket {$label}", $racketNet),
            ];
        }

        // Mode paid: satu pasang entri per pembayaran (bukan refund).
        $total = $reservation->total_amount;
        if ($total <= 0) {
            return [];
        }

        $entries = [];
        $payments = $reservation->payments()
            ->where('kind', PaymentKind::Payment)
            ->orderBy('paid_at')->orderBy('id')
            ->get();

        foreach ($payments as $payment) {
            /** @var Payment $payment */
            $racket = (int) round($payment->amount * $racketNet / $total);
            $court = $payment->amount - $racket;

            $entries[] = PostingEntry::income(TransactionCategory::COURT_RENTAL, $payment->paid_at, "Sewa lapangan {$label}", $court);
            $entries[] = PostingEntry::income(TransactionCategory::RACKET_RENTAL, $payment->paid_at, "Sewa raket {$label}", $racket);
        }

        return $entries;
    }

    /**
     * Promo (BR-142) hanya memotong sewa lapangan; diskon dipotong dari sisa
     * sewa lapangan dulu, sisanya dari raket.
     *
     * @return array{0: int, 1: int}
     */
    private function netParts(Reservation $reservation): array
    {
        $discount = $reservation->discount_amount;
        $courtAfterPromo = max(0, $reservation->court_amount - $reservation->promo_amount);
        $court = max(0, $courtAfterPromo - $discount);
        $racket = $reservation->racket_amount - max(0, $discount - $courtAfterPromo);

        return [$court, max(0, $racket)];
    }

    private function label(Reservation $reservation): string
    {
        return sprintf(
            '%s — %s (Lap %s, %s, %d jam)',
            $reservation->code ?? '#'.$reservation->id,
            $reservation->customer_name,
            $reservation->court->name ?? $reservation->court_id,
            str_pad((string) $reservation->start_hour, 2, '0', STR_PAD_LEFT).':00',
            $reservation->duration_hours,
        );
    }
}

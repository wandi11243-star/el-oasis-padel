<?php

declare(strict_types=1);

namespace App\Services;

use App\Data\PriceQuote;
use App\Models\Holiday;
use App\Models\PriceSlot;
use App\Settings\ClubSettings;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * Harga sewa lapangan (docs/04 BR-01..BR-06). Satu-satunya tempat rumus harga —
 * frontend memanggil endpoint quote, tidak menghitung sendiri (ADR-006).
 */
final class PricingService
{
    /** @var Collection<int, PriceSlot>|null */
    private ?Collection $slots = null;

    public function __construct(private readonly ClubSettings $settings) {}

    /** BR-02: Sabtu, Minggu, atau tanggal di tabel holidays. */
    public function isWeekend(CarbonInterface $date): bool
    {
        return $date->isWeekend()
            || Holiday::query()->whereDate('date', $date->toDateString())->exists();
    }

    /** BR-01: slot yang memuat jam; fallback ke slot dengan end_hour terbesar. */
    public function slotFor(int $hour): ?PriceSlot
    {
        $slots = $this->slots();

        return $slots->first(fn (PriceSlot $s): bool => $s->covers($hour))
            ?? $slots->sortByDesc('end_hour')->first();
    }

    public function quote(
        CarbonInterface $date,
        int $startHour,
        int $durationHours,
        int $racketQty = 0,
        int $discountAmount = 0,
    ): PriceQuote {
        $weekend = $this->isWeekend($date);
        $hours = [];
        $courtAmount = 0;
        $slotNames = [];

        // BR-03: dihitung per jam — booking lintas slot memakai harga tiap slot.
        for ($h = $startHour; $h < $startHour + $durationHours; $h++) {
            $slot = $this->slotFor($h);
            $price = $slot ? ($weekend ? $slot->weekend_price : $slot->weekday_price) : 0;
            $courtAmount += $price;
            $hours[] = ['hour' => $h, 'slot' => $slot->name ?? '-', 'price' => $price];
            $slotNames[$slot->name ?? '-'] = true;
        }

        // BR-04
        $racketAmount = max(0, $racketQty) * $this->settings->racket_price;

        // BR-142: promo otomatis hanya memotong sewa lapangan.
        $percent = $this->settings->activePromoPercent();
        $promoAmount = intdiv($courtAmount * $percent + 50, 100);

        // BR-05
        $subtotal = $courtAmount + $racketAmount - $promoAmount;
        if ($discountAmount < 0 || $discountAmount > $subtotal) {
            throw ValidationException::withMessages([
                'discount_amount' => __('Diskon tidak boleh melebihi subtotal (:amount).', [
                    'amount' => 'Rp '.number_format($subtotal, 0, ',', '.'),
                ]),
            ]);
        }

        return new PriceQuote(
            court_amount: $courtAmount,
            racket_amount: $racketAmount,
            promo_amount: $promoAmount,
            discount_amount: $discountAmount,
            total_amount: $subtotal - $discountAmount,
            is_weekend: $weekend,
            slot_name: implode(' → ', array_keys($slotNames)),
            hours: $hours,
            promo_label: $promoAmount > 0 ? "{$this->settings->promo_label} {$percent}%" : null,
        );
    }

    /**
     * BR-140: booking trial gratis. Sewa lapangan, raket, promo, dan diskon
     * menjadi Rp 0 sehingga tidak ada pembayaran maupun posting keuangan.
     */
    public function trial(PriceQuote $quote): PriceQuote
    {
        return new PriceQuote(
            court_amount: 0,
            racket_amount: 0,
            promo_amount: 0,
            discount_amount: 0,
            total_amount: 0,
            is_weekend: $quote->is_weekend,
            slot_name: $quote->slot_name,
            hours: $quote->hours,
            trial: true,
        );
    }

    /**
     * Validasi slot tarif untuk halaman Pengaturan (M11): berurutan, tidak
     * overlap, dan menutup seluruh jam operasional [open, close).
     *
     * @param  iterable<array{name?: string, start_hour: int, end_hour: int}>  $slots
     * @return list<string> pesan error (kosong = valid)
     */
    public static function coverageErrors(iterable $slots, int $openHour, int $closeHour): array
    {
        $errors = [];
        $sorted = collect($slots)->sortBy('start_hour')->values();

        foreach ($sorted as $slot) {
            if ($slot['end_hour'] <= $slot['start_hour']) {
                $errors[] = __('Slot :name: jam selesai harus setelah jam mulai.', ['name' => $slot['name'] ?? '']);
            }
        }

        $cursor = $openHour;
        foreach ($sorted as $slot) {
            if ($slot['start_hour'] > $cursor && $cursor < $closeHour) {
                $errors[] = __('Jam :from:00–:to:00 belum punya tarif.', [
                    'from' => str_pad((string) $cursor, 2, '0', STR_PAD_LEFT),
                    'to' => str_pad((string) min($slot['start_hour'], $closeHour), 2, '0', STR_PAD_LEFT),
                ]);
            }
            if ($slot['start_hour'] < $cursor && $slot['start_hour'] >= $openHour) {
                $errors[] = __('Slot :name tumpang tindih dengan slot sebelumnya.', ['name' => $slot['name'] ?? '']);
            }
            $cursor = max($cursor, $slot['end_hour']);
        }

        if ($cursor < $closeHour) {
            $errors[] = __('Jam :from:00–:to:00 belum punya tarif.', [
                'from' => str_pad((string) $cursor, 2, '0', STR_PAD_LEFT),
                'to' => str_pad((string) $closeHour, 2, '0', STR_PAD_LEFT),
            ]);
        }

        return array_values(array_unique($errors));
    }

    /** @return Collection<int, PriceSlot> */
    private function slots(): Collection
    {
        return $this->slots ??= PriceSlot::query()->orderBy('start_hour')->get();
    }
}

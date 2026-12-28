<?php

declare(strict_types=1);

namespace App\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Hasil hitung harga reservasi (BR-01..05, BR-07). Dikirim ke frontend lewat
 * endpoint reservations.quote → tipe TS App.Data.PriceQuote.
 */
#[TypeScript]
class PriceQuote extends Data
{
    /**
     * @param  list<array{hour: int, slot: string, price: int}>  $hours
     */
    public function __construct(
        public int $court_amount,
        public int $racket_amount,
        /** BR-142: potongan promo otomatis atas sewa lapangan. */
        public int $promo_amount,
        public int $discount_amount,
        public int $total_amount,
        public bool $is_weekend,
        /** Nama slot jam mulai, mis. "Sore"; gabungan bila lintas slot: "Sore → Malam". */
        public string $slot_name,
        public array $hours,
        /** Nama promo, mis. "Promo pre-opening 20%"; null bila tidak ada. */
        public ?string $promo_label = null,
        /** BR-141: sewa lapangan dibayar dari jam paket member. */
        public bool $member_package = false,
        /** BR-140: booking trial gratis, semua nominal Rp 0. */
        public bool $trial = false,
    ) {}
}

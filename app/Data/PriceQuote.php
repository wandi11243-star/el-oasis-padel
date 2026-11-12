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
        public int $discount_amount,
        public int $total_amount,
        public bool $is_weekend,
        /** Nama slot jam mulai, mis. "Sore"; gabungan bila lintas slot: "Sore → Malam". */
        public string $slot_name,
        public array $hours,
    ) {}
}

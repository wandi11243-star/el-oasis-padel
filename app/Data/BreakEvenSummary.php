<?php

declare(strict_types=1);

namespace App\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class BreakEvenSummary extends Data
{
    public function __construct(
        public int $investment_amount,
        public string $operation_start_date,
        public int $operating_months,
        public int $accumulated_profit,
        public int $average_monthly_profit,
        public ?int $remaining_amount,
        public ?float $progress_percentage,
        public ?float $progress_bar_percentage,
        public ?float $annual_roi_percentage,
        public ?int $estimated_months,
        public string $estimate_label,
    ) {}
}

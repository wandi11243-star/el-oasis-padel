<?php

declare(strict_types=1);

namespace App\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class RecurringReservationResult extends Data
{
    /**
     * @param  list<array{id: int, code: string, date: string, total_amount: int, paid_amount: int}>  $created
     * @param  list<array{date: string, reason: string}>  $skipped
     */
    public function __construct(
        public string $recurring_group,
        public array $created,
        public array $skipped,
    ) {}
}

<?php

declare(strict_types=1);

namespace App\Services\Dashboard;

use Carbon\CarbonImmutable;

/**
 * Rentang tanggal dashboard (BR-50), inklusif.
 */
final readonly class Period
{
    public function __construct(
        public string $type, // daily | weekly | monthly | yearly
        public CarbonImmutable $start,
        public CarbonImmutable $end,
        public string $label,
    ) {}

    public function days(): int
    {
        return (int) $this->start->diffInDays($this->end) + 1;
    }

    /** BR-57: ≤ 62 hari → per hari, selain itu per bulan. */
    public function bucketsByDay(): bool
    {
        return $this->days() <= 62;
    }
}

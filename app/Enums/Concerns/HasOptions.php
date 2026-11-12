<?php

declare(strict_types=1);

namespace App\Enums\Concerns;

/**
 * Untuk backed enum yang punya label() & color().
 * options() dipakai untuk select & badge di frontend (shared prop `enums`).
 */
trait HasOptions
{
    /**
     * @return list<array{value: string, label: string, color: string}>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $case): array => [
                'value' => $case->value,
                'label' => $case->label(),
                'color' => $case->color()->value,
            ],
            self::cases(),
        );
    }
}

<?php

declare(strict_types=1);

namespace App\Services\Reports;

final class ReportFormatter
{
    /** Pemisah ribuan dari string integer, tanpa konversi nominal ke float. */
    public static function rupiah(int $amount): string
    {
        return ($amount < 0 ? '-' : '').'Rp '.preg_replace('/\B(?=(\d{3})+(?!\d))/', '.', ltrim((string) $amount, '-'));
    }

    public static function percentage(?float $amount): string
    {
        return $amount === null ? '—' : number_format($amount, 1, ',', '.').'%';
    }
}

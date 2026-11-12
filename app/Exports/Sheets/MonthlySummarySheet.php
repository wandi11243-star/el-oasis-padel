<?php

declare(strict_types=1);

namespace App\Exports\Sheets;

use App\Services\Dashboard\MetricsService;
use App\Services\Dashboard\Period;
use Carbon\CarbonImmutable;
use Maatwebsite\Excel\Concerns\FromArray;

final class MonthlySummarySheet extends ReportSheet implements FromArray
{
    public function title(): string
    {
        return 'Ringkasan Bulanan';
    }

    /** @return list<string> */
    public function headings(): array
    {
        return ['Bulan', 'Omset (Rp)', 'Pengeluaran (Rp)', 'Profit (Rp)', 'Jam Terjual', 'Okupansi %'];
    }

    /** @return list<list<int|float|string>> */
    public function array(): array
    {
        $rows = [];
        $start = CarbonImmutable::parse($this->from);
        $end = CarbonImmutable::parse($this->to);
        for ($month = $start->startOfMonth(); $month->lte($end); $month = $month->addMonth()) {
            $period = new Period('monthly', $month->max($start), $month->endOfMonth()->min($end), $month->format('Y-m'));
            $finance = app(MetricsService::class)->financials($period);
            $operations = app(MetricsService::class)->operations($period);
            $rows[] = [$period->label, $finance['revenue'], $finance['expenses'], $finance['profit'], $operations['hours_sold'], $operations['occupancy']];
        }

        return $rows;
    }
}

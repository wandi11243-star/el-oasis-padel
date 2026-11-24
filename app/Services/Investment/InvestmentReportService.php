<?php

declare(strict_types=1);

namespace App\Services\Investment;

use App\Enums\TransactionType;
use App\Models\Transaction;
use App\Services\Dashboard\DashboardDetailsService;
use App\Services\Dashboard\MetricsService;
use App\Services\Dashboard\Period;
use App\Services\Dashboard\PeriodResolver;
use App\Settings\ClubSettings;
use Carbon\CarbonImmutable;

/** BR-109: laporan keuangan halaman Investasi, seluruhnya dari buku besar. */
final readonly class InvestmentReportService
{
    /** Batas rentang agar tabel bulanan tetap wajar. */
    public const int MAX_MONTHS = 120;

    public function __construct(
        private ClubSettings $settings,
        private MetricsService $metrics,
        private DashboardDetailsService $details,
    ) {}

    /**
     * Default: sejak mulai operasi (atau transaksi pertama bila lebih awal)
     * sampai bulan ini (atau transaksi terakhir bila lebih akhir), sehingga
     * totalnya sama dengan akumulasi BEP (BR-70).
     *
     * @param  string|null  $from  Y-m
     * @param  string|null  $to  Y-m
     */
    public function period(?string $from, ?string $to): Period
    {
        $end = $to !== null ? $this->month($to) : $this->latestMonth();
        $start = $from !== null ? $this->month($from) : $this->earliestMonth();

        if ($start->gt($end)) {
            $start = $end;
        }
        if ($from === null && $this->months($start, $end) > self::MAX_MONTHS) {
            $start = $end->subMonths(self::MAX_MONTHS - 1);
        }

        $label = $this->label($start);

        return new Period('custom', $start, $end->endOfMonth()->startOfDay(),
            $start->equalTo($end) ? $label : $label.' – '.$this->label($end));
    }

    public function months(CarbonImmutable $start, CarbonImmutable $end): int
    {
        return ($end->year - $start->year) * 12 + $end->month - $start->month + 1;
    }

    public function month(string $value): CarbonImmutable
    {
        [$year, $month] = array_map('intval', explode('-', $value));

        return CarbonImmutable::create($year, $month, 1)->startOfDay();
    }

    /**
     * @return array{
     *     revenue: int, expenses: int, profit: int, margin: float|null,
     *     income: list<array{category_id: int, name: string, slug: string, amount: int, share: float}>,
     *     expense: list<array{category_id: int, name: string, slug: string, amount: int, share: float}>
     * }
     */
    public function statement(Period $period): array
    {
        $totals = $this->metrics->financials($period);

        return [
            'revenue' => $totals['revenue'],
            'expenses' => $totals['expenses'],
            'profit' => $totals['profit'],
            'margin' => $totals['margin'],
            'income' => $this->withShare($this->details->categoryAmounts($period, TransactionType::Income), $totals['revenue']),
            'expense' => $this->withShare($this->details->categoryAmounts($period, TransactionType::Expense), $totals['expenses']),
        ];
    }

    /**
     * Seluruh bulan dalam rentang, termasuk yang tanpa transaksi.
     *
     * @return list<array{month: string, label: string, income: int, expense: int, profit: int, cumulative_profit: int}>
     */
    public function monthly(Period $period): array
    {
        $rows = Transaction::query()
            ->whereBetween('date', [$period->start->toDateString(), $period->end->toDateString()])
            ->toBase()->selectRaw('date, type, SUM(amount) as total')->groupBy('date', 'type')->get();

        $totals = [];
        foreach ($rows as $row) {
            $month = substr((string) $row->date, 0, 7);
            $totals[$month][(string) $row->type] = ($totals[$month][(string) $row->type] ?? 0) + (int) $row->total;
        }

        $out = [];
        $cumulative = 0;
        for ($month = $period->start->startOfMonth(); $month->lte($period->end); $month = $month->addMonth()) {
            $key = $month->format('Y-m');
            $income = $totals[$key][TransactionType::Income->value] ?? 0;
            $expense = $totals[$key][TransactionType::Expense->value] ?? 0;
            $cumulative += $income - $expense;
            $out[] = ['month' => $key, 'label' => $this->label($month), 'income' => $income, 'expense' => $expense,
                'profit' => $income - $expense, 'cumulative_profit' => $cumulative];
        }

        return $out;
    }

    /**
     * @param  list<array{category_id: int, name: string, slug: string, amount: int}>  $rows
     * @return list<array{category_id: int, name: string, slug: string, amount: int, share: float}>
     */
    private function withShare(array $rows, int $total): array
    {
        return array_map(fn (array $row): array => $row + [
            'share' => $total > 0 ? round($row['amount'] / $total * 100, 1) : 0.0,
        ], $rows);
    }

    private function earliestMonth(): CarbonImmutable
    {
        $start = CarbonImmutable::parse($this->settings->operation_start_date);
        $first = Transaction::query()->min('date');

        return ($first ? $start->min(CarbonImmutable::parse((string) $first)) : $start)->startOfMonth();
    }

    private function latestMonth(): CarbonImmutable
    {
        $today = CarbonImmutable::today();
        $last = Transaction::query()->max('date');

        return ($last ? $today->max(CarbonImmutable::parse((string) $last)) : $today)->startOfMonth();
    }

    private function label(CarbonImmutable $month): string
    {
        return PeriodResolver::shortMonth($month->month).' '.$month->year;
    }
}

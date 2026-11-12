<?php

declare(strict_types=1);

namespace App\Services\Reports;

use App\Data\BreakEvenSummary;
use App\Enums\TransactionType;
use App\Services\Dashboard\BreakEvenService;
use App\Services\Dashboard\DashboardDetailsService;
use App\Services\Dashboard\MetricsService;
use App\Services\Dashboard\Period;
use App\Services\Dashboard\PeriodResolver;
use App\Settings\ClubSettings;
use Illuminate\Support\Facades\Validator;

final readonly class MonthlyInvestorReport
{
    public function __construct(
        private PeriodResolver $periods,
        private MetricsService $metrics,
        private DashboardDetailsService $details,
        private BreakEvenService $breakEven,
        private ClubSettings $settings,
    ) {}

    /**
     * @return array{
     *     clubName: string, period: Period, generatedAt: string,
     *     financials: array<string, int|float|null>, operations: array<string, int|float>,
     *     incomeCategories: list<array{category_id: int, name: string, slug: string, amount: int}>,
     *     expenseCategories: list<array{category_id: int, name: string, slug: string, amount: int}>,
     *     breakEven: BreakEvenSummary
     * }
     */
    public function summary(int $month, int $year): array
    {
        Validator::make(compact('month', 'year'), [
            'month' => ['required', 'integer', 'between:1,12'],
            'year' => ['required', 'integer', 'between:2000,2100'],
        ])->validate();
        $period = $this->periods->resolve('monthly', null, $month, $year);

        return [
            'clubName' => $this->settings->club_name,
            'period' => $period,
            'generatedAt' => now()->format('d/m/Y H:i').' WIB',
            'financials' => $this->metrics->financials($period),
            'operations' => $this->metrics->operations($period),
            'incomeCategories' => $this->details->categoryAmounts($period, TransactionType::Income),
            'expenseCategories' => $this->details->categoryAmounts($period, TransactionType::Expense),
            'breakEven' => $this->breakEven->summary(),
        ];
    }
}

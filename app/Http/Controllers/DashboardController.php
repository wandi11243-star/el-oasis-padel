<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\TransactionType;
use App\Models\Reservation;
use App\Models\Transaction;
use App\Services\Dashboard\DashboardDetailsService;
use App\Services\Dashboard\MetricsService;
use App\Services\Dashboard\PeriodResolver;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * M1 — Dashboard v1 (F1-10). Data keuangan HANYA dikirim bila user punya
 * `dashboard.view-financials` (docs/05 M1) — bukan sekadar disembunyikan di UI.
 */
class DashboardController extends Controller
{
    public function __invoke(Request $request, PeriodResolver $resolver, MetricsService $metrics, DashboardDetailsService $details): Response
    {
        $filters = $request->validate([
            'period' => ['nullable', Rule::in(['daily', 'weekly', 'monthly', 'yearly'])],
            'date' => ['nullable', 'date_format:Y-m-d'],
            'month' => ['nullable', 'integer', 'between:1,12'],
            'year' => ['nullable', 'integer', 'between:2000,2100'],
        ]);

        $type = $filters['period'] ?? 'monthly';
        $anchor = $filters['date'] ?? $resolver->latestDataDate()->toDateString();
        $period = $resolver->resolve(
            $type,
            $anchor,
            isset($filters['month']) ? (int) $filters['month'] : null,
            isset($filters['year']) ? (int) $filters['year'] : null,
        );

        $financial = (bool) $request->user()?->can('dashboard.view-financials');

        return Inertia::render('Dashboard', [
            'hasData' => $metrics->hasData(),
            'filters' => [
                'period' => $type,
                'date' => $anchor,
                'month' => $filters['month'] ?? $period->start->month,
                'year' => $filters['year'] ?? $period->start->year,
            ],
            'years' => $this->years(),
            'periodLabel' => $period->label,
            // "Periode ini" must follow the server's date, not the device clock.
            'today' => CarbonImmutable::today()->toDateString(),
            'isCurrentPeriod' => CarbonImmutable::today()->betweenIncluded($period->start, $period->end),
            'reportUrl' => $request->user()?->can('report.export') ? route('reports.excel', ['from' => $period->start->toDateString(), 'to' => $period->end->toDateString()]) : null,
            'canFinancials' => $financial,
            'operations' => $metrics->operations($period),
            'financials' => $financial ? $metrics->financials($period) : null,
            'trend' => $financial ? Inertia::defer(fn () => $metrics->trend($period)) : null,
            'occupancy' => Inertia::defer(fn () => $metrics->occupancyTrend($period)),
            'revenueComposition' => $financial ? Inertia::defer(fn () => $details->categoryAmounts($period, TransactionType::Income), 'financial-details') : null,
            'expenseByCategory' => $financial ? Inertia::defer(fn () => $details->categoryAmounts($period, TransactionType::Expense), 'financial-details') : null,
            'bookingSources' => $financial ? Inertia::defer(fn () => $details->bookingSources($period), 'financial-details') : null,
            'otherIncomeByCategory' => $financial ? Inertia::defer(fn () => $details->otherIncome($period), 'financial-details') : null,
            'upcomingEvents' => Inertia::defer(fn () => $details->upcomingEvents((bool) $request->user()?->can('event.view')), 'club-activity'),
            'activePartnerships' => Inertia::defer(fn () => $details->activePartnerships(), 'club-activity'),
        ]);
    }

    /**
     * @return list<int>
     */
    private function years(): array
    {
        $years = collect([
            Reservation::query()->min('date'),
            Transaction::query()->min('date'),
        ])->filter()->map(fn ($d) => (int) substr((string) $d, 0, 4));

        $from = $years->min() ?? (int) date('Y');

        return range(min($from, (int) date('Y')), (int) date('Y') + 1);
    }
}

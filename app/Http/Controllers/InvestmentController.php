<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Contracts\PostsToLedger;
use App\Enums\TransactionType;
use App\Models\Transaction;
use App\Models\TransactionCategory;
use App\Services\Dashboard\BreakEvenService;
use App\Services\Dashboard\Period;
use App\Services\Investment\InvestmentReportService;
use Closure;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * M16 — Investasi (BR-109). `investment.view` membuka halaman + BEP/ROI;
 * laporan keuangan hanya dikirim bila punya `investment.view-reports`.
 */
class InvestmentController extends Controller
{
    public function index(Request $request, InvestmentReportService $reports, BreakEvenService $breakEven): Response
    {
        $filters = $this->filters($request, $reports);
        $canReports = (bool) $request->user()?->can('investment.view-reports');
        $period = $reports->period($filters['from'], $filters['to']);

        return Inertia::render('investment/Index', [
            'breakEven' => $breakEven->summary()->toArray(),
            'canReports' => $canReports,
            'filters' => [
                'from' => $period->start->format('Y-m'),
                'to' => $period->end->format('Y-m'),
                'type' => $filters['type'],
                'category' => $filters['category'],
            ],
            'periodLabel' => $period->label,
            'thisMonth' => today()->format('Y-m'),
            'usesDefaultPeriod' => $filters['from'] === null && $filters['to'] === null,
            'statement' => $canReports ? $reports->statement($period) : null,
            'monthly' => $canReports ? $reports->monthly($period) : null,
            'transactions' => $canReports ? $this->transactions($period, $filters['type'], $filters['category']) : null,
            'categories' => $canReports ? TransactionCategory::query()->orderBy('type')->orderBy('sort_order')->get()
                ->map(fn (TransactionCategory $c): array => ['id' => $c->id, 'name' => $c->name, 'type' => $c->type->value]) : [],
            'reportUrl' => $canReports && $request->user()->can('report.export')
                ? route('reports.excel', ['from' => $period->start->toDateString(), 'to' => $period->end->toDateString()]) : null,
        ]);
    }

    /**
     * @return array{from: string|null, to: string|null, type: string|null, category: int|null}
     */
    private function filters(Request $request, InvestmentReportService $reports): array
    {
        $pattern = '/^20\d{2}-(0[1-9]|1[0-2])$/';
        $month = ['nullable', 'string', 'regex:'.$pattern];
        $request->validate([
            'from' => $month,
            'to' => [...$month, function (string $attribute, mixed $value, Closure $fail) use ($request, $reports, $pattern): void {
                $from = $request->input('from');
                if (! is_string($from) || ! is_string($value) || ! preg_match($pattern, $from) || ! preg_match($pattern, $value)) {
                    return;
                }
                $months = $reports->months($reports->month($from), $reports->month($value));
                if ($months < 1) {
                    $fail(__('Bulan akhir tidak boleh sebelum bulan awal.'));
                } elseif ($months > InvestmentReportService::MAX_MONTHS) {
                    $fail(__('Rentang maksimal :max bulan.', ['max' => InvestmentReportService::MAX_MONTHS]));
                }
            }],
            'type' => ['nullable', Rule::enum(TransactionType::class)],
            'category' => ['nullable', 'integer'],
        ], [], ['from' => 'bulan awal', 'to' => 'bulan akhir', 'type' => 'jenis', 'category' => 'kategori']);

        return [
            'from' => $request->filled('from') ? $request->string('from')->toString() : null,
            'to' => $request->filled('to') ? $request->string('to')->toString() : null,
            'type' => $request->filled('type') ? $request->string('type')->toString() : null,
            'category' => $request->filled('category') ? $request->integer('category') : null,
        ];
    }

    /**
     * @return LengthAwarePaginator<int, array{id: int, date: string, type: string, category: string, description: string, amount: int, source_label: string|null}>
     */
    private function transactions(Period $period, ?string $type, ?int $category): LengthAwarePaginator
    {
        return Transaction::query()->with(['category', 'source'])
            ->whereBetween('date', [$period->start->toDateString(), $period->end->toDateString()])
            ->when($type, fn ($q, $value) => $q->where('type', $value))
            ->when($category, fn ($q, $value) => $q->where('category_id', $value))
            ->orderByDesc('date')->orderByDesc('id')
            ->paginate(25)->withQueryString()
            ->through(fn (Transaction $t): array => [
                'id' => $t->id,
                'date' => $t->date->toDateString(),
                'type' => $t->type->value,
                'category' => $t->category->name,
                'description' => $t->description,
                'amount' => $t->amount,
                'source_label' => $t->source instanceof PostsToLedger ? $t->source->financialSourceLabel() : null,
            ]);
    }
}

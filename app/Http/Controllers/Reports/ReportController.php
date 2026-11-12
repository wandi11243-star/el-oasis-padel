<?php

declare(strict_types=1);

namespace App\Http\Controllers\Reports;

use App\Actions\Reports\DownloadMonthlyPdf;
use App\Actions\Reports\RequestExcelReport;
use App\Http\Controllers\Controller;
use App\Models\ReportExport;
use App\Services\Reports\ReportScope;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class ReportController extends Controller
{
    public function index(Request $request, ReportScope $scope): Response
    {
        $filters = $this->range($request);

        return Inertia::render('reports/Index', [
            'filters' => $filters, 'canExport' => $request->user()?->can('report.export'),
            'pdfDefaults' => ['month' => CarbonImmutable::parse($filters['to'])->month, 'year' => CarbonImmutable::parse($filters['to'])->year],
            'sheets' => $scope->sheets($request->user()),
            'exports' => ReportExport::query()->where('user_id', $request->user()?->id)->latest()->limit(20)->get()->map(fn (ReportExport $report) => ['id' => $report->id, 'from' => $report->from->toDateString(), 'to' => $report->to->toDateString(), 'status' => $report->status, 'sheets' => $report->sheets, 'downloadUrl' => $report->status === 'ready' ? route('reports.download', $report) : null]),
        ]);
    }

    public function excel(Request $request, RequestExcelReport $action): RedirectResponse
    {
        $filters = $this->range($request);
        $action->execute($filters['from'], $filters['to'], $request->user());
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Laporan sedang disiapkan. Unduh setelah statusnya siap.']);

        return to_route('reports.index', $filters);
    }

    public function pdf(Request $request, DownloadMonthlyPdf $action): HttpResponse
    {
        $request->validate(['month' => ['required', 'integer', 'between:1,12'], 'year' => ['required', 'integer', 'between:2000,2100']]);

        return $action->handle($request->integer('month'), $request->integer('year'), $request->user());
    }

    public function download(Request $request, ReportExport $report, ReportScope $scope): StreamedResponse
    {
        // Ownership is a business boundary, including for Owner (Gate::before).
        abort_unless($report->user_id === $request->user()?->id, 404);
        abort_unless(array_diff($report->sheets, $scope->sheets($request->user())) === [], 403);
        abort_unless($report->status === 'ready' && $report->path && Storage::disk('local')->exists($report->path), 404);
        activity('report')->performedOn($report)->causedBy($request->user())->event('download')->log('Mengunduh laporan Excel');

        return Storage::disk('local')->download($report->path, $report->filename(), ['Cache-Control' => 'private, no-store']);
    }

    /** @return array{from:string,to:string} */
    private function range(Request $request): array
    {
        $request->merge(['from' => $request->input('from') ?: now()->startOfMonth()->toDateString(), 'to' => $request->input('to') ?: now()->toDateString()]);
        $request->validate(['from' => ['required', 'date_format:Y-m-d', 'after_or_equal:2000-01-01', 'before_or_equal:2100-12-31'], 'to' => ['required', 'date_format:Y-m-d', 'after_or_equal:from', 'before_or_equal:2100-12-31']]);

        return ['from' => $request->string('from')->toString() ?: now()->startOfMonth()->toDateString(), 'to' => $request->string('to')->toString() ?: now()->toDateString()];
    }
}

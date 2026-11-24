<?php

declare(strict_types=1);

namespace App\Actions\Reports;

use App\Models\User;
use App\Services\Reports\MonthlyInvestorReport;
use Barryvdh\DomPDF\PDF;
use Illuminate\Http\Response;

final readonly class DownloadMonthlyPdf
{
    public function __construct(private MonthlyInvestorReport $report) {}

    public function handle(int $month, int $year, User $by): Response
    {
        abort_unless($by->is_active && $by->can('report.export'), 403);
        // BR-109: BEP/ROI hanya untuk pemilik izin halaman Investasi.
        $data = $this->report->summary($month, $year) + ['showBreakEven' => $by->can('investment.view')];
        /** @var PDF $pdf */
        $pdf = app('dompdf.wrapper');
        $response = $pdf->setOptions([
            'isRemoteEnabled' => false,
            'isPhpEnabled' => false,
            'isJavascriptEnabled' => false,
            'defaultFont' => 'DejaVu Sans',
        ], true)->loadView('reports.monthly-investor', $data)->setPaper('a4')->download(sprintf('El Oasis - Laporan Bulanan %04d-%02d.pdf', $year, $month));
        $response->headers->set('Cache-Control', 'private, no-store');
        activity('report')->causedBy($by)->event('export')->withProperties([
            'format' => 'pdf', 'month' => $month, 'year' => $year,
        ])->log('Mengunduh laporan PDF bulanan');

        return $response;
    }
}

<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Exports\ElOasisReportExport;
use App\Models\ReportExport;
use App\Models\User;
use App\Notifications\ReportReady;
use App\Services\Reports\ReportScope;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Maatwebsite\Excel\Excel;
use Throwable;

final class BuildExcelReport implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 60;

    public function __construct(public readonly int $reportId) {}

    public function handle(Excel $excel, ReportScope $scope): void
    {
        $report = ReportExport::query()->find($this->reportId);
        if (! $report || $report->status === 'ready') {
            return;
        }
        $user = User::query()->find($report->user_id);
        if (! $user || ! $user->is_active || ! $user->can('report.export')) {
            $report->update(['status' => 'failed', 'finished_at' => now()]);

            return;
        }
        // Never expand the original scope; permission revocation also applies to queued work.
        $sheets = array_values(array_intersect($report->sheets, $scope->sheets($user)));
        $report->update(['status' => 'processing', 'sheets' => $sheets]);
        $path = 'reports/'.$report->uuid.'.xlsx';
        $stored = $excel->store(new ElOasisReportExport($report->from->toDateString(), $report->to->toDateString(), $sheets), $path, 'local', Excel::XLSX);
        if ($stored !== true) {
            throw new \RuntimeException('Laporan gagal disimpan.');
        }
        $report->update(['status' => 'ready', 'path' => $path, 'finished_at' => now()]);
        $user->notify(new ReportReady($report));
    }

    public function failed(?Throwable $exception): void
    {
        ReportExport::query()->whereKey($this->reportId)->update(['status' => 'failed', 'finished_at' => now()]);
    }
}

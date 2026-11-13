<?php

declare(strict_types=1);

namespace App\Actions\Reports;

use App\Jobs\BuildExcelReport;
use App\Models\ReportExport;
use App\Models\User;
use App\Services\Reports\ReportScope;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

final class RequestExcelReport
{
    public function execute(string $from, string $to, User $by): ReportExport
    {
        abort_unless($by->is_active && $by->can('report.export'), 403);
        Validator::make(['from' => $from, 'to' => $to], ['from' => ['required', 'date_format:Y-m-d'], 'to' => ['required', 'date_format:Y-m-d', 'after_or_equal:from']])->validate();

        $report = DB::transaction(function () use ($from, $to, $by): ReportExport {
            $report = ReportExport::query()->create(['user_id' => $by->id, 'from' => $from, 'to' => $to, 'sheets' => app(ReportScope::class)->sheets($by)]);
            activity('report')->performedOn($report)->causedBy($by)->event('export')->withProperties(['from' => $from, 'to' => $to, 'sheets' => $report->sheets])->log('Meminta laporan Excel');

            return $report;
        });
        BuildExcelReport::dispatchSync($report->id);

        return $report->refresh();
    }
}

<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\ReportExport;
use Illuminate\Notifications\Notification;

final class ReportReady extends Notification
{
    public function __construct(private readonly ReportExport $report) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array{message:string,url:string,report_id:int} */
    public function toArray(object $notifiable): array
    {
        return ['message' => 'Laporan Excel siap diunduh.', 'url' => route('reports.download', $this->report), 'report_id' => $this->report->id];
    }
}

<?php

declare(strict_types=1);

namespace App\Exports;

use App\Enums\TransactionType;
use App\Exports\Sheets\CoachSessionsSheet;
use App\Exports\Sheets\EmployeesSheet;
use App\Exports\Sheets\EventsSheet;
use App\Exports\Sheets\MembersSheet;
use App\Exports\Sheets\MonthlySummarySheet;
use App\Exports\Sheets\PartnershipsSheet;
use App\Exports\Sheets\ReservationsSheet;
use App\Exports\Sheets\TransactionsSheet;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

final readonly class ElOasisReportExport implements Export, WithMultipleSheets
{
    /** @param list<string> $includedSheets */
    public function __construct(private string $from, private string $to, private array $includedSheets) {}

    /** @return list<Export> */
    public function sheets(): array
    {
        $all = [new ReservationsSheet($this->from, $this->to), new CoachSessionsSheet($this->from, $this->to), new EventsSheet($this->from, $this->to), new PartnershipsSheet($this->from, $this->to), new MembersSheet($this->from, $this->to), new TransactionsSheet($this->from, $this->to, TransactionType::Income), new TransactionsSheet($this->from, $this->to, TransactionType::Expense), new EmployeesSheet($this->from, $this->to), new MonthlySummarySheet($this->from, $this->to)];

        return array_values(array_filter($all, fn ($sheet) => in_array($sheet->title(), $this->includedSheets, true)));
    }
}

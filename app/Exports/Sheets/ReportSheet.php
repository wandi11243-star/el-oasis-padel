<?php

declare(strict_types=1);

namespace App\Exports\Sheets;

abstract class ReportSheet extends SpreadsheetSheet
{
    public function __construct(protected readonly string $from, protected readonly string $to) {}
}

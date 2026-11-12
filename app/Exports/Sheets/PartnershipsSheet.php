<?php

declare(strict_types=1);

namespace App\Exports\Sheets;

use App\Models\Partnership;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithMapping;

/** @implements WithMapping<Partnership> */
final class PartnershipsSheet extends ReportSheet implements FromQuery, WithMapping
{
    public function title(): string
    {
        return 'Promo & Partner';
    }

    /** @return list<string> */
    public function headings(): array
    {
        return ['Nama', 'Jenis', 'Partner', 'Mulai', 'Selesai', 'Nilai Masuk (Rp)', 'Biaya (Rp)', 'Status'];
    }

    /** @return Builder<Partnership> */
    public function query(): Builder
    {
        return Partnership::query()->where('start_date', '<=', $this->to)->where(fn (Builder $q) => $q->whereNull('end_date')->orWhere('end_date', '>=', $this->from))->orderBy('id');
    }

    /** @param Partnership $row
     * @return list<int|string|null>
     */
    public function map(mixed $row): array
    {
        return [$row->name, $row->type->label(), $row->partner_name, $row->start_date->toDateString(), $row->end_date?->toDateString(), $row->contract_value, $row->cost, $row->status->label()];
    }
}

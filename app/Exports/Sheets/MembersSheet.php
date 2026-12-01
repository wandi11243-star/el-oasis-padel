<?php

declare(strict_types=1);

namespace App\Exports\Sheets;

use App\Models\Member;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithMapping;

/** @implements WithMapping<Member> */
final class MembersSheet extends ReportSheet implements FromQuery, WithMapping
{
    public function title(): string
    {
        return 'Member';
    }

    /** @return list<string> */
    public function headings(): array
    {
        return ['Nama', 'HP', 'Biaya Membership per Bulan (Rp)', 'Mulai', 'Aktif Sampai'];
    }

    /** @return Builder<Member> */
    public function query(): Builder
    {
        return Member::query()->with('customer')->where('start_date', '<=', $this->to)->where('end_date', '>=', $this->from)->orderBy('id');
    }

    /** @param Member $row
     * @return list<int|string|null>
     */
    public function map(mixed $row): array
    {
        return [$row->customer->name, $row->customer->phone, $row->monthly_fee, $row->start_date->toDateString(), $row->end_date->toDateString()];
    }
}

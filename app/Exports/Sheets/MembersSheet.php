<?php

declare(strict_types=1);

namespace App\Exports\Sheets;

use App\Models\Member;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithMapping;

/** @implements WithMapping<Member> */
final class MembersSheet extends SpreadsheetSheet implements FromQuery, WithMapping
{
    public function __construct(private readonly ?string $from = null, private readonly ?string $to = null) {}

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
        $query = Member::query()->with('customer')->orderBy('id');
        if ($this->from !== null && $this->to !== null) {
            $query->where('start_date', '<=', $this->to)->where('end_date', '>=', $this->from);
        }

        return $query;
    }

    /** @param Member $row
     * @return list<int|string|null>
     */
    public function map(mixed $row): array
    {
        return [$row->customer->name, $row->customer->phone, $row->monthly_fee, $row->start_date->toDateString(), $row->end_date->toDateString()];
    }
}

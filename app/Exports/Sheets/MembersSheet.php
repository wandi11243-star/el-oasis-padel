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
        return ['Nama', 'HP', 'Paket Terakhir (jam)', 'Harga Paket Terakhir (Rp)', 'Mulai', 'Aktif Sampai'];
    }

    /** @return Builder<Member> */
    public function query(): Builder
    {
        $query = Member::query()->with(['customer', 'periods' => fn ($q) => $q->orderByDesc('id')])->orderBy('id');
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
        $latest = $row->periods->first();

        return [$row->customer->name, $row->customer->phone, $latest?->hours, $latest?->amount, $row->start_date->toDateString(), $row->end_date->toDateString()];
    }
}

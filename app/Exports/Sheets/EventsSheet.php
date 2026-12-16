<?php

declare(strict_types=1);

namespace App\Exports\Sheets;

use App\Models\ClubEvent;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithMapping;

/** @implements WithMapping<ClubEvent> */
final class EventsSheet extends ReportSheet implements FromQuery, WithMapping
{
    public function title(): string
    {
        return 'Event';
    }

    /** @return list<string> */
    public function headings(): array
    {
        return ['Nama', 'Jenis', 'Mulai', 'Selesai', 'Pendaftar', 'Biaya Daftar (Rp)', 'Proyeksi Masuk (Rp)', 'Biaya (Rp)', 'Sponsor', 'Status', 'Sifat'];
    }

    /** @return Builder<ClubEvent> */
    public function query(): Builder
    {
        return ClubEvent::query()->where('start_date', '<=', $this->to)->where('end_date', '>=', $this->from)->orderBy('id');
    }

    /** @param ClubEvent $row
     * @return list<int|string|null>
     */
    public function map(mixed $row): array
    {
        return [$row->name, $row->type->label(), $row->start_date->toDateString(), $row->end_date->toDateString(), $row->registered_count, $row->registration_fee, $row->projectedIncome(), $row->effectiveCost(), $row->sponsor, $row->status->label(), $row->visibility->label()];
    }
}

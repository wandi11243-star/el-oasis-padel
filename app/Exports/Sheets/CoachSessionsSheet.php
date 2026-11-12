<?php

declare(strict_types=1);

namespace App\Exports\Sheets;

use App\Models\CoachSession;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithMapping;

/** @implements WithMapping<CoachSession> */
final class CoachSessionsSheet extends ReportSheet implements FromQuery, WithMapping
{
    public function title(): string
    {
        return 'Sesi Coach';
    }

    /** @return list<string> */
    public function headings(): array
    {
        return ['Tanggal', 'Jam Mulai', 'Durasi (menit)', 'Coach', 'Murid', 'Lapangan', 'Tagihan (Rp)', 'Fee Coach (Rp)', 'Status'];
    }

    /** @return Builder<CoachSession> */
    public function query(): Builder
    {
        return CoachSession::query()->with(['coach', 'court'])->whereBetween('date', [$this->from, $this->to])->orderBy('id');
    }

    /** @param CoachSession $row
     * @return list<int|string|null>
     */
    public function map(mixed $row): array
    {
        return [$row->date->toDateString(), sprintf('%02d:00', $row->start_hour), $row->duration_minutes, $row->coach->name, $row->customer_name, $row->court?->name, $row->customerAmount(), $row->coachFee(), $row->status->label()];
    }
}

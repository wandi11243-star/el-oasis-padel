<?php

declare(strict_types=1);

namespace App\Exports\Sheets;

use App\Models\Reservation;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithMapping;

/** @implements WithMapping<Reservation> */
final class ReservationsSheet extends ReportSheet implements FromQuery, WithMapping
{
    public function title(): string
    {
        return 'Reservasi';
    }

    /** @return list<string> */
    public function headings(): array
    {
        return ['Kode', 'Tanggal', 'Lapangan', 'Jam Mulai', 'Durasi (jam)', 'Pelanggan', 'Sumber', 'Raket', 'Sewa Lapangan (Rp)', 'Sewa Raket (Rp)', 'Promo (Rp)', 'Diskon (Rp)', 'Total (Rp)', 'Dibayar (Rp)', 'Status', 'Kehadiran'];
    }

    /** @return Builder<Reservation> */
    public function query(): Builder
    {
        return Reservation::query()->with('court')->whereBetween('date', [$this->from, $this->to])->orderBy('id');
    }

    /** @param Reservation $row
     * @return list<int|string|null>
     */
    public function map(mixed $row): array
    {
        return [$row->code, $row->date->toDateString(), $row->court->name, sprintf('%02d:00', $row->start_hour), $row->duration_hours, $row->customer_name, $row->source->label(), $row->racket_qty, $row->court_amount, $row->racket_amount, $row->promo_amount, $row->discount_amount, $row->total_amount, $row->paid_amount, $row->status->label(), $row->attendance?->label()];
    }
}

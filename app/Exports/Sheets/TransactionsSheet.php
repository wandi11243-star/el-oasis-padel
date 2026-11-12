<?php

declare(strict_types=1);

namespace App\Exports\Sheets;

use App\Enums\TransactionType;
use App\Models\Transaction;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithMapping;

/** @implements WithMapping<Transaction> */
final class TransactionsSheet extends ReportSheet implements FromQuery, WithMapping
{
    public function __construct(string $from, string $to, private readonly TransactionType $type)
    {
        parent::__construct($from, $to);
    }

    public function title(): string
    {
        return $this->type === TransactionType::Income ? 'Pendapatan' : 'Pengeluaran';
    }

    /** @return list<string> */
    public function headings(): array
    {
        return ['Tanggal', 'Kategori', 'Deskripsi', 'Jumlah (Rp)', 'Sumber', 'ID Sumber'];
    }

    /** @return Builder<Transaction> */
    public function query(): Builder
    {
        return Transaction::query()->with('category')->where('type', $this->type)->whereBetween('date', [$this->from, $this->to])->orderBy('id');
    }

    /** @param Transaction $row
     * @return list<int|string|null>
     */
    public function map(mixed $row): array
    {
        return [$row->date->toDateString(), $row->category->name, $row->description, $row->amount, $row->source_type ?? 'Manual', $row->source_id];
    }
}

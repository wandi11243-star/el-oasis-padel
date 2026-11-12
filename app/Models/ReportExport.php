<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\ReportExportFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $uuid
 * @property int $user_id
 * @property CarbonImmutable $from
 * @property CarbonImmutable $to
 * @property string $status
 * @property list<string> $sheets
 * @property string|null $path
 * @property CarbonImmutable|null $finished_at
 */
class ReportExport extends Model
{
    /** @use HasFactory<ReportExportFactory> */
    use HasFactory;

    use HasUuids;

    protected $guarded = [];

    protected $attributes = ['status' => 'queued'];

    /** @return list<string> */
    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    protected function casts(): array
    {
        return ['from' => 'immutable_date', 'to' => 'immutable_date', 'sheets' => 'array', 'finished_at' => 'immutable_datetime'];
    }

    public function filename(): string
    {
        return 'El Oasis - Laporan '.$this->to->toDateString().'.xlsx';
    }
}
